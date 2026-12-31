<?php
declare(strict_types=1);
namespace App\Controller;

use App\Domain\Actor;
use App\Http\{ApiException,Request};
use App\Repository\PdoRecepcionRepository;
use App\Report\{ReporteCsv,ReporteHtml};
use App\Service\RecepcionService;

final class ApiController {
    public function __construct(private PdoRecepcionRepository $repo,private RecepcionService $service,private array $config) {}
    private function publicUser(array $u): array {
        return ['id'=>(int)$u['id'],'nombre'=>$u['nombre'],'cuenta'=>$u['cuenta'],'rol'=>$u['rol'],'sede_id'=>(int)$u['sede_id'],'sede'=>$u['sede']];
    }
    private function csrf(): void {
        $token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
        if ($token===''||!hash_equals($_SESSION['csrf']??'', $token)) throw new ApiException(403,'Token de seguridad inválido. Recarga la página.');
    }
    private function auth(): Actor {
        $session=$_SESSION['usuario']??null;
        if (!$session) throw new ApiException(401,'Inicia sesión.');
        $user=$this->repo->usuarioId((int)$session['id']);
        if (!$user || $user['rol']!==$session['rol'] || (int)$user['sede_id']!==(int)$session['sede_id']) {
            unset($_SESSION['usuario']); throw new ApiException(401,'La sesión ya no es válida. Inicia sesión nuevamente.');
        }
        return new Actor((int)$session['id'],(int)$session['sede_id'],$session['rol'],$session['cuenta']);
    }
    public function dispatch(string $method,string $route): never {
        if ($method==='GET' && $route==='/session') {
            $u=$_SESSION['usuario']??null;
            if ($u) { try {$this->auth();} catch(ApiException) {$u=null;} }
            Request::send(['usuario'=>$u,'csrf'=>$_SESSION['csrf']]);
        }
        if ($method==='POST') $this->csrf();
        if ($method==='POST' && $route==='/login') {
            $body=Request::body();
            $cuenta=strtolower(Request::text($body,'cuenta',50)); $password=Request::text($body,'password',128);
            if (($_SESSION['bloqueo']??0)>time()) throw new ApiException(429,'Demasiados intentos. Espera un minuto.');
            $u=$this->repo->usuario($cuenta);
            $verificado=password_verify($password,$u['password_hash']??'$2y$12$gz5oskdP88KkVNALFlhMZu.OxP.mT9rGuCqVk/c1DEuC6AmjTBQym');
            if (!$u||!$verificado) {
                $_SESSION['intentos']=($_SESSION['intentos']??0)+1;
                if ($_SESSION['intentos']>=5) {$_SESSION['bloqueo']=time()+60;$_SESSION['intentos']=0;}
                throw new ApiException(401,'Cuenta o contraseña incorrecta.');
            }
            session_regenerate_id(true);
            $_SESSION=['usuario'=>$this->publicUser($u),'csrf'=>bin2hex(random_bytes(32))];
            Request::send(['usuario'=>$_SESSION['usuario'],'csrf'=>$_SESSION['csrf']]);
        }
        if ($method==='POST' && $route==='/logout') {
            $_SESSION=[]; session_regenerate_id(true); $_SESSION['csrf']=bin2hex(random_bytes(32));
            Request::send(['csrf'=>$_SESSION['csrf']]);
        }
        $actor=$this->auth();
        // PHP libera el bloqueo de la cookie antes de las transacciones: dos sesiones pueden competir.
        session_write_close();
        if ($method==='GET') {
            switch($route) {
                case '/solicitudes': Request::send(['items'=>$this->repo->listarSolicitudes($actor->sedeId)]);
                case '/sacas': Request::send(['items'=>$this->repo->listarSacas($actor->sedeId)]);
                case '/envios': Request::send(['items'=>$this->repo->envios($actor->sedeId)]);
                case '/incidencias': Request::send(['items'=>$this->repo->incidencias($actor->sedeId)]);
                case '/auditoria':
                    $actor->assertRole('AUDITOR','SUPERVISOR');
                    $sede=Request::integer(['sede'=>$_GET['sede']??$actor->sedeId],'sede'); $actor->assertSede($sede);
                    $desde=(string)($_GET['desde']??date('Y-m-01')); $hasta=(string)($_GET['hasta']??date('Y-m-d'));
                    foreach([$desde,$hasta] as $d) {
                        $dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$d);
                        if (!$dt||$dt->format('Y-m-d')!==$d) throw new ApiException(422,'Fecha inválida.');
                    }
                    if ($desde>$hasta) throw new ApiException(422,'El periodo está invertido.');
                    $data=$this->repo->reporte($sede,$desde,$hasta);
                    $format=$_GET['formato']??'json';
                    if ($format==='csv') {
                        header('Content-Type: text/csv; charset=utf-8');
                        header('Content-Disposition: attachment; filename="auditoria-recepcion.csv"');
                        echo (new ReporteCsv($data,$desde,$hasta))->render(); exit;
                    }
                    if ($format==='html') {
                        header('Content-Type: text/html; charset=utf-8');
                        echo (new ReporteHtml($data,$desde,$hasta))->render(); exit;
                    }
                    if ($format!=='json') throw new ApiException(422,'Formato de reporte inválido.');
                    Request::send($data);
            }
            if (preg_match('~^/solicitudes/(\d+)$~D',$route,$m)) Request::send($this->service->detalle($actor,(int)$m[1]));
            if (preg_match('~^/sacas/([A-Z0-9-]{1,20})$~D',$route,$m)) {
                $s=$this->repo->saca($m[1]); $actor->assertSede((int)$s['sede_destino_id']);
                Request::send(['saca'=>$s,'manifiesto'=>$this->repo->manifiesto($m[1])]);
            }
        }
        if ($method==='POST') {
            $b=Request::body();
            if ($route==='/solicitudes') Request::send($this->service->crear($actor,Request::text($b,'saca_id',20),$b['escaneos']??null,Request::text($b,'clave',100)),201);
            if (preg_match('~^/solicitudes/(\d+)/(confirmar|devolver|reenviar)$~D',$route,$m)) {
                $id=(int)$m[1]; $version=Request::integer($b,'version');
                $clave=Request::text($b,'clave',100);
                $result=match($m[2]) {
                    'confirmar'=>$this->service->confirmar($actor,$id,$version,$b['escaneos']??null,$clave,
                        $this->config['environment']==='test' && $this->config['allow_fault_injection']===true && ($_SERVER['HTTP_X_TEST_FAULT']??'')==='after-first-write'),
                    'devolver'=>$this->service->devolver($actor,$id,$version,Request::text($b,'motivo',500),$clave),
                    'reenviar'=>$this->service->reenviar($actor,$id,$version,$b['escaneos']??null,$clave)
                };
                Request::send($result);
            }
        }
        throw new ApiException(404,'Ruta no encontrada.');
    }
}

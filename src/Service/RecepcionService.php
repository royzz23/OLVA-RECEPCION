<?php
declare(strict_types=1);
namespace App\Service;

use App\Domain\{Actor,Envio,ReglasRecepcion,VersionSolicitud};
use App\Http\ApiException;
use App\Repository\RecepcionRepository;

final class RecepcionService {
    // Dependencia por contrato: un repositorio en memoria puede sustituir PDO en pruebas unitarias.
    public function __construct(private RecepcionRepository $repo) {}
    private function version(array $s,int $esperada,string $estado): void {
        if ((int)$s['version_actual']!==$esperada || $s['estado']!==$estado)
            throw new ApiException(409,'La solicitud cambió de versión o estado. Actualiza la consulta.');
    }
    private function construir(int $id,int $n,string $accion,array $manifiesto,array $escaneos,bool $confirmar=false): VersionSolicitud {
        $v=new VersionSolicitud($id,$n,$accion);
        foreach($manifiesto as $p) $v->agregar($p,in_array($p['id'],$escaneos,true),$confirmar);
        return $v;
    }
    private function abierta(array $saca): void {
        if ($saca['estado']!=='EN_TRANSITO') throw new ApiException(409,'La saca ya fue cerrada.');
    }
    private function clave(string $clave): void {
        if (!preg_match('/^[A-Za-z0-9_-]{12,100}$/D',$clave)) throw new ApiException(422,'Clave de operación inválida.');
    }
    private function hash(int $id,int $version,string $accion,array $datos): string {
        return hash('sha256',json_encode([$id,$version,$accion,$datos],JSON_THROW_ON_ERROR));
    }
    private function reintento(Actor $actor,string $clave,int $id,int $version,string $accion,string $hash): ?array {
        $saved=$this->repo->comprobante($actor->id,$clave);
        if (!$saved) return null;
        if ((int)$saved['solicitud_id']!==$id || (int)$saved['version_entrada']!==$version || $saved['accion']!==$accion || !hash_equals($saved['hash_contenido'],$hash))
            throw new ApiException(409,'La clave de operación ya fue utilizada con otros datos.');
        return json_decode($saved['comprobante'],true,512,JSON_THROW_ON_ERROR);
    }
    public function crear(Actor $actor,string $sacaId,mixed $input,string $clave): array {
        $actor->assertRole('OPERADOR','SUPERVISOR'); $this->clave($clave);
        $escaneos=ReglasRecepcion::escaneos($input);
        $hash=$this->hash(0,0,'PROPUESTA',[$sacaId,$escaneos]);
        return $this->repo->transaction(function() use($actor,$sacaId,$escaneos,$clave,$hash) {
            $saca=$this->repo->saca($sacaId,true); $actor->assertSede((int)$saca['sede_destino_id']);
            $saved=$this->repo->comprobante($actor->id,$clave);
            if ($saved) {
                if ($saved['accion']!=='PROPUESTA'||(int)$saved['version_entrada']!==0||!hash_equals($saved['hash_contenido'],$hash))
                    throw new ApiException(409,'La clave de operación ya fue utilizada con otros datos.');
                return json_decode($saved['comprobante'],true,512,JSON_THROW_ON_ERROR);
            }
            $this->abierta($saca);
            $manifest=$this->repo->manifiesto($sacaId); ReglasRecepcion::validarManifiesto($escaneos,$manifest);
            $id=$this->repo->crearSolicitud($sacaId,$actor->sedeId,$actor->id);
            $this->repo->guardarVersion($this->construir($id,1,'PROPUESTA',$manifest,$escaneos),$actor->id,null,null);
            $result=['solicitud_id'=>$id,'version'=>1,'estado'=>'EN_REVISION'];
            $this->repo->guardarComprobante($actor->id,$clave,$id,0,'PROPUESTA',$hash,$result); return $result;
        });
    }
    public function reenviar(Actor $actor,int $id,int $version,mixed $input,string $clave): array {
        $actor->assertRole('OPERADOR','SUPERVISOR'); $this->clave($clave);
        $escaneos=ReglasRecepcion::escaneos($input); $hash=$this->hash($id,$version,'REENVIO',$escaneos);
        return $this->repo->transaction(function() use($actor,$id,$version,$escaneos,$clave,$hash) {
            $s=$this->repo->solicitud($id,true); $actor->assertSede((int)$s['sede_id']);
            if ((int)$s['autor_id']!==$actor->id) throw new ApiException(403,'Solo el autor puede reenviar.');
            if ($old=$this->reintento($actor,$clave,$id,$version,'REENVIO',$hash)) return $old;
            $this->version($s,$version,'DEVUELTA');
            $saca=$this->repo->saca($s['saca_id'],true); $this->abierta($saca);
            $manifest=$this->repo->manifiesto($s['saca_id']); ReglasRecepcion::validarManifiesto($escaneos,$manifest);
            $next=$version+1;
            $this->repo->guardarVersion($this->construir($id,$next,'REENVIO',$manifest,$escaneos),$actor->id,null,null);
            $this->repo->cambiarSolicitud($id,$next,'EN_REVISION');
            $result=['solicitud_id'=>$id,'version'=>$next,'estado'=>'EN_REVISION'];
            $this->repo->guardarComprobante($actor->id,$clave,$id,$version,'REENVIO',$hash,$result); return $result;
        });
    }
    public function devolver(Actor $actor,int $id,int $version,string $motivo,string $clave): array {
        $this->clave($clave); $motivo=trim($motivo);
        if ($motivo===''||strlen($motivo)>500) throw new ApiException(422,'Indica un motivo de devolución (máximo 500 caracteres).');
        $hash=$this->hash($id,$version,'DEVOLUCION',[$motivo]);
        return $this->repo->transaction(function() use($actor,$id,$version,$motivo,$clave,$hash) {
            $s=$this->repo->solicitud($id,true); $actor->assertSupervisor((int)$s['autor_id'],(int)$s['sede_id']);
            if ($old=$this->reintento($actor,$clave,$id,$version,'DEVOLUCION',$hash)) return $old;
            $this->version($s,$version,'EN_REVISION');
            $saca=$this->repo->saca($s['saca_id'],true); $this->abierta($saca);
            $manifest=$this->repo->manifiesto($s['saca_id']); $escaneos=$this->repo->escaneosVersion($id,$version);
            $next=$version+1;
            $this->repo->guardarVersion($this->construir($id,$next,'DEVOLUCION',$manifest,$escaneos),$actor->id,$motivo,null);
            $this->repo->cambiarSolicitud($id,$next,'DEVUELTA');
            $result=['solicitud_id'=>$id,'version'=>$next,'estado'=>'DEVUELTA','motivo'=>$motivo];
            $this->repo->guardarComprobante($actor->id,$clave,$id,$version,'DEVOLUCION',$hash,$result); return $result;
        });
    }
    public function confirmar(Actor $actor,int $id,int $version,mixed $input,string $clave,bool $falloLocal=false): array {
        $this->clave($clave);
        $escaneos=ReglasRecepcion::escaneos($input);
        $hash=$this->hash($id,$version,'CONFIRMACION',$escaneos);
        return $this->repo->transaction(function() use($actor,$id,$version,$escaneos,$clave,$hash,$falloLocal) {
            // 1. Bloqueo y permisos ANTES de recuperar un comprobante.
            $s=$this->repo->solicitud($id,true);
            $actor->assertSupervisor((int)$s['autor_id'],(int)$s['sede_id']);
            // 2. Reintento idéntico válido incluso si la versión actual ya avanzó.
            if ($old=$this->reintento($actor,$clave,$id,$version,'CONFIRMACION',$hash)) return $old;
            $this->version($s,$version,'EN_REVISION');
            // 3. Relectura de recursos compartidos y del manifiesto.
            $saca=$this->repo->saca($s['saca_id'],true); $actor->assertSede((int)$saca['sede_destino_id']); $this->abierta($saca);
            $referencias=$this->repo->manifiesto($saca['id']);
            $grupos=$this->repo->bloquearEnviosYPaquetes($referencias);
            $manifest=[];
            foreach($grupos as $packets) foreach($packets as $p) if($p['saca_id']===$saca['id']) $manifest[]=$p;
            usort($manifest,fn($a,$b)=>strcmp($a['id'],$b['id']));
            ReglasRecepcion::validarManifiesto($escaneos,$manifest);
            if ($escaneos!==$this->repo->escaneosVersion($id,$version)) throw new ApiException(409,'Los escaneos no coinciden con la propuesta registrada.');
            foreach($manifest as $p) if ($p['estado']!=='EN_TRANSITO') throw new ApiException(409,'El manifiesto contiene paquetes que ya no están en tránsito.');
            $faltantes=array_values(array_diff(array_column($manifest,'id'),$escaneos));
            $cierre=$faltantes?'CERRADA_OBSERVACION':'CERRADA';
            // 4. Recalcular los envíos completos, incluyendo paquetes fuera de esta saca.
            $envios=[];
            foreach($grupos as $envio=>$packets) {
                foreach($packets as &$p) if(in_array($p['id'],$escaneos,true)) $p['estado']='RECIBIDO_AGENCIA';
                unset($p); $envios[$envio]=(new Envio($envio,$packets))->estado();
            }
            $labels=[]; foreach($envios as $envio=>$estado) $labels[]=$envio.' '.$estado;
            $next=$version+1;
            $result=['solicitud_id'=>$id,'version'=>$next,'estado'=>'CONFIRMADA','saca_id'=>$saca['id'],
                'saca_estado'=>$cierre,'recibidos'=>$escaneos,'faltantes'=>$faltantes,'envios'=>$envios,
                'resumen_envios'=>implode('; ',$labels),'recepciones'=>count($escaneos),'incidencias'=>count($faltantes)];
            // 5. Primera escritura: el fallo local se provoca exactamente después de esta sentencia.
            $this->repo->cerrarSaca($saca['id'],$cierre);
            if ($falloLocal) throw new ApiException(500,'Fallo de prueba después de la primera escritura; transacción revertida.');
            $vid=$this->repo->guardarVersion($this->construir($id,$next,'CONFIRMACION',$manifest,$escaneos,true),$actor->id,null,$result);
            foreach($escaneos as $p) $this->repo->recibirPaquete($p,$vid);
            foreach($faltantes as $p) $this->repo->abrirIncidencia($p,$vid);
            foreach($envios as $envio=>$estado) $this->repo->actualizarEnvio($envio,$estado);
            $this->repo->cambiarSolicitud($id,$next,'CONFIRMADA');
            $this->repo->guardarComprobante($actor->id,$clave,$id,$version,'CONFIRMACION',$hash,$result);
            return $result;
        });
    }
    public function detalle(Actor $actor,int $id): array {
        return $this->repo->transaction(function()use($actor,$id){
            $s=$this->repo->solicitud($id,true); $actor->assertSede((int)$s['sede_id']);
            $hist=$this->repo->historial($id);
            return ['solicitud'=>$s,'saca'=>$this->repo->saca($s['saca_id']),'original'=>$hist[0]['detalles']??[],
                'manifiesto'=>$this->repo->manifiesto($s['saca_id']),'historial'=>$hist,
                'escaneos'=>$this->repo->escaneosVersion($id,(int)$s['version_actual'])];
        });
    }
}

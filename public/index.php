<?php
declare(strict_types=1);
use App\Controller\ApiController;
use App\Http\{ApiException,Request};
use App\Repository\PdoRecepcionRepository;
use App\Service\RecepcionService;

$root=dirname(__DIR__);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; base-uri 'self'; frame-ancestors 'none'");
header('Cache-Control: no-store');
if (!isset($_GET['r'])) { require $root.'/vistas/app.php'; exit; }
if (!is_file($root.'/vendor/autoload.php')) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo '{"error":"Ejecuta composer install en la raíz del proyecto."}'; exit;
}
require $root.'/vendor/autoload.php';
try {
    if (!is_file($root.'/config/local.php')) throw new ApiException(503,'Falta la configuración local del servidor.');
    $config=require $root.'/config/local.php';
    date_default_timezone_set($config['timezone']);
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_name('OLVA_RECEPCION');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$config['secure_cookie'],'httponly'=>true,'samesite'=>'Lax']);
    session_start();
    $_SESSION['csrf']??=bin2hex(random_bytes(32));
    $db=$config['database'];
    $pdo=new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4",$db['user'],$db['password'],[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_STRINGIFY_FETCHES=>false
    ]);
    $pdo->exec("SET time_zone='-05:00'");
    $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $repo=new PdoRecepcionRepository($pdo);
    (new ApiController($repo,new RecepcionService($repo),$config))->dispatch($_SERVER['REQUEST_METHOD'],(string)$_GET['r']);
} catch(ApiException $e) {
    Request::send(['error'=>$e->getMessage()],$e->status);
} catch(Throwable $e) {
    error_log('Olva Recepción: '.get_class($e).' | '.$e->getMessage());
    Request::send(['error'=>'No se pudo completar la operación. Consulta el registro del servidor.'],500);
}

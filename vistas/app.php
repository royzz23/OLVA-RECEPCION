<?php
declare(strict_types=1);
// View serving the compiled React application. No business logic.
$file=dirname(__DIR__).'/public/app/index.html';
if (!is_file($file)) {
    http_response_code(503); echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Frontend no disponible</title><h1>Frontend pendiente de compilación</h1><p>Ejecuta npm run build en frontend/ y consulta LEEME.md.</p></html>'; return;
}
header('Content-Type: text/html; charset=utf-8'); echo str_replace('="./assets/', '="./app/assets/', file_get_contents($file));

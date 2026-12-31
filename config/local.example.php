<?php
declare(strict_types=1);

return [
    'environment' => 'local', // cambiar a test únicamente para ejecutar P05
    'database' => [
        'host' => '127.0.0.1', 'port' => 3306,
        'name' => 'olva_recepcion', 'user' => 'root', 'password' => '',
    ],
    'timezone' => 'America/Lima',
    'secure_cookie' => false, // true cuando se sirve con HTTPS
    'allow_fault_injection' => false,
];

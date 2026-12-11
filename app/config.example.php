<?php
declare(strict_types=1);

return [
    'database' => [
        'host' => '127.0.0.1',
        'port' => 3307,
        'database' => 'preverix',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
    // Configurar solo en app/config.php local para conectar n8n (Bearer token aleatorio).
    'n8n_token' => '',
];

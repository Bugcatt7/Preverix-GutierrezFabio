<?php
declare(strict_types=1);

// Copy to app/config.php on the server, then replace every placeholder.
// Store app/ outside the public document root whenever the host allows it.
return [
    'database' => [
        'host' => 'DB_HOST_DEL_PROVEEDOR',
        'port' => 3306,
        'database' => 'DB_NOMBRE',
        'username' => 'DB_USUARIO_APP',
        'password' => 'REEMPLAZAR_CON_SECRETO_DEL_HOSTING',
        'charset' => 'utf8mb4',
    ],
    // Generate a random token of at least 32 characters. Keep blank if the
    // deployment will not use n8n against the public application.
    'n8n_token' => '',
];

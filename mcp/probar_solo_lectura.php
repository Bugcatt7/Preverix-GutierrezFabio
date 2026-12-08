<?php
declare(strict_types=1);

$repo = dirname(__DIR__);
$envPath = $repo . DIRECTORY_SEPARATOR . '.env';
if (!is_file($envPath)) {
    fwrite(STDERR, "No se encontró .env en la raíz del proyecto.\n");
    exit(2);
}

$settings = [];
foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
    [$key, $value] = explode('=', $line, 2);
    $settings[trim($key)] = trim(trim($value), "\"'");
}

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $settings['DB_HOST'] ?? '127.0.0.1',
        (int)($settings['DB_PORT'] ?? 3307),
        $settings['DB_NAME'] ?? 'preverix'
    );
    $pdo = new PDO(
        $dsn,
        $settings['MCP_DB_USER'] ?? '',
        $settings['MCP_DB_PASSWORD'] ?? '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Throwable $error) {
    fwrite(STDERR, "No se pudo autenticar el usuario MCP. Revisa MCP_DB_USER y MCP_DB_PASSWORD en .env; no compartas esos valores.\n");
    exit(2);
}

$pdo->beginTransaction();
try {
    $pdo->exec("INSERT INTO FUENTE (tipo, referencia, es_simulada, fecha_consulta) VALUES ('PRUEBA', 'DEMO-NO-DEBE-INSERTARSE', TRUE, NOW())");
    $pdo->rollBack();
    fwrite(STDERR, "FALLO: el INSERT fue permitido; revisa los permisos SQL del usuario MCP.\n");
    exit(1);
} catch (PDOException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $nativeCode = (int)($error->errorInfo[1] ?? 0);
    if ($nativeCode === 1142) {
        echo "Correcto: INSERT denegado (MariaDB 1142). El usuario MCP tiene acceso de solo lectura.\n";
        exit(0);
    }
    fwrite(STDERR, "La prueba terminó con un error distinto al de permisos (código MariaDB {$nativeCode}); revisa el esquema y la conexión.\n");
    exit(2);
}

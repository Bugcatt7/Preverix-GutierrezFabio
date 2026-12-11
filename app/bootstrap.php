<?php
declare(strict_types=1);

$configPath = __DIR__ . DIRECTORY_SEPARATOR . 'config.php';
$config = is_file($configPath) ? require $configPath : [];
if (!is_array($config) || !isset($config['database']) || !is_array($config['database'])) {
    if (!is_file($configPath)) $config = ['database'=>[]];
    else throw new RuntimeException('La configuración de base de datos no tiene el formato esperado.');
}

$databaseConfig = $config['database'];
$environmentDatabaseKeys = [
    'PREVERIX_DB_HOST'=>'host', 'PREVERIX_DB_PORT'=>'port', 'PREVERIX_DB_NAME'=>'database',
    'PREVERIX_DB_USER'=>'username', 'PREVERIX_DB_PASSWORD'=>'password',
];
foreach ($environmentDatabaseKeys as $environmentKey=>$databaseKey) {
    $environmentValue=getenv($environmentKey);
    if ($environmentValue!==false) $databaseConfig[$databaseKey]=$environmentValue;
}
$databaseConfig['charset']??='utf8mb4';
if (!isset($config['n8n_token']) && getenv('PREVERIX_N8N_TOKEN')!==false) $config['n8n_token']=getenv('PREVERIX_N8N_TOKEN');
foreach (['host','port','database','username','password'] as $requiredKey) {
    if (!array_key_exists($requiredKey,$databaseConfig)) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        exit("Configura app/config.php o las variables PREVERIX_DB_* del entorno.\n");
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");

const EVIDENCE_STATUSES = [
    'CONFIRMADO_POR_CLIENTE',
    'DECLARADO_POR_PROFESIONAL',
    'CORROBORADO_INDEPENDIENTE',
    'REPORTADO_POR_TERCERO',
    'SUGERIDO_POR_PREVERIX',
    'PENDIENTE_O_EN_CONFLICTO',
    'VALIDADO_POR_USUARIO',
];

const VALIDITY_STATUSES = [
    'VIGENTE_CON_EVIDENCIA',
    'VIGENCIA_PENDIENTE',
    'HISTORICO',
];

function database(): PDO
{
    static $connection = null;
    global $databaseConfig;

    if ($connection instanceof PDO) {
        return $connection;
    }

    foreach (['host', 'port', 'database', 'username', 'password', 'charset'] as $key) {
        if (!array_key_exists($key, $databaseConfig) || !is_scalar($databaseConfig[$key])) {
            throw new RuntimeException('La configuración de base de datos está incompleta.');
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $databaseConfig['host'],
        $databaseConfig['port'],
        $databaseConfig['database'],
        $databaseConfig['charset']
    );

    $connection = new PDO($dsn, (string) $databaseConfig['username'], (string) $databaseConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $connection;
}

function escape_html($value): string
{
    $displayValue = is_scalar($value) || $value === null ? (string) ($value ?? '') : '[dato no válido]';
    return htmlspecialchars($displayValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . escape_html(csrf_token()) . '">';
}

function verify_csrf_token(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        throw new InvalidArgumentException('La sesión del formulario venció. Recargue la página e inténtelo de nuevo.');
    }
}

function post_text(string $key, string $label, bool $required = true, ?int $maxLength = null): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        throw new InvalidArgumentException($label . ' no tiene un formato válido.');
    }

    $value = trim($value);
    if ($required && $value === '') {
        throw new InvalidArgumentException('El campo ' . $label . ' es obligatorio.');
    }

    if ($maxLength !== null && text_length($value) > $maxLength) {
        throw new InvalidArgumentException($label . ' supera el máximo de ' . $maxLength . ' caracteres.');
    }

    return $value;
}

function post_integer(string $key, string $label): int
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) && !is_int($value)) {
        throw new InvalidArgumentException($label . ' debe ser un identificador válido.');
    }

    $validated = filter_var($value, FILTER_VALIDATE_INT);
    if ($validated === false || $validated < 1) {
        throw new InvalidArgumentException($label . ' debe ser un identificador válido.');
    }

    return (int) $validated;
}

function post_enum(string $key, string $label, array $allowed): string
{
    $value = post_text($key, $label);
    if (!in_array($value, $allowed, true)) {
        throw new InvalidArgumentException('El valor seleccionado para ' . $label . ' no está permitido.');
    }

    return $value;
}

function text_length(string $value): int
{
    $length = preg_match_all('/./us', $value);
    if ($length === false) {
        throw new InvalidArgumentException('El texto contiene caracteres no válidos.');
    }

    return $length;
}

function optional_date(string $value, string $label): ?string
{
    if ($value === '') {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException($label . ' debe tener una fecha válida.');
    }

    return $date->format('Y-m-d');
}

function required_datetime_local(string $value, string $label): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
    if (!$date || $date->format('Y-m-d\TH:i') !== $value) {
        throw new InvalidArgumentException($label . ' debe tener una fecha y hora válidas.');
    }

    return $date->format('Y-m-d H:i:s');
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function render_flash(): void
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $class = ($flash['type'] ?? '') === 'success' ? 'notice success' : 'notice error';
    echo '<div class="' . escape_html($class) . '" role="status">' . escape_html($flash['message'] ?? '') . '</div>';
}

function render_errors(array $errors): void
{
    if ($errors === []) {
        return;
    }

    echo '<div class="notice error" role="alert"><strong>No se pudo completar la operación:</strong><ul>';
    foreach ($errors as $error) {
        echo '<li>' . escape_html($error) . '</li>';
    }
    echo '</ul></div>';
}

function render_header(string $title): void
{
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . escape_html($title) . ' | PREVERIX</title>';
    echo '<link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<header class="site-header"><a class="brand" href="index.php">PREVERIX</a>';
    echo '<nav aria-label="Navegación principal">';
    $navItems = [
        'expedientes.php' => 'Expedientes',
        'directorio.php' => 'Directorio',
        'detalles.php' => 'Detalles',
        'afirmaciones.php' => 'Fuentes y afirmaciones',
        'extraer.php' => 'Extraer afirmaciones',
        'auditoria.php' => 'Auditoría Día 5',
        'estratega.php' => 'Estratega R01',
    ];
    $currentPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    foreach ($navItems as $page => $label) {
        $current = $currentPage === $page ? ' aria-current="page"' : '';
        echo '<a href="' . escape_html($page) . '"' . $current . '>' . escape_html($label) . '</a>';
    }
    echo '</nav></header><main class="container"><h1>' . escape_html($title) . '</h1>';
    render_flash();
}

function render_footer(): void
{
    echo '</main><footer class="site-footer">PREVERIX PMV · Evidencia demostrativa claramente identificada</footer>';
    echo '</body></html>';
}

function redirect_to(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

function post_only(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Método no permitido.');
    }
}

function evidence_label(string $value): string
{
    $labels = [
        'CONFIRMADO_POR_CLIENTE' => 'Confirmado por cliente',
        'DECLARADO_POR_PROFESIONAL' => 'Declarado por profesional',
        'CORROBORADO_INDEPENDIENTE' => 'Corroborado independientemente',
        'REPORTADO_POR_TERCERO' => 'Reportado por tercero',
        'SUGERIDO_POR_PREVERIX' => 'Sugerido por PREVERIX',
        'PENDIENTE_O_EN_CONFLICTO' => 'Pendiente o en conflicto',
        'VALIDADO_POR_USUARIO' => 'Validado por usuario',
    ];

    return $labels[$value] ?? $value;
}

function validity_label(string $value): string
{
    $labels = [
        'VIGENTE_CON_EVIDENCIA' => 'Vigente con evidencia',
        'VIGENCIA_PENDIENTE' => 'Vigencia pendiente',
        'HISTORICO' => 'Histórico',
    ];

    return $labels[$value] ?? $value;
}

function subject_exists(PDO $pdo, string $type, int $subjectId): bool
{
    $tables = [
        'ORGANIZACION' => ['ORGANIZACION', 'organizacion_id'],
        'CARGO' => ['CARGO', 'cargo_id'],
        'PERSONA' => ['PERSONA', 'persona_id'],
    ];
    if (!isset($tables[$type])) {
        return false;
    }

    [$table, $primaryKey] = $tables[$type];
    $statement = $pdo->prepare("SELECT 1 FROM {$table} WHERE {$primaryKey} = :subject_id");
    $statement->execute(['subject_id' => $subjectId]);

    return $statement->fetchColumn() !== false;
}

function source_exists(PDO $pdo, int $sourceId): bool
{
    $statement = $pdo->prepare('SELECT 1 FROM FUENTE WHERE fuente_id = :source_id');
    $statement->execute(['source_id' => $sourceId]);

    return $statement->fetchColumn() !== false;
}

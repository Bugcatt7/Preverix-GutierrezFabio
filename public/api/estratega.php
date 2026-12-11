<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'day5.php';
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'estratega.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function d5_agent_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function d5_agent_verify_request_token(): void
{
    $submitted = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        d5_agent_json_response(['error' => 'La sesión venció. Recarga la página e inténtalo otra vez.'], 403);
    }
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method === 'GET' && ($_GET['action'] ?? '') === 'history') {
    $history = $_SESSION['d5_agent_history'] ?? [];
    d5_agent_json_response(['history' => is_array($history) ? array_values($history) : []]);
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    d5_agent_json_response(['error' => 'Método no permitido.'], 405);
}

d5_agent_verify_request_token();
$rawBody = file_get_contents('php://input');
if (!is_string($rawBody) || strlen($rawBody) > 12000) {
    d5_agent_json_response(['error' => 'La solicitud supera el tamaño permitido.'], 413);
}
$request = json_decode($rawBody, true);
if (!is_array($request) || !is_string($request['action'] ?? null)) {
    d5_agent_json_response(['error' => 'La solicitud no tiene un formato válido.'], 400);
}

if ($request['action'] === 'reset') {
    unset($_SESSION['d5_agent_history']);
    unset($_SESSION['d5_agent_pending_plan']);
    d5_agent_json_response(['history' => []]);
}
if ($request['action'] === 'stage_plan') {
    if (!is_array($request['plan'] ?? null)) {
        d5_agent_json_response(['error' => 'La propuesta no tiene un formato válido.'], 400);
    }
    try {
        $context = d5_agent_context(database());
        [$validPlan, $validationMessage] = d5_validate_plan($request['plan'], $context['auditoria']);
        if (!$validPlan) {
            d5_agent_json_response(['error' => 'La propuesta no pasó la validación: ' . $validationMessage], 422);
        }
        $_SESSION['d5_agent_pending_plan'] = $request['plan'];
        d5_agent_json_response(['ok' => true]);
    } catch (Throwable $exception) {
        error_log('PREVERIX estratega stage plan: ' . $exception::class . ': ' . $exception->getMessage());
        d5_agent_json_response(['error' => 'No se pudo preparar el plan. Abre Auditoría Día 5 y vuelve a intentarlo.'], 503);
    }
}
if ($request['action'] !== 'chat' || !is_string($request['message'] ?? null)) {
    d5_agent_json_response(['error' => 'Acción del chat no válida.'], 400);
}

$message = trim($request['message']);
if ($message === '' || text_length($message) > 1000) {
    d5_agent_json_response(['error' => 'Escribe un mensaje de hasta 1000 caracteres.'], 400);
}
$history = $_SESSION['d5_agent_history'] ?? [];
$history = is_array($history) ? array_values($history) : [];
$userTurns = count(array_filter($history, static fn($turn) => is_array($turn) && ($turn['role'] ?? '') === 'user'));
if ($userTurns >= 30) {
    d5_agent_json_response(['error' => 'Esta conversación llegó a 30 mensajes. Inicia una conversación nueva para continuar.'], 429);
}

try {
    d5_agent_check_rate_limit();
    $context = d5_agent_context(database());
    $recentHistory = array_slice($history, -12);
    $result = d5_agent_gemini($recentHistory, $context);
    $history[] = ['role' => 'user', 'text' => $message, 'propuesta_plan' => null];
    $history[] = ['role' => 'model', 'text' => $result['respuesta'], 'propuesta_plan' => $result['propuesta_plan']];
    $_SESSION['d5_agent_history'] = array_slice($history, -60);
    d5_agent_json_response([
        'respuesta' => $result['respuesta'],
        'propuesta_plan' => $result['propuesta_plan'],
    ]);
} catch (LengthException $exception) {
    d5_agent_json_response(['error' => $exception->getMessage()], 429);
} catch (Throwable $exception) {
    error_log('PREVERIX estratega web: ' . $exception::class . ': ' . $exception->getMessage());
    $safeMessage = str_contains($exception->getMessage(), 'no está configurado')
        ? $exception->getMessage()
        : 'No se pudo obtener una respuesta del estratega. Comprueba la conexión y vuelve a intentarlo.';
    d5_agent_json_response(['error' => $safeMessage], 503);
}

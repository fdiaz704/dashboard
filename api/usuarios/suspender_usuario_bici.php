<?php
require_once __DIR__ . '/../../auth/middleware.php';
$usuario = requerirAutenticacion();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/session.php';

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$csrf = $input['csrf_token'] ?? '';
if (!verificarTokenCSRF($csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token de seguridad inválido']);
    exit;
}

if (!tienePermiso('suspender')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/logger.php';

$correo = trim($input['correo'] ?? '');
$inactivohasta = trim($input['inactivohasta'] ?? '');

if (empty($correo) || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Correo inválido']);
    exit;
}

if (empty($inactivohasta)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Debes indicar la fecha de vencimiento']);
    exit;
}

try {
    $hastaDt = new DateTime($inactivohasta);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Fecha inválida']);
    exit;
}

$ahora = new DateTime();
if ($hastaDt <= $ahora) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'La fecha debe ser posterior a la actual']);
    exit;
}

try {
    $conn = getDbConnection();

    $stmt = $conn->prepare("SELECT id, correo FROM usuarios_bici WHERE correo = ? LIMIT 1");
    $stmt->execute([$correo]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE usuarios_bici SET activo = 0, inactivohasta = ? WHERE correo = ?");
    $stmt->execute([$hastaDt->format('Y-m-d H:i:s'), $correo]);

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    logSecurityEvent($conn, 'usuario_bici_suspendido', 'INFO', $usuario['id'] ?? ($_SESSION['usuario_id'] ?? null), $correo, $ip, $ua, 'Suspendido hasta: ' . $hastaDt->format('Y-m-d H:i:s'));

    echo json_encode(['success' => true, 'message' => 'Usuario suspendido hasta ' . $hastaDt->format('d/m/Y H:i')]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno']);
}

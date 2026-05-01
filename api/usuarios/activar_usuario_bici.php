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

if (empty($correo) || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Correo inválido']);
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

    $inactivoCero = '0000-00-00 00:00:00';
    try {
        $stmt = $conn->prepare("UPDATE usuarios_bici SET activo = 1, status = 1, inactivohasta = ? WHERE correo = ?");
        $stmt->execute([$inactivoCero, $correo]);
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Unknown column') !== false) {
            $stmt = $conn->prepare("UPDATE usuarios_bici SET activo = 1, inactivohasta = ? WHERE correo = ?");
            $stmt->execute([$inactivoCero, $correo]);
        } else {
            throw $e;
        }
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    logSecurityEvent($conn, 'usuario_bici_activado', 'INFO', $usuario['id'] ?? ($_SESSION['usuario_id'] ?? null), $correo, $ip, $ua, 'Activado manualmente');

    echo json_encode(['success' => true, 'message' => 'Usuario activado correctamente']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno']);
}

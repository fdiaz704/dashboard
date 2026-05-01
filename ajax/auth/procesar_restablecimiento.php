<?php
// ajax/auth/procesar_restablecimiento.php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'mensaje' => 'Method Not Allowed']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/email_sender.php';
require_once __DIR__ . '/../../includes/logger.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$conn = getDbConnection();
$ip = $_SERVER['REMOTE_ADDR'];
$ua = $_SERVER['HTTP_USER_AGENT'];

$token = $_POST['token'] ?? '';
$password_nueva = $_POST['password_nueva'] ?? '';
$password_confirmar = $_POST['password_confirmar'] ?? '';
$csrf = $_POST['csrf_token'] ?? '';

if (!verificarTokenCSRF($csrf)) {
    echo json_encode(['success' => false, 'mensaje' => 'Token de seguridad inválido']);
    exit();
}

if (empty($token)) {
    echo json_encode(['success' => false, 'mensaje' => 'Token de recuperación ausente']);
    exit();
}

if ($password_nueva !== $password_confirmar) {
    echo json_encode(['success' => false, 'mensaje' => 'Las contraseñas no coinciden']);
    exit();
}

if (strlen($password_nueva) < PASSWORD_MIN_LENGTH) {
    echo json_encode(['success' => false, 'mensaje' => 'La contraseña debe tener al menos ' . PASSWORD_MIN_LENGTH . ' caracteres']);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT idUsuario AS id, usuario AS email, nombre_completo FROM usuarios WHERE reset_token = ? AND reset_expira > NOW()");
    $stmt->execute([$token]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        logSecurityEvent($conn, 'restablecimiento_fallido', 'WARNING', null, null, $ip, $ua, 'Token inválido o expirado: ' . $token);
        echo json_encode(['success' => false, 'mensaje' => 'El token es inválido o ha expirado']);
        exit();
    }

    $hash = $password_nueva;
    
    $stmt = $conn->prepare("UPDATE usuarios SET contrasena = ?, reset_token = NULL, reset_expira = NULL, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE idUsuario = ?");
    $stmt->execute([$hash, $usuario['id']]);

    // Invalidar sesiones
    $stmt = $conn->prepare("DELETE FROM sesiones_activas WHERE usuario_admin_id = ?");
    $stmt->execute([$usuario['id']]);

    logSecurityEvent($conn, 'password_cambiado', 'INFO', $usuario['id'], $usuario['email'], $ip, $ua, 'Vía recuperación de contraseña');

    echo json_encode(['success' => true, 'mensaje' => 'Contraseña restablecida. Redirigiendo a login...']);

} catch (PDOException $e) {
    logSecurityEvent($conn, 'error_bd', 'ERROR', null, null, $ip, $ua, $e->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error interno procesando la contraseña nueva.']);
}

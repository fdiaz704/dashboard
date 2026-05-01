<?php
// ajax/auth/solicitar_recuperacion.php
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

if (!verificarRateLimit($conn, $ip, 'recuperacion', RATE_RECUPERACION_MAX, 3600)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'mensaje' => 'Has solicitado demasiadas recuperaciones. Espera una hora.']);
    exit();
}

$email = sanitizarInput($_POST['email'] ?? '', 'email');
$csrf = $_POST['csrf_token'] ?? '';

if (!verificarTokenCSRF($csrf)) {
    echo json_encode(['success' => false, 'mensaje' => 'Token de seguridad inválido']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => true, 'mensaje' => 'Si el email existe, recibirás un enlace de recuperación']);
    exit(); 
}

try {
    $stmt = $conn->prepare("SELECT idUsuario AS id, nombre_completo, activo FROM usuarios WHERE usuario = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario || $usuario['activo'] == 0) {
        logSecurityEvent($conn, 'recuperacion_solicitada', 'INFO', null, $email, $ip, $ua, 'Usuario no existe o inactivo');
        echo json_encode(['success' => true, 'mensaje' => 'Si el email existe, recibirás un enlace de recuperación']);
        exit();
    }

    $token = bin2hex(random_bytes(32));
    
    $stmt = $conn->prepare("UPDATE usuarios SET reset_token = ?, reset_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE idUsuario = ?");
    $stmt->execute([$token, $usuario['id']]);

    $emailSender = new EmailSender();
    if (!$emailSender->enviarRecuperacionPassword($email, $usuario['nombre_completo'], $token)) {
        echo json_encode(['success' => false, 'mensaje' => 'No se pudo procesar la solicitud de recuperación actual.']);
        exit();
    }

    logSecurityEvent($conn, 'recuperacion_solicitada', 'INFO', $usuario['id'], $email, $ip, $ua, 'Token generado y email enviado');

    echo json_encode(['success' => true, 'mensaje' => 'Si el email existe, recibirás un enlace de recuperación']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'mensaje' => 'Error interno procesando.']);
}

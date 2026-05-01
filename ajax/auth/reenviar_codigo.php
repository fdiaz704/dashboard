<?php
// ajax/auth/reenviar_codigo.php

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

if (!isset($_SESSION['mfa_pendiente'])) {
    echo json_encode(['success' => false, 'mensaje' => 'Sesión inválida']);
    exit();
}

$conn = getDbConnection();
$usuario_id = $_SESSION['mfa_usuario_id'] ?? 0;
$email = $_SESSION['mfa_email'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'];
$ua = $_SERVER['HTTP_USER_AGENT'];
$csrf = $_POST['csrf_token'] ?? '';

if (!verificarTokenCSRF($csrf)) {
    echo json_encode(['success' => false, 'mensaje' => 'Token de seguridad inválido']);
    exit();
}

$tiempo_ultimo = $_SESSION['mfa_codigo_enviado_at'] ?? 0;
$tiempo_transcurrido = time() - $tiempo_ultimo;

if ($tiempo_transcurrido < RATE_REENVIO_MIN_INTERVALO) {
    echo json_encode(['success' => false, 'mensaje' => 'Espera antes de reenviar']);
    exit();
}

if (!verificarRateLimit($conn, $usuario_id, 'reenvio_codigo', 5, 3600)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'mensaje' => 'Demasiados reenvíos.']);
    exit();
}

try {
    $stmt = $conn->prepare("UPDATE codigos_mfa SET expira_en = NOW() WHERE usuario_admin_id = ? AND usado = 0");
    $stmt->execute([$usuario_id]);

    $codigo = sprintf('%06d', mt_rand(0, 999999));
    
    $stmt = $conn->prepare("INSERT INTO codigos_mfa (usuario_admin_id, codigo, ip_address, user_agent, expira_en) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))");
    $stmt->execute([$usuario_id, $codigo, $ip, $ua, MFA_CODIGO_EXPIRACION]);

    $stmt = $conn->prepare("SELECT nombre_completo FROM usuarios WHERE idUsuario = ?");
    $stmt->execute([$usuario_id]);
    $nombre = $stmt->fetchColumn() ?: 'Usuario';

    $emailSender = new EmailSender();
    if (!$emailSender->enviarCodigoMFA($email, $nombre, $codigo)) {
        logSecurityEvent($conn, 'error_email', 'ERROR', $usuario_id, $email, $ip, $ua, json_encode($emailSender->getErrores()));
        echo json_encode(['success' => false, 'mensaje' => 'No se pudo enviar el correo']);
        exit();
    }

    $_SESSION['mfa_codigo_enviado_at'] = time();
    $_SESSION['mfa_intentos'] = 0; 

    logSecurityEvent($conn, 'mfa_enviado', 'INFO', $usuario_id, $email, $ip, $ua, 'Reenvío solicitado');

    echo json_encode([
        'success' => true,
        'mensaje' => 'Nuevo código enviado a tu email',
        'tiempo_expiracion' => MFA_CODIGO_EXPIRACION,
        'proximo_reenvio_en' => RATE_REENVIO_MIN_INTERVALO
    ]);

} catch (PDOException $e) {
    logSecurityEvent($conn, 'error_bd', 'ERROR', $usuario_id, $email, $ip, $ua, $e->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error interno']);
}

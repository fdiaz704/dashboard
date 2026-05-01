<?php
// ajax/auth/cambiar_password.php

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
require_once __DIR__ . '/../../includes/logger.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'mensaje' => 'No autenticado']);
    exit();
}

$conn = getDbConnection();
$usuario_id = $_SESSION['usuario_id'];
$ip = $_SERVER['REMOTE_ADDR'];
$ua = $_SERVER['HTTP_USER_AGENT'];

$password_actual = $_POST['password_actual'] ?? '';
$password_nueva = $_POST['password_nueva'] ?? '';
$password_confirmar = $_POST['password_confirmar'] ?? '';
$csrf = $_POST['csrf_token'] ?? '';

if (!verificarTokenCSRF($csrf)) {
    echo json_encode(['success' => false, 'mensaje' => 'Token de seguridad inválido']);
    exit();
}

if (empty($password_actual) || empty($password_nueva) || empty($password_confirmar)) {
    echo json_encode(['success' => false, 'mensaje' => 'Todos los campos son requeridos']);
    exit();
}

if ($password_nueva !== $password_confirmar) {
    echo json_encode(['success' => false, 'mensaje' => 'Las nuevas contraseñas no coinciden']);
    exit();
}

if (strlen($password_nueva) < PASSWORD_MIN_LENGTH) {
    echo json_encode(['success' => false, 'mensaje' => 'La contraseña debe tener al menos ' . PASSWORD_MIN_LENGTH . ' caracteres']);
    exit();
}

if ($password_actual === $password_nueva) {
    echo json_encode(['success' => false, 'mensaje' => 'La nueva contraseña no puede ser igual a la actual']);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT contrasena AS password_hash, usuario AS email FROM usuarios WHERE idUsuario = ?");
    $stmt->execute([$usuario_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        echo json_encode(['success' => false, 'mensaje' => 'Usuario no encontrado']);
        exit();
    }

    if (!password_verify($password_actual, $usuario['password_hash']) && $password_actual !== $usuario['password_hash']) {
        echo json_encode(['success' => false, 'mensaje' => 'La contraseña actual es incorrecta']);
        exit();
    }

    $hash = password_hash($password_nueva, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("UPDATE usuarios SET contrasena = ? WHERE idUsuario = ?");
    $stmt->execute([$hash, $usuario_id]);

    $stmt = $conn->prepare("DELETE FROM sesiones_activas WHERE usuario_admin_id = ? AND session_id != ?");
    $stmt->execute([$usuario_id, session_id()]);

    logSecurityEvent($conn, 'password_cambiado', 'INFO', $usuario_id, $usuario['email'], $ip, $ua);

    echo json_encode(['success' => true, 'mensaje' => 'Contraseña actualizada exitosamente']);

} catch (PDOException $e) {
    logSecurityEvent($conn, 'error_bd', 'ERROR', $usuario_id, $usuario['email'] ?? '', $ip, $ua, $e->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error interno']);
}

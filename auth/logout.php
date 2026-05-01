<?php
// auth/logout.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$usuario_id = $_SESSION['usuario_id'] ?? null;
$sess_id = session_id();
$ip = $_SERVER['REMOTE_ADDR'];
$ua = $_SERVER['HTTP_USER_AGENT'];

if ($usuario_id) {
    $conn = getDbConnection();
    try {
        $stmt = $conn->prepare("DELETE FROM sesiones_activas WHERE session_id = ?");
        $stmt->execute([$sess_id]);
        
        $stmt = $conn->prepare("INSERT INTO log_accesos (usuario_admin_id, accion, ip_address, user_agent) VALUES (?, 'logout', ?, ?)");
        $stmt->execute([$usuario_id, $ip, $ua]);
    } catch (PDOException $e) {
        // Ignorar
    }
}

$_SESSION = [];

$params = session_get_cookie_params();
setcookie(
    session_name(),
    '',
    time() - 3600,
    $params['path'],
    $params['domain'],
    $params['secure'],
    $params['httponly']
);

session_destroy();

$msg = isset($_GET['msg']) ? $_GET['msg'] : 'logout';
header('Location: ' . BASE_URL . LOGIN_URL . '?msg=' . urlencode($msg));
exit();

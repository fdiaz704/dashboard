<?php
// ajax/auth/verificar_codigo_mfa.php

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

if (!isset($_SESSION['mfa_pendiente'])) {
    echo json_encode(['success' => false, 'mensaje' => 'Sesión inválida o expirada', 'redirect' => BASE_URL . LOGIN_URL]);
    exit();
}

$conn = getDbConnection();
$usuario_id = $_SESSION['mfa_usuario_id'] ?? 0;
$email = $_SESSION['mfa_email'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'];
$ua = $_SERVER['HTTP_USER_AGENT'];

// Rate limit desactivado por solicitud del cliente

$codigo = trim($_POST['codigo'] ?? '');
$csrf = $_POST['csrf_token'] ?? '';

if (!verificarTokenCSRF($csrf)) {
    echo json_encode(['success' => false, 'mensaje' => 'Token de seguridad inválido']);
    exit();
}

if (!preg_match('/^[0-9]{6}$/', $codigo)) {
    echo json_encode(['success' => false, 'mensaje' => 'Formato de código inválido']);
    exit();
}

// Bloqueo temporal por intentos MFA erróneos desactivados
// if (isset($_SESSION['mfa_intentos']) && $_SESSION['mfa_intentos'] >= 3) { ... }

try {
    $stmt = $conn->prepare("SELECT id FROM codigos_mfa WHERE usuario_admin_id = ? AND codigo = ? AND usado = 0 AND expira_en > NOW() ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$usuario_id, $codigo]);
    $codigoValido = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$codigoValido) {
        $_SESSION['mfa_intentos'] = ($_SESSION['mfa_intentos'] ?? 0) + 1;
        
        $stmt = $conn->prepare("SELECT id FROM codigos_mfa WHERE usuario_admin_id = ? AND codigo = ? AND usado = 0");
        $stmt->execute([$usuario_id, $codigo]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'mensaje' => 'El código expiró. Solicita uno nuevo', 'codigo_expirado' => true]);
        } else {
            echo json_encode(['success' => false, 'mensaje' => 'Código incorrecto']);
        }
        
        logSecurityEvent($conn, 'mfa_fallido', 'WARNING', $usuario_id, $email, $ip, $ua, 'Código incorrecto o expirado');
        exit();
    }

    $stmt = $conn->prepare("UPDATE codigos_mfa SET usado = 1, usado_en = NOW() WHERE id = ?");
    $stmt->execute([$codigoValido['id']]);

    $stmt = $conn->prepare("SELECT idUsuario AS id, usuario AS email, nombre_completo, rol, permiso_crear_app, permiso_editar_app, permiso_borrar_app, permiso_ver_dashboard, permiso_ver_mapa, permiso_suspender, permiso_ver_consultas, permiso_ver_analitica FROM usuarios WHERE idUsuario = ?");
    $stmt->execute([$usuario_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    regenerarIdSesion();

    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_nombre'] = $usuario['nombre_completo'];
    $_SESSION['usuario_rol'] = $usuario['rol'];
    $_SESSION['permisos'] = [
        'crear_app' => $usuario['permiso_crear_app'] == 1,
        'editar_app' => $usuario['permiso_editar_app'] == 1,
        'borrar_app' => $usuario['permiso_borrar_app'] == 1,
        'ver_dashboard' => $usuario['permiso_ver_dashboard'] == 1,
        'ver_mapa' => $usuario['permiso_ver_mapa'] == 1,
        'suspender' => ($usuario['permiso_suspender'] ?? 0) == 1,
        'ver_consultas' => ($usuario['permiso_ver_consultas'] ?? 0) == 1,
        'ver_analitica' => ($usuario['permiso_ver_analitica'] ?? 0) == 1
    ];
    $_SESSION['login_time'] = time();
    $_SESSION['ultima_actividad'] = time();
    $_SESSION['ip_inicial'] = $ip;
    $_SESSION['user_agent_inicial'] = $ua;

    unset($_SESSION['mfa_pendiente'], $_SESSION['mfa_email'], $_SESSION['mfa_usuario_id'], $_SESSION['mfa_intentos'], $_SESSION['mfa_codigo_enviado_at']);

    $stmt = $conn->prepare("INSERT INTO sesiones_activas (usuario_admin_id, session_id, ip_address, user_agent, ultima_actividad) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$usuario['id'], session_id(), $ip, $ua]);

    $stmt = $conn->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE idUsuario = ?");
    $stmt->execute([$usuario['id']]);

    logSecurityEvent($conn, 'mfa_exitoso', 'INFO', $usuario['id'], $usuario['email'], $ip, $ua, 'Validación MFA superada');
    logSecurityEvent($conn, 'login_exitoso', 'INFO', $usuario['id'], $usuario['email'], $ip, $ua, 'Inicio de sesión completo');

    $redirect = BASE_URL . DASHBOARD_URL;
    if (isset($_SESSION['redirect_after_login'])) {
        $redirect = $_SESSION['redirect_after_login'];
        unset($_SESSION['redirect_after_login']);
    }

    echo json_encode([
        'success' => true,
        'mensaje' => 'Autenticación exitosa. Redirigiendo...',
        'redirect' => $redirect,
        'usuario' => [
            'nombre' => $usuario['nombre_completo'],
            'rol' => $usuario['rol']
        ]
    ]);

} catch (PDOException $e) {
    logSecurityEvent($conn, 'error_bd', 'ERROR', $usuario_id, $email, $ip, $ua, $e->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error interno']);
}

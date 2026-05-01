<?php
// ajax/auth/procesar_login.php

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

$conn = getDbConnection();
$ip = $_SERVER['REMOTE_ADDR'];
$ua = $_SERVER['HTTP_USER_AGENT'];

// Rate limit de IP desactivado por petición del cliente

$email = sanitizarInput($_POST['email'] ?? '', 'email');
$password = $_POST['password'] ?? '';
$csrf = $_POST['csrf_token'] ?? '';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!verificarTokenCSRF($csrf)) {
    echo json_encode(['success' => false, 'mensaje' => 'Token de seguridad inválido']);
    exit();
}

if (empty($email) || empty($password) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'mensaje' => 'Datos inválidos']);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT idUsuario AS id, contrasena AS password_hash, activo, mfa_habilitado, bloqueado_hasta, rol, nombre_completo, intentos_fallidos, permiso_crear_app, permiso_editar_app, permiso_borrar_app, permiso_ver_dashboard, permiso_ver_mapa, permiso_suspender, permiso_ver_consultas, permiso_ver_analitica FROM usuarios WHERE usuario = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        logSecurityEvent($conn, 'login_fallido', 'WARNING', null, $email, $ip, $ua, 'Usuario no existe');
        echo json_encode(['success' => false, 'mensaje' => 'Email o contraseña incorrectos']);
        exit();
    }

    if ($usuario['activo'] == 0) {
        echo json_encode(['success' => false, 'mensaje' => 'Cuenta desactivada']);
        exit();
    }

    // Bloqueo temporal desactivado por petición del cliente

    // Modificado para soportar tanto hashes como contraseñas planas (migración)
    if (!password_verify($password, $usuario['password_hash']) && $password !== $usuario['password_hash']) {
        logSecurityEvent($conn, 'login_fallido', 'INFO', $usuario['id'], $email, $ip, $ua, 'Contraseña incorrecta');
        echo json_encode(['success' => false, 'mensaje' => 'Email o contraseña incorrectos']);
        exit();
    }

    // Login Exitoso. Reset de bloqueos desactivado/innecesario

    if ($usuario['mfa_habilitado'] == 1 && MFA_OBLIGATORIO) {
        $codigo = sprintf('%06d', mt_rand(0, 999999));
        
        $stmt = $conn->prepare("UPDATE codigos_mfa SET expira_en = NOW() WHERE usuario_admin_id = ? AND usado = 0");
        $stmt->execute([$usuario['id']]);

        $stmt = $conn->prepare("INSERT INTO codigos_mfa (usuario_admin_id, codigo, ip_address, user_agent, expira_en) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))");
        $stmt->execute([$usuario['id'], $codigo, $ip, $ua, MFA_CODIGO_EXPIRACION]);

        $emailSender = new EmailSender();
        if (!$emailSender->enviarCodigoMFA($email, $usuario['nombre_completo'], $codigo)) {
            logSecurityEvent($conn, 'error_email', 'ERROR', $usuario['id'], $email, $ip, $ua, json_encode($emailSender->getErrores()));
            echo json_encode(['success' => false, 'mensaje' => 'No se pudo enviar el código. Contacta al administrador']);
            exit();
        }

        logSecurityEvent($conn, 'mfa_enviado', 'INFO', $usuario['id'], $email, $ip, $ua, 'Código enviado');

        $_SESSION['mfa_pendiente'] = true;
        $_SESSION['mfa_email'] = $email;
        $_SESSION['mfa_usuario_id'] = $usuario['id'];
        $_SESSION['mfa_intentos'] = 0;
        $_SESSION['mfa_codigo_enviado_at'] = time();

        echo json_encode([
            'success' => true,
            'mfa_requerido' => true,
            'mensaje' => 'Código de verificación enviado a tu email',
            'tiempo_expiracion' => MFA_CODIGO_EXPIRACION
        ]);
        exit();
    } else {
        regenerarIdSesion();
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_email'] = $email;
        $_SESSION['usuario_nombre'] = $usuario['nombre_completo'];
        $_SESSION['usuario_rol'] = $usuario['rol'];
        $_SESSION['permisos'] = [
            'crear_app' => $usuario['permiso_crear_app'] == 1,
            'editar_app' => $usuario['permiso_editar_app'] == 1,
            'borrar_app' => $usuario['permiso_borrar_app'] == 1,
            'ver_dashboard' => $usuario['permiso_ver_dashboard'] == 1,
            'ver_mapa' => $usuario['permiso_ver_mapa'] == 1,
            'suspender' => $usuario['permiso_suspender'] == 1,
            'ver_consultas' => $usuario['permiso_ver_consultas'] == 1,
            'ver_analitica' => $usuario['permiso_ver_analitica'] == 1
        ];
        $_SESSION['login_time'] = time();
        $_SESSION['ultima_actividad'] = time();
        
        $stmt = $conn->prepare("INSERT INTO sesiones_activas (usuario_admin_id, session_id, ip_address, user_agent, ultima_actividad) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$usuario['id'], session_id(), $ip, $ua]);
        
        $stmt = $conn->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE idUsuario = ?");
        $stmt->execute([$usuario['id']]);

        logSecurityEvent($conn, 'login_exitoso', 'INFO', $usuario['id'], $email, $ip, $ua, 'MFA omitido');

        echo json_encode([
            'success' => true,
            'mfa_requerido' => false,
            'redirect' => BASE_URL . DASHBOARD_URL
        ]);
        exit();
    }
} catch (PDOException $e) {
    logSecurityEvent($conn, 'error_bd', 'ERROR', null, $email, $ip, $ua, $e->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error interno de rediseño de BD, intentando más tarde.']);
}

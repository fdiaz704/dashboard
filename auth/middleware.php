<?php
// auth/middleware.php

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/config.php';

function requerirAutenticacion() {
    iniciarSesionSegura();
    
    $usuario = verificarSesionActiva();
    
    // Si no está autenticado
    if (!$usuario) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            // Se limpia e invalida la sesión para evitar su reutilización
            session_destroy();
        }
        header("Location: " . BASE_URL . LOGIN_URL);
        exit();
    }
    
    actualizarUltimaActividad();
    return $usuario;
}

function verificarRol($rolesPermitidos) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['usuario_rol'])) {
        header("HTTP/1.1 403 Forbidden");
        die("Acceso Denegado (No role defined)");
    }
    
    if (!in_array($_SESSION['usuario_rol'], $rolesPermitidos)) {
        header("HTTP/1.1 403 Forbidden");
        die("Acceso Denegado: Permisos Insuficientes");
    }
    
    return true;
}

function obtenerUsuarioSesion() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (isset($_SESSION['usuario_id'])) {
        return [
            'id' => $_SESSION['usuario_id'],
            'email' => $_SESSION['usuario_email'] ?? '',
            'nombre_completo' => $_SESSION['usuario_nombre'] ?? '',
            'rol' => $_SESSION['usuario_rol'] ?? '',
            'permisos' => $_SESSION['permisos'] ?? [],
            'login_time' => $_SESSION['login_time'] ?? 0
        ];
    }
    return null;
}

function tienePermiso($permiso) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Si es admin tiene acceso total
    if (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'admin') {
        return true;
    }
    
    // Si es operador, comprobar array de permisos
    if (isset($_SESSION['permisos']) && is_array($_SESSION['permisos'])) {
        return isset($_SESSION['permisos'][$permiso]) && $_SESSION['permisos'][$permiso] === true;
    }
    
    return false;
}

function esAdmin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'admin';
}

function actualizarUltimaActividad() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $_SESSION['ultima_actividad'] = time();
    
    global $conn;
    if (!isset($conn)) {
        require_once __DIR__ . '/../config/database.php';
        $conn = getDbConnection();
    }
    
    try {
        $stmt = $conn->prepare("UPDATE sesiones_activas SET ultima_actividad = NOW() WHERE session_id = ?");
        $stmt->execute([session_id()]);
    } catch (PDOException $e) {
        // Fallo manejado silenciosamente si la BD está temporalmente inaccesible
    }
}

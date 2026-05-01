<?php
// config/session.php
require_once __DIR__ . '/database.php';

// Configuraciones de seguridad de la sesión
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 1 : 0);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.gc_maxlifetime', 7200);
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 100);

session_name('APARCABICIS_SESS');
session_set_cookie_params([
    'lifetime' => 7200,      
    'path'     => '/',       
    'domain'   => '',        
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Strict'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function iniciarSesionSegura() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Si es sesión nueva
    if (!isset($_SESSION['created_at'])) {
        $_SESSION['ip_inicial'] = $_SERVER['REMOTE_ADDR'];
        $_SESSION['user_agent_inicial'] = $_SERVER['HTTP_USER_AGENT'];
        $_SESSION['created_at'] = time();
        $_SESSION['last_regeneration'] = time();
    } else {
        // Sesión existente
        if ($_SESSION['user_agent_inicial'] !== $_SERVER['HTTP_USER_AGENT']) {
            destruirSesion();
            return false;
        }
        
        // Regenerar cada 30 minutos (1800 segundos) para prevenir session fixation
        if (time() - $_SESSION['last_regeneration'] >= 1800) {
            regenerarIdSesion();
        }
    }
    return true;
}

function verificarSesionActiva() {
    global $conn;
    if (!isset($conn)) {
        require_once __DIR__ . '/database.php';
        $conn = getDbConnection(); 
    }

    if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['login_time'])) {
        return false;
    }

    $tiempo_desde_login = time() - $_SESSION['login_time'];
    if ($tiempo_desde_login > 7200) {
        destruirSesion();
        return false;
    }

    try {
        // Verificar registro en tabla de sesiones activas
        $stmt = $conn->prepare("SELECT id FROM sesiones_activas WHERE session_id = ?");
        $stmt->execute([session_id()]);
        if (!$stmt->fetch()) {
            // Sesión fue eliminada externamente
            return false; 
        }

        // Actualizar última actividad
        $stmt = $conn->prepare("UPDATE sesiones_activas SET ultima_actividad = NOW() WHERE session_id = ?");
        $stmt->execute([session_id()]);

        // Verificar usuario en usuarios_admin
        $stmt = $conn->prepare("SELECT idUsuario AS id, usuario AS email, nombre_completo, rol, bloqueado_hasta FROM usuarios WHERE idUsuario = ? AND activo = 1");
        $stmt->execute([$_SESSION['usuario_id']]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            return false;
        }

        // Verificar si está bloqueado temporalmente
        if ($usuario['bloqueado_hasta'] !== null && strtotime($usuario['bloqueado_hasta']) > time()) {
            return false;
        }

        $_SESSION['ultima_actividad'] = time();
        $usuario['login_time'] = $_SESSION['login_time'];
        $usuario['sesion_activa_desde'] = date('Y-m-d H:i:s', $_SESSION['login_time']);

        return $usuario;
    } catch (PDOException $e) {
        return false;
    }
}

function destruirSesion() {
    global $conn;
    
    $usuario_id = $_SESSION['usuario_id'] ?? null;
    $sess_id = session_id();

    if ($usuario_id) {
        if (!isset($conn)) {
            require_once __DIR__ . '/database.php';
            $conn = getDbConnection();
        }
        try {
            // Eliminar registro de sesiones activas
            $stmt = $conn->prepare("DELETE FROM sesiones_activas WHERE session_id = ?");
            $stmt->execute([$sess_id]);
            
            // Logear acción 'logout'
            $stmt = $conn->prepare("INSERT INTO log_accesos (usuario_admin_id, accion, ip_address, user_agent) VALUES (?, 'logout', ?, ?)");
            $stmt->execute([$usuario_id, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        } catch (PDOException $e) {
            // Ignorar errores en limpieza forzada
        }
    }

    // Limpiar session array y cookie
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
    return true;
}

function regenerarIdSesion() {
    global $conn;
    
    $old_session_id = session_id();
    session_regenerate_id(true); // true elimina la sesión antigua
    $new_session_id = session_id();
    
    $_SESSION['last_regeneration'] = time();

    if (isset($_SESSION['usuario_id'])) {
        if (!isset($conn)) {
            require_once __DIR__ . '/database.php';
            $conn = getDbConnection();
        }
        try {
            $stmt = $conn->prepare("UPDATE sesiones_activas SET session_id = ? WHERE session_id = ?");
            $stmt->execute([$new_session_id, $old_session_id]);
        } catch (PDOException $e) {
            // Ignorar el fallo en la base de datos temporalmente
        }
    }
}

// Generación y verificación de token CSRF
function generarTokenCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verificarTokenCSRF($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

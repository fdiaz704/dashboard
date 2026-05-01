<?php
// config/config.php

// Seguridad
define('SECURITY_NIVEL', 'alto'); // alto, medio, bajo
define('MFA_OBLIGATORIO', true);
define('MFA_CODIGO_LONGITUD', 6);
define('MFA_CODIGO_EXPIRACION', 300); // 5 minutos
define('MFA_MAX_INTENTOS', 3);
define('SESION_TIMEOUT', 7200); // 2 horas
define('BLOQUEO_INTENTOS_FALLIDOS', 5);
define('BLOQUEO_DURACION', 900); // 15 minutos

// Rate Limiting
define('RATE_LOGIN_MAX', 5);
define('RATE_LOGIN_TIEMPO', 900); // 15 minutos
define('RATE_MFA_MAX', 3);
define('RATE_MFA_TIEMPO', 600); // 10 minutos
define('RATE_REENVIO_MIN_INTERVALO', 60);
define('RATE_RECUPERACION_MAX', 3); // 3 por hora

// Contraseñas
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_REQUIRE_UPPERCASE', true);
define('PASSWORD_REQUIRE_LOWERCASE', true);
define('PASSWORD_REQUIRE_NUMBER', true);
define('PASSWORD_REQUIRE_SPECIAL', true);
define('PASSWORD_SPECIAL_CHARS', '!@#$%^&*()_+-=[]{}|;:,.<>?');

// URLs
// Detectar automáticamente BASE_URL si no está explícita.
$base = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$posDash = stripos($scriptName, '/dashboard/');
if ($posDash !== false) {
    $basePath = substr($scriptName, 0, $posDash) . '/dashboard';
} else {
    // Fallback: si se ejecuta directamente index.php dentro de dashboard
    $posDash2 = stripos($scriptName, '/dashboard');
    $basePath = ($posDash2 !== false) ? substr($scriptName, 0, $posDash2) . '/dashboard' : rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
}

$base .= $host . $basePath;

define('BASE_URL', $base); 
define('LOGIN_URL', '/auth/login.php');
define('DASHBOARD_URL', '/index.php');
define('MFA_URL', '/auth/verificar_mfa.php');

// Timezone
date_default_timezone_set('Europe/Madrid');

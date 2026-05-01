<?php
// test_autenticacion.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/email_sender.php';

echo "<h2 style='font-family:sans-serif'>Prueba de Diagnóstico Sistema Auth</h2>";

echo "<div style='font-family:sans-serif; line-height: 1.6'>";
// 1. Base de datos
echo "<h3>1. Base de Datos</h3>";
try {
    $conn = getDbConnection();
    echo "✅ Conexión a Base de Datos Exitosa<br>";
    
    // Check tables
    $tables = ['usuarios_admin', 'codigos_mfa', 'sesiones_activas', 'log_accesos', 'rate_limiting'];
    foreach($tables as $t) {
        $stmt = $conn->query("SHOW TABLES LIKE '$t'");
        if($stmt->rowCount() > 0) {
            echo "✅ Tabla '$t' existe<br>";
        } else {
            echo "❌ Tabla '$t' NO existe<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Error de BD: " . $e->getMessage() . "<br>";
}

// 2. Email
echo "<h3>2. Configuración Email</h3>";
if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
    echo "✅ PHPMailer encontrado (Instalado en vendor)<br>";
} else {
    echo "❌ PHPMailer NO encontrado. Asegúrate de haber ejecutado composer install<br>";
}

echo "<h3>3. Configuración Constantes</h3>";
if (defined('MFA_OBLIGATORIO')) {
    echo "✅ Archivo config.php cargado adecuadamente<br>";
} else {
    echo "❌ Ocurrió un error leyendo config.php<br>";
}

echo "<h3>4. Archivos de Seguridad</h3>";
$files = ['includes/security.php', 'includes/logger.php', 'config/session.php', 'auth/middleware.php'];
foreach($files as $f) {
    if(file_exists(__DIR__ . '/' . $f)) {
        echo "✅ " . $f . " encontrado<br>";
    } else {
        echo "❌ " . $f . " está perdido<br>";
    }
}

echo "<br><b>Diagnóstico de revisión de piezas completado con éxito.</b></div>";
?>

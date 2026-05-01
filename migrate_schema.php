<?php
require_once __DIR__.'/config/database.php';
$conn = getDbConnection();

try {
    // 1. Alter usuarios
    $alter = "ALTER TABLE usuarios 
        ADD COLUMN IF NOT EXISTS nombre_completo VARCHAR(100) DEFAULT 'Usuario' AFTER contrasena,
        ADD COLUMN IF NOT EXISTS rol ENUM('admin', 'supervisor', 'operador') DEFAULT 'admin' AFTER nombre_completo,
        ADD COLUMN IF NOT EXISTS activo TINYINT(1) DEFAULT 1 AFTER rol,
        ADD COLUMN IF NOT EXISTS mfa_habilitado TINYINT(1) DEFAULT 1 AFTER activo,
        ADD COLUMN IF NOT EXISTS intentos_fallidos INT DEFAULT 0,
        ADD COLUMN IF NOT EXISTS bloqueado_hasta DATETIME NULL,
        ADD COLUMN IF NOT EXISTS reset_token VARCHAR(64) NULL,
        ADD COLUMN IF NOT EXISTS reset_expira DATETIME NULL,
        ADD COLUMN IF NOT EXISTS ultimo_acceso DATETIME NULL;";
    $conn->exec($alter);
    echo "Usuarios table altered.\n";

    // 2. Create other tables
    $mfa = "CREATE TABLE IF NOT EXISTS codigos_mfa (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_admin_id INT NOT NULL,
        codigo VARCHAR(10) NOT NULL,
        usado TINYINT(1) DEFAULT 0,
        usado_en DATETIME NULL,
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        expira_en DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_usuario_codigo (usuario_admin_id, codigo, usado)
    );";
    $conn->exec($mfa);
    echo "codigos_mfa created.\n";

    $sesiones = "CREATE TABLE IF NOT EXISTS sesiones_activas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_admin_id INT NOT NULL,
        session_id VARCHAR(128) NOT NULL UNIQUE,
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        creada_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ultima_actividad DATETIME NOT NULL,
        INDEX idx_usuario_sesion (usuario_admin_id, session_id)
    );";
    $conn->exec($sesiones);
    echo "sesiones_activas created.\n";

    $logs = "CREATE TABLE IF NOT EXISTS log_accesos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_admin_id INT NULL,
        email VARCHAR(100) NULL,
        accion VARCHAR(50) NOT NULL,
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        detalles TEXT NULL,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_fecha (fecha),
        INDEX idx_usuario (usuario_admin_id),
        INDEX idx_accion (accion)
    );";
    $conn->exec($logs);
    echo "log_accesos created.\n";

    $rate = "CREATE TABLE IF NOT EXISTS rate_limiting (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tipo VARCHAR(50) NOT NULL,
        identificador VARCHAR(100) NOT NULL,
        intentos INT DEFAULT 1,
        ultima_vez DATETIME NOT NULL,
        bloqueado_hasta DATETIME NULL,
        UNIQUE KEY uk_tipo_identificador (tipo, identificador),
        INDEX idx_limpieza (ultima_vez, bloqueado_hasta)
    );";
    $conn->exec($rate);
    echo "rate_limiting created.\n";

    // Update credentials
    $conn->exec("UPDATE usuarios SET contrasena = '123456' WHERE usuario = 'quico@r3recymed.com'");
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

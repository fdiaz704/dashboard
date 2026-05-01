<?php
// patch_permissions.php
require_once __DIR__ . '/config/database.php';

try {
    $conn = getDbConnection();
    
    // Columnas a añadir
    $columnas = [
        'permiso_crear_app' => 'TINYINT(1) DEFAULT 0 AFTER rol',
        'permiso_editar_app' => 'TINYINT(1) DEFAULT 0 AFTER permiso_crear_app',
        'permiso_borrar_app' => 'TINYINT(1) DEFAULT 0 AFTER permiso_editar_app',
        'permiso_ver_dashboard' => 'TINYINT(1) DEFAULT 0 AFTER permiso_borrar_app',
        'permiso_ver_mapa' => 'TINYINT(1) DEFAULT 0 AFTER permiso_ver_dashboard',
        'permiso_suspender' => 'TINYINT(1) DEFAULT 0 AFTER permiso_ver_mapa'
    ];

    foreach ($columnas as $columna => $definicion) {
        try {
            // Intentamos añadir. Si la columna ya existe, MySQL lanzará un error que ignoraremos
            $stmt = $conn->query("ALTER TABLE usuarios ADD COLUMN $columna $definicion");
            echo "Columna $columna añadida.\n";
        } catch (PDOException $e) {
            if ($e->getCode() == '42S21') {
                echo "Columna $columna ya existía.\n";
            } else {
                echo "Error añadiendo $columna: " . $e->getMessage() . "\n";
            }
        }
    }

    // Configurar a quico@r3recymed.com como admin con todos los permisos
    $emailAdmin = 'quico@r3recymed.com';
    $stmt = $conn->prepare("UPDATE usuarios SET 
        rol = 'admin',
        permiso_crear_app = 1,
        permiso_editar_app = 1,
        permiso_borrar_app = 1,
        permiso_ver_dashboard = 1,
        permiso_ver_mapa = 1,
        permiso_suspender = 1
        WHERE usuario = ?");
    $stmt->execute([$emailAdmin]);

    if ($stmt->rowCount() > 0) {
        echo "Usuario $emailAdmin promocionado a admin.\n";
    } else {
        // ¿Existe?
        $check = $conn->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
        $check->execute([$emailAdmin]);
        if ($check->fetchColumn() == 0) {
            // No existe, lo creamos con una contraseña temporal
            $tempPass = password_hash('Pass1234!', PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO usuarios (usuario, contrasena, nombre_completo, rol, activo, mfa_habilitado, permiso_crear_app, permiso_editar_app, permiso_borrar_app, permiso_ver_dashboard, permiso_ver_mapa, permiso_suspender) VALUES (?, ?, 'Administrador Principal', 'admin', 1, 1, 1, 1, 1, 1, 1, 1)");
            $insert->execute([$emailAdmin, $tempPass]);
            echo "Usuario $emailAdmin CREADO como admin y contraseña inicial 'Pass1234!'.\n";
        } else {
            echo "Usuario $emailAdmin ya era administrador y tenía esos datos.\n";
        }
    }

    echo "\n=== Script Completado con Éxito ===\n";

} catch (Exception $e) {
    echo "Error critico: " . $e->getMessage();
}
?>

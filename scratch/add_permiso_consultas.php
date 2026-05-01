<?php
// scratch/add_permiso_consultas.php — Añade columna permiso_ver_consultas a la tabla usuarios
require_once __DIR__ . '/../config/database.php';
$conn = getDbConnection();

// Comprobar si ya existe la columna
$stmt = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'permiso_ver_consultas'");
if ($stmt->rowCount() > 0) {
    echo "✅ La columna 'permiso_ver_consultas' ya existe. No se requiere acción.\n";
} else {
    $conn->exec("ALTER TABLE usuarios ADD COLUMN permiso_ver_consultas TINYINT(1) NOT NULL DEFAULT 0 AFTER permiso_suspender");
    echo "✅ Columna 'permiso_ver_consultas' añadida correctamente.\n";
}

// Dar permiso a todos los admins existentes
$conn->exec("UPDATE usuarios SET permiso_ver_consultas = 1 WHERE rol = 'admin'");
echo "✅ Permiso activado para todos los admins existentes.\n";

// Verificar estado
$rows = $conn->query("SELECT idUsuario, usuario, rol, permiso_ver_consultas FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);
echo "\nEstado actual:\n";
foreach ($rows as $r) {
    $perm = $r['permiso_ver_consultas'] ? '✅ SÍ' : '❌ NO';
    echo "  [{$r['idUsuario']}] {$r['usuario']} ({$r['rol']}) — ver_consultas: $perm\n";
}

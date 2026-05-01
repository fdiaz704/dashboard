<?php
// scratch/reactivar_mfa.php — Script temporal para reactivar mfa_habilitado en la BD
require_once __DIR__ . '/../config/database.php';

$conn = getDbConnection();

// Reactivar MFA para todos los usuarios que lo tenían activo (activo=1)
$stmt = $conn->prepare("UPDATE usuarios SET mfa_habilitado = 1 WHERE activo = 1");
$stmt->execute();
$afectados = $stmt->rowCount();

echo "✅ MFA reactivado para $afectados usuario(s).\n\n";

// Verificar estado actual
$rows = $conn->query("SELECT idUsuario, usuario, nombre_completo, mfa_habilitado, activo FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);
echo "Estado actual de usuarios:\n";
foreach ($rows as $r) {
    $mfa  = $r['mfa_habilitado'] ? '✅ MFA ON' : '❌ MFA OFF';
    $act  = $r['activo'] ? 'Activo' : 'Inactivo';
    echo "  [{$r['idUsuario']}] {$r['nombre_completo']} ({$r['usuario']}) — $mfa — $act\n";
}

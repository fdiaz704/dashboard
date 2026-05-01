<?php
require_once __DIR__.'/config/database.php';
$conn = getDbConnection();

$stmt = $conn->query("SELECT idUsuario, usuario, intentos_fallidos, bloqueado_hasta FROM usuarios WHERE usuario = 'quico@r3recymed.com'");
$user = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Estado de cuenta:\n";
print_r($user);

$conn->query("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE usuario = 'quico@r3recymed.com'");

$stmt = $conn->query("SELECT * FROM rate_limiting");
$rates = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "\nEstado de Rate Limits (IP/MFA):\n";
print_r($rates);

$conn->query("DELETE FROM rate_limiting");
echo "\nSe han limpiado todos los bloqueos temporales.\n";
?>

<?php
require_once __DIR__ . '/config/database.php';
$conn = getDbConnection();
$conn->query("DELETE FROM rate_limiting");
$conn->query("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL");
echo "Rate limits y bloqueos limpiados.\n";
?>

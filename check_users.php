<?php
require_once __DIR__ . '/config/database.php';
$conn = getDbConnection();
$stmt = $conn->query("DELETE FROM rate_limits");
echo "Rate limits eliminados: " . $stmt->rowCount() . "\n";
?>

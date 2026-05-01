<?php
require_once __DIR__ . '/config/database.php';
$conn = getDbConnection();
$stmt = $conn->query('DESCRIBE usuarios');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
?>

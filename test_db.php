<?php
require_once __DIR__.'/config/database.php';
$conn = getDbConnection();
ob_start();
$stmt = $conn->query('DESCRIBE usuarios');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
file_put_contents('test_db.txt', ob_get_clean());
echo "Done";
?>

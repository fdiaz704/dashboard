<?php
require 'c:\xampp\htdocs\webcontrol1\webcontrol\dashboard\config\database.php';
$conn = getDbConnection();
$stmt = $conn->query("DESCRIBE dashboard_users");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

<?php
require 'c:\xampp\htdocs\webcontrol1\webcontrol\dashboard\config\database.php';
$conn = getDbConnection();
$stmt = $conn->query("SELECT * FROM DATALOG ORDER BY Fecha DESC LIMIT 5");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

<?php
require 'c:\xampp\htdocs\webcontrol1\webcontrol\dashboard\config\database.php';
$conn = getDbConnection();
$stmt = $conn->query("SELECT * FROM DATALOG WHERE id_locker=6 AND Fecha BETWEEN '2026-04-01' AND '2026-04-26' AND id_space != '0' AND Usuario_app != 'AdminR3recymed'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

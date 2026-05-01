<?php
require 'c:\xampp\htdocs\webcontrol1\webcontrol\dashboard\config\database.php';
$conn = getDbConnection();
print_r($conn->query("SELECT apbi_id, apbi_description FROM APARCABICIS")->fetchAll(PDO::FETCH_ASSOC));

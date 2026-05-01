<?php
require 'c:\xampp\htdocs\webcontrol1\webcontrol\dashboard\config\database.php';
$conn = getDbConnection();
try {
    $conn->exec("ALTER TABLE USR_WEB_CONTROL ADD COLUMN permiso_ver_analitica TINYINT(1) NOT NULL DEFAULT 1");
    echo "Column added";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

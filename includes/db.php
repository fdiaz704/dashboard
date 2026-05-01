<?php
// dashboard/includes/db.php

// Start output buffering to catch any startup warnings or text
ob_start();

$isLocalXampp = (isset($_SERVER['HTTP_HOST']) && ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1'));

if ($isLocalXampp) {
    // Entorno local de programación: BD remota
    $host = "palma.r3smartcityvmp.com";
} else {
    // Entorno de producción en el VPS: BD local
    $host = "localhost";
}

$dbusername = "palma";
$dbpassword = "usrpalmabd99";
$mydb = "palma";

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to output (breaks JSON)

// Clean the buffer before sending headers
ob_clean();

header('Content-Type: application/json; charset=utf-8');

try {
    $mysqli = new mysqli($host, $dbusername, $dbpassword, $mydb);
    
    if ($mysqli->connect_error) {
        throw new Exception("Connection failed: " . $mysqli->connect_error);
    }
    
    $mysqli->set_charset("utf8mb4");
    
} catch (Exception $e) {
    echo json_encode(['error' => true, 'message' => $e->getMessage()]);
    exit;
}
?>

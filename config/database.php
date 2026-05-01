<?php
// config/database.php

$host = 'palma.r3smartcityvmp.com';
// Reemplaza 'aparcabicis' por el nombre real de tu base de datos si es diferente
$dbname = 'palma'; 
$username = 'palma'; 
$password = 'usrpalmabd99'; 

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Configurar el modo de errores de PDO a Exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Desactivar preparaciones emuladas
    $conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch(PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}

/**
 * Función global para obtener la conexión
 */
function getDbConnection() {
    global $conn;
    return $conn;
}

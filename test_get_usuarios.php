<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/db.php';

try {
    $query = "SELECT ti_user, ti_email, ti_name, ti_dni, ti_phone, ti_birthdate, ti_guardian_name, ti_authorization_filename FROM TITULARES ORDER BY ti_create_time DESC";
    $result = $mysqli->query($query);
    
    if (!$result) {
        throw new Exception("Error en la consulta: " . $mysqli->error);
    }
    
    $usuarios = [];
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
    
    echo "Exito, data size: " . count($usuarios);
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>

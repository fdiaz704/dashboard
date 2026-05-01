<?php
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!esAdmin() && !tienePermiso('editar_app') && !tienePermiso('crear_app') && !tienePermiso('borrar_app')) {
    header("HTTP/1.1 403 Forbidden");
    die("No tienes permisos para ver estos documentos.");
}

error_reporting(0);
require_once __DIR__ . '/../../includes/db.php';

try {
    if (!isset($_GET['id'])) {
        die("ID no proporcionado");
    }

    $id = $mysqli->real_escape_string($_GET['id']);
    
    $query = "SELECT ti_authorization_pdf, ti_authorization_filename FROM TITULARES WHERE ti_user = '$id' OR ti_email = '$id'";
    $result = $mysqli->query($query);
    
    if (!$result || $result->num_rows === 0) {
        die("Documento no encontrado");
    }
    
    $row = $result->fetch_assoc();
    
    if (empty($row['ti_authorization_pdf'])) {
        die("No hay documento almacenado");
    }
    
    $filename = $row['ti_authorization_filename'] ?: 'documento.pdf';
    
    // Limpiar buffer de salida para evitar corrupción del PDF
    ob_clean();
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($row['ti_authorization_pdf']));
    
    echo $row['ti_authorization_pdf'];

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

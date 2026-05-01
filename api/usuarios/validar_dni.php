<?php
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!esAdmin() && !tienePermiso('editar_app') && !tienePermiso('crear_app')) {
    header("HTTP/1.1 403 Forbidden");
    echo json_encode(['success' => false, 'message' => 'Sin permisos para validar DNI.']); exit;
}

error_reporting(0);
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';

try {
    $dni = $mysqli->real_escape_string($_GET['dni']);
    $exclude = isset($_GET['exclude']) ? $mysqli->real_escape_string($_GET['exclude']) : null;
    
    $query = "SELECT COUNT(*) as count FROM TITULARES WHERE ti_dni = '$dni'";
    
    if ($exclude) {
        $query .= " AND ti_user != '$exclude' AND ti_email != '$exclude'";
    }
    
    $result = $mysqli->query($query);
    $row = $result->fetch_assoc();
    
    echo json_encode(['success' => true, 'exists' => $row['count'] > 0]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

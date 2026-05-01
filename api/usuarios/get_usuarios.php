<?php
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!esAdmin() && !tienePermiso('crear_app') && !tienePermiso('editar_app') && !tienePermiso('borrar_app') && !tienePermiso('suspender')) {
    header("HTTP/1.1 403 Forbidden");
    echo json_encode(['success' => false, 'message' => 'Sin permisos para ver usuarios']); exit;
}

error_reporting(0);
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';

try {
    $query = "SELECT 
                t.ti_user, t.ti_email, t.ti_name, t.ti_dni, t.ti_phone, t.ti_birthdate, t.ti_guardian_name, t.ti_authorization_filename,
                COALESCE(ub.activo, 1) AS ub_activo,
                ub.inactivohasta AS ub_inactivohasta,
                ub.last_activity
              FROM TITULARES t
              LEFT JOIN usuarios_bici ub ON CONVERT(ub.correo USING utf8mb4) = CONVERT(t.ti_email USING utf8mb4)
              ORDER BY t.ti_create_time DESC";
    $result = $mysqli->query($query);
    
    if (!$result) {
        throw new Exception("Error en la consulta: " . $mysqli->error);
    }
    
    $usuarios = [];
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
    
    echo json_encode(['success' => true, 'data' => $usuarios]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

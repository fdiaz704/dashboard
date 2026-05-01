<?php
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!esAdmin() && !tienePermiso('editar_app') && !tienePermiso('crear_app') && !tienePermiso('borrar_app') && !tienePermiso('suspender')) {
    header("HTTP/1.1 403 Forbidden");
    echo json_encode(['success' => false, 'message' => 'No está autorizado para modificar o ver este usuario']); exit;
}

error_reporting(0);
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';

try {
    if (!isset($_GET['id'])) {
        throw new Exception("ID de usuario no proporcionado");
    }

    $id = $mysqli->real_escape_string($_GET['id']);
    
    // Buscamos por ti_user o ti_email ya que parecen ser los identificadores únicos
    $query = "SELECT 
                t.ti_user, t.ti_email, t.ti_name, t.ti_dni, t.ti_phone, t.ti_birthdate, t.ti_guardian_name, t.ti_authorization_filename,
                COALESCE(ub.activo, 1) AS ub_activo,
                ub.inactivohasta AS ub_inactivohasta
              FROM TITULARES t
              LEFT JOIN usuarios_bici ub ON CONVERT(ub.correo USING utf8mb4) = CONVERT(t.ti_email USING utf8mb4)
              WHERE t.ti_user = '$id' OR t.ti_email = '$id'";
    $result = $mysqli->query($query);
    
    if (!$result) {
        throw new Exception("Error en la consulta: " . $mysqli->error);
    }
    
    if ($result->num_rows === 0) {
        throw new Exception("Usuario no encontrado");
    }
    
    $usuario = $result->fetch_assoc();
    
    echo json_encode(['success' => true, 'data' => $usuario]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

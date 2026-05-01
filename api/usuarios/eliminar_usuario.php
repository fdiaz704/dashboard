<?php
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!esAdmin() && !tienePermiso('borrar_app')) {
    header("HTTP/1.1 403 Forbidden");
    echo json_encode(['success' => false, 'message' => 'Sin permisos para borrar']); exit;
}

error_reporting(0);
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Método no permitido");
    }

    $id = $mysqli->real_escape_string($_POST['id']);
    
    if (empty($id)) {
        throw new Exception("ID no proporcionado");
    }

    $sql = "DELETE FROM TITULARES WHERE ti_user = '$id' OR ti_email = '$id'";
    
    if (!$mysqli->query($sql)) {
        throw new Exception("Error al eliminar usuario: " . $mysqli->error);
    }
    
    if ($mysqli->affected_rows === 0) {
        throw new Exception("Usuario no encontrado o ya eliminado");
    }
    
    echo json_encode(['success' => true, 'message' => 'Usuario eliminado exitosamente']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

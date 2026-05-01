<?php
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!esAdmin()) {
    header("HTTP/1.1 403 Forbidden");
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']); exit;
}
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';

try {
    $conn = getDbConnection();
    $stmt = $conn->query("SELECT idUsuario, usuario, nombre_completo, rol, activo, mfa_habilitado, permiso_crear_app, permiso_editar_app, permiso_borrar_app, permiso_ver_dashboard, permiso_ver_mapa, permiso_suspender, permiso_ver_consultas, permiso_ver_analitica FROM usuarios ORDER BY idUsuario ASC");
    $operadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $operadores]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

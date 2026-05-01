<?php
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!esAdmin()) {
    header("HTTP/1.1 403 Forbidden");
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']); exit;
}
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

try {
    $id = $input['id'] ?? '';
    if (empty($id)) throw new Exception("ID inválido");
    
    $conn = getDbConnection();
    
    // Validar si es el ultimo admin
    $stmt = $conn->prepare("SELECT rol FROM usuarios WHERE idUsuario = ?");
    $stmt->execute([$id]);
    $userToDelete = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($userToDelete && $userToDelete['rol'] === 'admin') {
        $stmt = $conn->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'");
        if ($stmt->fetchColumn() <= 1) {
            throw new Exception("Seguridad: No puedes eliminar al único administrador del sistema.");
        }
    }
    
    $stmt = $conn->prepare("DELETE FROM usuarios WHERE idUsuario = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true, 'message' => 'Operador eliminado del sistema']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

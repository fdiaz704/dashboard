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
    $conn = getDbConnection();
    $id = $input['idUsuario'] ?? '';
    $email = $input['usuario'] ?? '';
    $nombre = $input['nombre_completo'] ?? '';
    $password = $input['password'] ?? '';
    // Protegemos para que solo el admin lo cree, si es admin puede forzarse rol
    $rol = isset($input['rol']) && $input['rol'] === 'admin' ? 'admin' : 'operador'; 
    
    $p_crear = !empty($input['permiso_crear_app']) ? 1 : 0;
    $p_editar = !empty($input['permiso_editar_app']) ? 1 : 0;
    $p_borrar = !empty($input['permiso_borrar_app']) ? 1 : 0;
    $p_ver_dash = !empty($input['permiso_ver_dashboard']) ? 1 : 0;
    $p_ver_mapa = !empty($input['permiso_ver_mapa']) ? 1 : 0;
    $p_susp = !empty($input['permiso_suspender']) ? 1 : 0;
    $p_consultas = !empty($input['permiso_ver_consultas']) ? 1 : 0;
    $p_analitica = !empty($input['permiso_ver_analitica']) ? 1 : 0;

    if (empty($email) || empty($nombre)) {
        throw new Exception("Email(usuario) y nombre son obligatorios");
    }

    if (empty($id)) {
        // Crear
        if (empty($password)) throw new Exception("La contraseña inicial es obligatoria para nuevos operadores.");
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) throw new Exception("El email (usuario) ya está registrado en el dashboard.");
        
        $sql = "INSERT INTO usuarios (usuario, contrasena, nombre_completo, rol, activo, mfa_habilitado, permiso_crear_app, permiso_editar_app, permiso_borrar_app, permiso_ver_dashboard, permiso_ver_mapa, permiso_suspender, permiso_ver_consultas, permiso_ver_analitica) VALUES (?, ?, ?, ?, 1, 1, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$email, $hash, $nombre, $rol, $p_crear, $p_editar, $p_borrar, $p_ver_dash, $p_ver_mapa, $p_susp, $p_consultas, $p_analitica]);
        echo json_encode(['success' => true, 'message' => 'Operador registrado correctamente']);
    } else {
        // Actualizar
        $sql = "UPDATE usuarios SET usuario = ?, nombre_completo = ?, rol = ?, permiso_crear_app = ?, permiso_editar_app = ?, permiso_borrar_app = ?, permiso_ver_dashboard = ?, permiso_ver_mapa = ?, permiso_suspender = ?, permiso_ver_consultas = ?, permiso_ver_analitica = ?";
        $params = [$email, $nombre, $rol, $p_crear, $p_editar, $p_borrar, $p_ver_dash, $p_ver_mapa, $p_susp, $p_consultas, $p_analitica];
        
        if (!empty($password)) {
            $sql .= ", contrasena = ?";
            $params[] = password_hash($password, PASSWORD_DEFAULT);
        }
        $sql .= " WHERE idUsuario = ?";
        $params[] = $id;

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['success' => true, 'message' => 'Operador actualizado correctamente']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

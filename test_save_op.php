<?php
$_POST = [
    'usuario' => 'testop@gmail.com',
    'nombre_completo' => 'Test Op',
    'password' => '123456',
    'rol' => 'operador',
    'permiso_ver_dashboard' => 1
];
$_SERVER['REQUEST_METHOD'] = 'POST';

// We bypass the middleware checks just to test the logic
require_once __DIR__ . '/config/database.php';
$conn = getDbConnection();
$input = $_POST;

try {
    $id = '';
    $email = $input['usuario'];
    $nombre = $input['nombre_completo'];
    $password = $input['password'];
    $rol = 'operador';
    $p_crear = 0; $p_editar = 0; $p_borrar = 0; $p_ver_dash = 1; $p_ver_mapa = 0;

    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
    $stmt->execute([$email]);
    if ($stmt->fetchColumn() > 0) throw new Exception("El email ya existe");

    $sql = "INSERT INTO usuarios (usuario, contrasena, nombre_completo, rol, activo, mfa_habilitado, permiso_crear_app, permiso_editar_app, permiso_borrar_app, permiso_ver_dashboard, permiso_ver_mapa) VALUES (?, ?, ?, ?, 1, 1, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$email, $hash, $nombre, $rol, $p_crear, $p_editar, $p_borrar, $p_ver_dash, $p_ver_mapa]);
    echo "Exito guardando testop@gmail.com\n";
    
    $stmt = $conn->query("SELECT * FROM usuarios WHERE usuario = 'testop@gmail.com'");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

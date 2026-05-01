<?php
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!esAdmin()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create' && !tienePermiso('crear_app')) {
        header("HTTP/1.1 403 Forbidden");
        echo json_encode(['success' => false, 'message' => 'Sin permisos para crear']); exit;
    } elseif ($action === 'update' && !tienePermiso('editar_app')) {
        header("HTTP/1.1 403 Forbidden");
        echo json_encode(['success' => false, 'message' => 'Sin permisos para editar']); exit;
    }
}

error_reporting(0);
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Método no permitido");
    }

    $action = $_POST['action'] ?? '';
    
    $email = $mysqli->real_escape_string($_POST['ti_email']);
    $name = $mysqli->real_escape_string($_POST['ti_name']);
    $dni = $mysqli->real_escape_string($_POST['ti_dni']);
    $phone = $mysqli->real_escape_string($_POST['ti_phone']);
    $birthdate = $mysqli->real_escape_string($_POST['ti_birthdate']);
    
    // Campos opcionales
    $guardian_name = !empty($_POST['ti_guardian_name']) ? "'" . $mysqli->real_escape_string($_POST['ti_guardian_name']) . "'" : "NULL";
    
    // Manejo de archivo PDF
    $auth_pdf_sql = "";
    $auth_filename_sql = "";
    
    if (isset($_FILES['ti_authorization_pdf']) && $_FILES['ti_authorization_pdf']['error'] == UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['ti_authorization_pdf']['tmp_name'];
        $fileName = $mysqli->real_escape_string($_FILES['ti_authorization_pdf']['name']);
        
        // Leer contenido
        $pdfContent = file_get_contents($fileTmpPath);
        $pdfContentEscaped = $mysqli->real_escape_string($pdfContent);
        
        $auth_pdf_sql = ", ti_authorization_pdf = '$pdfContentEscaped'";
        $auth_filename_sql = ", ti_authorization_filename = '$fileName'";
    }

    if ($action === 'create') {
        // Verificar si ya existe
        $check = $mysqli->query("SELECT ti_user FROM TITULARES WHERE ti_user = '$email' OR ti_email = '$email' OR ti_dni = '$dni'");
        if ($check->num_rows > 0) {
            throw new Exception("El usuario (email o DNI) ya existe");
        }
        
        // Para create, necesitamos el blob si se subió, si no NULL
        $pdfVal = isset($pdfContentEscaped) ? "'$pdfContentEscaped'" : "NULL";
        $pdfNameVal = isset($fileName) ? "'$fileName'" : "NULL";
        
        // Password default (0 según process.php existente)
        $password = '0';
        
        // Campos de tarjeta requeridos por NOT NULL en DB schema?
        // ti_monthyeardue y ti_cvv son NO NULL. ti_cardnumber es YES NULL.
        // Debemos proveer valores por defecto para los NOT NULL si no están en el form.
        $monthyeardue = "0000"; // Dummy value
        $cvv = "000"; // Dummy value
        
        $sql = "INSERT INTO TITULARES (
            ti_user, ti_password, ti_email, ti_name, ti_dni, ti_phone, ti_birthdate, 
            ti_guardian_name, ti_authorization_pdf, ti_authorization_filename,
            ti_monthyeardue, ti_cvv
        ) VALUES (
            '$email', '$password', '$email', '$name', '$dni', '$phone', '$birthdate',
            $guardian_name, $pdfVal, $pdfNameVal,
            '$monthyeardue', '$cvv'
        )";
        
        if (!$mysqli->query($sql)) {
            throw new Exception("Error al crear usuario: " . $mysqli->error);
        }
        
        echo json_encode(['success' => true, 'message' => 'Usuario creado exitosamente']);
        
    } elseif ($action === 'update') {
        $original_email = $mysqli->real_escape_string($_POST['original_email']);
        
        // Construir query dinámica para update
        $sql = "UPDATE TITULARES SET 
                ti_user = '$email',
                ti_email = '$email',
                ti_name = '$name',
                ti_dni = '$dni',
                ti_phone = '$phone',
                ti_birthdate = '$birthdate',
                ti_guardian_name = $guardian_name
                $auth_pdf_sql
                $auth_filename_sql
                WHERE ti_user = '$original_email' OR ti_email = '$original_email'";
                
        if (!$mysqli->query($sql)) {
            throw new Exception("Error al actualizar usuario: " . $mysqli->error);
        }
        
        echo json_encode(['success' => true, 'message' => 'Usuario actualizado exitosamente']);
        
    } else {
        throw new Exception("Acción no válida");
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

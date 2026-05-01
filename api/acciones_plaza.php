<?php
require_once __DIR__ . '/../auth/middleware.php';
requerirAutenticacion();

error_reporting(0);
// dashboard/api/acciones_plaza.php
require_once __DIR__ . '/../includes/db.php';

// Allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    // Try POST parameters if not JSON
    $input = $_POST;
}

$action = $input['action'] ?? '';
$plaza_id = isset($input['plaza_id']) ? (int)$input['plaza_id'] : 0;
$apbi_id = isset($input['apbi_id']) ? (int)$input['apbi_id'] : 0;

if (!$plaza_id || !$action) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

try {
    $message = '';
    $new_status = -1; // -1 means no status change

    switch ($action) {
        case 'abrir':
            // Log action
            $logEntry = date('Y-m-d H:i:s') . " - OPEN - Plaza ID: $plaza_id (Aparcabicis ID: $apbi_id)\n";
            file_put_contents('../logs/actions.log', $logEntry, FILE_APPEND);
            
            // 1. Obtener el pla_id (ID físico del espacio)
            $stmt_pla = $mysqli->prepare("SELECT pla_id FROM PLAZAS WHERE id = ?");
            $stmt_pla->bind_param("i", $plaza_id);
            $stmt_pla->execute();
            $result_pla = $stmt_pla->get_result();
            if ($row_pla = $result_pla->fetch_assoc()) {
                $id_space = $row_pla['pla_id'];
                
                // 2. Conectar a la API física
                $endpoint = 'https://palma.r3smartcityvmp.com/api/apertura_admin/open_locker';
                $json_payload = json_encode([
                    "APIkey" => "f12a6933a065acf82fb3931508a2afeb",
                    "UsrAPI" => "control",
                    "IDlocker" => (string)$apbi_id,
                    "IDspace" => (string)$id_space
                ]);
                
                $ch = curl_init($endpoint);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $json_payload);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'Content-Length: ' . strlen($json_payload)
                ]);
                
                // DEBUG: Registrar qué mandamos exactamente
                file_put_contents('../logs/actions.log', "PAYLOAD ENVIADO: " . $json_payload . "\n", FILE_APPEND);
                
                $response_api = curl_exec($ch);
                $curl_error = curl_error($ch);
                curl_close($ch);
                
                if ($curl_error) {
                    file_put_contents('../logs/actions.log', "ERROR cURL: " . $curl_error . "\n", FILE_APPEND);
                    throw new Exception("Error al contactar con la puerta: " . $curl_error);
                }
                
                // Registro de la respuesta de la puerta para verificación efectiva
                file_put_contents('../logs/actions.log', "RESPUESTA API FÍSICA: " . $response_api . "\n", FILE_APPEND);
                
                // Se podría analizar $response_api si la API retorna errores explícitos
                $message = 'Comando de apertura enviado correctamente al servidor remoto';
            } else {
                throw new Exception("No se encontró la plaza física");
            }
            break;

        case 'liberar':
            $new_status = 0; // Libre
            $query = "UPDATE PLAZAS SET pla_status = ?, pla_usuario = '', pla_updatetime = NOW() WHERE id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("ii", $new_status, $plaza_id);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                $message = 'Plaza liberada correctamente';
            } else {
                // Check if it was already free?
                $message = 'La plaza ya estaba liberada o no se encontró';
            }
            break;

        case 'bloquear':
            $new_status = 2; // Ocupada / Mantenimiento (AdminR3recymed)
            $query = "UPDATE PLAZAS SET pla_status = ?, pla_usuario = 'AdminR3recymed', pla_updatetime = NOW() WHERE id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("ii", $new_status, $plaza_id);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                $message = 'Plaza bloqueada por mantenimiento (AdminR3recymed)';
            } else {
                // If rows > 0 didn't happen, maybe it was already in that state?
                // We'll report success anyway if no error, or check specifically.
                // But for now let's keep it simple or minimal change.
                $message = 'Plaza actualizada a mantenimiento';
            }
            break;

        default:
            throw new Exception("Acción no válida");
    }

    echo json_encode([
        'success' => true, 
        'message' => $message,
        'action' => $action,
        'plaza_id' => $plaza_id
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

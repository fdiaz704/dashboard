<?php
require_once __DIR__ . '/../auth/middleware.php';
requerirAutenticacion();

error_reporting(0);
// dashboard/api/get_plazas.php
require_once __DIR__ . '/../includes/db.php';

try {
    if (!isset($_GET['apbi_id'])) {
        throw new Exception("Missing apbi_id parameter");
    }

    $apbi_id = (int)$_GET['apbi_id'];

    $query = "SELECT * FROM PLAZAS WHERE pla_apbid = ? ORDER BY pla_id ASC";
    $stmt = $mysqli->prepare($query);
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $mysqli->error);
    }

    $stmt->bind_param("i", $apbi_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $plazas = [];
    while ($row = $result->fetch_assoc()) {
        $plazas[] = [
            'id' => $row['id'],
            'pla_id' => $row['pla_id'],
            'status' => (int)$row['pla_status'],
            'usuario' => $row['pla_usuario'],
            'puerta_st' => $row['pla_puerta_st'], // Open/Closed status if available
            'tarifa' => $row['pla_tariff']
        ];
    }

    echo json_encode(['success' => true, 'data' => $plazas]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

<?php
require_once __DIR__ . '/../auth/middleware.php';
requerirAutenticacion();

error_reporting(0);
// dashboard/api/get_aparcabicis.php
require_once __DIR__ . '/../includes/db.php';

try {
    $query = "
        SELECT 
            a.apbi_id,
            a.apbi_description,
            a.apbi_address,
            a.apbi_capacity,
            a.apbi_latitud,
            a.apbi_longitud,
            COUNT(p.id) as total_plazas_real,
            SUM(CASE WHEN p.pla_status = 0 THEN 1 ELSE 0 END) as libres,
            SUM(CASE WHEN p.pla_status = 1 THEN 1 ELSE 0 END) as reservadas,
            SUM(CASE WHEN p.pla_status = 2 THEN 1 ELSE 0 END) as ocupadas,
            SUM(CASE WHEN p.pla_status NOT IN (0, 1, 2) THEN 1 ELSE 0 END) as bloqueadas
        FROM APARCABICIS a
        LEFT JOIN PLAZAS p ON a.apbi_id = p.pla_apbid
        GROUP BY a.apbi_id
        ORDER BY a.apbi_id ASC
    ";

    $result = $mysqli->query($query);

    if (!$result) {
        throw new Exception("Query failed: " . $mysqli->error);
    }

    $aparcabicis = [];
    while ($row = $result->fetch_assoc()) {
        $aparcabicis[] = [
            'id' => $row['apbi_id'],
            'nombre' => $row['apbi_description'],
            'ubicacion' => $row['apbi_address'],
            'latitud' => $row['apbi_latitud'],
            'longitud' => $row['apbi_longitud'],
            'total_puertas' => (int)$row['apbi_capacity'],
            'libres' => (int)$row['libres'],
            'reservadas' => (int)$row['reservadas'],
            'ocupadas' => (int)$row['ocupadas'],
            'bloqueadas' => (int)$row['bloqueadas']
        ];
    }

    echo json_encode(['success' => true, 'data' => $aparcabicis]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

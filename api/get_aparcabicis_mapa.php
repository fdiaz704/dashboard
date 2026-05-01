<?php
require_once __DIR__ . '/../auth/middleware.php';
requerirAutenticacion();

error_reporting(0);
// dashboard/api/get_aparcabicis_mapa.php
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
            SUM(CASE WHEN p.pla_status = 0 THEN 1 ELSE 0 END) as libres,
            SUM(CASE WHEN p.pla_status = 1 THEN 1 ELSE 0 END) as reservadas,
            SUM(CASE WHEN p.pla_status = 2 THEN 1 ELSE 0 END) as ocupadas
        FROM APARCABICIS a
        LEFT JOIN PLAZAS p ON a.apbi_id = p.pla_apbid
        GROUP BY a.apbi_id
        HAVING a.apbi_latitud IS NOT NULL AND a.apbi_longitud IS NOT NULL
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
            'lat' => (float)$row['apbi_latitud'],
            'lng' => (float)$row['apbi_longitud'],
            'totalPuertas' => (int)$row['apbi_capacity'],
            'stats' => [
                'libres' => (int)$row['libres'],
                'reservadas' => (int)$row['reservadas'],
                'ocupadas' => (int)$row['ocupadas']
            ]
        ];
    }

    echo json_encode([
        'success' => true, 
        'data' => $aparcabicis,
        'total' => count($aparcabicis)
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

<?php
// scratch/test_consultas_api.php — Test rápido de las queries de la pestaña Consultas
require_once __DIR__ . '/../config/database.php';
$conn = getDbConnection();

echo "=== TEST: Plazas ocupadas > 1 día ===\n";
$stmt = $conn->prepare(
    "SELECT p.pla_id, p.pla_usuario, p.pla_apbid, ap.apbi_description, DATEDIFF(NOW(), p.pla_updatetime) AS dias
     FROM PLAZAS p
     JOIN APARCABICIS ap ON ap.apbi_id = p.pla_apbid
     WHERE p.pla_status = 2
       AND p.pla_updatetime IS NOT NULL
       AND p.pla_updatetime != '0000-00-00 00:00:00'
       AND DATEDIFF(NOW(), p.pla_updatetime) > ?
     ORDER BY dias DESC LIMIT 5"
);
$stmt->execute([1]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Plazas con > 1 día ocupadas: " . count($rows) . "\n";
foreach ($rows as $r) {
    echo "  [{$r['apbi_description']}] Plaza {$r['pla_id']} - {$r['pla_usuario']} - {$r['dias']} días\n";
}

echo "\n=== TEST: Log de estado ===\n";
$stmt2 = $conn->query("SELECT COUNT(*) FROM log_estado_usuarios");
echo "Total registros: " . $stmt2->fetchColumn() . "\n";
$rows2 = $conn->query("SELECT usuario_correo, tipo_evento, tipo_sancion, fecha_evento FROM log_estado_usuarios ORDER BY fecha_evento DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows2 as $r) {
    echo "  {$r['usuario_correo']} | {$r['tipo_evento']} | {$r['tipo_sancion']} | {$r['fecha_evento']}\n";
}

echo "\n=== TEST: DATALOG (actividad) ===\n";
$stmt3 = $conn->query("SELECT COUNT(*) FROM DATALOG");
echo "Total registros DATALOG: " . $stmt3->fetchColumn() . "\n";

$stmt4 = $conn->prepare(
    "SELECT DATE(d.Fecha) AS fecha, d.Accion, ap.apbi_description, COUNT(*) AS total
     FROM DATALOG d
     LEFT JOIN APARCABICIS ap ON ap.apbi_id = d.id_locker
     WHERE d.Fecha >= '2023-01-01' AND d.id_space != '0'
     GROUP BY DATE(d.Fecha), d.Accion, d.id_locker
     ORDER BY fecha DESC LIMIT 5"
);
$stmt4->execute();
$rows4 = $stmt4->fetchAll(PDO::FETCH_ASSOC);
echo "Muestra actividad reciente:\n";
foreach ($rows4 as $r) {
    echo "  [{$r['fecha']}] {$r['apbi_description']} | {$r['Accion']} | {$r['total']}\n";
}

echo "\n✅ Todas las queries ejecutadas correctamente.\n";

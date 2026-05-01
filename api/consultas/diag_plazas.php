<?php
// Test rápido del nuevo plazas_ocupadas.php sin autenticación
require_once __DIR__ . '/../../config/database.php';

$conn = getDbConnection();

$horas_limite = 72; // 3 días
$apbi_id = null;

$whereBase = [
    "p.pla_status = 2",
    "p.pla_updatetime IS NOT NULL",
    "p.pla_updatetime != '0000-00-00 00:00:00'",
    "p.pla_usuario IS NOT NULL",
    "p.pla_usuario != ''",
    "TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW()) >= ?",
];
$params = [$horas_limite];
$whereSQL = implode(' AND ', $whereBase);

$joinSQL = "FROM PLAZAS p
            JOIN APARCABICIS ap ON ap.apbi_id = p.pla_apbid
            LEFT JOIN usuarios_bici ub
                  ON ub.correo COLLATE utf8mb4_general_ci = p.pla_usuario
            WHERE $whereSQL";

try {
    echo "Test 1: COUNT..." . PHP_EOL;
    $s = $conn->prepare("SELECT COUNT(*) $joinSQL");
    $s->execute($params);
    echo "  COUNT = " . $s->fetchColumn() . PHP_EOL;

    echo "Test 2: AVG..." . PHP_EOL;
    $s = $conn->prepare("SELECT ROUND(AVG(TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW())), 1) $joinSQL");
    $s->execute($params);
    echo "  AVG horas = " . $s->fetchColumn() . PHP_EOL;

    echo "Test 3: DATA (LIMIT 5)..." . PHP_EOL;
    $dataParams = $params;
    $dataParams[] = 5; $dataParams[] = 0;
    $s = $conn->prepare(
        "SELECT p.pla_id, ap.apbi_description, p.pla_usuario AS usuario_app,
                TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW()) AS horas_ocupada
         $joinSQL ORDER BY TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW()) DESC LIMIT ? OFFSET ?"
    );
    $s->execute($dataParams);
    $rows = $s->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        echo "  Plaza:" . $r['pla_id'] . " | " . $r['apbi_description'] . " | " . $r['usuario_app'] . " | " . $r['horas_ocupada'] . "h" . PHP_EOL;
    }
    echo "TODOS LOS TESTS OK" . PHP_EOL;
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . PHP_EOL;
}

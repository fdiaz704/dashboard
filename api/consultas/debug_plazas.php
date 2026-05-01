<?php
/**
 * api/consultas/debug_plazas.php
 * DIAGNÓSTICO TEMPORAL — borrar o proteger en producción
 * Acceso: /api/consultas/debug_plazas.php (requiere sesión iniciada)
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../auth/middleware.php';
require_once __DIR__ . '/../../config/database.php';

requerirAutenticacion();

$conn = getDbConnection();
$out  = [];

try {
    // 1. ¿Existe la tabla PLAZAS?
    $r = $conn->query("SHOW TABLES LIKE 'PLAZAS'")->fetchAll();
    $out['tabla_plazas_existe'] = count($r) > 0;

    // 2. Estructura real de PLAZAS
    $out['estructura_PLAZAS'] = $conn->query("DESCRIBE PLAZAS")->fetchAll(PDO::FETCH_ASSOC);

    // 3. Conteo por pla_status
    $out['conteo_por_status'] = $conn->query(
        "SELECT pla_status, COUNT(*) AS total FROM PLAZAS GROUP BY pla_status"
    )->fetchAll(PDO::FETCH_ASSOC);

    // 4. Muestra de 5 filas completas de PLAZAS (estado 2 si existe, si no todas)
    $sample = $conn->query(
        "SELECT pla_id, pla_apbid, pla_status, pla_usuario, pla_updatetime
         FROM PLAZAS
         WHERE pla_status = 2
         LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);
    $out['muestra_status_2'] = $sample;
    $out['muestra_status_2_count'] = count($sample);

    // 5. Si no hay status=2, sacar muestra cualquiera
    if (empty($sample)) {
        $out['muestra_cualquiera'] = $conn->query(
            "SELECT pla_id, pla_apbid, pla_status, pla_usuario, pla_updatetime
             FROM PLAZAS LIMIT 5"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // 6. ¿La columna se llama pla_updatetime?
    $colNames = array_column($out['estructura_PLAZAS'], 'Field');
    $out['tiene_columna_pla_updatetime'] = in_array('pla_updatetime', $colNames);
    $out['tiene_columna_pla_status']     = in_array('pla_status',     $colNames);
    $out['tiene_columna_pla_usuario']    = in_array('pla_usuario',    $colNames);

    // 7. Prueba directa de TIMESTAMPDIFF en 1 fila ocupada
    $testRow = $conn->query(
        "SELECT pla_id, pla_updatetime,
                TIMESTAMPDIFF(HOUR, pla_updatetime, NOW()) AS horas_test
         FROM PLAZAS
         WHERE pla_status = 2
           AND pla_updatetime IS NOT NULL
           AND pla_updatetime != '0000-00-00 00:00:00'
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);
    $out['test_timestampdiff'] = $testRow ?: 'Sin filas con pla_status=2 y updatetime válido';

    // 8. ¿Existe la tabla APARCABICIS?
    $r2 = $conn->query("SHOW TABLES LIKE 'APARCABICIS'")->fetchAll();
    $out['tabla_aparcabicis_existe'] = count($r2) > 0;

    // 9. JOIN rápido entre PLAZAS y APARCABICIS
    if ($out['tabla_aparcabicis_existe'] && $out['tiene_columna_pla_status']) {
        $join = $conn->query(
            "SELECT p.pla_id, ap.apbi_description,
                    TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW()) AS horas_ocupada
             FROM PLAZAS p
             JOIN APARCABICIS ap ON ap.apbi_id = p.pla_apbid
             WHERE p.pla_status = 2
               AND p.pla_updatetime IS NOT NULL
               AND p.pla_updatetime != '0000-00-00 00:00:00'
               AND TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW()) >= 24
             LIMIT 5"
        )->fetchAll(PDO::FETCH_ASSOC);
        $out['test_join_con_aparcabicis'] = $join;
        $out['test_join_count']           = count($join);
    }

} catch (PDOException $e) {
    $out['error_pdo'] = $e->getMessage();
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

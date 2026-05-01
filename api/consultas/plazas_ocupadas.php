<?php
// api/consultas/plazas_ocupadas.php
// Refactorizado para DataTables Server-Side Processing
// Sin subqueries: queries directas para evitar problemas con PDO + EMULATE_PREPARES=false
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../auth/middleware.php';
require_once __DIR__ . '/../../config/database.php';

requerirAutenticacion();
if (!tienePermiso('ver_consultas')) {
    http_response_code(403);
    echo json_encode(['draw' => 0, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
    exit;
}

$conn = getDbConnection();

// ── Parámetros DataTables ──────────────────────────────────────────────────
$draw   = (int)($_REQUEST['draw']   ?? 1);
$start  = max(0,  (int)($_REQUEST['start']  ?? 0));
$length = min(200, max(10, (int)($_REQUEST['length'] ?? 25)));

$orderColIdx = (int)($_REQUEST['order'][0]['column'] ?? 5);
$orderDir    = strtolower($_REQUEST['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$colMap = [
    0 => 'ap.apbi_description',
    1 => 'p.pla_id',
    2 => 'p.pla_usuario',
    3 => 'ub.activo',
    4 => 'p.pla_updatetime',
    5 => 'TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW())',
];
$orderCol = $colMap[$orderColIdx] ?? 'TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW())';

// ── Filtros ────────────────────────────────────────────────────────────────
$horas_limite = (int)($_REQUEST['horas_limite'] ?? 0);
if ($horas_limite < 1) $horas_limite = 24;   // defecto: 24h

$apbi_id = isset($_REQUEST['apbi_id']) && $_REQUEST['apbi_id'] !== ''
           ? (int)$_REQUEST['apbi_id'] : null;

// ── Construcción del WHERE ─────────────────────────────────────────────────
$whereBase = [
    "p.pla_status = 2",
    "p.pla_updatetime IS NOT NULL",
    "p.pla_updatetime != '0000-00-00 00:00:00'",
    "p.pla_usuario IS NOT NULL",
    "p.pla_usuario != ''",
    "TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW()) >= ?",
];
$params = [$horas_limite];

if ($apbi_id !== null) {
    $whereBase[] = 'p.pla_apbid = ?';
    $params[]    = $apbi_id;
}

$whereSQL = implode(' AND ', $whereBase);

// ── JOIN base (reutilizable en todas las queries) ──────────────────────────
$joinSQL = "FROM PLAZAS p
            JOIN APARCABICIS ap ON ap.apbi_id = p.pla_apbid
            LEFT JOIN usuarios_bici ub
                  ON ub.correo COLLATE utf8mb4_general_ci = p.pla_usuario
            WHERE $whereSQL";

try {
    // 1. Total plazas ocupadas (sin filtro horas) — para el stat global
    $stmtTotal   = $conn->prepare(
        "SELECT COUNT(*) FROM PLAZAS p
         JOIN APARCABICIS ap ON ap.apbi_id = p.pla_apbid
         WHERE p.pla_status = 2
           AND p.pla_updatetime IS NOT NULL
           AND p.pla_updatetime != '0000-00-00 00:00:00'
           AND p.pla_usuario IS NOT NULL
           AND p.pla_usuario != ''"
        . ($apbi_id !== null ? ' AND p.pla_apbid = ?' : '')
    );
    $stmtTotal->execute($apbi_id !== null ? [$apbi_id] : []);
    $total_ocupadas = (int)$stmtTotal->fetchColumn();

    // 2. Count con filtro de horas (para recordsFiltered y stats)
    $stmtCount = $conn->prepare("SELECT COUNT(*) $joinSQL");
    $stmtCount->execute($params);
    $recordsFiltered = (int)$stmtCount->fetchColumn();

    // 3. Promedio de horas (query directa, sin subquery)
    $stmtAvg = $conn->prepare(
        "SELECT ROUND(AVG(TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW())), 1) $joinSQL"
    );
    $stmtAvg->execute($params);
    $promedio_horas = (float)($stmtAvg->fetchColumn() ?? 0);

    // 4. Datos paginados
    $stmtData = $conn->prepare(
        "SELECT
             p.pla_apbid,
             ap.apbi_description,
             p.pla_id,
             p.pla_usuario       AS usuario_app,
             p.pla_updatetime    AS fecha_ocupacion,
             TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW()) AS horas_ocupada,
             ROUND(TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW()) / 24, 1) AS dias_decimal,
             ub.activo           AS usuario_activo,
             ub.inactivohasta
         $joinSQL
         ORDER BY $orderCol $orderDir
         LIMIT ? OFFSET ?"
    );
    // Añadir LIMIT y OFFSET al array de params
    $dataParams   = $params;
    $dataParams[] = $length;
    $dataParams[] = $start;
    $stmtData->execute($dataParams);
    $plazas = $stmtData->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'draw'            => $draw,
        'recordsTotal'    => $recordsFiltered,
        'recordsFiltered' => $recordsFiltered,
        'data'            => $plazas,
        'stats' => [
            'total_ocupadas'  => $total_ocupadas,
            'total_filtradas' => $recordsFiltered,
            'promedio_horas'  => $promedio_horas,
            'horas_limite'    => $horas_limite,
        ],
    ]);

} catch (PDOException $e) {
    error_log('[plazas_ocupadas] PDO error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [],
        'error' => 'Error de base de datos: ' . $e->getMessage(), 'stats' => null
    ]);
}

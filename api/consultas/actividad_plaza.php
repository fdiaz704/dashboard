<?php
// api/consultas/actividad_plaza.php
// Refactorizado para DataTables Server-Side Processing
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

// ── Sub-endpoint: listar plazas disponibles para un aparcabicis ─────────────
if (isset($_GET['get_plazas'])) {
    $apbi_id = isset($_GET['apbi_id']) && $_GET['apbi_id'] !== '' ? (int)$_GET['apbi_id'] : null;
    try {
        if ($apbi_id !== null) {
            $stmt = $conn->prepare(
                "SELECT DISTINCT id_space AS pla_id
                 FROM DATALOG
                 WHERE id_locker = ? AND id_space != '0' AND id_locker != '0'
                 ORDER BY id_space + 0"
            );
            $stmt->execute([$apbi_id]);
        } else {
            $stmt = $conn->query(
                "SELECT DISTINCT id_space AS pla_id
                 FROM DATALOG
                 WHERE id_space != '0' AND id_locker != '0'
                 ORDER BY id_space + 0"
            );
        }
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── Parámetros DataTables ─────────────────────────────────────────────────
$draw   = (int)($_REQUEST['draw']             ?? 1);
$start  = max(0, (int)($_REQUEST['start']     ?? 0));
$length = min(200, max(10, (int)($_REQUEST['length'] ?? 25)));

$orderColIdx = (int)($_REQUEST['order'][0]['column'] ?? 0);
$orderDir    = strtolower($_REQUEST['order'][0]['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';

$columns = [
    0 => 'd.Fecha',
    1 => 'ap.apbi_description',
    2 => 'd.id_space',
    3 => 'd.Usuario_app',
    4 => 'd.Accion',
    5 => 'total',
];
$orderCol = $columns[$orderColIdx] ?? 'd.Fecha';

// ── Filtros externos ──────────────────────────────────────────────────────
$apbi_id      = isset($_REQUEST['apbi_id'])      && $_REQUEST['apbi_id'] !== ''      ? (int)$_REQUEST['apbi_id']      : null;
$pla_id       = isset($_REQUEST['pla_id'])       && $_REQUEST['pla_id'] !== ''       ? trim($_REQUEST['pla_id'])       : null;
$fecha_inicio = trim($_REQUEST['fecha_inicio']   ?? '');
$fecha_fin    = trim($_REQUEST['fecha_fin']      ?? '');
$accion       = trim($_REQUEST['accion']         ?? '');

if (empty($fecha_inicio) || empty($fecha_fin)) {
    // Si no hay fechas, devolvemos vacío para que el front muestre "aplica filtros"
    echo json_encode(['draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [], 'chart' => ['labels' => [], 'datasets' => []]]);
    exit;
}

// Limitar a máximo 90 días para prevenir timeouts
$diff = (strtotime($fecha_fin) - strtotime($fecha_inicio)) / 86400;
if ($diff > 90) {
    echo json_encode([
        'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [],
        'error' => 'El rango de fechas no puede superar 90 días'
    ]);
    exit;
}

try {
    // ── Base WHERE dinámico ───────────────────────────────────────────────
    $baseWhere  = ["d.Fecha BETWEEN ? AND ?", "d.id_space != '0'", "d.id_locker != '0'"];
    $baseParams = [$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59'];

    if ($apbi_id !== null) { $baseWhere[] = 'd.id_locker = ?'; $baseParams[] = $apbi_id; }
    if ($pla_id  !== null) { $baseWhere[] = 'd.id_space  = ?'; $baseParams[] = $pla_id;  }
    if ($accion  !== '')   { $baseWhere[] = 'd.Accion    = ?'; $baseParams[] = $accion;   }

    $whereSQL = implode(' AND ', $baseWhere);

    // ── Subconsulta base (datos agrupados) ────────────────────────────────
    $baseSql = "SELECT
                    DATE(d.Fecha)      AS fecha,
                    TIME(d.Fecha)      AS hora,
                    d.id_locker,
                    ap.apbi_description,
                    d.id_space,
                    d.Usuario_app,
                    d.Accion,
                    COUNT(*)           AS total
                FROM DATALOG d
                LEFT JOIN APARCABICIS ap ON ap.apbi_id = d.id_locker
                WHERE $whereSQL
                  AND d.id_space != '0'
                  AND d.id_locker != '0'
                GROUP BY DATE(d.Fecha), TIME(d.Fecha), d.id_locker, d.id_space, d.Usuario_app, d.Accion";

    // ── Total registros con filtros ───────────────────────────────────────
    $stmtFiltered = $conn->prepare("SELECT COUNT(*) FROM ($baseSql) AS t");
    $stmtFiltered->execute($baseParams);
    $recordsFiltered = (int)$stmtFiltered->fetchColumn();

    // ── Datos paginados ───────────────────────────────────────────────────
    $sql = "$baseSql ORDER BY $orderCol $orderDir LIMIT $length OFFSET $start";
    $stmt = $conn->prepare($sql);
    $stmt->execute($baseParams);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ── Gráfico GLOBAL (sin LIMIT) — Opción A ────────────────────────────
    $stmtAll = $conn->prepare("$baseSql ORDER BY fecha ASC");
    $stmtAll->execute($baseParams);
    $allRows = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

    $chart_by_date = [];
    $acciones_set  = [];
    foreach ($allRows as $r) {
        $fecha  = $r['fecha']; $accion_r = $r['Accion']; $qty = (int)$r['total'];
        $acciones_set[$accion_r] = true;
        $chart_by_date[$fecha]   = $chart_by_date[$fecha] ?? [];
        $chart_by_date[$fecha][$accion_r] = ($chart_by_date[$fecha][$accion_r] ?? 0) + $qty;
    }
    ksort($chart_by_date);
    $chart_labels = array_keys($chart_by_date);
    $colors = ['rgba(37,99,235,.75)','rgba(16,185,129,.75)','rgba(245,158,11,.75)',
               'rgba(239,68,68,.75)','rgba(139,92,246,.75)','rgba(236,72,153,.75)',
               'rgba(20,184,166,.75)','rgba(249,115,22,.75)'];
    $chart_datasets = [];
    $i = 0;
    foreach (array_keys($acciones_set) as $ac) {
        $d = [];
        foreach ($chart_labels as $f) { $d[] = $chart_by_date[$f][$ac] ?? 0; }
        $chart_datasets[] = ['label' => $ac, 'data' => $d,
                             'backgroundColor' => $colors[$i % count($colors)], 'stack' => 'stack1'];
        $i++;
    }

    echo json_encode([
        'draw'            => $draw,
        'recordsTotal'    => $recordsFiltered, // sin filtros base es difícil sin otra query
        'recordsFiltered' => $recordsFiltered,
        'data'            => $rows,
        'chart'           => ['labels' => $chart_labels, 'datasets' => $chart_datasets],
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [],
        'error' => 'Error de base de datos: ' . $e->getMessage()
    ]);
}

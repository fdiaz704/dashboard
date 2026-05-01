<?php
// api/consultas/actividad_usuario.php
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
    3 => 'd.Accion',
    4 => 'total',
];
$orderCol = $columns[$orderColIdx] ?? 'd.Fecha';

// ── Filtros externos ──────────────────────────────────────────────────────
$usuario      = trim($_REQUEST['usuario']      ?? '');
$fecha_inicio = trim($_REQUEST['fecha_inicio'] ?? '');
$fecha_fin    = trim($_REQUEST['fecha_fin']    ?? '');

if (empty($fecha_inicio) || empty($fecha_fin)) {
    echo json_encode(['draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [],
                      'chart' => ['labels' => [], 'datasets' => []], 'info_usuario' => null]);
    exit;
}

// Limitar a máximo 90 días
$diff = (strtotime($fecha_fin) - strtotime($fecha_inicio)) / 86400;
if ($diff > 90) {
    echo json_encode([
        'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [],
        'error' => 'El rango de fechas no puede superar 90 días',
        'chart' => ['labels' => [], 'datasets' => []], 'info_usuario' => null
    ]);
    exit;
}

try {
    // ── Info del usuario en usuarios_bici ─────────────────────────────────
    $info_usuario = null;
    if ($usuario !== '') {
        $stmtUb = $conn->prepare(
            "SELECT activo, inactivohasta, primeraapertura, liberacion, last_activity
             FROM usuarios_bici WHERE correo = ? LIMIT 1"
        );
        $stmtUb->execute([$usuario]);
        $info_usuario = $stmtUb->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ── WHERE dinámico ────────────────────────────────────────────────────
    $baseWhere  = ["d.Fecha BETWEEN ? AND ?", "d.id_space != '0'", "d.id_locker != '0'"];
    $baseParams = [$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59'];

    if ($usuario !== '') {
        $baseWhere[]  = 'd.Usuario_app = ?';
        $baseParams[] = $usuario;
    }

    $whereSQL = implode(' AND ', $baseWhere);

    // ── Subconsulta base ──────────────────────────────────────────────────
    $baseSql = "SELECT
                    DATE(d.Fecha)       AS fecha,
                    TIME(d.Fecha)       AS hora,
                    d.id_locker,
                    ap.apbi_description,
                    d.id_space,
                    d.Accion,
                    COUNT(*)            AS total
                FROM DATALOG d
                LEFT JOIN APARCABICIS ap ON ap.apbi_id = d.id_locker
                WHERE $whereSQL
                GROUP BY DATE(d.Fecha), TIME(d.Fecha), d.id_locker, d.id_space, d.Accion";

    // ── Total con filtros ─────────────────────────────────────────────────
    $stmtFiltered = $conn->prepare("SELECT COUNT(*) FROM ($baseSql) AS t");
    $stmtFiltered->execute($baseParams);
    $recordsFiltered = (int)$stmtFiltered->fetchColumn();

    // ── Datos paginados ───────────────────────────────────────────────────
    $sql  = "$baseSql ORDER BY $orderCol $orderDir LIMIT $length OFFSET $start";
    $stmt = $conn->prepare($sql);
    $stmt->execute($baseParams);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ── Gráfico GLOBAL (Opción A — sin LIMIT) ────────────────────────────
    $stmtAll = $conn->prepare("$baseSql ORDER BY fecha ASC");
    $stmtAll->execute($baseParams);
    $allRows = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

    $chart_by_date = [];
    $acciones_set  = [];
    foreach ($allRows as $r) {
        $fecha   = $r['fecha']; $accion = $r['Accion']; $qty = (int)$r['total'];
        $acciones_set[$accion] = true;
        $chart_by_date[$fecha] = $chart_by_date[$fecha] ?? [];
        $chart_by_date[$fecha][$accion] = ($chart_by_date[$fecha][$accion] ?? 0) + $qty;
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
        'recordsTotal'    => $recordsFiltered,
        'recordsFiltered' => $recordsFiltered,
        'data'            => $rows,
        'info_usuario'    => $info_usuario,
        'chart'           => ['labels' => $chart_labels, 'datasets' => $chart_datasets],
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [],
        'error' => 'Error de base de datos: ' . $e->getMessage(),
        'chart' => ['labels' => [], 'datasets' => []], 'info_usuario' => null
    ]);
}

<?php
// api/consultas/log_estado.php
// Refactorizado para DataTables Server-Side Processing
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../auth/middleware.php';
require_once __DIR__ . '/../../config/database.php';

requerirAutenticacion();
if (!tienePermiso('ver_consultas')) {
    http_response_code(403);
    echo json_encode(['draw' => 0, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [], 'error' => 'Acceso denegado']);
    exit;
}

$conn = getDbConnection();

// ── Parámetros DataTables ─────────────────────────────────────────────────
$draw   = (int)($_REQUEST['draw']             ?? 1);
$start  = max(0, (int)($_REQUEST['start']     ?? 0));
$length = min(200, max(10, (int)($_REQUEST['length'] ?? 25)));

$orderColIdx = (int)($_REQUEST['order'][0]['column'] ?? 2);   // por defecto fecha_evento
$orderDir    = strtolower($_REQUEST['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

// Mapa de columnas (índice DataTables → campo SQL)
$columns = [
    0 => 'usuario_correo',
    1 => 'tipo_evento',
    2 => 'fecha_evento',
    3 => 'observaciones',
    4 => 'fecha_primera_apertura',  // double-duty con motivo_activacion
    5 => 'fecha_liberacion',
    6 => 'tiempo_uso_horas',
    7 => 'tipo_sancion',
    8 => 'duracion_sancion_horas',
    9 => 'fecha_fin_sancion',
];
$orderCol = $columns[$orderColIdx] ?? 'fecha_evento';

// ── Filtros externos ──────────────────────────────────────────────────────
$usuario_correo = trim($_REQUEST['usuario_correo'] ?? '');
$fecha_inicio   = trim($_REQUEST['fecha_inicio']   ?? '');
$fecha_fin      = trim($_REQUEST['fecha_fin']      ?? '');
$tipo_evento    = trim($_REQUEST['tipo_evento']    ?? '');

// ── WHERE dinámico ────────────────────────────────────────────────────────
$where  = ['1=1'];
$params = [];

if ($usuario_correo !== '') {
    $where[]  = 'usuario_correo LIKE ?';
    $params[] = '%' . $usuario_correo . '%';
}
if ($fecha_inicio !== '') {
    $where[]  = 'fecha_evento >= ?';
    $params[] = $fecha_inicio . ' 00:00:00';
}
if ($fecha_fin !== '') {
    $where[]  = 'fecha_evento <= ?';
    $params[] = $fecha_fin . ' 23:59:59';
}
if ($tipo_evento !== '') {
    $where[]  = 'tipo_evento = ?';
    $params[] = $tipo_evento;
}

$whereSQL = implode(' AND ', $where);

try {
    // ── Total sin filtros ─────────────────────────────────────────────────
    $stmtTotal = $conn->query("SELECT COUNT(*) FROM log_estado_usuarios");
    $recordsTotal = (int)$stmtTotal->fetchColumn();

    // ── Total con filtros ─────────────────────────────────────────────────
    $stmtFiltered = $conn->prepare("SELECT COUNT(*) FROM log_estado_usuarios WHERE $whereSQL");
    $stmtFiltered->execute($params);
    $recordsFiltered = (int)$stmtFiltered->fetchColumn();

    // ── Datos paginados ───────────────────────────────────────────────────
    $sql = "SELECT
                id,
                usuario_correo,
                tipo_evento,
                fecha_evento,
                observaciones,
                fecha_primera_apertura,
                fecha_liberacion,
                tiempo_uso_horas,
                tipo_sancion,
                duracion_sancion_horas,
                fecha_fin_sancion,
                fecha_activacion,
                motivo_activacion
            FROM log_estado_usuarios
            WHERE $whereSQL
            ORDER BY $orderCol $orderDir
            LIMIT $length OFFSET $start";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ── Formatear campos derivados ────────────────────────────────────────
    foreach ($rows as &$row) {
        // Duración en texto
        $h = $row['tiempo_uso_horas'] !== null ? (int)$row['tiempo_uso_horas'] : null;
        $row['tiempo_uso_fmt'] = ($h !== null && $h > 0) ? "{$h} h" : null;

        // Para ACTIVACION, col "1ª apertura / motivo" usa motivo_activacion
        $row['col_apertura_motivo'] = $row['tipo_evento'] === 'INACTIVACION'
            ? $row['fecha_primera_apertura']
            : $row['motivo_activacion'];
    }
    unset($row);

    echo json_encode([
        'draw'            => $draw,
        'recordsTotal'    => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data'            => $rows,
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'draw'            => $draw,
        'recordsTotal'    => 0,
        'recordsFiltered' => 0,
        'data'            => [],
        'error'           => 'Error de base de datos: ' . $e->getMessage()
    ]);
}

<?php
/**
 * api/analytics/resumen_data.php
 * Motor de analítica Resumen — Implementación PHP nativa.
 * Queries directas a DATALOG, PLAZAS y APARCABICIS.
 * Genera JSON compatible con Plotly.js.
 *
 * GET params:
 *   date_from  YYYY-MM-DD  (default: primer día del mes actual)
 *   date_to    YYYY-MM-DD  (default: hoy)
 *   force      1           (ignora caché y regenera)
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!tienePermiso('ver_analitica')) {
    http_response_code(403);
    echo json_encode(['error' => 'Acceso denegado']); exit;
}
require_once __DIR__ . '/../../config/database.php';

// ── Parámetros ────────────────────────────────────────────────────────────────
$date_from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_from'] ?? '') ? $_GET['date_from'] : date('Y-m-01');
$date_to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_to']   ?? '') ? $_GET['date_to']   : date('Y-m-d');
$force     = !empty($_GET['force']);

if ($date_from > $date_to) { [$date_from, $date_to] = [$date_to, $date_from]; }

// ── Caché ─────────────────────────────────────────────────────────────────────
$cache_dir  = dirname(__DIR__, 2) . '/modules/analytics/cache';
$cache_file = "$cache_dir/resumen_{$date_from}_{$date_to}.json";
$cache_ttl  = 3600; // 1 hora

if (!$force && file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_ttl) {
    $cached = json_decode(file_get_contents($cache_file), true);
    if ($cached && empty($cached['error'])) {
        $cached['_cache'] = true;
        echo json_encode($cached); exit;
    }
}

// ── Helpers ───────────────────────────────────────────────────────────────────
$conn = getDbConnection();
$dt_from_full = $date_from . ' 00:00:00';
$dt_to_full   = $date_to   . ' 23:59:59';

// Período anterior (misma duración)
$dias_periodo = (int)((strtotime($date_to) - strtotime($date_from)) / 86400) + 1;
$dt_prev_to   = date('Y-m-d', strtotime($date_from) - 86400);
$dt_prev_from = date('Y-m-d', strtotime($dt_prev_to) - ($dias_periodo - 1) * 86400);

$ACCIONES_USO    = "('Registro con apertura','Apertura simple')";
$ACCIONES_TODAS  = "('Registro con apertura','Apertura simple','Reserva de plaza')";
// Nota: AdminR3recymed no genera acciones de uso en DATALOG;
// el filtro se aplica en PLAZAS para excluir plazas en mantenimiento.

try {

// ════════════════════════════════════════════════════════════════════════════
// 1. KPIs — Período actual
// ════════════════════════════════════════════════════════════════════════════
$stmt = $conn->prepare("
    SELECT
        COUNT(*)                                                              AS usos_totales,
        COUNT(DISTINCT Usuario_app)                                           AS usuarios_activos,
        SUM(CASE WHEN Accion = 'Registro con apertura' THEN 1 ELSE 0 END)    AS registros_nuevos,
        SUM(CASE WHEN Accion = 'Reserva de plaza'      THEN 1 ELSE 0 END)    AS reservas
    FROM DATALOG
    WHERE Accion IN ('Registro con apertura','Apertura simple','Reserva de plaza')
      AND Fecha BETWEEN ? AND ?
      AND id_space  != '0' AND id_locker != '0'
");
$stmt->execute([$dt_from_full, $dt_to_full]);
$curr = $stmt->fetch(PDO::FETCH_ASSOC);

// Período anterior
$stmt->execute([$dt_prev_from . ' 00:00:00', $dt_prev_to . ' 23:59:59']);
$prev = $stmt->fetch(PDO::FETCH_ASSOC);

// Capacidad instalada
$cap_row = $conn->query("SELECT SUM(apbi_capacity) AS cap_total, COUNT(*) AS num_parkings FROM APARCABICIS")->fetch(PDO::FETCH_ASSOC);
$cap_total = (int)($cap_row['cap_total'] ?? 1) ?: 1;

// Ocupación actual desde PLAZAS (tiempo real).
// Se excluyen plazas asignadas a AdminR3recymed (mantenimiento/bloqueo).
$ocup_row = $conn->query("
    SELECT
        COUNT(*)                                                               AS total_plazas,
        SUM(CASE WHEN pla_status = 2 THEN 1 ELSE 0 END)                       AS ocupadas,
        ROUND(SUM(CASE WHEN pla_status IN (1,2) THEN 1 ELSE 0 END)
              * 100.0 / NULLIF(COUNT(*), 0), 1)                                AS ocup_pct
    FROM PLAZAS
    WHERE pla_apbid > 0
      AND (pla_usuario IS NULL OR pla_usuario != 'AdminR3recymed')
")->fetch(PDO::FETCH_ASSOC);

// Plazas actualmente en mantenimiento/bloqueo (asignadas a AdminR3recymed)
$mant_row = $conn->query("
    SELECT
        COUNT(*)                                                               AS total,
        SUM(CASE WHEN pla_status = 1 THEN 1 ELSE 0 END)                       AS bloqueadas,
        SUM(CASE WHEN pla_status = 2 THEN 1 ELSE 0 END)                       AS en_uso_mant
    FROM PLAZAS
    WHERE pla_usuario = 'AdminR3recymed'
      AND pla_apbid > 0
")->fetch(PDO::FETCH_ASSOC);

// Ocupación media histórica proxy: plazas activas/día promedio
$ocup_hist = $conn->prepare("
    SELECT ROUND(AVG(plazas_dia) * 100.0 / ?, 1) AS ocup_media_hist
    FROM (
        SELECT DATE(Fecha) AS dia,
               COUNT(DISTINCT CONCAT(id_locker,'-',id_space)) AS plazas_dia
        FROM DATALOG
        WHERE Accion IN ('Registro con apertura','Apertura simple')
          AND Fecha BETWEEN ? AND ?
          AND id_space != '0' AND id_locker != '0'
        GROUP BY DATE(Fecha)
    ) d
");
$ocup_hist->execute([$cap_total, $dt_from_full, $dt_to_full]);
$ocup_hist_row = $ocup_hist->fetch(PDO::FETCH_ASSOC);

// Calcular métricas derivadas
$usos      = (int)($curr['usos_totales']    ?? 0);
$usos_p    = (int)($prev['usos_totales']    ?? 0);
$reservas  = (int)($curr['reservas']         ?? 0);
$usuarios  = (int)($curr['usuarios_activos'] ?? 0);
$reg_nvo   = (int)($curr['registros_nuevos'] ?? 0);
$aperturas = $usos - $reservas;
$variacion   = $usos_p > 0 ? round(($usos - $usos_p) / $usos_p * 100, 1) : null;
$rotacion    = round($usos / $cap_total, 2);
$conversion  = $reservas > 0 ? round($aperturas / $reservas * 100, 1) : 0.0;
$abandono    = $reservas > 0 ? max(round((1 - $aperturas / $reservas) * 100, 1), 0.0) : 0.0;

$kpis = [
    'usos_totales'             => $usos,
    'variacion_pct'            => $variacion,
    'ocupacion_actual_pct'     => (float)($ocup_row['ocup_pct']            ?? 0),
    'ocupacion_media_pct'      => (float)($ocup_hist_row['ocup_media_hist'] ?? 0),
    'rotacion'                 => $rotacion,
    'usuarios_activos'         => $usuarios,
    'registros_nuevos'         => $reg_nvo,
    'reservas'                 => $reservas,
    'conversion_pct'           => $conversion,
    'abandono_pct'             => $abandono,
    'capacidad_total'          => $cap_total,
    'num_parkings'             => (int)($cap_row['num_parkings'] ?? 0),
    'plazas_mantenimiento'     => (int)($mant_row['total']       ?? 0),
    'plazas_mant_bloqueadas'   => (int)($mant_row['bloqueadas']  ?? 0),
    'plazas_mant_en_uso'       => (int)($mant_row['en_uso_mant'] ?? 0),
    'periodo_dias'             => $dias_periodo,
    'generado_en'              => date('c'),
];

// ════════════════════════════════════════════════════════════════════════════
// 2. Gráfico EVOLUCIÓN — línea temporal diaria
// ════════════════════════════════════════════════════════════════════════════
$evo_stmt = $conn->prepare("
    SELECT
        DATE(Fecha)                                                            AS fecha,
        COUNT(*)                                                               AS usos,
        SUM(CASE WHEN Accion = 'Registro con apertura' THEN 1 ELSE 0 END)     AS registros
    FROM DATALOG
    WHERE Accion IN ('Registro con apertura','Apertura simple')
      AND Fecha BETWEEN ? AND ?
      AND id_space != '0' AND id_locker != '0'
    GROUP BY DATE(Fecha)
    ORDER BY fecha ASC
");
$evo_stmt->execute([$dt_from_full, $dt_to_full]);
$evo_rows = $evo_stmt->fetchAll(PDO::FETCH_ASSOC);

$fechas    = array_column($evo_rows, 'fecha');
$usos_evo  = array_map('intval', array_column($evo_rows, 'usos'));
$reg_evo   = array_map('intval', array_column($evo_rows, 'registros'));

$evolucion = [
    'data' => [
        [
            'x' => $fechas, 'y' => $usos_evo,
            'type' => 'scatter', 'mode' => 'lines+markers',
            'name' => 'Total usos',
            'line'   => ['color' => '#A31D31', 'width' => 3],
            'marker' => ['size' => 5, 'color' => '#A31D31'],
            'fill'   => 'tozeroy', 'fillcolor' => 'rgba(163,29,49,0.08)',
        ],
        [
            'x' => $fechas, 'y' => $reg_evo,
            'type' => 'scatter', 'mode' => 'lines',
            'name' => 'Registros nuevos',
            'line' => ['color' => '#2563EB', 'width' => 2, 'dash' => 'dot'],
        ],
    ],
    'layout' => [
        'margin'      => ['t' => 10, 'b' => 40, 'l' => 40, 'r' => 10],
        'xaxis'       => ['showgrid' => false, 'zeroline' => false],
        'yaxis'       => ['showgrid' => true, 'gridcolor' => '#f0f0f0', 'zeroline' => false, 'title' => 'Usos'],
        'legend'      => ['orientation' => 'h', 'y' => -0.2],
        'hovermode'   => 'x unified',
        'paper_bgcolor' => 'rgba(0,0,0,0)',
        'plot_bgcolor'  => 'rgba(0,0,0,0)',
        'font' => ['family' => 'Inter,system-ui,sans-serif', 'size' => 12],
    ],
];

// ════════════════════════════════════════════════════════════════════════════
// 3. Gráfico HEATMAP — usos por hora × día de semana
// ════════════════════════════════════════════════════════════════════════════
$heat_stmt = $conn->prepare("
    SELECT
        HOUR(Fecha)       AS hora,
        DAYOFWEEK(Fecha)  AS dia_semana,
        COUNT(*)          AS usos
    FROM DATALOG
    WHERE Accion IN ('Registro con apertura','Apertura simple')
      AND Fecha BETWEEN ? AND ?
      AND id_space != '0' AND id_locker != '0'
    GROUP BY HOUR(Fecha), DAYOFWEEK(Fecha)
");
$heat_stmt->execute([$dt_from_full, $dt_to_full]);
$heat_rows = $heat_stmt->fetchAll(PDO::FETCH_ASSOC);

// Matriz 7×24: días (Lun-Dom) × horas (0-23)
$DIAS    = ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];
$dia_map = [2=>'Lun',3=>'Mar',4=>'Mié',5=>'Jue',6=>'Vie',7=>'Sáb',1=>'Dom'];
$matriz  = array_fill_keys($DIAS, array_fill(0, 24, 0));
foreach ($heat_rows as $r) {
    $d = $dia_map[(int)$r['dia_semana']] ?? 'Lun';
    $h = (int)$r['hora'];
    if ($h >= 0 && $h < 24) $matriz[$d][$h] = (int)$r['usos'];
}
$z     = array_values($matriz);
$horas = array_map(fn($h) => str_pad($h, 2, '0', STR_PAD_LEFT) . 'h', range(0, 23));

$heatmap = [
    'data' => [[
        'type'          => 'heatmap',
        'z'             => $z,
        'x'             => $horas,
        'y'             => $DIAS,
        'colorscale'    => 'Viridis',
        'showscale'     => true,
        'hovertemplate' => '%{y} %{x}: <b>%{z} usos</b><extra></extra>',
    ]],
    'layout' => [
        'margin'        => ['t' => 10, 'b' => 40, 'l' => 50, 'r' => 10],
        'xaxis'         => ['side' => 'bottom', 'title' => 'Hora del día'],
        'yaxis'         => ['autorange' => 'reversed'],
        'paper_bgcolor' => 'rgba(0,0,0,0)',
        'plot_bgcolor'  => 'rgba(0,0,0,0)',
        'font' => ['family' => 'Inter,system-ui,sans-serif', 'size' => 11],
    ],
];

// ════════════════════════════════════════════════════════════════════════════
// 4. Gráfico RANKING — Top BiciParkings por usos
// ════════════════════════════════════════════════════════════════════════════
$rank_stmt = $conn->prepare("
    SELECT
        a.apbi_description                          AS nombre,
        COUNT(*)                                    AS usos,
        COUNT(DISTINCT d.Usuario_app)               AS usuarios,
        ROUND(COUNT(*) / NULLIF(a.apbi_capacity,0), 2) AS rotacion
    FROM DATALOG d
    JOIN APARCABICIS a ON a.apbi_id = d.id_locker
    WHERE d.Accion IN ('Registro con apertura','Apertura simple')
      AND d.Fecha BETWEEN ? AND ?
      AND d.id_space != '0' AND d.id_locker != '0'
    GROUP BY d.id_locker, a.apbi_description, a.apbi_capacity
    ORDER BY usos DESC
    LIMIT 10
");
$rank_stmt->execute([$dt_from_full, $dt_to_full]);
$rank_rows = $rank_stmt->fetchAll(PDO::FETCH_ASSOC);

// Invertir para que el mayor quede arriba en barra horizontal
$rank_rows_rev = array_reverse($rank_rows);
$n = max(count($rank_rows_rev), 1);
$nombres_rank  = array_column($rank_rows_rev, 'nombre');
$usos_rank     = array_map('intval', array_column($rank_rows_rev, 'usos'));
$colors_rank   = array_map(function($i) use ($n) {
    $t = $i / $n;
    $r = (int)(163 + $t * 50);
    $g = (int)(29  + $t * 30);
    $b = (int)(49  + $t * 150);
    $a = round(0.6 + $t * 0.4, 2);
    return "rgba($r,$g,$b,$a)";
}, range(0, $n - 1));

$ranking = [
    'data' => [[
        'type'          => 'bar',
        'orientation'   => 'h',
        'x'             => $usos_rank,
        'y'             => $nombres_rank,
        'marker'        => ['color' => $colors_rank],
        'hovertemplate' => '<b>%{y}</b><br>Usos: %{x}<extra></extra>',
    ]],
    'layout' => [
        'margin'        => ['t' => 10, 'b' => 40, 'l' => 160, 'r' => 20],
        'xaxis'         => ['title' => 'Usos', 'showgrid' => true, 'gridcolor' => '#f0f0f0'],
        'yaxis'         => ['showgrid' => false],
        'paper_bgcolor' => 'rgba(0,0,0,0)',
        'plot_bgcolor'  => 'rgba(0,0,0,0)',
        'font' => ['family' => 'Inter,system-ui,sans-serif', 'size' => 11],
    ],
    'table' => array_map(fn($r) => [
        'nombre'   => $r['nombre'],
        'usos'     => (int)$r['usos'],
        'rotacion' => (float)($r['rotacion'] ?? 0),
    ], $rank_rows),
];

// ════════════════════════════════════════════════════════════════════════════
// Respuesta final
// ════════════════════════════════════════════════════════════════════════════
$result = [
    'kpis'      => $kpis,
    'evolucion' => $evolucion,
    'heatmap'   => $heatmap,
    'ranking'   => $ranking,
    '_cache'    => false,
];

// Escribir caché
if (!is_dir($cache_dir)) @mkdir($cache_dir, 0775, true);
file_put_contents($cache_file, json_encode($result, JSON_UNESCAPED_UNICODE));

echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de BD: ' . $e->getMessage()]);
}

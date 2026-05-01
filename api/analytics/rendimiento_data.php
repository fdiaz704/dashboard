<?php
/**
 * api/analytics/rendimiento_data.php
 * Datos de la vista Rendimiento — comparativa eficiencia por BiciParking.
 * Fuente: DATALOG + PLAZAS + APARCABICIS (sin tablas analytics_* inexistentes).
 *
 * GET params:
 *   date_from  YYYY-MM-DD
 *   date_to    YYYY-MM-DD
 *   force      1  (ignora caché)
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!tienePermiso('ver_analitica')) {
    http_response_code(403);
    echo json_encode(['error' => 'Acceso denegado']); exit;
}
require_once __DIR__ . '/../../config/database.php';

$date_from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_from'] ?? '') ? $_GET['date_from'] : date('Y-m-01');
$date_to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_to']   ?? '') ? $_GET['date_to']   : date('Y-m-d');
$force     = !empty($_GET['force']);
if ($date_from > $date_to) { [$date_from, $date_to] = [$date_to, $date_from]; }

// Caché
$cache_dir  = dirname(__DIR__, 2) . '/modules/analytics/cache';
$cache_file = "$cache_dir/rendimiento_{$date_from}_{$date_to}.json";
if (!$force && file_exists($cache_file) && (time() - filemtime($cache_file)) < 3600) {
    $c = json_decode(file_get_contents($cache_file), true);
    if ($c && empty($c['error'])) { $c['_cache'] = true; echo json_encode($c); exit; }
}

$conn      = getDbConnection();
$dt_from   = $date_from . ' 00:00:00';
$dt_to     = $date_to   . ' 23:59:59';
$dias      = max((int)((strtotime($date_to) - strtotime($date_from)) / 86400) + 1, 1);

try {

// ── 1. Datos por BiciParking ─────────────────────────────────────────────────
$stmt = $conn->prepare("
    SELECT
        a.apbi_id                                                                AS id,
        a.apbi_description                                                       AS nombre,
        a.apbi_capacity                                                          AS capacidad,

        -- Usos totales del período
        COUNT(CASE WHEN d.Accion IN ('Registro con apertura','Apertura simple')
                   THEN 1 END)                                                   AS usos,

        -- Rotación = usos / capacidad
        ROUND(
            COUNT(CASE WHEN d.Accion IN ('Registro con apertura','Apertura simple')
                       THEN 1 END)
            / NULLIF(a.apbi_capacity, 0)
        , 2)                                                                     AS rotacion,

        -- Ocupación media proxy: plaza-días activos / (capacidad * días)
        ROUND(
            COUNT(DISTINCT CASE
                WHEN d.Accion IN ('Registro con apertura','Apertura simple')
                THEN CONCAT(DATE(d.Fecha), '-', d.id_space) END)
            * 100.0
            / NULLIF(a.apbi_capacity * ?, 0)
        , 1)                                                                     AS ocup_media_pct,

        -- Reservas del período
        COUNT(CASE WHEN d.Accion = 'Reserva de plaza' THEN 1 END)               AS reservas,

        -- Usuarios distintos
        COUNT(DISTINCT CASE
            WHEN d.Accion IN ('Registro con apertura','Apertura simple')
            THEN d.Usuario_app END)                                              AS usuarios_unicos

    FROM APARCABICIS a
    LEFT JOIN DATALOG d
          ON  d.id_locker = a.apbi_id
          AND d.Fecha BETWEEN ? AND ?
          AND d.id_space  != '0'
          AND d.id_locker != '0'
    GROUP BY a.apbi_id, a.apbi_description, a.apbi_capacity
    ORDER BY rotacion DESC
");
$stmt->execute([$dias, $dt_from, $dt_to]);
$parkings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── 2. Ocupación actual por BiciParking (tiempo real desde PLAZAS) ──────────────
// Se excluyen plazas asignadas a AdminR3recymed (estado mantenimiento/bloqueo).
$ocup_rows = $conn->query("
    SELECT
        pla_apbid AS bid,
        ROUND(SUM(CASE WHEN pla_status IN (1,2) THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(*), 0), 1) AS ocup_actual
    FROM PLAZAS
    WHERE pla_apbid > 0
      AND (pla_usuario IS NULL OR pla_usuario != 'AdminR3recymed')
    GROUP BY pla_apbid
")->fetchAll(PDO::FETCH_KEY_PAIR); // bid => ocup_actual

// ── 3. Enriquecer y construir tabla ─────────────────────────────────────────
$tabla = [];
foreach ($parkings as &$p) {
    $p['usos']         = (int)($p['usos']         ?? 0);
    $p['rotacion']     = (float)($p['rotacion']   ?? 0);
    $p['ocup_media']   = (float)($p['ocup_media_pct'] ?? 0);
    $p['ocup_actual']  = (float)($ocup_rows[$p['id']] ?? 0);
    $p['capacidad']    = (int)($p['capacidad']    ?? 0);
    $p['reservas']     = (int)($p['reservas']     ?? 0);
    $p['usuarios']     = (int)($p['usuarios_unicos'] ?? 0);

    // Badge de acción recomendada
    if ($p['ocup_media'] > 85 && $p['rotacion'] < 1) {
        $p['badge'] = ['label' => 'Revisar Estancias', 'clase' => 'warning'];
    } elseif ($p['ocup_media'] > 80 && $p['rotacion'] >= 1) {
        $p['badge'] = ['label' => 'Alto Rendimiento',  'clase' => 'success'];
    } elseif ($p['ocup_media'] < 15) {
        $p['badge'] = ['label' => 'Infrautilizado',    'clase' => 'secondary'];
    } elseif ($p['ocup_media'] > 50 && $p['rotacion'] < 0.5) {
        $p['badge'] = ['label' => 'Posible Bloqueo',   'clase' => 'danger'];
    } else {
        $p['badge'] = ['label' => 'Normal',             'clase' => 'light'];
    }

    $tabla[] = [
        'parking_id'   => (int)$p['id'],
        'nombre'       => $p['nombre'],
        'capacidad'    => $p['capacidad'],
        'ocup_media'   => $p['ocup_media'],
        'ocup_actual'  => $p['ocup_actual'],
        'rotacion'     => $p['rotacion'],
        'usos'         => $p['usos'],
        'usuarios'     => $p['usuarios'],
        'badge'        => $p['badge'],
    ];
}
unset($p);

// ── 4. Métricas de diagnóstico ───────────────────────────────────────────────
$saturados     = count(array_filter($parkings, fn($p) => $p['ocup_media'] > 85));
$infrautil     = count(array_filter($parkings, fn($p) => $p['ocup_media'] < 15));
$mvp           = $parkings[0] ?? null; // ya viene ORDER BY rotacion DESC

$mean_ocup = count($parkings) ? array_sum(array_column($parkings, 'ocup_media')) / count($parkings) : 50;
$mean_rot  = count($parkings) ? array_sum(array_column($parkings, 'rotacion'))  / count($parkings) : 1;

// ── 5. Gráfico Dispersión Plotly ─────────────────────────────────────────────
$nombres  = array_column($parkings, 'nombre');
$x_ocup   = array_column($parkings, 'ocup_media');   // Eje X
$y_rot    = array_column($parkings, 'rotacion');      // Eje Y
$cap      = array_column($parkings, 'capacidad');
$usos_arr = array_column($parkings, 'usos');
$usuarios_arr = array_column($parkings, 'usuarios');

// Tamaño de marcador proporcional a capacidad (rango 10-45)
$max_cap = max(array_merge($cap, [1]));
$sizes   = array_map(fn($c) => max(10, min(45, 10 + ($c / $max_cap) * 35)), $cap);

// Color basado en rotación: escala azul→naranja→rojo
$max_rot = max(array_merge($y_rot, [0.01]));
$colors  = array_map(function($r) use ($max_rot) {
    $t = min($r / $max_rot, 1.0);
    // interpolación: frío (azul #2563EB) → medio (naranja #F97316) → caliente (granate #A31D31)
    if ($t < 0.5) {
        $tt = $t * 2;
        $r2 = (int)(37  + $tt * (249 - 37));
        $g2 = (int)(99  + $tt * (115 - 99));
        $b2 = (int)(235 + $tt * (22  - 235));
    } else {
        $tt = ($t - 0.5) * 2;
        $r2 = (int)(249 + $tt * (163 - 249));
        $g2 = (int)(115 + $tt * (29  - 115));
        $b2 = (int)(22  + $tt * (49  - 22));
    }
    return "rgb($r2,$g2,$b2)";
}, $y_rot);

// Hovertemplate
$hover = array_map(fn($n, $o, $r, $u, $us) =>
    "<b>$n</b><br>Ocupación: $o %<br>Rotación: {$r}x<br>Usos: $u<br>Usuarios únicos: $us<extra></extra>",
    $nombres, $x_ocup, $y_rot, $usos_arr, $usuarios_arr
);

$scatter = [
    'data' => [[
        'type'            => 'scatter',
        'mode'            => 'markers',
        'x'               => $x_ocup,
        'y'               => $y_rot,
        'text'            => $nombres,
        'hovertemplate'   => $hover,
        'marker' => [
            'size'        => $sizes,
            'color'       => $colors,
            'line'        => ['color' => 'white', 'width' => 1.5],
            'opacity'     => 0.88,
        ],
    ]],
    'layout' => [
        'margin'  => ['t' => 40, 'b' => 60, 'l' => 60, 'r' => 20],
        'xaxis'   => [
            'title'     => 'Ocupación Media (%)',
            'range'     => [0, max(100, max($x_ocup) + 10)],
            'showgrid'  => true, 'gridcolor' => '#f0f0f0', 'zeroline' => false,
        ],
        'yaxis'   => [
            'title'     => 'Rotación (usos/plaza)',
            'showgrid'  => true, 'gridcolor' => '#f0f0f0', 'zeroline' => false,
        ],
        'shapes'  => [
            // Línea vertical: media de ocupación (divide alto/bajo)
            ['type' => 'line', 'x0' => $mean_ocup, 'x1' => $mean_ocup,
             'y0' => 0, 'y1' => 1, 'yref' => 'paper',
             'line' => ['color' => 'rgba(100,100,100,0.4)', 'width' => 1.5, 'dash' => 'dash']],
            // Línea horizontal: media de rotación
            ['type' => 'line', 'y0' => $mean_rot, 'y1' => $mean_rot,
             'x0' => 0, 'x1' => 1, 'xref' => 'paper',
             'line' => ['color' => 'rgba(100,100,100,0.4)', 'width' => 1.5, 'dash' => 'dash']],
        ],
        'annotations' => [
            ['x' => $mean_ocup + 2, 'y' => 1, 'yref' => 'paper',
             'text' => 'Media red', 'showarrow' => false,
             'font' => ['size' => 10, 'color' => '#9ca3af']],
        ],
        'paper_bgcolor' => 'rgba(0,0,0,0)',
        'plot_bgcolor'  => 'rgba(0,0,0,0)',
        'font' => ['family' => 'Inter,system-ui,sans-serif', 'size' => 11],
        'hovermode' => 'closest',
    ],
    'medias' => ['ocup' => round($mean_ocup, 1), 'rot' => round($mean_rot, 2)],
];

// ── Respuesta ────────────────────────────────────────────────────────────────
$result = [
    'diagnostico' => [
        'saturados'  => $saturados,
        'infrautil'  => $infrautil,
        'mvp'        => $mvp ? ['nombre' => $mvp['nombre'], 'rotacion' => $mvp['rotacion']] : null,
        'total_parkings' => count($parkings),
    ],
    'scatter' => $scatter,
    'tabla'   => $tabla,
    '_cache'  => false,
    'generado_en' => date('c'),
];

if (!is_dir($cache_dir)) @mkdir($cache_dir, 0775, true);
file_put_contents($cache_file, json_encode($result, JSON_UNESCAPED_UNICODE));
echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de BD: ' . $e->getMessage()]);
}

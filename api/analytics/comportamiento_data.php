<?php
/**
 * api/analytics/comportamiento_data.php
 * Duración de estancias, embudo y fricción — PHP nativo.
 * FIX: agregados anidados resueltos con subqueries.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!tienePermiso('ver_analitica')) { http_response_code(403); echo json_encode(['error'=>'Acceso denegado']); exit; }
require_once __DIR__ . '/../../config/database.php';

$df    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_from']??'') ? $_GET['date_from'] : date('Y-m-01');
$dt    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_to']  ??'') ? $_GET['date_to']   : date('Y-m-d');
$force = !empty($_GET['force']);
if ($df > $dt) [$df,$dt] = [$dt,$df];

$cdir  = dirname(__DIR__,2).'/modules/analytics/cache';
$cfile = "$cdir/comportamiento_{$df}_{$dt}.json";
if (!$force && file_exists($cfile) && (time()-filemtime($cfile))<3600) {
    $c = json_decode(file_get_contents($cfile),true);
    if ($c && empty($c['error'])) { $c['_cache']=true; echo json_encode($c); exit; }
}

$conn = getDbConnection();
$from = $df.' 00:00:00';
$to   = $dt.' 23:59:59';

// ── 0. Intento de motor Python (Opción C híbrida) ─────────────────────────────
$python_path = 'C:/Users/fdiaz/AppData/Local/Programs/Python/Python313/python.exe';
$script_path = dirname(__DIR__,2).'/modules/analytics/scripts/analytics_engine.py';
if (file_exists($python_path) && file_exists($script_path)) {
    $cmd = escapeshellcmd($python_path) . " " . escapeshellarg($script_path) . " --mode=comportamiento --date_from=" . escapeshellarg($df) . " --date_to=" . escapeshellarg($dt);
    $py_out = shell_exec($cmd);
    if ($py_out) {
        $py_data = json_decode($py_out, true);
        if ($py_data && empty($py_data['error']) && !empty($py_data['python_engine'])) {
            $py_kpis = $py_data['kpis'];
            $py_tramos = $py_data['tramos_count'] ?? [];
            // Flag para que el resto del script sepa que usar
            $use_python = true;
        }
    }
}
$use_python = $use_python ?? false;

// SQL compartida: subquery que calcula diff_h por sesión
// (una fila por apertura-inicio con la diferencia hasta la siguiente apertura del mismo espacio)
$SQL_DUR_INNER = "
    SELECT
        d1.id_locker,
        d1.id_space,
        d1.Fecha                                      AS fecha_inicio,
        a.apbi_description                            AS nombre_parking,
        TIMESTAMPDIFF(HOUR, d1.Fecha, MIN(d2.Fecha)) AS diff_h
    FROM DATALOG d1
    LEFT JOIN DATALOG d2
          ON  d2.id_locker   = d1.id_locker
          AND d2.id_space    = d1.id_space
          AND d2.Fecha        > d1.Fecha
          AND d2.Accion       = 'Registro con apertura'
          AND d2.Usuario_app != 'AdminR3recymed'
    JOIN APARCABICIS a ON a.apbi_id = d1.id_locker
    WHERE d1.Accion       = 'Registro con apertura'
      AND d1.Fecha        BETWEEN ? AND ?
      AND d1.id_space    != '0'
      AND d1.id_locker   != '0'
      AND d1.Usuario_app != 'AdminR3recymed'
    GROUP BY d1.id_locker, d1.id_space, d1.Fecha, a.apbi_description
    HAVING MIN(d2.Fecha) IS NOT NULL
";

try {

if ($use_python) {
    $usuarios   = $py_kpis['usuarios_unicos'];
    $frecuencia = $py_kpis['frecuencia_media'];
    $tasa_exito = $py_kpis['tasa_exito_pct'];
    $u_apertura = $py_kpis['u_apertura'];
    $u_con_reserva = $py_kpis['u_con_reserva'];
    $u_recurrentes = $py_kpis['u_recurrentes'];
} else {
    $kpi_stmt = $conn->prepare("
        SELECT
            COUNT(DISTINCT Usuario_app)                                              AS usuarios_unicos,
            COUNT(CASE WHEN Accion IN ('Registro con apertura','Apertura simple')
                       THEN 1 END)                                                   AS usos_totales,
            COUNT(DISTINCT CASE WHEN Accion  = 'Registro con apertura'
                                THEN Usuario_app END)                                AS usuarios_apertura,
            COUNT(DISTINCT CASE WHEN Accion  = 'Apertura simple'
                                THEN Usuario_app END)                                AS usuarios_recurrentes,
            COUNT(DISTINCT CASE WHEN Accion  = 'Reserva de plaza'
                                THEN Usuario_app END)                                AS usuarios_con_reserva
        FROM DATALOG
        WHERE Accion IN ('Registro con apertura','Apertura simple','Reserva de plaza')
          AND Fecha BETWEEN ? AND ?
          AND id_space != '0' AND id_locker != '0'
          AND Usuario_app != 'AdminR3recymed'
    ");
    $kpi_stmt->execute([$from, $to]);
    $kpi = $kpi_stmt->fetch(PDO::FETCH_ASSOC);

    $usuarios   = (int)($kpi['usuarios_unicos']    ?? 0);
    $usos       = (int)($kpi['usos_totales']       ?? 0);
    $u_apertura = (int)($kpi['usuarios_apertura']  ?? 0);
    $frecuencia = $usuarios > 0 ? round($usos / $usuarios, 2) : 0;
    $tasa_exito = $usuarios  > 0 ? round($u_apertura / $usuarios * 100, 1) : 0;
}

if ($use_python) {
    $total_ses      = $py_kpis['total_sesiones'];
    $estancia_med_h = $py_kpis['estancia_media_h'];
    $pct_largas     = $py_kpis['pct_largas_24h'];
} else {
    $stats_stmt = $conn->prepare("
        SELECT
            AVG(diff_h)                                              AS avg_horas,
            COUNT(*)                                                 AS sesiones,
            SUM(CASE WHEN diff_h >= 24  THEN 1 ELSE 0 END)          AS largas_24h,
            SUM(CASE WHEN diff_h >= 168 THEN 1 ELSE 0 END)          AS largas_7d
        FROM ($SQL_DUR_INNER) dur
    ");
    $stats_stmt->execute([$from, $to]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

    $total_ses      = (int)($stats['sesiones']  ?? 0);
    $estancia_med_h = $total_ses > 0 ? round((float)($stats['avg_horas'] ?? 0), 1) : null;
    $largas_24      = (int)($stats['largas_24h'] ?? 0);
    $pct_largas     = $total_ses > 0 ? round($largas_24 / $total_ses * 100, 1) : 0;
}

$TRAMOS_ORDER = ['<2h','2-8h','8-24h','1-7d','>7d'];
$TRAMOS_LABEL = ['<2h','2-8h','8-24h','>24h (1-7d)','>7d'];
$tramos_map   = array_fill_keys($TRAMOS_ORDER, 0);

if ($use_python) {
    foreach ($py_tramos as $tramo => $count) {
        if (isset($tramos_map[$tramo])) $tramos_map[$tramo] = (int)$count;
    }
} else {
    $tramos_stmt = $conn->prepare("
        SELECT
            CASE
                WHEN diff_h <   2  THEN '<2h'
                WHEN diff_h <   8  THEN '2-8h'
                WHEN diff_h <  24  THEN '8-24h'
                WHEN diff_h < 168  THEN '1-7d'
                ELSE '>7d'
            END                    AS tramo,
            COUNT(*)               AS sesiones
        FROM ($SQL_DUR_INNER) dur
        GROUP BY tramo
    ");
    $tramos_stmt->execute([$from, $to]);
    $tramos_raw = $tramos_stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($tramos_raw as $r) {
        if (isset($tramos_map[$r['tramo']])) $tramos_map[$r['tramo']] = (int)$r['sesiones'];
    }
}

$vals   = []; $colors = []; $hovers = [];
foreach ($TRAMOS_ORDER as $i => $tk) {
    $s       = $tramos_map[$tk];
    $pct     = $total_ses > 0 ? round($s/$total_ses*100,1) : 0;
    $vals[]   = $s;
    $lbl      = $TRAMOS_LABEL[$i];
    $colors[] = ($tk === '1-7d' || $tk === '>7d') ? '#A31D31' : '#4D4D4D';
    $hovers[] = "<b>$lbl</b><br>Sesiones: <b>$s</b><br>Porcentaje: <b>$pct %</b><extra></extra>";
}

$histograma = [
    'data' => [[
        'type'          => 'bar',
        'x'             => $TRAMOS_LABEL,
        'y'             => $vals,
        'marker'        => ['color' => $colors],
        'hovertemplate' => $hovers,
        'text'          => array_map(fn($v) =>
            $total_ses > 0 ? round($v/$total_ses*100,1).'%' : '', $vals),
        'textposition'  => 'outside',
    ]],
    'layout' => [
        'margin'        => ['t'=>30,'b'=>50,'l'=>50,'r'=>10],
        'yaxis'         => ['title'=>'Sesiones','showgrid'=>true,'gridcolor'=>'#f0f0f0'],
        'xaxis'         => ['showgrid'=>false],
        'paper_bgcolor' => 'rgba(0,0,0,0)', 'plot_bgcolor'=>'rgba(0,0,0,0)',
        'font'          => ['family'=>'Inter,system-ui,sans-serif','size'=>11],
        'bargap'        => 0.3,
    ],
];

// ── 4. Embudo de uso ──────────────────────────────────────────────────────────
if (!$use_python) {
    $u_con_reserva = (int)($kpi['usuarios_con_reserva'] ?? 0);
    $u_recurrentes = (int)($kpi['usuarios_recurrentes'] ?? 0);
}

$funnel_values = [
    $usuarios,
    min($u_con_reserva + $u_apertura, $usuarios),
    min($u_apertura,   $usuarios),
    min($u_recurrentes,$u_apertura),
];
$funnel = [
    'data' => [[
        'type'          => 'funnel',
        'y'             => ['Usuarios activos','Intentaron acceso','Primera apertura','Uso recurrente'],
        'x'             => $funnel_values,
        'textinfo'      => 'value+percent initial',
        'marker'        => ['color' => ['#2563EB','#3B82F6','#7C3AED','#A31D31']],
        'connector'     => ['line' => ['color'=>'rgba(0,0,0,.1)','width'=>2]],
        'hovertemplate' => '<b>%{y}</b><br>%{x} usuarios<br>%{percentInitial:.1%} del total<extra></extra>',
    ]],
    'layout' => [
        'margin'        => ['t'=>20,'b'=>20,'l'=>160,'r'=>20],
        'paper_bgcolor' => 'rgba(0,0,0,0)', 'plot_bgcolor'=>'rgba(0,0,0,0)',
        'font'          => ['family'=>'Inter,system-ui,sans-serif','size'=>11],
    ],
];

// ── 5. Tabla de fricción: estancias >24h por parking (subquery) ───────────────
$fric_stmt = $conn->prepare("
    SELECT
        nombre_parking                                   AS nombre,
        COUNT(*)                                         AS largas_total,
        SUM(CASE WHEN diff_h >= 168 THEN 1 ELSE 0 END)  AS anomalias,
        MAX(fecha_inicio)                                AS ultima
    FROM ($SQL_DUR_INNER) dur
    WHERE diff_h >= 24
    GROUP BY nombre_parking
    ORDER BY anomalias DESC, largas_total DESC
    LIMIT 10
");
$fric_stmt->execute([$from, $to]);
$friccion = $fric_stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Respuesta ─────────────────────────────────────────────────────────────────
$result = [
    'kpis' => [
        'usuarios_unicos'  => $usuarios,
        'frecuencia_media' => $frecuencia,
        'estancia_media_h' => $estancia_med_h,
        'pct_largas_24h'   => $pct_largas,
        'tasa_exito_pct'   => $tasa_exito,
        'total_sesiones'   => $total_ses,
    ],
    'histograma' => $histograma,
    'funnel'     => $funnel,
    'friccion'   => array_map(fn($r) => [
        'nombre'   => $r['nombre'],
        'largas'   => (int)$r['largas_total'],
        'anomalias'=> (int)$r['anomalias'],
        'ultima'   => $r['ultima'],
    ], $friccion),
    '_cache'     => false,
    'engine'     => $use_python ? 'python' : 'php',
    'generado_en'=> date('c'),
];

if (!is_dir($cdir)) @mkdir($cdir,0775,true);
file_put_contents($cfile, json_encode($result, JSON_UNESCAPED_UNICODE));
echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error'=>'BD: '.$e->getMessage()]);
}

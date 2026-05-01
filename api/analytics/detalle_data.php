<?php
/**
 * api/analytics/detalle_data.php
 * Ficha técnica de un BiciParking individual.
 * GET: parking_id (required), date_from, date_to, force
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../auth/middleware.php';
requerirAutenticacion();
if (!tienePermiso('ver_analitica')) { http_response_code(403); echo json_encode(['error'=>'Acceso denegado']); exit; }
require_once __DIR__ . '/../../config/database.php';

$pid   = (int)($_GET['parking_id'] ?? 0);
if (!$pid) { echo json_encode(['error'=>'Selecciona un aparcamiento']); exit; }

$df    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_from']??'') ? $_GET['date_from'] : date('Y-m-01');
$dt    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_to']  ??'') ? $_GET['date_to']   : date('Y-m-d');
$force = !empty($_GET['force']);
if ($df > $dt) [$df,$dt] = [$dt,$df];
$dias  = max((int)((strtotime($dt) - strtotime($df)) / 86400) + 1, 1);

$cdir  = dirname(__DIR__,2).'/modules/analytics/cache';
$cfile = "$cdir/detalle_{$pid}_{$df}_{$dt}.json";
if (!$force && file_exists($cfile) && (time()-filemtime($cfile))<1800) {
    $c = json_decode(file_get_contents($cfile),true);
    if ($c && empty($c['error'])) { $c['_cache']=true; echo json_encode($c); exit; }
}

$conn  = getDbConnection();
$from  = $df.' 00:00:00';
$to    = $dt.' 23:59:59';
$EX    = "AND Usuario_app != 'AdminR3recymed'";

try {

// ── 1. Ficha de identidad ────────────────────────────────────────────────────
$ficha_row = $conn->prepare("
    SELECT a.apbi_id, a.apbi_description AS nombre, a.apbi_capacity AS capacidad,
           COUNT(p.pla_id)                               AS plazas_reales,
           SUM(CASE WHEN p.pla_status IN (1,2)
                     AND (p.pla_usuario IS NULL OR p.pla_usuario != 'AdminR3recymed')
                    THEN 1 ELSE 0 END)                   AS ocupadas,
           SUM(CASE WHEN p.pla_usuario = 'AdminR3recymed' THEN 1 ELSE 0 END) AS en_mant
    FROM APARCABICIS a
    LEFT JOIN PLAZAS p ON p.pla_apbid = a.apbi_id
    WHERE a.apbi_id = ?
    GROUP BY a.apbi_id, a.apbi_description, a.apbi_capacity
");
$ficha_row->execute([$pid]);
$f = $ficha_row->fetch(PDO::FETCH_ASSOC);
if (!$f) { echo json_encode(['error'=>'Aparcamiento no encontrado']); exit; }

// Estado: última actividad en últimas 24h → Online, 48h → Offline, mantenimiento dominante → Mantenimiento
$ultima_act = $conn->prepare("SELECT MAX(Fecha) FROM DATALOG WHERE id_locker = ? AND Accion IN ('Registro con apertura','Apertura simple') $EX");
$ultima_act->execute([$pid]);
$ult = $ultima_act->fetchColumn();
$horas_sin_act = $ult ? round((time() - strtotime($ult)) / 3600, 1) : 999;
$estado = 'Offline';
if ($f['en_mant'] > 0 && $f['en_mant'] >= ($f['plazas_reales'] / 2)) $estado = 'Mantenimiento';
elseif ($horas_sin_act < 24) $estado = 'Online';
elseif ($horas_sin_act < 48) $estado = 'Alerta';

$ficha = [
    'id'         => $pid,
    'nombre'     => $f['nombre'],
    'capacidad'  => (int)$f['capacidad'],
    'plazas'     => (int)$f['plazas_reales'],
    'ocupadas'   => (int)$f['ocupadas'],
    'en_mant'    => (int)$f['en_mant'],
    'ocup_pct'   => $f['plazas_reales'] > 0 ? round($f['ocupadas'] / max($f['plazas_reales']-$f['en_mant'],1) * 100, 1) : 0,
    'estado'     => $estado,
    'ult_actividad' => $ult,
    'horas_sin_act' => $horas_sin_act,
];

// ── 2. KPIs del parking ───────────────────────────────────────────────────────
$kpi_stmt = $conn->prepare("
    SELECT
        COUNT(CASE WHEN Accion IN ('Registro con apertura','Apertura simple') THEN 1 END) AS usos,
        COUNT(DISTINCT CASE WHEN Accion IN ('Registro con apertura','Apertura simple') THEN Usuario_app END) AS usuarios,
        COUNT(CASE WHEN Accion = 'Registro con apertura' THEN 1 END)  AS registros,
        COUNT(CASE WHEN Accion = 'Reserva de plaza'      THEN 1 END)  AS reservas
    FROM DATALOG
    WHERE id_locker = ? AND Fecha BETWEEN ? AND ?
      AND id_space != '0' $EX
");
$kpi_stmt->execute([$pid, $from, $to]);
$k = $kpi_stmt->fetch(PDO::FETCH_ASSOC);

$usos     = (int)($k['usos']      ?? 0);
$usuarios = (int)($k['usuarios']  ?? 0);
$registros= (int)($k['registros'] ?? 0);
$reservas = (int)($k['reservas']  ?? 0);
$apert    = $usos - $reservas;
$rotacion = $f['capacidad'] > 0 ? round($usos / $f['capacidad'], 2) : 0;
$conv     = $reservas > 0 ? round($apert / $reservas * 100, 1) : 0;
$aband    = max(0, 100 - $conv);

// Período anterior
$dias_ant = $dias;
$dt_pa_to = date('Y-m-d', strtotime($df) - 86400);
$dt_pa_fr = date('Y-m-d', strtotime($dt_pa_to) - ($dias_ant - 1) * 86400);
$kpi_stmt->execute([$pid, $dt_pa_fr.' 00:00:00', $dt_pa_to.' 23:59:59']);
$kp = $kpi_stmt->fetch(PDO::FETCH_ASSOC);
$usos_p   = (int)($kp['usos'] ?? 0);
$variacion = $usos_p > 0 ? round(($usos - $usos_p) / $usos_p * 100, 1) : null;

$kpis = compact('usos','variacion','rotacion','usuarios','registros','reservas','conv','aband');

// ── 3. Gráfico Evolución (línea diaria) ───────────────────────────────────────
$evo = $conn->prepare("
    SELECT DATE(Fecha) AS fecha,
           COUNT(*) AS usos,
           SUM(CASE WHEN Accion='Registro con apertura' THEN 1 ELSE 0 END) AS registros
    FROM DATALOG
    WHERE id_locker = ? AND Accion IN ('Registro con apertura','Apertura simple')
      AND Fecha BETWEEN ? AND ? AND id_space != '0' $EX
    GROUP BY DATE(Fecha) ORDER BY fecha
");
$evo->execute([$pid,$from,$to]);
$evo_rows = $evo->fetchAll(PDO::FETCH_ASSOC);
$evolucion = [
    'data' => [
        ['x'=>array_column($evo_rows,'fecha'),'y'=>array_map('intval',array_column($evo_rows,'usos')),
         'type'=>'scatter','mode'=>'lines+markers','name'=>'Usos',
         'line'=>['color'=>'#A31D31','width'=>2],'marker'=>['size'=>4],'fill'=>'tozeroy','fillcolor'=>'rgba(163,29,49,0.07)'],
        ['x'=>array_column($evo_rows,'fecha'),'y'=>array_map('intval',array_column($evo_rows,'registros')),
         'type'=>'scatter','mode'=>'lines','name'=>'Registros',
         'line'=>['color'=>'#2563EB','width'=>1.5,'dash'=>'dot']],
    ],
    'layout'=>['margin'=>['t'=>10,'b'=>40,'l'=>40,'r'=>10],'xaxis'=>['showgrid'=>false],'yaxis'=>['showgrid'=>true,'gridcolor'=>'#f0f0f0','title'=>'Usos'],
               'legend'=>['orientation'=>'h','y'=>-0.25],'hovermode'=>'x unified','paper_bgcolor'=>'rgba(0,0,0,0)','plot_bgcolor'=>'rgba(0,0,0,0)',
               'font'=>['family'=>'Inter,system-ui,sans-serif','size'=>11]],
];

// ── 4. Heatmap horario ────────────────────────────────────────────────────────
$heat = $conn->prepare("
    SELECT HOUR(Fecha) AS hora, DAYOFWEEK(Fecha) AS dsw, COUNT(*) AS usos
    FROM DATALOG
    WHERE id_locker = ? AND Accion IN ('Registro con apertura','Apertura simple')
      AND Fecha BETWEEN ? AND ? AND id_space != '0' $EX
    GROUP BY HOUR(Fecha), DAYOFWEEK(Fecha)
");
$heat->execute([$pid,$from,$to]);
$heat_rows = $heat->fetchAll(PDO::FETCH_ASSOC);
$DIAS = ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];
$dm   = [2=>'Lun',3=>'Mar',4=>'Mié',5=>'Jue',6=>'Vie',7=>'Sáb',1=>'Dom'];
$mz   = array_fill_keys($DIAS, array_fill(0,24,0));
foreach ($heat_rows as $r) { $d=$dm[(int)$r['dsw']]??'Lun'; if((int)$r['hora']<24) $mz[$d][(int)$r['hora']]=(int)$r['usos']; }
$horas = array_map(fn($h)=>str_pad($h,2,'0',STR_PAD_LEFT).'h', range(0,23));
$heatmap = [
    'data'=>[['type'=>'heatmap','z'=>array_values($mz),'x'=>$horas,'y'=>$DIAS,'colorscale'=>'YlOrRd',
              'hovertemplate'=>'%{y} %{x}: <b>%{z} usos</b><extra></extra>']],
    'layout'=>['margin'=>['t'=>10,'b'=>40,'l'=>50,'r'=>10],'xaxis'=>['title'=>'Hora'],'yaxis'=>['autorange'=>'reversed'],
               'paper_bgcolor'=>'rgba(0,0,0,0)','plot_bgcolor'=>'rgba(0,0,0,0)','font'=>['family'=>'Inter,system-ui,sans-serif','size'=>10]],
];

// ── 5. Scatter contexto: todos los parkings (gris) + seleccionado (color) ─────
$ctx = $conn->prepare("
    SELECT a.apbi_id AS id, a.apbi_description AS nombre, a.apbi_capacity AS cap,
           ROUND(COUNT(CASE WHEN d.Accion IN ('Registro con apertura','Apertura simple') THEN 1 END)
                 / NULLIF(a.apbi_capacity,0), 2) AS rotacion,
           ROUND(COUNT(DISTINCT CASE WHEN d.Accion IN ('Registro con apertura','Apertura simple')
                                     THEN CONCAT(DATE(d.Fecha),'-',d.id_space) END)
                 * 100.0 / NULLIF(a.apbi_capacity * ?, 0), 1) AS ocup_media
    FROM APARCABICIS a
    LEFT JOIN DATALOG d ON d.id_locker = a.apbi_id
         AND d.Fecha BETWEEN ? AND ? AND d.id_space != '0' AND d.Usuario_app != 'AdminR3recymed'
    GROUP BY a.apbi_id, a.apbi_description, a.apbi_capacity
");
$ctx->execute([$dias,$from,$to]);
$ctx_rows = $ctx->fetchAll(PDO::FETCH_ASSOC);

$gray_x=[]; $gray_y=[]; $gray_sz=[]; $gray_n=[];
$sel_x=[]; $sel_y=[]; $sel_sz=[]; $sel_n=[];
$max_cap = max(array_column($ctx_rows,'cap') ?: [1]);
foreach ($ctx_rows as $r) {
    $sz = max(10, min(40, 10 + ((int)$r['cap']/$max_cap)*30));
    if ((int)$r['id'] === $pid) {
        $sel_x[]=$r['ocup_media']; $sel_y[]=$r['rotacion']; $sel_sz[]=$sz+6; $sel_n[]=$r['nombre'];
    } else {
        $gray_x[]=$r['ocup_media']; $gray_y[]=$r['rotacion']; $gray_sz[]=$sz; $gray_n[]=$r['nombre'];
    }
}
$scatter_ctx = [
    'data'=>[
        ['type'=>'scatter','mode'=>'markers','name'=>'Red','x'=>$gray_x,'y'=>$gray_y,
         'text'=>$gray_n,'hovertemplate'=>'<b>%{text}</b><br>Ocup: %{x}%<br>Rot: %{y}x<extra></extra>',
         'marker'=>['size'=>$gray_sz,'color'=>'rgba(180,180,180,0.5)','line'=>['color'=>'white','width'=>1]]],
        ['type'=>'scatter','mode'=>'markers','name'=>$f['nombre'],'x'=>$sel_x,'y'=>$sel_y,
         'text'=>$sel_n,'hovertemplate'=>'<b>%{text}</b><br>Ocup: %{x}%<br>Rot: %{y}x<extra></extra>',
         'marker'=>['size'=>$sel_sz,'color'=>'#A31D31','line'=>['color'=>'white','width'=>2],'symbol'=>'star']],
    ],
    'layout'=>['margin'=>['t'=>20,'b'=>50,'l'=>55,'r'=>10],'xaxis'=>['title'=>'Ocupación Media (%)','showgrid'=>true,'gridcolor'=>'#f0f0f0'],
               'yaxis'=>['title'=>'Rotación','showgrid'=>true,'gridcolor'=>'#f0f0f0'],
               'legend'=>['x'=>0,'y'=>1],'hovermode'=>'closest',
               'paper_bgcolor'=>'rgba(0,0,0,0)','plot_bgcolor'=>'rgba(0,0,0,0)','font'=>['family'=>'Inter,system-ui,sans-serif','size'=>11]],
];

// Percentil de rotación
$all_rot = array_column($ctx_rows,'rotacion');
sort($all_rot);
$pos = array_search($rotacion, $all_rot);
if ($pos === false) { foreach($all_rot as $i=>$v) { if($rotacion<=$v){$pos=$i;break;} } }
$percentil = $pos !== false && count($all_rot) > 0 ? round((1 - $pos/count($all_rot)) * 100) : null;

// ── 6. Log de últimos 20 eventos ──────────────────────────────────────────────
$log_stmt = $conn->prepare("
    SELECT Fecha, Accion, Usuario_app, id_space
    FROM DATALOG
    WHERE id_locker = ? AND id_space != '0' AND Usuario_app != 'AdminR3recymed'
    ORDER BY Fecha DESC LIMIT 20
");
$log_stmt->execute([$pid]);
$log_rows = $log_stmt->fetchAll(PDO::FETCH_ASSOC);
$log = array_map(fn($r) => [
    'fecha'   => $r['Fecha'],
    'accion'  => $r['Accion'],
    'usuario' => $r['Usuario_app'],
    'plaza'   => $r['id_space'],
], $log_rows);

// ── Respuesta ─────────────────────────────────────────────────────────────────
$result = [
    'ficha'        => $ficha,
    'kpis'         => array_merge($kpis, ['percentil_rotacion'=>$percentil]),
    'evolucion'    => $evolucion,
    'heatmap'      => $heatmap,
    'scatter_ctx'  => $scatter_ctx,
    'log'          => $log,
    '_cache'       => false,
    'generado_en'  => date('c'),
];
if (!is_dir($cdir)) @mkdir($cdir,0775,true);
file_put_contents($cfile, json_encode($result, JSON_UNESCAPED_UNICODE));
echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error'=>'BD: '.$e->getMessage()]);
}

<?php
// api/consultas/export_log_estado.php
// Exporta el log de estado sin límite de paginación.
// format=excel → CSV descargable | format=pdf → HTML imprimible
require_once __DIR__ . '/../../auth/middleware.php';
require_once __DIR__ . '/../../config/database.php';

requerirAutenticacion();
if (!tienePermiso('ver_consultas')) { http_response_code(403); exit('Acceso denegado'); }

$conn = getDbConnection();

$usuario_correo = trim($_GET['usuario_correo'] ?? '');
$fecha_inicio   = trim($_GET['fecha_inicio']   ?? '');
$fecha_fin      = trim($_GET['fecha_fin']      ?? '');
$tipo_evento    = trim($_GET['tipo_evento']    ?? '');
$format         = strtolower(trim($_GET['format'] ?? 'excel'));

$where  = ['1=1'];
$params = [];
if ($usuario_correo !== '') { $where[] = 'usuario_correo LIKE ?'; $params[] = '%'.$usuario_correo.'%'; }
if ($fecha_inicio   !== '') { $where[] = 'fecha_evento >= ?';     $params[] = $fecha_inicio.' 00:00:00'; }
if ($fecha_fin      !== '') { $where[] = 'fecha_evento <= ?';     $params[] = $fecha_fin.' 23:59:59'; }
if ($tipo_evento    !== '') { $where[] = 'tipo_evento = ?';       $params[] = $tipo_evento; }
$whereSQL = implode(' AND ', $where);

try {
    $stmt = $conn->prepare(
        "SELECT usuario_correo, tipo_evento, fecha_evento, observaciones,
                fecha_primera_apertura, motivo_activacion, fecha_liberacion,
                tiempo_uso_horas, tipo_sancion, duracion_sancion_horas, fecha_fin_sancion
         FROM log_estado_usuarios WHERE $whereSQL ORDER BY fecha_evento DESC"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { exit('Error de base de datos'); }

$headers_cols = ['Usuario','Tipo Evento','Fecha','Observaciones','1ª Apertura / Motivo Act.',
                 'Fecha Liberación','Tiempo Uso (h)','Tipo Sanción','Duración Sanción (h)','Fin Sanción'];

if ($format === 'excel') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="log_estado_' . date('Ymd_Hi') . '.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF"); // BOM UTF-8
    fputcsv($out, $headers_cols);
    foreach ($rows as $r) {
        $apertura_motivo = $r['tipo_evento'] === 'INACTIVACION'
            ? $r['fecha_primera_apertura'] : $r['motivo_activacion'];
        fputcsv($out, [
            $r['usuario_correo'], $r['tipo_evento'], $r['fecha_evento'],
            $r['observaciones'], $apertura_motivo, $r['fecha_liberacion'],
            $r['tiempo_uso_horas'], $r['tipo_sancion'],
            $r['duracion_sancion_horas'], $r['fecha_fin_sancion'],
        ]);
    }
    fclose($out);
    exit;
}

// ── PDF (HTML imprimible) ─────────────────────────────────────────────────
$title = 'Log de Estado de Usuarios';
$filtros_txt = implode(' | ', array_filter([
    $usuario_correo ? "Usuario: $usuario_correo" : '',
    $fecha_inicio   ? "Desde: $fecha_inicio" : '',
    $fecha_fin      ? "Hasta: $fecha_fin" : '',
    $tipo_evento    ? "Tipo: $tipo_evento" : '',
]));
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">
<title><?= htmlspecialchars($title) ?></title>
<style>
body{font-family:Arial,sans-serif;font-size:10px;margin:20px;}
h1{font-size:16px;margin-bottom:4px;}
.meta{color:#555;font-size:9px;margin-bottom:12px;}
table{width:100%;border-collapse:collapse;}
th{background:#2563eb;color:#fff;padding:5px 6px;text-align:left;font-size:9px;}
td{padding:4px 6px;border-bottom:1px solid #e5e7eb;font-size:9px;}
tr:nth-child(even){background:#f3f4f6;}
.cell-na{color:#9ca3af;font-style:italic;}
@media print{body{margin:5mm}button{display:none}}
</style></head><body>
<button onclick="window.print()" style="margin-bottom:10px;padding:6px 14px;background:#2563eb;color:#fff;border:none;border-radius:4px;cursor:pointer;">
  🖨️ Imprimir / Guardar PDF
</button>
<h1><?= htmlspecialchars($title) ?></h1>
<div class="meta">Generado: <?= date('d/m/Y H:i') ?> | Registros: <?= count($rows) ?><?= $filtros_txt ? " | Filtros: $filtros_txt" : '' ?></div>
<table>
<thead><tr><?php foreach ($headers_cols as $h) echo "<th>".htmlspecialchars($h)."</th>"; ?></tr></thead>
<tbody>
<?php foreach ($rows as $r):
    $is_inac = $r['tipo_evento'] === 'INACTIVACION';
    $apertura = $is_inac ? $r['fecha_primera_apertura'] : $r['motivo_activacion'];
?>
<tr>
  <td><?= htmlspecialchars($r['usuario_correo']) ?></td>
  <td><?= htmlspecialchars($r['tipo_evento']) ?></td>
  <td><?= htmlspecialchars($r['fecha_evento']) ?></td>
  <td><?= htmlspecialchars($r['observaciones'] ?? '') ?></td>
  <td><?= htmlspecialchars($apertura ?? '') ?></td>
  <td><?= $is_inac ? htmlspecialchars($r['fecha_liberacion'] ?? '') : '<span class="cell-na">—</span>' ?></td>
  <td><?= $is_inac ? htmlspecialchars($r['tiempo_uso_horas'] ?? '') : '<span class="cell-na">—</span>' ?></td>
  <td><?= $is_inac ? htmlspecialchars($r['tipo_sancion'] ?? '') : '<span class="cell-na">—</span>' ?></td>
  <td><?= $is_inac ? htmlspecialchars($r['duracion_sancion_horas'] ?? '') : '<span class="cell-na">—</span>' ?></td>
  <td><?= $is_inac ? htmlspecialchars($r['fecha_fin_sancion'] ?? '') : '<span class="cell-na">—</span>' ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<script>window.addEventListener('load',()=>setTimeout(()=>window.print(),400));</script>
</body></html>

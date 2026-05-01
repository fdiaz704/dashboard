<?php
// api/consultas/export_actividad_usuario.php
require_once __DIR__ . '/../../auth/middleware.php';
require_once __DIR__ . '/../../config/database.php';
requerirAutenticacion();
if (!tienePermiso('ver_consultas')) { http_response_code(403); exit('Acceso denegado'); }

$conn = getDbConnection();
$usuario      = trim($_GET['usuario']      ?? '');
$fecha_inicio = trim($_GET['fecha_inicio'] ?? '');
$fecha_fin    = trim($_GET['fecha_fin']    ?? '');
$format       = strtolower(trim($_GET['format'] ?? 'excel'));

$baseWhere  = ["d.Fecha BETWEEN ? AND ?", "d.id_space != '0'", "d.id_locker != '0'"];
$baseParams = [$fecha_inicio.' 00:00:00', $fecha_fin.' 23:59:59'];
if ($usuario !== '') { $baseWhere[] = 'd.Usuario_app = ?'; $baseParams[] = $usuario; }
$whereSQL = implode(' AND ', $baseWhere);

try {
    $stmt = $conn->prepare(
        "SELECT DATE(d.Fecha) AS fecha, TIME(d.Fecha) AS hora,
                ap.apbi_description, d.id_locker, d.id_space,
                d.Accion, COUNT(*) AS total
         FROM DATALOG d LEFT JOIN APARCABICIS ap ON ap.apbi_id = d.id_locker
         WHERE $whereSQL
         GROUP BY DATE(d.Fecha), TIME(d.Fecha), d.id_locker, d.id_space, d.Accion
         ORDER BY d.Fecha ASC"
    );
    $stmt->execute($baseParams);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { exit('Error de base de datos'); }

$headers_cols = ['Fecha','Hora','BiciParking','Plaza','Acción','Cantidad'];
$filtros_txt  = implode(' | ', array_filter([
    $usuario      ? "Usuario: $usuario"     : '',
    $fecha_inicio ? "Desde: $fecha_inicio"  : '',
    $fecha_fin    ? "Hasta: $fecha_fin"     : '',
]));

if ($format === 'excel') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="actividad_usuario_' . date('Ymd_Hi') . '.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers_cols);
    foreach ($rows as $r)
        fputcsv($out, [$r['fecha'],$r['hora'],$r['apbi_description']??$r['id_locker'],$r['id_space'],$r['Accion'],$r['total']]);
    fclose($out); exit;
}
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">
<title>Actividad por Usuario</title>
<style>
body{font-family:Arial,sans-serif;font-size:10px;margin:20px;}
h1{font-size:16px;margin-bottom:4px;}.meta{color:#555;font-size:9px;margin-bottom:12px;}
table{width:100%;border-collapse:collapse;}
th{background:#7c3aed;color:#fff;padding:5px 6px;text-align:left;font-size:9px;}
td{padding:4px 6px;border-bottom:1px solid #e5e7eb;font-size:9px;}
tr:nth-child(even){background:#faf5ff;}
@media print{body{margin:5mm}button{display:none}}
</style></head><body>
<button onclick="window.print()" style="margin-bottom:10px;padding:6px 14px;background:#7c3aed;color:#fff;border:none;border-radius:4px;cursor:pointer;">🖨️ Imprimir / Guardar PDF</button>
<h1>Actividad por Usuario<?= $usuario ? ': '.htmlspecialchars($usuario) : '' ?></h1>
<div class="meta">Generado: <?= date('d/m/Y H:i') ?> | Registros: <?= count($rows) ?><?= $filtros_txt ? " | $filtros_txt" : '' ?></div>
<table><thead><tr><?php foreach ($headers_cols as $h) echo "<th>".htmlspecialchars($h)."</th>"; ?></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= htmlspecialchars($r['fecha']) ?></td><td><?= htmlspecialchars($r['hora']) ?></td>
  <td><?= htmlspecialchars($r['apbi_description'] ?? $r['id_locker']) ?></td>
  <td><?= htmlspecialchars($r['id_space']) ?></td>
  <td><?= htmlspecialchars($r['Accion']) ?></td><td><?= htmlspecialchars($r['total']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<script>window.addEventListener('load',()=>setTimeout(()=>window.print(),400));</script>
</body></html>

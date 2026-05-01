<?php
// api/consultas/export_actividad_plaza.php
require_once __DIR__ . '/../../auth/middleware.php';
require_once __DIR__ . '/../../config/database.php';
requerirAutenticacion();
if (!tienePermiso('ver_consultas')) { http_response_code(403); exit('Acceso denegado'); }

$conn = getDbConnection();

$apbi_id      = isset($_GET['apbi_id'])      && $_GET['apbi_id'] !== ''      ? (int)$_GET['apbi_id']      : null;
$pla_id       = isset($_GET['pla_id'])       && $_GET['pla_id'] !== ''       ? trim($_GET['pla_id'])       : null;
$fecha_inicio = trim($_GET['fecha_inicio']   ?? '');
$fecha_fin    = trim($_GET['fecha_fin']      ?? '');
$accion       = trim($_GET['accion']         ?? '');
$format       = strtolower(trim($_GET['format'] ?? 'excel'));

$baseWhere  = ["d.Fecha BETWEEN ? AND ?", "d.id_space != '0'", "d.id_locker != '0'"];
$baseParams = [$fecha_inicio.' 00:00:00', $fecha_fin.' 23:59:59'];
if ($apbi_id !== null) { $baseWhere[] = 'd.id_locker = ?'; $baseParams[] = $apbi_id; }
if ($pla_id  !== null) { $baseWhere[] = 'd.id_space  = ?'; $baseParams[] = $pla_id;  }
if ($accion  !== '')   { $baseWhere[] = 'd.Accion    = ?'; $baseParams[] = $accion;   }
$whereSQL = implode(' AND ', $baseWhere);

try {
    $stmt = $conn->prepare(
        "SELECT DATE(d.Fecha) AS fecha, TIME(d.Fecha) AS hora,
                ap.apbi_description, d.id_locker, d.id_space,
                d.Usuario_app, d.Accion, COUNT(*) AS total
         FROM DATALOG d LEFT JOIN APARCABICIS ap ON ap.apbi_id = d.id_locker
         WHERE $whereSQL
           AND d.id_space != '0' AND d.id_locker != '0'
         GROUP BY DATE(d.Fecha), TIME(d.Fecha), d.id_locker, d.id_space, d.Usuario_app, d.Accion
         ORDER BY d.Fecha ASC"
    );
    $stmt->execute($baseParams);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { exit('Error de base de datos'); }

$headers_cols = ['Fecha','Hora','BiciParking','Plaza','Usuario App','Acción','Cantidad'];
$filtros_txt = implode(' | ', array_filter([
    $fecha_inicio ? "Desde: $fecha_inicio" : '', $fecha_fin ? "Hasta: $fecha_fin" : '',
    $accion ? "Acción: $accion" : ''
]));

if ($format === 'excel') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="actividad_plaza_' . date('Ymd_Hi') . '.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers_cols);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['fecha'], $r['hora'], $r['apbi_description'] ?? $r['id_locker'],
            $r['id_space'], $r['Usuario_app'], $r['Accion'], $r['total']
        ]);
    }
    fclose($out); exit;
}
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">
<title>Actividad por Plaza</title>
<style>
body{font-family:Arial,sans-serif;font-size:10px;margin:20px;}
h1{font-size:16px;margin-bottom:4px;}.meta{color:#555;font-size:9px;margin-bottom:12px;}
table{width:100%;border-collapse:collapse;}
th{background:#16a34a;color:#fff;padding:5px 6px;text-align:left;font-size:9px;}
td{padding:4px 6px;border-bottom:1px solid #e5e7eb;font-size:9px;}
tr:nth-child(even){background:#f0fdf4;}
@media print{body{margin:5mm}button{display:none}}
</style></head><body>
<button onclick="window.print()" style="margin-bottom:10px;padding:6px 14px;background:#16a34a;color:#fff;border:none;border-radius:4px;cursor:pointer;">🖨️ Imprimir / Guardar PDF</button>
<h1>Actividad por Plaza</h1>
<div class="meta">Generado: <?= date('d/m/Y H:i') ?> | Registros: <?= count($rows) ?><?= $filtros_txt ? " | $filtros_txt" : '' ?></div>
<table><thead><tr><?php foreach ($headers_cols as $h) echo "<th>".htmlspecialchars($h)."</th>"; ?></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= htmlspecialchars($r['fecha']) ?></td><td><?= htmlspecialchars($r['hora']) ?></td>
  <td><?= htmlspecialchars($r['apbi_description'] ?? $r['id_locker']) ?></td>
  <td><?= htmlspecialchars($r['id_space']) ?></td><td><?= htmlspecialchars($r['Usuario_app']) ?></td>
  <td><?= htmlspecialchars($r['Accion']) ?></td><td><?= htmlspecialchars($r['total']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<script>window.addEventListener('load',()=>setTimeout(()=>window.print(),400));</script>
</body></html>

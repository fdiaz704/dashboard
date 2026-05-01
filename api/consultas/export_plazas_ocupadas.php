<?php
// api/consultas/export_plazas_ocupadas.php
require_once __DIR__ . '/../../auth/middleware.php';
require_once __DIR__ . '/../../config/database.php';
requerirAutenticacion();
if (!tienePermiso('ver_consultas')) { http_response_code(403); exit('Acceso denegado'); }

$conn = getDbConnection();
$dias_limite = (int)($_GET['dias_limite'] ?? 7);
$apbi_id     = isset($_GET['apbi_id']) && $_GET['apbi_id'] !== '' ? (int)$_GET['apbi_id'] : null;
$format      = strtolower(trim($_GET['format'] ?? 'excel'));

$horas_limite = $dias_limite * 24;
$baseWhere  = [
    "p.pla_status = 2",
    "p.pla_updatetime IS NOT NULL",
    "p.pla_updatetime != '0000-00-00 00:00:00'",
    "p.pla_usuario IS NOT NULL",
    "p.pla_usuario != ''",
    "TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW()) >= ?",
];
$baseParams = [$horas_limite];
if ($apbi_id !== null) { $baseWhere[] = 'p.pla_apbid = ?'; $baseParams[] = $apbi_id; }
$whereSQL = implode(' AND ', $baseWhere);

try {
    $stmt = $conn->prepare(
        "SELECT ap.apbi_description, p.pla_id, p.pla_usuario AS usuario_app,
                CASE WHEN ub.activo = 1 THEN 'Activo' WHEN ub.activo = 0 THEN 'Inactivo' ELSE 'Sin registro' END AS estado_usuario,
                p.pla_updatetime AS fecha_ocupacion,
                ROUND(TIMESTAMPDIFF(HOUR, p.pla_updatetime, NOW()) / 24, 1) AS dias_ocupada
         FROM PLAZAS p
         JOIN APARCABICIS ap ON ap.apbi_id = p.pla_apbid
         LEFT JOIN usuarios_bici ub ON ub.correo COLLATE utf8mb4_general_ci = p.pla_usuario
         WHERE $whereSQL
         ORDER BY dias_ocupada DESC"
    );
    $stmt->execute($baseParams);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('[export_plazas_ocupadas] PDO error: ' . $e->getMessage());
    exit('Error de base de datos: ' . $e->getMessage());
}

$headers_cols = ['BiciParking','Plaza','Usuario','Estado Usuario','Fecha Ocupación','Días Ocupada'];
$filtros_txt  = implode(' | ', array_filter([
    "Límite: +{$dias_limite} días",
    $apbi_id ? "BiciParking ID: $apbi_id" : ''
]));

if ($format === 'excel') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="plazas_ocupadas_' . date('Ymd_Hi') . '.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers_cols);
    foreach ($rows as $r)
        fputcsv($out, [$r['apbi_description'],$r['pla_id'],$r['usuario_app'],$r['estado_usuario'],$r['fecha_ocupacion'],$r['dias_ocupada']]);
    fclose($out); exit;
}
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">
<title>Plazas Ocupación Prolongada</title>
<style>
body{font-family:Arial,sans-serif;font-size:10px;margin:20px;}
h1{font-size:16px;margin-bottom:4px;}.meta{color:#555;font-size:9px;margin-bottom:12px;}
table{width:100%;border-collapse:collapse;}
th{background:#d97706;color:#fff;padding:5px 6px;text-align:left;font-size:9px;}
td{padding:4px 6px;border-bottom:1px solid #e5e7eb;font-size:9px;}
.danger{background:#fef2f2;}.warning{background:#fffbeb;}
tr:nth-child(even):not(.danger):not(.warning){background:#fafaf9;}
@media print{body{margin:5mm}button{display:none}}
</style></head><body>
<button onclick="window.print()" style="margin-bottom:10px;padding:6px 14px;background:#d97706;color:#fff;border:none;border-radius:4px;cursor:pointer;">🖨️ Imprimir / Guardar PDF</button>
<h1>Plazas con Ocupación Prolongada (> <?= $dias_limite ?> días)</h1>
<div class="meta">Generado: <?= date('d/m/Y H:i') ?> | Registros: <?= count($rows) ?><?= " | $filtros_txt" ?></div>
<table><thead><tr><?php foreach ($headers_cols as $h) echo "<th>".htmlspecialchars($h)."</th>"; ?></tr></thead>
<tbody>
<?php foreach ($rows as $r):
    $cls = $r['dias_ocupada'] > 30 ? 'danger' : ($r['dias_ocupada'] > 14 ? 'warning' : '');
?>
<tr class="<?= $cls ?>">
  <td><?= htmlspecialchars($r['apbi_description']) ?></td>
  <td><?= htmlspecialchars($r['pla_id']) ?></td>
  <td><?= htmlspecialchars($r['usuario_app']) ?></td>
  <td><?= htmlspecialchars($r['estado_usuario']) ?></td>
  <td><?= htmlspecialchars($r['fecha_ocupacion']) ?></td>
  <td><strong><?= htmlspecialchars($r['dias_ocupada']) ?></strong></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<script>window.addEventListener('load',()=>setTimeout(()=>window.print(),400));</script>
</body></html>

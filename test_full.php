<?php
// dashboard/test_full.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Diagnóstico del Dashboard</h1>";

// 1. Check DB Connection
echo "<h2>1. Conexión a Base de Datos</h2>";
$db_file = __DIR__ . '/includes/db.php';
if (file_exists($db_file)) {
    echo "✅ Archivo includes/db.php encontrado.<br>";
    require_once $db_file;
    if (isset($mysqli) && !$mysqli->connect_error) {
        echo "✅ Conexión establecida correctamente.<br>";
        echo "Host: " . $host . "<br>";
    } else {
        echo "❌ Error de conexión: " . ($mysqli->connect_error ?? 'Desconocido') . "<br>";
        exit;
    }
} else {
    echo "❌ Archivo includes/db.php NO encontrado.<br>";
    exit;
}

// 2. Test get_aparcabicis.php logic
echo "<h2>2. Test API Aparcabicis</h2>";
$query = "
    SELECT 
        a.apbi_id,
        a.apbi_description,
        COUNT(p.id) as total_plazas
    FROM APARCABICIS a
    LEFT JOIN PLAZAS p ON a.apbi_id = p.pla_apbid
    GROUP BY a.apbi_id
    LIMIT 5
";
$result = $mysqli->query($query);

if ($result) {
    echo "✅ Consulta de aparcabicis ejecutada correctamente.<br>";
    $first_id = null;
    echo "<ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>ID: " . $row['apbi_id'] . " - " . $row['apbi_description'] . " (Plazas: " . $row['total_plazas'] . ")</li>";
        if (!$first_id) $first_id = $row['apbi_id'];
    }
    echo "</ul>";
} else {
    echo "❌ Error en consulta de aparcabicis: " . $mysqli->error . "<br>";
}

// 3. Test get_plazas.php logic
echo "<h2>3. Test API Plazas (ID: $first_id)</h2>";
if ($first_id) {
    $query_plazas = "SELECT * FROM PLAZAS WHERE pla_apbid = $first_id LIMIT 5";
    $result_plazas = $mysqli->query($query_plazas);
    if ($result_plazas) {
        echo "✅ Consulta de plazas ejecutada correctamente.<br>";
        echo "<ul>";
        while ($row = $result_plazas->fetch_assoc()) {
            echo "<li>Plaza ID: " . $row['pla_id'] . " - Status: " . $row['pla_status'] . "</li>";
        }
        echo "</ul>";
    } else {
        echo "❌ Error en consulta de plazas: " . $mysqli->error . "<br>";
    }
} else {
    echo "⚠️ No se encontraron aparcabicis para probar plazas.<br>";
}

// 4. Check File Structure
echo "<h2>4. Verificación de Archivos JS/CSS</h2>";
$files = [
    'css/mapa.css',
    'js/mapa.js',
    'js/dashboard.js',
    'api/get_aparcabicis.php',
    'api/get_plazas.php',
    'api/sse_updates.php'
];

foreach ($files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "✅ $file encontrado.<br>";
    } else {
        echo "❌ $file NO encontrado.<br>";
    }
}

echo "<h2>Diagnóstico Completado</h2>";
?>

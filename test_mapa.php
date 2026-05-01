<?php
/**
 * Script de prueba para verificar la instalación del mapa
 */
require_once 'includes/db.php';

echo "<h2>Test de Integración del Mapa</h2>";

// 1. Verificar conexión a BD
if (isset($mysqli) && !$mysqli->connect_error) {
    echo "✓ Conexión a base de datos OK<br>";
} else {
    echo "✗ Error de conexión: " . ($mysqli->connect_error ?? 'Desconocido') . "<br>";
    exit;
}

// 2. Verificar columnas latitud/longitud
$query = "SHOW COLUMNS FROM APARCABICIS WHERE Field IN ('apbi_latitud', 'apbi_longitud')";
$result = $mysqli->query($query);
$columnas = [];
while ($row = $result->fetch_assoc()) {
    $columnas[] = $row['Field'];
}

if (count($columnas) >= 2) {
    echo "✓ Columnas latitud/longitud existen (apbi_latitud, apbi_longitud)<br>";
} else {
    echo "✗ Faltan columnas latitud/longitud. Columnas encontradas: " . implode(", ", $columnas) . "<br>";
}

// 3. Verificar aparcabicis con coordenadas
$query = "SELECT COUNT(*) as total FROM APARCABICIS WHERE apbi_latitud IS NOT NULL AND apbi_longitud IS NOT NULL";
$result = $mysqli->query($query);
$row = $result->fetch_assoc();

if ($row['total'] > 0) {
    echo "✓ {$row['total']} aparcabicis tienen coordenadas<br>";
} else {
    echo "✗ No hay aparcabicis con coordenadas.<br>";
}

// 4. Verificar archivos
$archivos = [
    'api/get_aparcabicis_mapa.php',
    'css/mapa.css',
    'js/mapa.js',
    'js/dashboard.js',
    'index.php'
];

foreach ($archivos as $archivo) {
    if (file_exists($archivo)) {
        echo "✓ Archivo existe: $archivo<br>";
    } else {
        echo "✗ Falta archivo: $archivo<br>";
    }
}

echo "<br><h3>Test del endpoint AJAX:</h3>";
echo '<a href="api/get_aparcabicis_mapa.php" target="_blank">Ver respuesta JSON</a>';
?>

<?php
// scratch/inspect_palma_db.php — Inspección de tablas BD Palma
require_once __DIR__ . '/../config/database.php';
$conn = getDbConnection();

echo "=== TABLAS EN BD PALMA ===\n";
$tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $t) {
    echo "\n--- TABLA: $t ---\n";
    $cols = $conn->query("DESCRIBE `$t`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo "  {$c['Field']} ({$c['Type']}) {$c['Null']} {$c['Key']}\n";
    }
    $count = $conn->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    echo "  → Filas: $count\n";
}

echo "\n=== MUESTRA: DATALOG (10 filas) ===\n";
try {
    $rows = $conn->query("SELECT * FROM DATALOG LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) { print_r($r); }
} catch (Exception $e) { echo "No existe DATALOG: " . $e->getMessage() . "\n"; }

echo "\n=== MUESTRA: log_estado_usuarios (5 filas) ===\n";
try {
    $rows = $conn->query("SELECT * FROM log_estado_usuarios LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) { print_r($r); }
} catch (Exception $e) { echo "No existe log_estado_usuarios: " . $e->getMessage() . "\n"; }

echo "\n=== MUESTRA: PLAZAS (5 filas) ===\n";
try {
    $rows = $conn->query("SELECT * FROM PLAZAS LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) { print_r($r); }
} catch (Exception $e) { echo "No existe PLAZAS: " . $e->getMessage() . "\n"; }

echo "\n=== MUESTRA: APARCABICIS (todos) ===\n";
try {
    $rows = $conn->query("SELECT * FROM APARCABICIS")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) { print_r($r); }
} catch (Exception $e) { echo "No existe APARCABICIS: " . $e->getMessage() . "\n"; }

<?php
error_reporting(0);
// dashboard/api/sse_updates.php
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

// Disable time limit for long-running script
set_time_limit(0);

// Flush buffers
while (ob_get_level() > 0) {
    ob_end_flush();
}
flush();

$last_update_time = isset($_GET['last_update']) ? $_GET['last_update'] : null;

// If client doesn't send last_update (first connection), we default to "now" 
// so we only send subsequent changes.
if (!$last_update_time) {
    $last_update_time = date('Y-m-d H:i:s');
}

while (true) {
    // Check if connection is still alive
    if (connection_aborted()) {
        break;
    }

    try {
        // 1. Check if there are any updates in PLAZAS since last check
        // We use a generous lookback or precise comparison depending on resolution
        $check_query = "SELECT MAX(pla_updatetime) as last_change FROM PLAZAS";
        $result = $mysqli->query($check_query);
        $row = $result->fetch_assoc();
        $db_last_change = $row['last_change'];

        // If the DB has a change NEWER than what the client has seen
        if ($db_last_change && $db_last_change > $last_update_time) {
            
            // Fetch updated counters for ALL aparcabicis (lightweight aggregation)
            $aparcabicis = [];
            $query_apbi = "
                SELECT 
                    a.apbi_id,
                    SUM(CASE WHEN p.pla_status = 0 THEN 1 ELSE 0 END) as libres,
                    SUM(CASE WHEN p.pla_status = 1 THEN 1 ELSE 0 END) as reservadas,
                    SUM(CASE WHEN p.pla_status = 2 THEN 1 ELSE 0 END) as ocupadas
                FROM APARCABICIS a
                LEFT JOIN PLAZAS p ON a.apbi_id = p.pla_apbid
                GROUP BY a.apbi_id
            ";
            $res_apbi = $mysqli->query($query_apbi);
            while($r = $res_apbi->fetch_assoc()) {
                $aparcabicis[] = $r;
            }

            // Fetch ONLY the modified plazas to save bandwidth
            $plazas = [];
            $query_plazas = "SELECT id, pla_id, pla_apbid, pla_status, pla_usuario FROM PLAZAS WHERE pla_updatetime > '$last_update_time'";
            $res_plazas = $mysqli->query($query_plazas);
            while($r = $res_plazas->fetch_assoc()) {
                $plazas[] = [
                    'id' => $r['id'],
                    'pla_id' => $r['pla_id'],
                    'apbi_id' => $r['pla_apbid'],
                    'status' => (int)$r['pla_status'],
                    'usuario' => $r['pla_usuario']
                ];
            }

            // Prepare payload
            $payload = [
                'timestamp' => $db_last_change,
                'aparcabicis' => $aparcabicis,
                'plazas' => $plazas
            ];

            echo "data: " . json_encode($payload) . "\n\n";
            flush();

            // Update our local tracking time
            $last_update_time = $db_last_change;
        } else {
            // Send a keep-alive comment to prevent timeouts
            echo ": keep-alive\n\n";
            flush();
        }

    } catch (Exception $e) {
        // Silent fail in loop, just wait and retry
    }

    // Wait 3 seconds before next check
    sleep(3);
}
?>

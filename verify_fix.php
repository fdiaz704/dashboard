<?php
// dashboard/verify_fix.php
// This script tests the JSON endpoints to ensure they return valid JSON without warnings.

function test_endpoint($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, false);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'code' => $http_code,
        'response' => $response,
        'is_json' => (json_decode($response) !== null)
    ];
}

$base_url = "http://localhost/webcontrol1/webcontrol/dashboard/api/";
$endpoints = [
    'get_aparcabicis.php',
    'get_aparcabicis_mapa.php',
    'get_plazas.php?apbi_id=1'
];

echo "<h1>Verification Results</h1>";

foreach ($endpoints as $ep) {
    $full_url = $base_url . $ep;
    // Note: Since we are running cli, we might not be able to curl localhost easily if not served.
    // Instead, we can include the files and capture output? No, that might trigger errors differently.
    // Let's just try to execute them via command line php.
}

// Alternative: Execute via CLI
foreach ($endpoints as $ep) {
    $file = __DIR__ . '/api/' . explode('?', $ep)[0];
    $args = explode('?', $ep)[1] ?? '';
    
    echo "<h3>Testing $ep</h3>";
    
    // Simulate GET request
    $cmd = "php \"$file\"";
    if ($args) {
        // Very basic simulation for CLI, might not work if script relies purely on $_GET
        // But our scripts use $_GET. We can fake it by setting $_GET in a wrapper or passing args if adapted.
        // Since we can't easily pass $_GET to CLI php without modification, we will just check syntax/warnings.
        // Actually, we can use php-cgi if available, but let's just check the file that doesn't need args first.
    }
    
    if (strpos($ep, '?') === false) {
        $output = shell_exec($cmd);
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
        $json = json_decode($output);
        if ($json) {
            echo "<span style='color:green'>✅ Valid JSON</span><br>";
        } else {
            echo "<span style='color:red'>❌ Invalid JSON (Check for warnings)</span><br>";
        }
    } else {
        echo "Skipping CLI test for parameterized script (needs server environment).<br>";
    }
}
?>

<?php
$files = glob('ajax/auth/*.php');
foreach ($files as $file) {
    $content = file_get_contents($file);
    $content = str_replace(
        "\nsession_start();\n", 
        "\nif (session_status() === PHP_SESSION_NONE) { session_start(); }\n", 
        $content
    );
    file_put_contents($file, $content);
}
echo "Patched session headers.";
?>

<?php
$logPath = 'c:/xampp/apache/logs/error.log';
$lines = file_exists($logPath) ? array_slice(file($logPath), -20) : ["No log found"];
$phpLog = 'c:/xampp/php/logs/php_error_log';
if (file_exists($phpLog)) $lines = array_merge($lines, array_slice(file($phpLog), -20));
file_put_contents('logs.txt', implode("", $lines));
echo "Done";
?>

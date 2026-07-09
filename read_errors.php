<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
$logs = ['error_log', '../error_log', '/tmp/php_errors.log'];
foreach ($logs as $log) {
    if (file_exists($log)) {
        echo "### LOG: $log\n";
        echo shell_exec("tail -n 50 " . escapeshellarg($log));
        echo "\n\n";
    }
}

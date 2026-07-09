<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
$files = ['check_prod_table.php', 'check_deploy_status.php', 'check_deploy_status_v2.php'];
foreach ($files as $f) {
    if (file_exists($f)) {
        unlink($f);
        echo "DELETED $f\n";
    }
}
echo "CLEANUP DONE";

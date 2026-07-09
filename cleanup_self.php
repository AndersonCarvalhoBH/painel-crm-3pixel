<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
if (file_exists('cleanup_deploy_debug.php')) {
    unlink('cleanup_deploy_debug.php');
    echo "CLEANUP_SELF DONE";
}

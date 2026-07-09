<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
function rsearch($folder, $pattern) {
    $dir = new RecursiveDirectoryIterator($folder);
    $ite = new RecursiveIteratorIterator($dir);
    $files = new RegexIterator($ite, $pattern, RegexIterator::GET_MATCH);
    $fileList = array();
    foreach($files as $file) {
        $fileList[] = $file[0];
    }
    return $fileList;
}

$files = rsearch('.', '/\.(php|js)$/');
foreach ($files as $file) {
    if (strpos($file, 'backups') !== false) continue;
    if (strpos($file, 'node_modules') !== false) continue;
    $content = file_get_contents($file);
    if (preg_match('/clientid/i', $content)) {
        if (!preg_match('/client_id/i', $content)) {
            echo "FILE: $file\n";
            $lines = explode("\n", $content);
            foreach ($lines as $i => $line) {
                if (preg_match('/clientid/i', $line) && !preg_match('/client_id/i', $line)) {
                     echo "  " . ($i+1) . ": " . trim($line) . "\n";
                }
            }
        }
    }
}
echo "DONE";

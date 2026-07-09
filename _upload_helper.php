<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// Helper de deploy via HTTP - use uma vez e delete
$key = $_GET['k'] ?? '';
if ($key !== 'pixel3deploy2026') { http_response_code(403); die('Forbidden'); }

$file = $_GET['f'] ?? '';
$allowed = ['dashboard_cliente_enhanced.php', 'classes/BackupManager.php'];
if (!in_array($file, $allowed)) { die('File not allowed'); }

$content = file_get_contents('php://input');
if (!$content) { die('No content'); }

$target = __DIR__ . '/' . $file;
$dir = dirname($target);
if (!is_dir($dir)) mkdir($dir, 0755, true);

if (file_put_contents($target, $content) !== false) {
    echo "OK: $file updated (" . strlen($content) . " bytes)";
} else {
    echo "ERROR: Could not write $file";
}
?>

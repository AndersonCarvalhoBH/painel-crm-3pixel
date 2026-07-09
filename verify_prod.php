<?php
header('Content-Type: text/plain');
$content = file_get_contents('api_dashboard.php');
if (strpos($content, 'p.deleted_at IS NULL') !== false) {
    echo "FOUND: p.deleted_at IS NULL\n";
} else {
    echo "NOT FOUND: deleted_at filter\n";
}

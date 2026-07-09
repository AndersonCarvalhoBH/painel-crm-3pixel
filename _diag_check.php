<?php
// _diag_check.php
header('Content-Type: text/plain');

echo "=== CHECKING emails.php CONTENT ===\n";
$content = file_get_contents('emails.php');
if (strpos($content, 'Aberto?') !== false) {
    echo "SUCCESS: 'Aberto?' found in emails.php header.\n";
} else {
    echo "FAIL: 'Aberto?' NOT found in emails.php header.\n";
}

if (strpos($content, 'viewEmailLog') !== false) {
    echo "SUCCESS: 'viewEmailLog' function found in emails.php.\n";
} else {
    echo "FAIL: 'viewEmailLog' function NOT found in emails.php.\n";
}

echo "\n=== CHECKING API RESPONSE ===\n";
require_once 'config/database.php';
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SELECT id, event_code, sent_at, opened_at FROM email_logs ORDER BY created_at DESC LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    print_r($row);
} catch (Exception $e) {
    echo "API Error: " . $e->getMessage();
}

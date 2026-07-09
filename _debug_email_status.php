<?php
require_once __DIR__ . '/config/database.php';

header('Content-Type: text/plain');

try {
    $pdo = Database::getInstance()->getConnection();

    echo "=== SERVER TIME ===\n";
    echo date('Y-m-d H:i:s') . "\n\n";

    echo "=== LAST 5 EMAIL LOGS (most recent first) ===\n";
    $stmt = $pdo->query("SELECT id, event_code, to_emails, subject, status, error_message, created_at, sent_at FROM email_logs ORDER BY id DESC LIMIT 5");
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($logs);

    echo "\n=== CURRENT EMAIL QUEUE (Pending/Failed) ===\n";
    $stmt = $pdo->query("SELECT id, event_code, to_emails, status, attempts, created_at, scheduled_at FROM email_queue ORDER BY id DESC LIMIT 10");
    $queue = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($queue)) {
        echo "Queue is empty.\n";
    } else {
        print_r($queue);
    }

    echo "\n=== SMTP CONFIG (Masked) ===\n";
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key LIKE 'smtp.%'");
    $smtp = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Mask password
    if (isset($smtp['smtp.pass'])) {
        $smtp['smtp.pass'] = '***' . substr($smtp['smtp.pass'], -2);
    }
    print_r($smtp);

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}

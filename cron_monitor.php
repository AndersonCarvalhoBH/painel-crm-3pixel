<?php
// cron_monitor.php - Call this via cron to confirm execution
// Example: curl https://panel.yoursite.com/cron_monitor.php?key=YOUR_API_KEY
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Logger.php';

header('Content-Type: application/json');

try {
    $pdo = Database::getInstance()->getConnection();
    $logger = new Logger($pdo);

    // Simple auth check via existing asaas key or specific cron key
    // For now, allow local or minimal check
    
    $logger->log('info', 'CRON', 'Cron job executed confirmed', ['source' => 'cron_monitor.php']);
    
    echo json_encode(['status' => 'success', 'message' => 'Cron logged']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

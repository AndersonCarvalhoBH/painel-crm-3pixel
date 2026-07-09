<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// Cron para envio de emails da fila
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/EmailQueueService.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    echo 'Erro DB: ' . $e->getMessage() . "\n";
    exit(1);
}

$queueService = new EmailQueueService($pdo);
$processed = $queueService->processQueue(20);

echo "OK: processados {$processed}\n";
?>

<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("HTTP/1.1 403 Forbidden");
    die("Acesso negado. Faça login como administrador para acessar esta ferramenta.");
}

ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);

echo "<pre>\n=== DISPARADOR MANUAL DE FILA DE EMAILS (Modo Admin) ===\n\n";

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/EmailQueueService.php';

try {
    $pdo = Database::getInstance()->getConnection();
    echo "✓ Conectado ao banco de dados\n";
    
    // Check queue stats before
    $stmt = $pdo->query("SELECT status, COUNT(*) as c FROM email_queue GROUP BY status");
    echo "Status da Fila (Antes):\n";
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($stats as $s) echo " - {$s['status']}: {$s['c']}\n";
    echo "\n";
    
    $queueService = new EmailQueueService($pdo);
    
    // Process queue
    echo "Iniciando processamento (max 5 itens por vez para teste)...\n";
    // We can't see the internal logs of processQueue easily unless we modify it or trust the return count
    // But EmailQueueService logs to email_logs table.
    
    $processed = $queueService->processQueue(5);
    echo "✓ Processamento concluído. Itens tentados: {$processed}\n\n";
    
    // Check queue stats after
    $stmt = $pdo->query("SELECT status, COUNT(*) as c FROM email_queue GROUP BY status");
    echo "Status da Fila (Depois):\n";
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($stats as $s) echo " - {$s['status']}: {$s['c']}\n";
    
    // Show latest logs
    echo "\nÚltimos 5 Logs de Erro (se houver):\n";
    $logs = $pdo->query("SELECT * FROM email_logs WHERE status='failed' ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    if(empty($logs)) echo "Nenhum erro recente.\n";
    foreach($logs as $log) {
        echo "[{$log['created_at']}] ID {$log['queue_id']}: {$log['error_message']}\n";
    }
    
    echo "\nÚltimos 5 Envios com Sucesso:\n";
    $logs = $pdo->query("SELECT * FROM email_logs WHERE status='sent' ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    if(empty($logs)) echo "Nenhum envio recente.\n";
    foreach($logs as $log) {
        echo "[{$log['created_at']}] ID {$log['queue_id']} para {$log['to_emails']}\n";
    }

} catch (Exception $e) {
    echo "ERRO CRÍTICO: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}

echo "\n=== FIM ===</pre>";

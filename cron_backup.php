<?php
/**
 * Cron de Backup Automático
 * Executar diariamente às 18h
 * Comando: php /caminho/para/cron_backup.php
 */

// Verificar se está sendo executado via CLI
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Acesso negado - Execute via CLI\n";
    exit(1);
}

// Configurar timezone
date_default_timezone_set('America/Sao_Paulo');

// Log de início
$logFile = __DIR__ . '/logs/backup_cron.log';
$logDir = dirname($logFile);
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logLine = "[{$timestamp}] {$message}\n";
    file_put_contents($logFile, $logLine, FILE_APPEND);
    echo $logLine;
}

logMessage("=== Iniciando backup automático ===");

try {
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/classes/BackupManager.php';

    $pdo = Database::getInstance()->getConnection();
    $manager = new BackupManager($pdo, __DIR__, __DIR__ . '/backups', 15);

    logMessage("BackupManager inicializado");

    $file = $manager->createBackup();
    $stats = $manager->getLastStats();
    
    $filesAdded = $stats['files_added'] ?? 0;
    $bytesAdded = $stats['bytes_added'] ?? 0;
    $sizeMB = round($bytesAdded / 1024 / 1024, 2);
    
    logMessage("Backup criado com sucesso: " . basename($file));
    logMessage("Estatísticas: {$filesAdded} arquivos, {$sizeMB} MB");
    
    if (isset($stats['errors']) && $stats['errors'] > 0) {
        logMessage("AVISO: {$stats['errors']} erros durante o backup");
    }
    
    logMessage("=== Backup concluído com sucesso ===");
    exit(0);
    
} catch (Throwable $e) {
    logMessage("ERRO FATAL: " . $e->getMessage());
    logMessage("Stack trace: " . $e->getTraceAsString());
    logMessage("=== Backup falhou ===");
    exit(1);
}
?>

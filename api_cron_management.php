<?php
/**
 * API para Gerenciamento de Cron Jobs
 * Processa testes, limpeza de logs e estatísticas
 */

session_start();
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

// Verificar se é admin
if ($_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    $pdo = Database::getInstance()->getConnection();
    
    switch ($action) {
        case 'test_cron':
            testCron();
            break;
            
        case 'clear_log':
            clearLog();
            break;
            
        case 'get_log':
            getLog();
            break;
            
        case 'get_stats':
            getStats();
            break;
            
        case 'get_last_execution':
            getLastExecution();
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Ação inválida']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * Testa execução de um cron
 */
function testCron() {
    $cronId = $_POST['cron_id'] ?? '';
    
    $cronFiles = [
        'ai_queue' => 'cron_process_ai_queue.php',
        'sync_asaas' => 'cron_sync_asaas.php',
        'delinquency' => 'cron_delinquency.php',
        'email_queue' => 'cron_email_queue.php',
        'tickets_sla' => 'cron_tickets_sla.php',
        'suspension' => 'cron_suspension.php',
        'backup' => 'cron_backup.php',
        'monitor' => 'cron_monitor.php'
    ];
    
    if (!isset($cronFiles[$cronId])) {
        echo json_encode(['success' => false, 'message' => 'Cron inválido']);
        return;
    }
    
    $file = __DIR__ . '/' . $cronFiles[$cronId];
    
    if (!file_exists($file)) {
        echo json_encode(['success' => false, 'message' => 'Arquivo não encontrado: ' . $cronFiles[$cronId]]);
        return;
    }
    
    // Executar cron
    $output = [];
    $returnCode = 0;
    
    $startTime = microtime(true);
    exec("php " . escapeshellarg($file) . " 2>&1", $output, $returnCode);
    $executionTime = round((microtime(true) - $startTime) * 1000, 2);
    
    echo json_encode([
        'success' => true,
        'output' => implode("\n", $output),
        'return_code' => $returnCode,
        'execution_time' => $executionTime,
        'status' => $returnCode === 0 ? 'success' : 'error'
    ]);
}

/**
 * Limpa log de um cron
 */
function clearLog() {
    $cronId = $_POST['cron_id'] ?? '';
    
    $logFiles = [
        'ai_queue' => 'logs/ai_queue.log',
        'sync_asaas' => 'logs/cron_sync.log',
        'delinquency' => 'logs/delinquency.log',
        'email_queue' => 'logs/email_queue.log',
        'tickets_sla' => 'logs/tickets_sla.log',
        'suspension' => 'logs/suspension.log',
        'backup' => 'logs/backup_cron.log',
        'monitor' => 'logs/monitor.log'
    ];
    
    if (!isset($logFiles[$cronId])) {
        echo json_encode(['success' => false, 'message' => 'Log inválido']);
        return;
    }
    
    $logFile = __DIR__ . '/' . $logFiles[$cronId];
    
    if (file_exists($logFile)) {
        file_put_contents($logFile, '');
        echo json_encode(['success' => true, 'message' => 'Log limpo com sucesso']);
    } else {
        echo json_encode(['success' => true, 'message' => 'Log não existe ou já está vazio']);
    }
}

/**
 * Retorna conteúdo do log
 */
function getLog() {
    $cronId = $_GET['cron_id'] ?? '';
    $lines = (int)($_GET['lines'] ?? 50);
    
    $logFiles = [
        'ai_queue' => 'logs/ai_queue.log',
        'sync_asaas' => 'logs/cron_sync.log',
        'delinquency' => 'logs/delinquency.log',
        'email_queue' => 'logs/email_queue.log',
        'tickets_sla' => 'logs/tickets_sla.log',
        'suspension' => 'logs/suspension.log',
        'backup' => 'logs/backup_cron.log',
        'monitor' => 'logs/monitor.log'
    ];
    
    if (!isset($logFiles[$cronId])) {
        echo json_encode(['success' => false, 'message' => 'Log inválido']);
        return;
    }
    
    $logFile = __DIR__ . '/' . $logFiles[$cronId];
    
    if (!file_exists($logFile)) {
        echo json_encode(['success' => true, 'content' => 'Log vazio ou não encontrado.']);
        return;
    }
    
    $content = file($logFile);
    $content = array_slice($content, -$lines);
    
    echo json_encode([
        'success' => true,
        'content' => implode('', $content),
        'total_lines' => count(file($logFile))
    ]);
}

/**
 * Retorna estatísticas dos crons
 */
function getStats() {
    global $pdo;
    
    $stats = [
        'total_crons' => 8,
        'high_priority' => 3,
        'medium_priority' => 4,
        'low_priority' => 1
    ];
    
    // Verificar última execução de cada cron
    $logFiles = [
        'ai_queue' => 'logs/ai_queue.log',
        'sync_asaas' => 'logs/cron_sync.log',
        'delinquency' => 'logs/delinquency.log',
        'email_queue' => 'logs/email_queue.log',
        'tickets_sla' => 'logs/tickets_sla.log',
        'suspension' => 'logs/suspension.log',
        'backup' => 'logs/backup_cron.log',
        'monitor' => 'logs/monitor.log'
    ];
    
    $executions = [];
    foreach ($logFiles as $id => $file) {
        $fullPath = __DIR__ . '/' . $file;
        if (file_exists($fullPath)) {
            $lines = file($fullPath);
            if (!empty($lines)) {
                $lastLine = end($lines);
                if (preg_match('/\[([\d\-\s:]+)\]/', $lastLine, $matches)) {
                    $executions[$id] = $matches[1];
                }
            }
        }
    }
    
    $stats['last_executions'] = $executions;
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

/**
 * Retorna última execução de um cron específico
 */
function getLastExecution() {
    $cronId = $_GET['cron_id'] ?? '';
    
    $logFiles = [
        'ai_queue' => 'logs/ai_queue.log',
        'sync_asaas' => 'logs/cron_sync.log',
        'delinquency' => 'logs/delinquency.log',
        'email_queue' => 'logs/email_queue.log',
        'tickets_sla' => 'logs/tickets_sla.log',
        'suspension' => 'logs/suspension.log',
        'backup' => 'logs/backup_cron.log',
        'monitor' => 'logs/monitor.log'
    ];
    
    if (!isset($logFiles[$cronId])) {
        echo json_encode(['success' => false, 'message' => 'Cron inválido']);
        return;
    }
    
    $logFile = __DIR__ . '/' . $logFiles[$cronId];
    
    if (!file_exists($logFile)) {
        echo json_encode(['success' => true, 'last_execution' => 'Nunca executado']);
        return;
    }
    
    $lines = file($logFile);
    if (empty($lines)) {
        echo json_encode(['success' => true, 'last_execution' => 'Nunca executado']);
        return;
    }
    
    $lastLine = end($lines);
    if (preg_match('/\[([\d\-\s:]+)\]/', $lastLine, $matches)) {
        $date = new DateTime($matches[1]);
        $now = new DateTime();
        $diff = $now->diff($date);
        
        if ($diff->days > 0) {
            $timeAgo = $diff->days . ' dia(s) atrás';
        } elseif ($diff->h > 0) {
            $timeAgo = $diff->h . ' hora(s) atrás';
        } elseif ($diff->i > 0) {
            $timeAgo = $diff->i . ' minuto(s) atrás';
        } else {
            $timeAgo = 'Agora mesmo';
        }
        
        echo json_encode([
            'success' => true,
            'last_execution' => $timeAgo,
            'timestamp' => $matches[1]
        ]);
    } else {
        echo json_encode(['success' => true, 'last_execution' => 'Desconhecido']);
    }
}

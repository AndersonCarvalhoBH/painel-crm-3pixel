<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * CRON JOB - Verificação Diária de Inadimplência
 * Executar uma vez por dia (ex: 02:00 AM)
 * Suspende serviços de clientes com faturas atrasadas há mais de 5 dias
 */

ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/BillingManager.php';
require_once __DIR__ . '/classes/MailSender.php';
require_once __DIR__ . '/helpers/notification_helper.php';
require_once __DIR__ . '/helpers/automation_helper.php';
require_once __DIR__ . '/classes/Logger.php';

$logFile = __DIR__ . '/logs/cron_suspension.log';

$logger = null;

function logCron($msg) {
    global $logFile, $logger;
    $date = date('Y-m-d H:i:s');
    $line = "[$date] $msg" . PHP_EOL;
    file_put_contents($logFile, $line, FILE_APPEND);
    echo $line;
    
    if ($logger && $logger instanceof Logger) {
        $type = stripos($msg, 'erro') !== false ? 'error' : 'info';
        $logger->log($type, 'cron_suspension', $msg);
    }
}

try {
    logCron("Iniciando verificacao de inadimplencia...");

    $pdo = Database::getInstance()->getConnection();
    $logger = new Logger($pdo);
    
    // Config Asaas
    $apiKey = envValue('ASAAS_API_KEY');
    $env = envValue('ASAAS_ENV', 'production');
    
    if (!$apiKey) {
        throw new Exception("API Key do Asaas nao configurada.");
    }
    
    require_once __DIR__ . '/classes/WhmService.php';

    $billingManager = new BillingManager($pdo, $apiKey, $env);
    
    // Configurar WHM
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('whm_host', 'whm_username', 'whm_api_token')");
        $whmSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        if (!empty($whmSettings['whm_host']) && !empty($whmSettings['whm_username']) && !empty($whmSettings['whm_api_token'])) {
            $whmService = new WhmService(
                $whmSettings['whm_host'],
                $whmSettings['whm_username'],
                $whmSettings['whm_api_token']
            );
            $billingManager->setWhmService($whmService);
            logCron("WHM Service configurado com sucesso.");
        } else {
            logCron("AVISO: Configurações do WHM incompletas. A suspensão no servidor não será executada.");
        }
    } catch (Exception $e) {
        logCron("Erro ao configurar WHM: " . $e->getMessage());
    }
    
    // Data limite: 5 dias atrás
    $limitDate = date('Y-m-d', strtotime('-5 days'));
    
    // Buscar pagamentos vencidos no Asaas
    $offset = 0;
    $limit = 50;
    $hasMore = true;
    $suspendedClients = [];
    
    while ($hasMore) {
        $url = "/payments?status=OVERDUE&dueDate[le]={$limitDate}&offset={$offset}&limit={$limit}";
        $response = makeAsaasRequest($apiKey, $env, $url);
        
        if (!$response['success']) {
            throw new Exception("Erro ao consultar Asaas: " . ($response['error'] ?? 'Unknown'));
        }
        
        $payments = $response['data']['data'] ?? [];
        if (empty($payments)) {
            $hasMore = false;
            break;
        }
        
        foreach ($payments as $payment) {
            $customerId = $payment['customer'];
            $paymentId = $payment['id'];
            $dueDate = $payment['dueDate'];
            
            // Buscar cliente e email
            $stmt = $pdo->prepare("SELECT id, name, status, user_id, email FROM clients WHERE asaas_customer_id = ? AND status = 'active'");
            $stmt->execute([$customerId]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($client && !in_array($client['id'], $suspendedClients)) {
                logCron("Suspendendo cliente #{$client['id']} ({$client['name']}) por inadimplencia. Fatura {$paymentId} vencida em {$dueDate}");
                
                try {
                    $billingManager->suspendClientProjects($client['id']);
                    
                    // Notificar
                    if ($client['user_id']) {
                        sendNotification(
                            $client['user_id'],
                            'Serviços Suspensos',
                            "Seus serviços foram suspensos devido a fatura vencida em {$dueDate}. Regularize para reativação imediata.",
                            'error'
                        );
                    }

                    // Tenta disparar automação configurada; se não houver, envia email padrão (hardcoded)
                    $automationTriggered = function_exists('triggerAutomation')
                        ? triggerAutomation('hosting.suspended', ['client' => $client, 'email' => $client['email']])
                        : false;

                    if (!$automationTriggered && !empty($client['email'])) {
                        try {
                            $mailer = new MailSender();
                            $mailer->send([
                                'to' => [$client['email']],
                                'subject' => 'URGENTE: Serviços Suspensos - 3 Pixel Design',
                                'html' => "<h3>Serviços Suspensos</h3><p>Olá {$client['name']},</p><p>Devido à pendência financeira da fatura com vencimento em <strong>{$dueDate}</strong>, seus serviços foram temporariamente suspensos.</p><p>Para reativar imediatamente, efetue o pagamento da fatura em aberto.</p>",
                                'text' => "Olá {$client['name']}, seus serviços foram suspensos devido à fatura vencida em {$dueDate}. Regularize para reativação."
                            ]);
                        } catch (Exception $e) {
                            logCron("Erro ao enviar email suspensão: " . $e->getMessage());
                        }
                    }
                    
                    $suspendedClients[] = $client['id'];
                } catch (Exception $e) {
                    logCron("Erro ao suspender cliente #{$client['id']}: " . $e->getMessage());
                }
            }
        }
        
        $offset += $limit;
        if (!$response['data']['hasMore']) {
            $hasMore = false;
        }
    }
    
    logCron("Concluido. Total clientes suspensos: " . count($suspendedClients));

} catch (Exception $e) {
    logCron("ERRO FATAL: " . $e->getMessage());
}

function makeAsaasRequest($apiKey, $env, $endpoint) {
    $baseUrl = $env === 'production' ? 'https://www.asaas.com/api/v3' : 'https://sandbox.asaas.com/api/v3';
    $url = $baseUrl . $endpoint;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'access_token: ' . $apiKey,
        'Content-Type: application/json'
    ]);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $data = json_decode($result, true);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        return ['success' => true, 'data' => $data];
    } else {
        return ['success' => false, 'error' => $result];
    }
}
?>

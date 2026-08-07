<?php

/**
 * Webhook do Asaas
 * Recebe e processa notificações automáticas do Asaas
 */

// Configurações
header('Content-Type: application/json; charset=utf-8');

// Ler API Key e Token de Autenticação do Webhook do .env
$envFile = __DIR__ . '/.env';
$apiKey = '';
$webhookToken = '';
$envType = 'production';
if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (preg_match('/ASAAS_API_KEY=(.*)/', $envContent, $matches)) {
        $apiKey = trim($matches[1]);
    }
    if (preg_match('/ASAAS_WEBHOOK_TOKEN=(.*)/', $envContent, $matches)) {
        $webhookToken = trim($matches[1]);
    }
    if (preg_match('/ASAAS_ENV=(.*)/', $envContent, $matches)) {
        $envType = trim($matches[1]);
    }
}

// Carregar BillingManager e MailSender
require_once __DIR__ . '/classes/BillingManager.php';
require_once __DIR__ . '/classes/MailSender.php';
require_once __DIR__ . '/helpers/notification_helper.php';
require_once __DIR__ . '/helpers/automation_helper.php';
require_once __DIR__ . '/classes/Logger.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';

// Validar token de autenticação do webhook (configurado em Configurações > Integrações > Asaas).
// O Asaas envia esse token no header "asaas-access-token" quando configurado no painel dele.
// Se nenhum token estiver configurado ainda, aceita a requisição (compatibilidade), mas registra o aviso.
if (!empty($webhookToken)) {
    $receivedToken = $_SERVER['HTTP_ASAAS_ACCESS_TOKEN'] ?? '';
    if (!hash_equals($webhookToken, $receivedToken)) {
        http_response_code(401);
        logWebhook('ERRO: Token de autenticação do webhook inválido ou ausente', null);
        exit(json_encode(['error' => 'Invalid webhook token']));
    }
} else {
    logWebhook('AVISO: Nenhum ASAAS_WEBHOOK_TOKEN configurado — webhook aceitando requisições sem autenticação', null);
}

// Ler dados do webhook
$payload = file_get_contents('php://input');
$data = json_decode($payload, true);

if (!$data) {
    http_response_code(400);
    logWebhook('ERRO: Payload inválido', $payload);
    exit(json_encode(['error' => 'Invalid payload']));
}

// Log do webhook recebido
logWebhook('Webhook recebido', $data);

// Conectar ao banco
require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $logger = new Logger($pdo);
} catch (Exception $e) {
    http_response_code(500);
    logWebhook('ERRO: Conexão com banco falhou', $e->getMessage());
    exit(json_encode(['error' => 'Database connection failed']));
}

// Processar evento
$event = $data['event'] ?? '';
$response = ['success' => false, 'message' => 'Evento não processado'];

try {
    switch ($event) {
        // PAGAMENTOS
        case 'PAYMENT_CONFIRMED':
        case 'PAYMENT_RECEIVED':
            $response = processarPagamentoConfirmado($pdo, $data);
            break;
            
        case 'PAYMENT_OVERDUE':
            $response = processarPagamentoVencido($pdo, $data);
            break;
            
        case 'PAYMENT_REFUNDED':
            $response = processarPagamentoEstornado($pdo, $data);
            break;
            
        case 'PAYMENT_UPDATED':
            $response = processarPagamentoAtualizado($pdo, $data);
            break;

        case 'PAYMENT_CREATED':
            $response = processarPagamentoCriado($pdo, $data);
            break;
            
        // ASSINATURAS
        case 'SUBSCRIPTION_CREATED':
            $response = processarAssinaturaCriada($pdo, $data);
            break;
            
        case 'SUBSCRIPTION_UPDATED':
            $response = processarAssinaturaAtualizada($pdo, $data);
            break;
            
        case 'SUBSCRIPTION_DELETED':
            $response = processarAssinaturaCancelada($pdo, $data);
            break;
            
        // NOTAS FISCAIS
        case 'INVOICE_CREATED':
        case 'INVOICE_UPDATED':
        case 'INVOICE_AUTHORIZED':
        case 'INVOICE_CANCELED':
        case 'INVOICE_ERROR':
            $response = processarNotaFiscalAsaas($pdo, $data);
            break;
            
        // SAÍDAS (TRANSFERÊNCIAS E PAGAMENTOS)
        case 'TRANSFER_DONE':
        case 'TRANSFER_CONFIRMED':
            $response = processarSaidaAsaas($pdo, $data, 'TRANSFER');
            break;
            
        case 'BILL_PAID':
            $response = processarSaidaAsaas($pdo, $data, 'BILL');
            break;
            
        default:
            $response = ['success' => true, 'message' => 'Evento registrado mas não processado: ' . $event];
            break;
    }
    
    logWebhook('Evento processado: ' . $event, $response);
    
} catch (Exception $e) {
    http_response_code(500);
    $response = ['success' => false, 'message' => 'Erro ao processar: ' . $e->getMessage()];
    logWebhook('ERRO ao processar evento', $e->getMessage());
}

// Retornar resposta
http_response_code(200);
echo json_encode($response);

// ============================================================================
// FUNÇÕES DE PROCESSAMENTO
// ============================================================================

function processarPagamentoConfirmado($pdo, $data) {
    global $apiKey, $envType;
    
    // Garantir que envType tenha valor padrão se não definido
    $envType = $envType ?? 'production';
    
    $payment = $data['payment'] ?? [];
    $paymentId = $payment['id'] ?? null;
    $customerId = $payment['customer'] ?? null;
    $subscriptionId = $payment['subscription'] ?? null;
    $value = $payment['value'] ?? 0;
    $status = 'RECEIVED';
    
    if (!$paymentId) {
        logWebhook('ERRO: ID do pagamento não encontrado', $data);
        return ['success' => false, 'message' => 'ID do pagamento não encontrado'];
    }

    // Buscar cliente pelo asaas_customer_id
    $client = null;
    if ($customerId) {
        $stmt = $pdo->prepare("SELECT id, user_id, name, email, status FROM clients WHERE asaas_customer_id = ? OR asaas_id = ?");
        $stmt->execute([$customerId, $customerId]);
        $client = $stmt->fetch();
        if (!$client) {
            logWebhook('AVISO: Cliente não encontrado para customer_id', $customerId);
        }
    }
    $wasDelinquent = $client && in_array($client['status'] ?? '', ['overdue', 'suspended'], true);

    // Notificações e registro do pagamento vêm ANTES de qualquer chamada de risco (WHM/Asaas/automação/e-mail).
    // Um erro fatal nessas integrações não pode mais impedir o admin/cliente de serem avisados.
    if ($client && $client['user_id']) {
        sendNotification(
            $client['user_id'],
            'Pagamento Confirmado',
            "Recebemos seu pagamento de R$ " . number_format($value, 2, ',', '.') . ". Muito obrigado!",
            'success'
        );
    }

    // Atualizar a tabela payments real, não apenas os logs
    try {
        $stmtPayment = $pdo->prepare("UPDATE payments SET status = ?, updated_at = NOW() WHERE asaas_id = ?");
        $stmtPayment->execute([$status, $paymentId]);
    } catch (Throwable $e) {}

    // Registrar log de pagamento
    registrarLogPagamento($pdo, $paymentId, $customerId, $value, $status, 'Pagamento confirmado via webhook');

    // Notificar Admins (exceto quem tem 'clientes_ocultar_valores' marcado —
    // essa notificação expõe valor pago)
    try {
        $admins = getFinancialNotificationRecipients($pdo);
        foreach ($admins as $adminId) {
            sendNotification(
                $adminId,
                'Pagamento Recebido',
                "Pagamento de R$ " . number_format($value, 2, ',', '.') . " recebido de " . ($client['name'] ?? 'Cliente Desconhecido') . ".",
                'success'
            );
        }
    } catch (Throwable $e) {
        logWebhook('ERRO ao notificar admins', $e->getMessage());
    }

    // Reativação de projetos, sincronização de datas, automação e e-mail — riscos isolados aqui,
    // não afetam mais as notificações/registro de pagamento acima.
    if ($client) {
        try {
            $billingManager = new BillingManager($pdo, $apiKey, $envType);

            // Configurar WHM Service para reativação no servidor
            try {
                require_once __DIR__ . '/config/whm.php';
                $whmCfg = loadWhmConfig();

                if (!empty($whmCfg['base_url']) && !empty($whmCfg['api_user']) && !empty($whmCfg['api_token'])) {
                    require_once __DIR__ . '/classes/WhmService.php';
                    $whmService = new WhmService(
                        $whmCfg['base_url'],
                        $whmCfg['api_user'],
                        $whmCfg['api_token']
                    );
                    $billingManager->setWhmService($whmService);
                }
            } catch (Throwable $e) { /* Ignore config error */ }

            $billingManager->reactivateClientProjects($client['id']);
            $billingManager->syncSubscriptionDates($client['id']);

            // Só dispara "hospedagem reativada" se o cliente realmente estava suspenso/inadimplente antes
            // deste pagamento — senão todo pagamento em dia dispararia esse e-mail à toa.
            if ($wasDelinquent && function_exists('triggerAutomation')) {
                triggerAutomation('hosting.unsuspended', [
                    'client' => $client,
                    'email' => $client['email']
                ]);
            }

            // Tentar Automação (Gatinho)
            $context = [
                'client' => $client,
                'payment' => ['id' => $paymentId, 'value' => $value],
                'invoice' => [
                    'amount' => number_format($value, 2, ',', '.'),
                    'due_date' => !empty($payment['dueDate']) ? date('d/m/Y', strtotime($payment['dueDate'])) : '',
                    'description' => $payment['description'] ?? '',
                    'url' => $payment['invoiceUrl'] ?? ''
                ],
                'value' => number_format($value, 2, ',', '.'),
                'email' => $client['email']
            ];

            // Tenta disparar automação configurada
            $automationTriggered = function_exists('triggerAutomation') ? triggerAutomation('invoice.paid', $context) : false;

            // Se não houve automação, enviar email padrão (Hardcoded)
            if (!$automationTriggered && !empty($client['email'])) {
                try {
                    require_once __DIR__ . '/classes/MailSender.php';
                    $mailer = new MailSender();
                    $mailer->send([
                        'to' => [$client['email']],
                        'subject' => 'Pagamento Confirmado - 3 Pixel Design',
                        'html' => "<h3>Pagamento Confirmado</h3><p>Olá {$client['name']},</p><p>Recebemos o pagamento de R$ " . number_format($value, 2, ',', '.') . " referente à sua assinatura/fatura.</p><p>Muito obrigado!</p>",
                        'text' => "Olá {$client['name']}, recebemos o pagamento de R$ " . number_format($value, 2, ',', '.') . "."
                    ]);
                } catch (Throwable $e) { error_log("Erro ao enviar email pagamento: " . $e->getMessage()); }
            }

            logWebhook('Cliente reativado', ['client_id' => $client['id'], 'customer_id' => $customerId]);
        } catch (Throwable $e) {
            logWebhook('ERRO ao reativar cliente', $e->getMessage());
            // Não falhar o webhook por erro na reativação — notificações já foram enviadas acima
        }
    }

    return ['success' => true, 'message' => 'Pagamento confirmado e projetos reativados'];
}

function processarPagamentoVencido($pdo, $data) {
    global $apiKey, $envType;
    $envType = $envType ?? 'production';
    
    $payment = $data['payment'] ?? [];
    $paymentId = $payment['id'] ?? null;
    $customerId = $payment['customer'] ?? null;
    $subscriptionId = $payment['subscription'] ?? null;
    $value = $payment['value'] ?? 0;
    
    if (!$paymentId) {
        logWebhook('ERRO: ID do pagamento não encontrado', $data);
        return ['success' => false, 'message' => 'ID do pagamento não encontrado'];
    }
    
    // Buscar cliente pelo asaas_customer_id
    if ($customerId) {
        $stmt = $pdo->prepare("SELECT id, user_id, name, email FROM clients WHERE asaas_customer_id = ? OR asaas_id = ?");
        $stmt->execute([$customerId, $customerId]);
        $client = $stmt->fetch();
        
        if ($client) {
            try {
                // Marca o cliente como Inadimplente assim que a fatura vence (não espera os 5 dias
                // de tolerância do cron_suspension.php, que só chega a suspender o serviço).
                // Não sobrescreve quem já está 'suspended' ou foi desativado manualmente ('inactive').
                $stmtOverdue = $pdo->prepare("UPDATE clients SET status = 'overdue' WHERE id = ? AND status = 'active'");
                $stmtOverdue->execute([$client['id']]);

                // Usar BillingManager para suspender projetos
                $billingManager = new BillingManager($pdo, $apiKey, $envType);

                // Enviar Notificação (Alerta)
                if ($client['user_id']) {
                    sendNotification(
                        $client['user_id'],
                        'Pagamento Vencido',
                        "Sua fatura venceu. Apos 5 dias, os servicos podem ser suspensos.",
                        'warning'
                    );
                }
                
                // Tentar Automação (Gatinho)
                $context = [
                    'client' => $client,
                    'payment' => ['id' => $paymentId, 'value' => $value],
                    'invoice' => [
                        'amount' => number_format($value, 2, ',', '.'),
                        'due_date' => !empty($payment['dueDate']) ? date('d/m/Y', strtotime($payment['dueDate'])) : '',
                        'description' => $payment['description'] ?? '',
                        'url' => $payment['invoiceUrl'] ?? ''
                    ],
                    'value' => number_format($value, 2, ',', '.'),
                    'email' => $client['email']
                ];
                $automationTriggered = function_exists('triggerAutomation') ? triggerAutomation('invoice.overdue', $context) : false;

                // Enviar Email (Novo)
                if (!$automationTriggered && !empty($client['email'])) {
                    try {
                        require_once __DIR__ . '/classes/MailSender.php';
                        $mailer = new MailSender();
                        $mailer->send([
                            'to' => [$client['email']],
                            'subject' => 'Aviso de Fatura Vencida',
                            'html' => "<h3>Fatura Vencida</h3><p>Olá {$client['name']},</p><p>Consta em nosso sistema uma fatura vencida. Evite a suspensão dos serviços regularizando o pagamento o quanto antes.</p>",
                            'text' => "Olá {$client['name']}, consta uma fatura vencida em nosso sistema."
                        ]);
                    } catch (Exception $e) { error_log("Erro ao enviar email vencimento: " . $e->getMessage()); }
                }

                logWebhook('Pagamento Vencido (Suspensão agendada)', ['client_id' => $client['id'], 'customer_id' => $customerId]);
            } catch (Exception $e) {
                logWebhook('ERRO ao processar vencimento', $e->getMessage());
            }
        }
    }
    // Atualizar a tabela payments
    try {
        $stmtPayment = $pdo->prepare("UPDATE payments SET status = 'OVERDUE', updated_at = NOW() WHERE asaas_id = ?");
        $stmtPayment->execute([$paymentId]);
    } catch(Exception $e) {}
    
    registrarLogPagamento($pdo, $paymentId, $customerId, 0, 'OVERDUE', 'Pagamento vencido via webhook');
    
    return ['success' => true, 'message' => 'Pagamento vencido registrado (suspensao pendente cron)'];
}

function processarPagamentoEstornado($pdo, $data) {
    $payment = $data['payment'] ?? [];
    $paymentId = $payment['id'] ?? null;
    $customerId = $payment['customer'] ?? null;
    $value = $payment['value'] ?? 0;
    
    if (!$paymentId) {
        return ['success' => false, 'message' => 'ID do pagamento não encontrado'];
    }
    // Atualizar tabela payments
    try {
        $stmtPayment = $pdo->prepare("UPDATE payments SET status = 'REFUNDED', updated_at = NOW() WHERE asaas_id = ?");
        $stmtPayment->execute([$paymentId]);
    } catch(Exception $e) {}
    
    registrarLogPagamento($pdo, $paymentId, $customerId, $value, 'REFUNDED', 'Pagamento estornado via webhook');
    
    return ['success' => true, 'message' => 'Estorno processado'];
}

function processarPagamentoAtualizado($pdo, $data) {
    $payment = $data['payment'] ?? [];
    $paymentId = $payment['id'] ?? null;
    $customerId = $payment['customer'] ?? null;
    $status = $payment['status'] ?? '';
    
    if (!$paymentId) {
        return ['success' => false, 'message' => 'ID do pagamento não encontrado'];
    }
    // Atualizar tabela payments
    try {
        $stmtPayment = $pdo->prepare("UPDATE payments SET status = ?, updated_at = NOW() WHERE asaas_id = ?");
        $stmtPayment->execute([$status, $paymentId]);
    } catch(Exception $e) {}
    
    registrarLogPagamento($pdo, $paymentId, $customerId, 0, $status, 'Pagamento atualizado via webhook');
    
    return ['success' => true, 'message' => 'Pagamento atualizado'];
}

function processarPagamentoCriado($pdo, $data) {
    $payment = $data['payment'] ?? [];
    $subscriptionId = $payment['subscription'] ?? null;
    $customerId = $payment['customer'] ?? null;
    $value = $payment['value'] ?? 0;

    // PAYMENT_CREATED de uma cobrança avulsa (sem assinatura) não é assunto deste handler.
    if (!$subscriptionId) {
        return ['success' => true, 'message' => 'Pagamento avulso registrado, sem ação'];
    }

    try {
        $stmt = $pdo->prepare("SELECT client_id, created_at FROM subscriptions WHERE asaas_subscription_id = ?");
        $stmt->execute([$subscriptionId]);
        $subscription = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$subscription) {
            return ['success' => true, 'message' => 'Assinatura não encontrada localmente, sem ação'];
        }

        // Só é "renovação" se a assinatura já existir há mais de 1 dia — a cobrança do
        // primeiro ciclo (criação da assinatura) já é coberta por subscription.created.
        $subscriptionAgeHours = (strtotime('now') - strtotime($subscription['created_at'])) / 3600;
        if ($subscriptionAgeHours < 24) {
            return ['success' => true, 'message' => 'Primeira cobrança da assinatura, sem ação'];
        }

        $stmt = $pdo->prepare("SELECT id, user_id, name, email FROM clients WHERE id = ?");
        $stmt->execute([$subscription['client_id']]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($client && function_exists('triggerAutomation')) {
            triggerAutomation('subscription.renewed', [
                'client' => $client,
                'subscription' => ['id' => $subscriptionId, 'value' => $value],
                'value' => number_format($value, 2, ',', '.'),
                'email' => $client['email']
            ]);
        }
    } catch (Throwable $e) {
        logWebhook('ERRO ao processar renovação de assinatura', $e->getMessage());
    }

    return ['success' => true, 'message' => 'Renovação de assinatura processada'];
}

function processarAssinaturaCriada($pdo, $data) {
    $subscription = $data['subscription'] ?? [];
    $subscriptionId = $subscription['id'] ?? null;
    $customerId = $subscription['customer'] ?? null;
    $value = $subscription['value'] ?? 0;
    $cycle = $subscription['cycle'] ?? 'MONTHLY';
    $nextDueDate = $subscription['nextDueDate'] ?? null;
    
    if (!$subscriptionId || !$customerId) {
        return ['success' => false, 'message' => 'Dados incompletos da assinatura'];
    }
    
    // Buscar cliente no banco
    $stmt = $pdo->prepare("SELECT id, user_id, name, email FROM clients WHERE asaas_customer_id = ? OR asaas_id = ?");
    $stmt->execute([$customerId, $customerId]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($client) {
        // Verificar se já existe assinatura
        $stmt = $pdo->prepare("SELECT id FROM subscriptions WHERE asaas_subscription_id = ?");
        $stmt->execute([$subscriptionId]);
        $existingSubscription = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$existingSubscription) {
            // Criar nova assinatura
            $stmt = $pdo->prepare("
                INSERT INTO subscriptions (client_id, plan_id, asaas_subscription_id, amount, billing_cycle, status, next_billing_date, created_at, updated_at)
                VALUES (?, NULL, ?, ?, ?, 'active', ?, NOW(), NOW())
            ");
            $billingCycle = $cycle === 'MONTHLY' ? 'monthly' : 'yearly';
            $stmt->execute([$client['id'], $subscriptionId, $value, $billingCycle, $nextDueDate]);

            // Notificar
            if ($client['user_id']) {
                sendNotification(
                    $client['user_id'],
                    'Assinatura Criada',
                    "Sua assinatura foi configurada com sucesso. Valor: R$ " . number_format($value, 2, ',', '.'),
                    'success'
                );
            }

            // Tentar Automação (Gatinho)
            $context = [
                'client' => $client,
                'subscription' => ['id' => $subscriptionId, 'value' => $value],
                'value' => number_format($value, 2, ',', '.'),
                'email' => $client['email']
            ];
            $automationTriggered = function_exists('triggerAutomation') ? triggerAutomation('subscription.created', $context) : false;

            // Enviar Email (Novo)
            if (!$automationTriggered && !empty($client['email'])) {
                try {
                    require_once __DIR__ . '/classes/MailSender.php';
                    $mailer = new MailSender();
                    $mailer->send([
                        'to' => [$client['email']],
                        'subject' => 'Assinatura Confirmada',
                        'html' => "<h3>Assinatura Confirmada</h3><p>Olá {$client['name']},</p><p>Sua assinatura foi criada com sucesso! Valor: R$ " . number_format($value, 2, ',', '.') . ".</p>",
                        'text' => "Assinatura criada com sucesso. Valor: R$ " . number_format($value, 2, ',', '.')
                    ]);
                } catch (Exception $e) { error_log("Erro ao enviar email assinatura: " . $e->getMessage()); }
            }

            // Notificar Admins (exceto quem tem 'clientes_ocultar_valores' marcado)
            try {
                $admins = getFinancialNotificationRecipients($pdo);
                foreach ($admins as $adminId) {
                    sendNotification(
                        $adminId,
                        'Nova Assinatura',
                        "Nova assinatura criada para " . ($client['name'] ?? 'Cliente') . ". Valor: R$ " . number_format($value, 2, ',', '.'),
                        'info'
                    );
                }
            } catch (Exception $e) { /* ignore */ }
        }
    }
    
    return ['success' => true, 'message' => 'Assinatura criada processada'];
}

function processarAssinaturaAtualizada($pdo, $data) {
    $subscription = $data['subscription'] ?? [];
    $subscriptionId = $subscription['id'] ?? null;
    $value = $subscription['value'] ?? 0;
    $status = $subscription['status'] ?? 'ACTIVE';
    $nextDueDate = $subscription['nextDueDate'] ?? null;
    
    if (!$subscriptionId) {
        return ['success' => false, 'message' => 'ID da assinatura não encontrado'];
    }
    
    // Atualizar assinatura
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET amount = ?, status = ?, next_billing_date = ?, updated_at = NOW() 
        WHERE asaas_subscription_id = ?
    ");
    $statusMap = ['ACTIVE' => 'active', 'INACTIVE' => 'inactive', 'EXPIRED' => 'expired'];
    $statusDb = $statusMap[$status] ?? 'active';
    $stmt->execute([$value, $statusDb, $nextDueDate, $subscriptionId]);
    
    return ['success' => true, 'message' => 'Assinatura atualizada'];
}

function processarAssinaturaCancelada($pdo, $data) {
    $subscription = $data['subscription'] ?? [];
    $subscriptionId = $subscription['id'] ?? null;

    if (!$subscriptionId) {
        return ['success' => false, 'message' => 'ID da assinatura não encontrado'];
    }

    // Cancelar assinatura
    $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled', updated_at = NOW() WHERE asaas_subscription_id = ?");
    $stmt->execute([$subscriptionId]);

    // Buscar cliente dono da assinatura para disparar automação
    try {
        $stmt = $pdo->prepare("
            SELECT c.id, c.user_id, c.name, c.email
            FROM subscriptions s
            JOIN clients c ON c.id = s.client_id
            WHERE s.asaas_subscription_id = ?
        ");
        $stmt->execute([$subscriptionId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($client && function_exists('triggerAutomation')) {
            triggerAutomation('subscription.canceled', [
                'client' => $client,
                'subscription' => ['id' => $subscriptionId],
                'email' => $client['email']
            ]);
        }
    } catch (Throwable $e) {
        logWebhook('ERRO ao disparar automação de assinatura cancelada', $e->getMessage());
    }

    return ['success' => true, 'message' => 'Assinatura cancelada'];
}

function registrarLogPagamento($pdo, $paymentId, $customerId, $value, $status, $description) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO webhook_logs (event_type, payment_id, customer_id, amount, status, description, created_at)
            VALUES ('payment', ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$paymentId, $customerId, $value, $status, $description]);
    } catch (Exception $e) {
        // Se a tabela não existir, apenas logar no arquivo
        logWebhook('Aviso: Não foi possível registrar no banco', $e->getMessage());
    }
}

function logWebhook($message, $data) {
    global $logger;

    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/webhooks.log';
    $timestamp = date('Y-m-d H:i:s');
    $dataStr = is_array($data) || is_object($data) ? json_encode($data, JSON_PRETTY_PRINT) : $data;
    
    $logEntry = "[$timestamp] $message\n";
    if ($dataStr) {
        $logEntry .= "Dados: $dataStr\n";
    }
    $logEntry .= str_repeat('-', 80) . "\n";
    
    file_put_contents($logFile, $logEntry, FILE_APPEND);

    // Also log to DB if available
    if (isset($logger) && $logger instanceof Logger) {
        $meta = is_array($data) ? $data : ['data' => $data];
        $type = stripos($message, 'erro') !== false ? 'error' : 'info';
        $logger->log($type, 'WEBHOOK', $message, $meta);
    }
}

function processarNotaFiscalAsaas($pdo, $data) {
    if (!isset($data['invoice'])) {
        return ['success' => false, 'message' => 'Nenhuma nota fiscal no payload'];
    }

    $invoice = $data['invoice'];
    $asaasInvoiceId = $invoice['id'] ?? null;
    $status = $invoice['status'] ?? null;
    $customerId = $invoice['customer'] ?? null;
    $pdfUrl = $invoice['pdfUrl'] ?? null;
    $number = $invoice['number'] ?? null;
    $value = $invoice['value'] ?? 0;
    
    if (!$asaasInvoiceId) {
        return ['success' => false, 'message' => 'ID da nota não encontrado'];
    }

    $stmt = $pdo->prepare("SELECT id, name FROM clients WHERE asaas_customer_id = ? OR asaas_id = ?");
    $stmt->execute([$customerId, $customerId]);
    $client = $stmt->fetch();

    if ($client) {
        // Encontrar algum projeto do cliente
        $stmt = $pdo->prepare("SELECT id FROM projects WHERE client_id = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$client['id']]);
        $project = $stmt->fetch();
        
        if (!$project) {
            $stmt = $pdo->prepare("SELECT id FROM projects WHERE client_id = ? LIMIT 1");
            $stmt->execute([$client['id']]);
            $project = $stmt->fetch();
        }

        $projectId = $project ? $project['id'] : null;

        if ($projectId) {
            $stmt = $pdo->prepare("SELECT id FROM project_invoices WHERE asaas_invoice_id = ?");
            $stmt->execute([$asaasInvoiceId]);
            $existingInvoice = $stmt->fetch();

            $notes = "Nota do Asaas";
            // Apenas para exibir algo no filename
            $fileName = "Nota_Asaas_$asaasInvoiceId.pdf";

            if ($existingInvoice) {
                // Atualiza
                $stmt = $pdo->prepare("UPDATE project_invoices SET status = ?, amount = ?, file_path = ?, updated_at = NOW() WHERE asaas_invoice_id = ?");
                $stmt->execute([$status, $value, $pdfUrl ?: '', $asaasInvoiceId]);
            } else {
                // Insere
                $invoiceNumber = $number ?: 'ASAAS-' . substr($asaasInvoiceId, -6);
                $stmt = $pdo->prepare("
                    INSERT INTO project_invoices (project_id, uploaded_by, invoice_number, file_path, file_name, file_size, notes, issue_date, upload_date, asaas_invoice_id, status, amount)
                    VALUES (?, NULL, ?, ?, ?, 0, ?, CURDATE(), NOW(), ?, ?, ?)
                ");
                $stmt->execute([
                    $projectId, 
                    $invoiceNumber, 
                    $pdfUrl ?: '',
                    $fileName, 
                    $notes,
                    $asaasInvoiceId,
                    $status,
                    $value
                ]);
            }
        } else {
            logWebhook('AVISO: Cliente sem projetos. Nota fiscal Asaas não foi atrelada.', $customerId);
        }
    } else {
        logWebhook('AVISO: Cliente Asaas não encontrado em nossa base para Nota Fiscal', $customerId);
    }

    return ['success' => true, 'message' => 'Nota fiscal processada'];
}

function processarSaidaAsaas($pdo, $data, $type) {
    $asaasId = '';
    $value = 0;
    $description = '';
    $date = date('Y-m-d');
    
    if ($type === 'TRANSFER') {
        $transfer = $data['transfer'] ?? [];
        $asaasId = $transfer['id'] ?? '';
        $value = abs($transfer['value'] ?? 0);
        $description = "Transferência Asaas: " . ($transfer['description'] ?? $asaasId);
        $date = isset($transfer['transferDate']) ? substr($transfer['transferDate'], 0, 10) : date('Y-m-d');
    } else if ($type === 'BILL') {
        $bill = $data['billPayment'] ?? [];
        $asaasId = $bill['id'] ?? '';
        $value = abs($bill['value'] ?? 0);
        $description = "Pagamento de Conta: " . ($bill['description'] ?? $asaasId);
        $date = isset($bill['paymentDate']) ? substr($bill['paymentDate'], 0, 10) : date('Y-m-d');
    }
    
    if (empty($asaasId) || $value <= 0) {
        return ['success' => false, 'message' => 'Dados de saída inválidos'];
    }
    
    try {
        // Verificar se já existe
        $stmt = $pdo->prepare("SELECT id FROM expenses WHERE asaas_id = ?");
        $stmt->execute([$asaasId]);
        if ($stmt->fetch()) {
            return ['success' => true, 'message' => 'Saída já registrada anteriormente'];
        }
        
        // Inserir como despesa
        $stmt = $pdo->prepare("INSERT INTO expenses (asaas_id, description, amount, date, category, source) VALUES (?, ?, ?, ?, 'Asaas', 'ASAAS')");
        // Nota: se a coluna 'source' não existir, vamos ignorar ou adaptar.
        // Verifiquei que a tabela tem: id, asaas_id, description, amount, date, category, recurring, created_at.
        // Vou usar apenas as colunas que garanto que existem.
        
        $stmt = $pdo->prepare("INSERT INTO expenses (asaas_id, description, amount, date, category) VALUES (?, ?, ?, ?, 'Asaas')");
        $stmt->execute([$asaasId, $description, $value, $date]);
        
        logWebhook("Saída Asaas registrada: $asaasId", ['value' => $value, 'type' => $type]);
        
        return ['success' => true, 'message' => 'Saída registrada com sucesso'];
    } catch (Exception $e) {
        logWebhook("ERRO ao registrar saída Asaas", $e->getMessage());
        return ['success' => false, 'message' => 'Erro ao registrar saída: ' . $e->getMessage()];
    }
}
?>

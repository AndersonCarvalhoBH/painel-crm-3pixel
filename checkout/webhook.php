<?php
/**
 * Webhook para receber notificações do Asaas
 * Eventos: PAYMENT_CONFIRMED, PAYMENT_RECEIVED, PAYMENT_OVERDUE, etc
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AsaasAPI.php';

// Log do webhook para debug
$logFile = __DIR__ . '/webhook_log.txt';
file_put_contents($logFile, "\n" . str_repeat('=', 50) . "\n", FILE_APPEND);
file_put_contents($logFile, date('Y-m-d H:i:s') . " - Webhook recebido\n", FILE_APPEND);

// Pegar dados do webhook
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Log dos dados
file_put_contents($logFile, "Dados: " . json_encode($data, JSON_PRETTY_PRINT) . "\n", FILE_APPEND);

try {
    // 1. Validar token do webhook (se configurado)
    $webhookToken = $_GET['token'] ?? '';
    if (!AsaasAPI::validateWebhook($webhookToken)) {
        file_put_contents($logFile, "❌ Token inválido\n", FILE_APPEND);
        http_response_code(403);
        exit;
    }
    
    // 2. Verificar se é um evento de pagamento
    $event = $data['event'] ?? '';
    $payment = $data['payment'] ?? [];
    
    if (empty($payment['id'])) {
        file_put_contents($logFile, "❌ Payment ID não encontrado\n", FILE_APPEND);
        http_response_code(400);
        exit;
    }
    
    $paymentId = $payment['id'];
    $paymentStatus = $payment['status'] ?? '';
    
    file_put_contents($logFile, "Event: $event | Payment ID: $paymentId | Status: $paymentStatus\n", FILE_APPEND);
    
    // 3. Processar apenas eventos de confirmação de pagamento
    if (!in_array($event, ['PAYMENT_CONFIRMED', 'PAYMENT_RECEIVED'])) {
        file_put_contents($logFile, "ℹ️ Evento ignorado: $event\n", FILE_APPEND);
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Evento ignorado']);
        exit;
    }
    
    $pdo = Database::getInstance()->getConnection();
    
    // 4. Buscar checkout_session pelo asaas_payment_id
    $stmt = $pdo->prepare("
        SELECT cs.*, p.name as plan_name, p.price, p.billing_cycle
        FROM checkout_sessions cs
        JOIN plans p ON cs.plan_id = p.id
        WHERE cs.asaas_payment_id = ?
    ");
    $stmt->execute([$paymentId]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        file_put_contents($logFile, "❌ Sessão não encontrada para payment ID: $paymentId\n", FILE_APPEND);
        http_response_code(404);
        exit;
    }
    
    // Verificar se já foi processado
    if ($session['payment_status'] === 'completed') {
        file_put_contents($logFile, "ℹ️ Pagamento já processado anteriormente\n", FILE_APPEND);
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Já processado']);
        exit;
    }
    
    $clientData = json_decode($session['client_data'], true);
    
    file_put_contents($logFile, "✅ Sessão encontrada. Processando cadastro...\n", FILE_APPEND);
    
    // Iniciar transação
    $pdo->beginTransaction();
    
    try {
        // 5. Verificar se o cliente já existe (pelo CPF/CNPJ)
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE cpf_cnpj = ? LIMIT 1");
        $stmt->execute([$clientData['cpf_cnpj']]);
        $existingClient = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingClient) {
            $clientId = $existingClient['id'];
            file_put_contents($logFile, "✅ Cliente já existente encontrado: ID $clientId\n", FILE_APPEND);
            
            // Opcional: Atualizar dados do cliente se necessário
            $stmt = $pdo->prepare("UPDATE clients SET email = ?, phone = ?, name = ? WHERE id = ?");
            $stmt->execute([$clientData['email'], $clientData['phone'], $clientData['name'], $clientId]);
        } else {
            // Criar cliente na tabela clients
            $stmt = $pdo->prepare("
                INSERT INTO clients (
                    name, email, phone, cpf_cnpj, 
                    address, city, state, zip_code,
                    status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
            ");
            
            $address = $clientData['address'];
            $fullAddress = $address['street'] . ', ' . $address['number'];
            if (!empty($address['complement'])) {
                $fullAddress .= ' - ' . $address['complement'];
            }
            $fullAddress .= ' - ' . $address['neighborhood'];
            
            $stmt->execute([
                $clientData['name'],
                $clientData['email'],
                $clientData['phone'],
                $clientData['cpf_cnpj'],
                $fullAddress,
                $address['city'],
                $address['state'],
                $address['cep']
            ]);
            
            $clientId = $pdo->lastInsertId();
            file_put_contents($logFile, "✅ Cliente criado: ID $clientId\n", FILE_APPEND);
        }
        
        // 6. Verificar ou Criar usuário na tabela users
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$clientData['email']]);
        $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingUser) {
            $userId = $existingUser['id'];
            file_put_contents($logFile, "✅ Usuário já existente encontrado: ID $userId. Atualizando vínculo...\n", FILE_APPEND);
            
            // Garantir que o user está vinculado ao cliente correto e ativo
            $stmt = $pdo->prepare("UPDATE users SET client_id = ?, is_active = 1 WHERE id = ?");
            $stmt->execute([$clientId, $userId]);
        } else {
            $stmt = $pdo->prepare("
                SELECT id FROM user_types WHERE name = 'Cliente' LIMIT 1
            ");
            $stmt->execute();
            $userType = $stmt->fetch(PDO::FETCH_ASSOC);
            $userTypeId = $userType['id'] ?? 3; // Default: Cliente
            
            $stmt = $pdo->prepare("
                INSERT INTO users (
                    name, email, password, user_type_id, 
                    client_id, is_active, created_at
                ) VALUES (?, ?, ?, ?, ?, 1, NOW())
            ");
            
            $stmt->execute([
                $clientData['name'],
                $clientData['email'],
                $clientData['password'], // Já vem com hash
                $userTypeId,
                $clientId
            ]);
            
            $userId = $pdo->lastInsertId();
            file_put_contents($logFile, "✅ Usuário criado: ID $userId\n", FILE_APPEND);
        }
        
        // 7. Criar assinatura na tabela subscriptions
        $nextBillingDate = date('Y-m-d', strtotime('+1 ' . ($session['billing_cycle'] === 'monthly' ? 'month' : 'year')));
        
        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (
                client_id, plan_id, asaas_subscription_id,
                status, next_billing_date, amount, billing_cycle,
                created_at
            ) VALUES (?, ?, ?, 'active', ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $clientId,
            $session['plan_id'],
            $session['asaas_payment_id'], // Usar payment_id como referência
            $nextBillingDate,
            $session['price'],
            $session['billing_cycle']
        ]);
        
        $subscriptionId = $pdo->lastInsertId();
        file_put_contents($logFile, "✅ Assinatura criada: ID $subscriptionId\n", FILE_APPEND);
        
        // 8. Atualizar checkout_session
        $stmt = $pdo->prepare("
            UPDATE checkout_sessions 
            SET payment_status = 'completed', completed_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$session['id']]);
        
        file_put_contents($logFile, "✅ Checkout session atualizada\n", FILE_APPEND);
        
        // Commit da transação
        $pdo->commit();
        
        // 9. Enviar e-mail de boas-vindas
        try {
            sendWelcomeEmail($clientData['email'], $clientData['name'], $session['plan_name']);
            file_put_contents($logFile, "✅ E-mail de boas-vindas enviado\n", FILE_APPEND);
        } catch (Exception $emailError) {
            file_put_contents($logFile, "⚠️ Erro ao enviar e-mail: " . $emailError->getMessage() . "\n", FILE_APPEND);
            // Não falhar o webhook por causa do e-mail
        }
        
        file_put_contents($logFile, "🎉 PROCESSAMENTO CONCLUÍDO COM SUCESSO!\n", FILE_APPEND);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Pagamento processado com sucesso',
            'client_id' => $clientId,
            'user_id' => $userId
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    file_put_contents($logFile, "❌ ERRO: " . $e->getMessage() . "\n", FILE_APPEND);
    file_put_contents($logFile, "Stack trace: " . $e->getTraceAsString() . "\n", FILE_APPEND);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

/**
 * Enviar e-mail de boas-vindas
 */
function sendWelcomeEmail($email, $name, $planName) {
    $subject = "Bem-vindo à 3 Pixel Design! 🎉";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #2563eb; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9fafb; }
            .button { display: inline-block; padding: 12px 24px; background: #2563eb; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Bem-vindo à 3 Pixel Design!</h1>
            </div>
            <div class='content'>
                <p>Olá <strong>$name</strong>,</p>
                
                <p>Seu pagamento foi confirmado com sucesso! 🎉</p>
                
                <h3>📋 Detalhes da Assinatura:</h3>
                <ul>
                    <li><strong>Plano:</strong> $planName</li>
                    <li><strong>Status:</strong> Ativo</li>
                </ul>
                
                <h3>🔐 Acesse seu Painel:</h3>
                <p>Você já pode acessar o painel com as credenciais que você cadastrou:</p>
                <ul>
                    <li><strong>E-mail:</strong> $email</li>
                    <li><strong>Senha:</strong> A senha que você criou no checkout</li>
                </ul>
                
                <a href='https://painel.3pixeldesign.com.br/login.php' class='button'>Acessar Meu Painel</a>
                
                <h3>🚀 Próximos Passos:</h3>
                <ol>
                    <li>Acesse o painel</li>
                    <li>Complete seu perfil</li>
                    <li>Explore as funcionalidades</li>
                    <li>Entre em contato se precisar de ajuda!</li>
                </ol>
                
                <p>Qualquer dúvida, estamos à disposição!</p>
                
                <p>Atenciosamente,<br><strong>Equipe 3 Pixel Design</strong></p>
            </div>
            <div class='footer'>
                <p>© " . date('Y') . " 3 Pixel Design. Todos os direitos reservados.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: 3 Pixel Design <noreply@3pixeldesign.com.br>\r\n";
    
    return mail($email, $subject, $message, $headers);
}
?>

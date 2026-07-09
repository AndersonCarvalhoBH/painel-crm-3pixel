<?php
/**
 * Processar Checkout
 * Cria cliente, usuário, assinatura no Asaas e projeto
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/BillingManager.php';
require_once __DIR__ . '/classes/MailSender.php';

// Ler dados do POST
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Dados inválidos']));
}

// Validar campos obrigatórios
$required = ['plan_id', 'name', 'email', 'document', 'phone', 'postal_code', 'city', 'address', 'state', 'payment_method'];
foreach ($required as $field) {
    if (empty($data[$field])) {
        exit(json_encode(['success' => false, 'message' => "Campo obrigatório: $field"]));
    }
}

try {
    $pdo = Database::getInstance()->getConnection();
    $pdo->beginTransaction();
    
    // 1. Buscar plano
    $stmt = $pdo->prepare("SELECT * FROM plans WHERE id = ? AND active = 1");
    $stmt->execute([$data['plan_id']]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        throw new Exception('Plano não encontrado');
    }
    
    $originalAmount = $plan['monthly_value'] ?? $plan['price'];
    $amount = $originalAmount;
    $couponId = null;
    $discountAmount = 0;
    
    // 2. Aplicar cupom se fornecido
    if (!empty($data['coupon_id']) && !empty($data['discount_amount'])) {
        $couponId = (int)$data['coupon_id'];
        $discountAmount = (float)$data['discount_amount'];
        $amount = max(0, $originalAmount - $discountAmount);
    }
    
    // 3. Verificar se email já existe
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        throw new Exception('Este email já está cadastrado. Faça login ou use outro email.');
    }
    
    // 3. Criar registro de checkout
    $stmt = $pdo->prepare("
        INSERT INTO checkouts (
            plan_id, customer_name, customer_email, customer_phone, customer_document,
            customer_company, customer_address, customer_city, customer_state, customer_postal_code,
            payment_method, payment_status, amount
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
    ");
    
    $stmt->execute([
        $data['plan_id'],
        $data['name'],
        $data['email'],
        $data['phone'],
        $data['document'],
        $data['person_type'] === 'company' ? $data['name'] : null,
        $data['address'],
        $data['city'],
        $data['state'],
        $data['postal_code'],
        $data['payment_method'],
        $amount
    ]);
    
    $checkoutId = $pdo->lastInsertId();
    
    // 4. Criar cliente
    $stmt = $pdo->prepare("
        INSERT INTO clients (
            name, email, cpf_cnpj, phone, mobile_phone, address, city, state, postal_code, status, origin
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 'checkout')
    ");
    
    $stmt->execute([
        $data['name'],
        $data['email'],
        $data['document'],
        $data['phone'],
        $data['phone'],
        $data['address'],
        $data['city'],
        $data['state'],
        $data['postal_code']
    ]);
    
    $clientId = $pdo->lastInsertId();
    
    // 5. Criar usuário para login
    $password = bin2hex(random_bytes(4)); // Senha aleatória de 8 caracteres
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password, role, status)
        VALUES (?, ?, ?, 'client', 'active')
    ");
    
    $stmt->execute([
        $data['name'],
        $data['email'],
        $hashedPassword
    ]);
    
    $userId = $pdo->lastInsertId();
    
    // 6. Vincular user_id ao cliente (se coluna existir)
    try {
        $stmt = $pdo->prepare("UPDATE clients SET user_id = ? WHERE id = ?");
        $stmt->execute([$userId, $clientId]);
    } catch (Exception $e) {
        // Coluna user_id pode não existir ainda
    }
    
    // 7. Atualizar checkout com IDs
    $stmt = $pdo->prepare("UPDATE checkouts SET client_id = ?, user_id = ? WHERE id = ?");
    $stmt->execute([$clientId, $userId, $checkoutId]);
    
    // 8. Criar cliente e assinatura no Asaas
    $envFile = __DIR__ . '/.env';
    $asaasApiKey = '';
    $asaasEnv = 'production';
    
    if (file_exists($envFile)) {
        $envContent = file_get_contents($envFile);
        if (preg_match('/ASAAS_API_KEY=(.*)/', $envContent, $matches)) {
            $asaasApiKey = trim($matches[1]);
        }
        if (preg_match('/ASAAS_ENV=(.*)/', $envContent, $matches)) {
            $asaasEnv = trim($matches[1]);
        }
    }
    
    if (!empty($asaasApiKey)) {
        $billingManager = new BillingManager($pdo, $asaasApiKey, $asaasEnv);
        
        // Preparar dados do cliente para Asaas
        $asaasCustomerData = [
            'name' => $data['name'],
            'cpfCnpj' => preg_replace('/\D/', '', $data['document']),
            'email' => $data['email'],
            'phone' => preg_replace('/\D/', '', $data['phone']),
            'mobilePhone' => preg_replace('/\D/', '', $data['phone']),
            'postalCode' => preg_replace('/\D/', '', $data['postal_code']),
            'address' => $data['address'],
            'province' => $data['city'],
            'city' => $data['city']
        ];
        
        // Criar cliente no Asaas
        $asaasCustomerId = $billingManager->getOrCreateCustomer($clientId, $asaasCustomerData);
        
        // Criar cobrança no Asaas
        $billingType = match($data['payment_method']) {
            'boleto' => 'BOLETO',
            'pix' => 'PIX',
            'credit_card' => 'CREDIT_CARD',
            default => 'BOLETO'
        };
        
        $paymentData = [
            'customer' => $asaasCustomerId,
            'billingType' => $billingType,
            'value' => $amount,
            'dueDate' => date('Y-m-d', strtotime('+3 days')),
            'description' => "Assinatura - {$plan['name']}",
            'externalReference' => "checkout_{$checkoutId}"
        ];
        
        // Criar cobrança
        $payment = $billingManager->createPayment($paymentData);
        
        if ($payment && isset($payment['id'])) {
            // Atualizar checkout com ID do pagamento
            $stmt = $pdo->prepare("UPDATE checkouts SET asaas_payment_id = ? WHERE id = ?");
            $stmt->execute([$payment['id'], $checkoutId]);
            
            // Criar assinatura recorrente
            $subscriptionData = [
                'customer' => $asaasCustomerId,
                'billingType' => $billingType,
                'value' => $amount,
                'nextDueDate' => date('Y-m-d', strtotime('+1 month')),
                'cycle' => $plan['billing_cycle'] === 'yearly' ? 'YEARLY' : 'MONTHLY',
                'description' => "Assinatura Recorrente - {$plan['name']}",
                'externalReference' => "client_{$clientId}"
            ];
            
            $subscription = $billingManager->createSubscription($subscriptionData);
            
            if ($subscription && isset($subscription['id'])) {
                $stmt = $pdo->prepare("UPDATE checkouts SET asaas_subscription_id = ? WHERE id = ?");
                $stmt->execute([$subscription['id'], $checkoutId]);
                
                $stmt = $pdo->prepare("UPDATE clients SET asaas_subscription_id = ? WHERE id = ?");
                $stmt->execute([$subscription['id'], $clientId]);
            }
        }
    }
    
    // 9. Criar projeto inicial
    $stmt = $pdo->prepare("
        INSERT INTO projects (client_id, plan_id, name, description, status, created_at)
        VALUES (?, ?, ?, ?, 'pending', NOW())
    ");
    
    // Usar nome do projeto informado ou gerar padrão
    $projectName = !empty($data['project_name']) 
        ? trim($data['project_name']) . ' (' . $plan['name'] . ')' 
        : $plan['name'] . ' - ' . $data['name'];
        
    $projectDescription = "Projeto criado via checkout. Plano: " . $plan['name'];
    
    $stmt->execute([
        $clientId,
        $data['plan_id'],
        $projectName,
        $projectDescription
    ]);
    
    $projectId = $pdo->lastInsertId();
    
    // Atualizar checkout com project_id
    $stmt = $pdo->prepare("UPDATE checkouts SET project_id = ? WHERE id = ?");
    $stmt->execute([$projectId, $checkoutId]);
    
    // 10. Criar briefing inicial (se houver template padrão)
    $stmt = $pdo->query("SELECT id FROM briefing_templates WHERE slug = 'padrao' OR slug = 'default' LIMIT 1");
    $defaultTemplate = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($defaultTemplate) {
        $uniqueToken = bin2hex(random_bytes(16));
        
        $stmt = $pdo->prepare("
            INSERT INTO briefings (project_id, template_id, status, unique_token, created_by_user_id)
            VALUES (?, ?, 'sent', ?, ?)
        ");
        
        $stmt->execute([
            $projectId,
            $defaultTemplate['id'],
            $uniqueToken,
            $userId
        ]);
    }
    
    // 11. Registrar uso do cupom se aplicado
    if ($couponId) {
        try {
            $response = file_get_contents('http://' . $_SERVER['HTTP_HOST'] . '/api_coupons.php?action=use', false, stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => 'Content-Type: application/json',
                    'content' => json_encode([
                        'coupon_id' => $couponId,
                        'client_id' => $clientId,
                        'subscription_id' => null,
                        'plan_id' => $data['plan_id'],
                        'original_amount' => $originalAmount,
                        'discount_amount' => $discountAmount,
                        'final_amount' => $amount
                    ])
                ]
            ]));
        } catch (Exception $e) {
            error_log("Erro ao registrar uso do cupom: " . $e->getMessage());
        }
    }
    
    $pdo->commit();
    
    // 12. Enviar email de boas-vindas
    try {
        $mailSender = new MailSender();
        
        $emailBody = "
        <h2>Bem-vindo à 3 Pixel Design!</h2>
        <p>Olá <strong>{$data['name']}</strong>,</p>
        <p>Seu cadastro foi realizado com sucesso! Aqui estão suas credenciais de acesso:</p>
        <div style='background: #f5f5f5; padding: 15px; border-radius: 5px; margin: 20px 0;'>
            <p><strong>Email:</strong> {$data['email']}</p>
            <p><strong>Senha:</strong> {$password}</p>
        </div>
        <p><strong>Próximos passos:</strong></p>
        <ol>
            <li>Acesse o painel do cliente</li>
            <li>Preencha o briefing do seu projeto</li>
            <li>Aguarde nossa proposta personalizada</li>
        </ol>
        <p>Estamos ansiosos para trabalhar com você!</p>
        <p><a href='https://{$_SERVER['HTTP_HOST']}/login_cliente.php' style='background: #6366f1; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px;'>Acessar Painel</a></p>
        ";
        
        $mailSender->send(
            $data['email'],
            'Bem-vindo - Suas credenciais de acesso',
            $emailBody
        );
    } catch (Exception $e) {
        // Email falhou mas não impede o checkout
        error_log("Erro ao enviar email de boas-vindas: " . $e->getMessage());
    }
    
    // Retornar sucesso
    echo json_encode([
        'success' => true,
        'checkout_id' => $checkoutId,
        'message' => 'Checkout realizado com sucesso!',
        'payment_info' => $payment ?? null
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

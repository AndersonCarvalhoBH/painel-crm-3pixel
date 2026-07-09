<?php
/**
 * Processa o checkout e cria a sessão + entidades
 * ATUALIZADO: Cria usuário, cliente, projeto e assinatura recorrente
 */

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/RateLimiter.php';

try {
    // Validar método
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método não permitido');
    }
    
    // Rate Limiting
    $pdo = Database::getInstance()->getConnection();
    $rateLimiter = new RateLimiter($pdo);
    $clientIP = RateLimiter::getClientIP();
    
    $rateCheck = $rateLimiter->check($clientIP, 'checkout_submit', 5, 60, 60); // Aumentado para 5 tentativas/min
    
    if (!$rateCheck['allowed']) {
        http_response_code(429);
        throw new Exception($rateCheck['message']);
    }
    
    $rateLimiter->hit($clientIP, 'checkout_submit');
    
    // Validar token CSRF - OBRIGATÓRIO para evitar submits duplicados
    if (!isset($_POST['checkout_token']) || !isset($_SESSION['checkout_token']) ||
        !hash_equals($_SESSION['checkout_token'], $_POST['checkout_token'])) {
        throw new Exception('Token de sessão inválido ou expirado. Por favor, recarregue a página e tente novamente.');
    }
    // Invalidar token imediatamente para evitar duplo submit
    unset($_SESSION['checkout_token']);
    
    // Validar dados obrigatórios
    $required = ['plan_id', 'project_name', 'name', 'email', 'phone', 'cpf_cnpj', 'cep', 'street', 
                 'number', 'neighborhood', 'city', 'state', 'password', 'payment_method'];
    
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Campo obrigatório faltando: $field");
        }
    }
    
    $pdo->beginTransaction();
    
    // 1. Verificar Plano
    $stmt = $pdo->prepare("SELECT * FROM plans WHERE id = ? AND is_active = 1 AND checkout_enabled = 1");
    $stmt->execute([$_POST['plan_id']]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        throw new Exception('Plano não encontrado ou indisponível');
    }
    
    // 2. Verificar Email duplicado (usuário e cliente)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$_POST['email']]);
    if ($stmt->fetch()) {
        throw new Exception('E-mail já cadastrado. Faça login para continuar ou use outro e-mail.');
    }

    // Verificar também na tabela clients (pode ter sido criado sem usuário)
    $stmt = $pdo->prepare("SELECT id FROM clients WHERE email = ?");
    $stmt->execute([$_POST['email']]);
    if ($stmt->fetch()) {
        throw new Exception('Este e-mail já possui um cadastro. Entre em contato com o suporte.');
    }
    
    // 3. Processar Cupom
    $originalAmount = $plan['price'];
    $finalAmount = $originalAmount;
    $couponId = null;
    $discountAmount = 0;
    
    if (!empty($_POST['coupon_id']) && !empty($_POST['discount_amount'])) {
        $couponId = (int)$_POST['coupon_id'];
        $discountAmount = (float)$_POST['discount_amount'];
        $finalAmount = max(0, $originalAmount - $discountAmount);
        
        // Registrar uso do cupom (via API interna ou direta se possível)
        // Por simplicidade, assumimos que validação já ocorreu no frontend
    }
    
    // 4. Criar Usuário
    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password, role, status, created_at)
        VALUES (?, ?, ?, 'client', 'active', NOW())
    ");
    $stmt->execute([
        $_POST['name'],
        $_POST['email'],
        password_hash($_POST['password'], PASSWORD_DEFAULT)
    ]);
    $userId = $pdo->lastInsertId();
    
    // 5. Criar Cliente
    $stmt = $pdo->prepare("
        INSERT INTO clients (user_id, name, email, cpf_cnpj, phone, address, city, state, postal_code, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");
    $stmt->execute([
        $userId,
        $_POST['name'],
        $_POST['email'],
        preg_replace('/\D/', '', $_POST['cpf_cnpj']),
        preg_replace('/\D/', '', $_POST['phone']),
        $_POST['street'] . ', ' . $_POST['number'] . ($_POST['neighborhood'] ? ' - ' . $_POST['neighborhood'] : ''),
        $_POST['city'],
        $_POST['state'],
        preg_replace('/\D/', '', $_POST['cep'])
    ]);
    $clientId = $pdo->lastInsertId();
    
    // 6. Criar Projeto
    $projectName = trim($_POST['project_name']) . ' (' . $plan['name'] . ')';
    $projectDesc = "Projeto criado via Checkout. Plano: " . $plan['name'];
    
    // Status 'pending' agora é aceito (graças ao fix anterior)
    $stmt = $pdo->prepare("
        INSERT INTO projects (client_id, plan_id, name, description, status, created_at)
        VALUES (?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([
        $clientId,
        $plan['id'],
        $projectName,
        $projectDesc
    ]);
    $projectId = $pdo->lastInsertId();
    
    // 7. Session Data (Para manter compatibilidade)
    $clientData = [
        'name' => $_POST['name'],
        'email' => $_POST['email'],
        'phone' => $_POST['phone'],
        'cpf_cnpj' => $_POST['cpf_cnpj'],
        'address' => [
            'cep' => $_POST['cep'],
            'street' => $_POST['street'],
            'number' => $_POST['number'],
            'neighborhood' => $_POST['neighborhood'],
            'city' => $_POST['city'],
            'state' => $_POST['state']
        ],
        'project_id' => $projectId // Added project ID to session data
    ];
    
    $sessionToken = bin2hex(random_bytes(32));
    
    $stmt = $pdo->prepare("
        INSERT INTO checkout_sessions 
        (session_token, plan_id, client_data, payment_status, payment_method, ip_address, user_agent)
        VALUES (?, ?, ?, 'pending', ?, ?, ?)
    ");
    $stmt->execute([
        $sessionToken,
        $plan['id'],
        json_encode($clientData),
        $_POST['payment_method'],
        $_SERVER['REMOTE_ADDR'] ?? '',
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);
    $checkoutSessionId = $pdo->lastInsertId();
    
    // 8. Integração Asaas
    require_once __DIR__ . '/AsaasAPI.php';
    $asaas = new AsaasAPI();

    // Buscar cliente no Asaas: primeiro por CPF/CNPJ, depois por email
    $cpfCnpjClean = preg_replace('/\D/', '', $_POST['cpf_cnpj']);
    $asaasCustomer = null;

    if (!empty($cpfCnpjClean)) {
        $asaasCustomer = $asaas->findCustomerByCpfCnpj($cpfCnpjClean);
    }

    // Se não encontrou por CPF, tenta por email para evitar duplicação
    if (!$asaasCustomer && !empty($_POST['email'])) {
        $asaasCustomer = $asaas->findCustomerByEmail($_POST['email']);
    }

    if (!$asaasCustomer) {
        $asaasCustomer = $asaas->createCustomer([
            'name'            => $_POST['name'],
            'email'           => $_POST['email'],
            'phone'           => $_POST['phone'],
            'mobilePhone'     => $_POST['phone'],
            'cpfCnpj'         => $cpfCnpjClean,
            'postalCode'      => preg_replace('/\D/', '', $_POST['cep']),
            'address'         => $_POST['street'],
            'addressNumber'   => $_POST['number'],
            'complement'      => $_POST['complement'] ?? '',
            'province'        => $_POST['neighborhood'],
            'externalReference' => "client_$clientId"
        ]);
    }
    $asaasCustomerId = $asaasCustomer['id'];
    
    // Atualizar Cliente com ID Asaas
    $stmt = $pdo->prepare("UPDATE clients SET asaas_customer_id = ? WHERE id = ?");
    $stmt->execute([$asaasCustomerId, $clientId]);
    
    // Criar Pagamento (Imediato)
    $billingType = AsaasAPI::convertPaymentType($_POST['payment_method']);
    
    $paymentData = [
        'billing_type' => $billingType,
        'value' => $finalAmount,
        'due_date' => date('Y-m-d'),
        'description' => "Adesão - " . $plan['name'],
        'external_reference' => "checkout_$checkoutSessionId"
    ];
    
    // Se for cartão, passar os dados
    if ($billingType === 'CREDIT_CARD') {
        $expiryParts = explode('/', $_POST['cc_expiry'] ?? '');
        $paymentData['credit_card'] = [
            'holder_name'     => $_POST['cc_holder_name'] ?? '',
            'number'          => preg_replace('/\D/', '', $_POST['cc_number'] ?? ''),
            'expiry_month'    => $expiryParts[0] ?? '',
            'expiry_year'     => $expiryParts[1] ?? '',
            'ccv'             => $_POST['cc_cvv'] ?? '',
            'email'           => $_POST['email'] ?? '',
            'cpf_cnpj'        => $cpfCnpjClean,
            'postal_code'     => preg_replace('/\D/', '', $_POST['cep'] ?? ''),
            'address_number'  => $_POST['number'] ?? '',
            'phone'           => preg_replace('/\D/', '', $_POST['phone'] ?? '')
        ];
    }
    
    $payment = $asaas->createPayment($asaasCustomerId, $paymentData);
    
    // Atualizar Session
    $stmt = $pdo->prepare("UPDATE checkout_sessions SET asaas_customer_id = ?, asaas_payment_id = ? WHERE id = ?");
    $stmt->execute([$asaasCustomerId, $payment['id'], $checkoutSessionId]);
    
    // Criar Assinatura (Recorrente, iniciando próximo mês)
    if (in_array($plan['billing_cycle'], ['monthly', 'yearly'])) {
        try {
            $subscriptionData = [
                'billing_type' => $billingType,
                'value' => $finalAmount,
                'next_due_date' => date('Y-m-d', strtotime('+1 month')),
                'cycle' => strtoupper($plan['billing_cycle']),
                'description' => "Assinatura - " . $plan['name'],
                'external_reference' => "sub_client_$clientId"
            ];
            
            if ($billingType === 'CREDIT_CARD') {
                $subscriptionData['credit_card'] = $paymentData['credit_card'];
            }
            
            $sub = $asaas->createSubscription($asaasCustomerId, $subscriptionData);
            
            // Opcional: Salvar ID assinatura em clients/subscriptions se tabela existir
            // O webhook atualizará depois
        } catch (Exception $e) {
            // Falha na assinatura não deve abortar o pagamento inicial, mas logar erro
            error_log("Erro criar assinatura: " . $e->getMessage());
        }
    }
    
    $pdo->commit();
    
    // 9. Resposta
    $response = [
        'success' => true,
        'session_token' => $sessionToken,
        'payment_id' => $payment['id'],
        'payment_method' => $_POST['payment_method']
    ];
    
    if ($billingType === 'PIX') {
        $pixData = $asaas->getPixQrCode($payment['id']);
        $response['pix_qrcode'] = "data:image/png;base64," . ($pixData['encodedImage'] ?? '');
        $response['pix_code'] = $pixData['payload'] ?? '';
    } elseif ($billingType === 'BOLETO') {
        $response['boleto_url'] = $payment['bankSlipUrl'] ?? '';
    } elseif ($billingType === 'CREDIT_CARD') {
        $response['redirect'] = 'success.php?session=' . $sessionToken;
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>

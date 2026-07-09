<?php
// API DE PAGAMENTOS E CHECKOUT (PRODUÇÃO - ASAAS V3)
header('Content-Type: application/json; charset=utf-8');
session_start();

// 1. Segurança e Sessão
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sessão expirada.']);
    exit;
}

require_once __DIR__ . '/config/database.php';

// 2. Carregar API Key (Produção)
$envFile = __DIR__ . '/.env';
$apiKey = '';
if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (preg_match('/ASAAS_API_KEY=(.*)/', $envContent, $matches)) {
        $apiKey = trim($matches[1]);
    }
}

if (empty($apiKey)) {
    echo json_encode(['success' => false, 'message' => 'Erro Crítico: Chave de API de Produção não configurada no servidor.']);
    exit;
}

// Helper para chamadas CURL
function asaasRequest($endpoint, $method, $data, $apiKey) {
    $ch = curl_init('https://www.asaas.com/api/v3' . $endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'access_token: ' . $apiKey,
        'Content-Type: application/json'
    ]);
    if ($data) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $httpCode, 'body' => json_decode($response, true)];
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

// --- PROCESSAR PAGAMENTO CARTÃO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'process_card') {
    
    // Validar Inputs do Form
    $cardName = $input['cardName'] ?? '';
    $cardNumber = str_replace(' ', '', $input['cardNumber'] ?? '');
    $expiry = $input['expiry'] ?? ''; 
    $cvv = $input['cvv'] ?? '';
    $isRecurrent = $input['recurrence'] ?? false;
    $amount = floatval($input['amount'] ?? 0);
    
    if (empty($cardNumber) || empty($cvv) || $amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Dados inválidos. Verifique o cartão e o valor.']);
        exit;
    }

    try {
        $pdo = Database::getInstance()->getConnection();
        
        // 1. Buscar Dados Completos do Cliente Local
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE user_id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$client) {
            echo json_encode(['success' => false, 'message' => 'Cliente não encontrado no banco de dados.']);
            exit;
        }

        // 2. Verificar ou Criar Cliente no Asaas
        $asaasId = $client['asaas_customer_id'] ?? null;

        if (empty($asaasId)) {
            // Cliente novo no Asaas -> CRIAR
            $newCustomerData = [
                'name' => $client['name'],
                'cpfCnpj' => $client['cpf_cnpj'] ?? $client['document'] ?? '00000000000',
                'email' => $client['email'] ?? $_SESSION['email'] ?? 'pagamento@cliente.com',
                'mobilePhone' => $client['phone'] ?? $client['whatsapp'] ?? null
            ];

            $resCreate = asaasRequest('/customers', 'POST', $newCustomerData, $apiKey);
            
            if ($resCreate['code'] === 200) {
                $asaasId = $resCreate['body']['id'];
                // Salvar ID no banco para futuras transações
                $update = $pdo->prepare("UPDATE clients SET asaas_customer_id = ? WHERE id = ?");
                $update->execute([$asaasId, $client['id']]);
            } else {
                $err = $resCreate['body']['errors'][0]['description'] ?? 'Erro desconhecido ao cadastrar cliente.';
                echo json_encode(['success' => false, 'message' => 'Erro ao criar cadastro Asaas: ' . $err]);
                exit;
            }
        }

        // 3. Preparar Dados do Cartão
        $parts = explode('/', $expiry); // MM/AA
        $expiryMonth = $parts[0] ?? '';
        $expiryYear = '20' . ($parts[1] ?? '');

        $payload = [
            'customer' => $asaasId,
            'billingType' => 'CREDIT_CARD',
            'value' => $amount,
            'dueDate' => date('Y-m-d'),
            'creditCard' => [
                'holderName' => $cardName,
                'number' => $cardNumber,
                'expiryMonth' => $expiryMonth,
                'expiryYear' => $expiryYear,
                'ccv' => $cvv
            ],
            'creditCardHolderInfo' => [
                'name' => $cardName,
                'email' => $client['email'] ?? 'email@exemplo.com',
                'cpfCnpj' => $client['cpf_cnpj'] ?? '00000000000',
                'postalCode' => '30000000', // Padrão se vazio
                'addressNumber' => '0',
                'phone' => $client['phone'] ?? '11999999999'
            ],
            'remoteIp' => $_SERVER['REMOTE_ADDR']
        ];

        // 4. Enviar Pagamento ou Assinatura
        $endpoint = '/payments';
        if ($isRecurrent) {
            $endpoint = '/subscriptions';
            $payload['cycle'] = 'MONTHLY';
            $payload['nextDueDate'] = date('Y-m-d');
        }

        $resPay = asaasRequest($endpoint, 'POST', $payload, $apiKey);

        if ($resPay['code'] === 200) {
            // Sucesso!
            echo json_encode([
                'success' => true, 
                'message' => $isRecurrent ? 'Assinatura ativada com sucesso!' : 'Pagamento aprovado!',
                'data' => $resPay['body']
            ]);
        } else {
            // Erro do Asaas (Ex: Cartão recusado)
            $msg = $resPay['body']['errors'][0]['description'] ?? 'Transação recusada pela operadora.';
            echo json_encode(['success' => false, 'message' => $msg]);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
    }
} 

// --- BUSCAR DADOS DE PAGAMENTO REAL (PIX/BOLETO) ---
elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get_pending_info') {
    try {
        $pdo = Database::getInstance()->getConnection();
        
        // 1. Identificar Cliente Asaas
        $stmt = $pdo->prepare("SELECT asaas_customer_id FROM clients WHERE user_id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $asaasId = $stmt->fetchColumn();

        if (!$asaasId) {
            echo json_encode(['success' => false, 'message' => 'Cliente sem cadastro Asaas.']);
            exit;
        }

        // 2. Buscar Cobrança Pendente (Próxima a vencer)
        $endpoint = "/payments?customer={$asaasId}&status=PENDING&limit=1&sort=dueDate&order=asc";
        $res = asaasRequest($endpoint, 'GET', null, $apiKey);

        if ($res['code'] === 200 && !empty($res['body']['data'])) {
            $payment = $res['body']['data'][0];
            $id = $payment['id'];
            
            // 3. Buscar Código Pix e Boleto
            $pixData = asaasRequest("/payments/{$id}/pixQrCode", 'GET', null, $apiKey);
            $boletoData = asaasRequest("/payments/{$id}/identificationField", 'GET', null, $apiKey);

            echo json_encode([
                'success' => true,
                'amount' => $payment['value'],
                'due_date' => $payment['dueDate'],
                'invoice_url' => $payment['bankSlipUrl'] ?? $payment['invoiceUrl'],
                'boleto_code' => $boletoData['body']['identificationField'] ?? null,
                'pix_copy_paste' => $pixData['body']['payload'] ?? null,
                'pix_encoded_image' => $pixData['body']['encodedImage'] ?? null 
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Nenhuma cobrança pendente encontrada.']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro ao buscar cobrança.']);
    }
}
// --- HISTÓRICO DE PAGAMENTOS ---
elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get_history') {
    try {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare("SELECT asaas_customer_id FROM clients WHERE user_id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $asaasId = $stmt->fetchColumn();

        if (!$asaasId) {
            echo json_encode(['success' => true, 'data' => []]); // Cliente sem pagamentos
            exit;
        }

        // Buscar últimos 100 pagamentos
        $endpoint = "/payments?customer={$asaasId}&limit=100&sort=dueDate&order=desc";
        $res = asaasRequest($endpoint, 'GET', null, $apiKey);
        
        if ($res['code'] === 200) {
            echo json_encode(['success' => true, 'data' => $res['body']['data']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erro ao buscar histórico.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
else {
    echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
}

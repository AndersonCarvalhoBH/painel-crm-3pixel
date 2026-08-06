<?php
/**
 * API de Cobranças Avulsas
 * Gerencia cobranças pontuais fora dos planos de assinatura
 */

// Iniciar output buffering para evitar problemas HTTP2
ob_start();

// Desabilitar output de erros para não quebrar JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Log de erros em arquivo
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/api_charges_errors.log');

session_start();

// Limpar qualquer output anterior
ob_clean();

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

require_once __DIR__ . '/config/database.php';

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

$action = $_GET['action'] ?? '';
$userId = $_SESSION['user_id'];

try {
    $pdo = Database::getInstance()->getConnection();
    
    switch($action) {
        case 'search_clients':
            try {
                searchClients($pdo);
            } catch (Exception $e) {
                throw new Exception('Erro ao buscar clientes: ' . $e->getMessage());
            }
            break;
            
        case 'get_projects':
            try {
                getProjects($pdo);
            } catch (Exception $e) {
                throw new Exception('Erro ao buscar projetos: ' . $e->getMessage());
            }
            break;
            
        case 'save_draft':
            try {
                saveCharge($pdo, $userId, 'draft');
            } catch (Exception $e) {
                throw new Exception('Erro ao salvar rascunho: ' . $e->getMessage());
            }
            break;
            
        case 'create':
            try {
                createCharge($pdo, $userId);
            } catch (Exception $e) {
                throw new Exception('Erro ao criar cobrança: ' . $e->getMessage());
            }
            break;

        case 'register_manual':
            // Cliente já pagou por fora (PIX direto, dinheiro, etc.) — só registra pra
            // controle, sem gerar cobrança nenhuma no Asaas.
            try {
                registerManualCharge($pdo, $userId);
            } catch (Exception $e) {
                throw new Exception('Erro ao registrar pagamento: ' . $e->getMessage());
            }
            break;
            
        case 'list':
            try {
                listCharges($pdo);
            } catch (Exception $e) {
                throw new Exception('Erro ao listar cobranças: ' . $e->getMessage());
            }
            break;
            
        case 'get':
            try {
                getCharge($pdo);
            } catch (Exception $e) {
                throw new Exception('Erro ao buscar cobrança: ' . $e->getMessage());
            }
            break;
            
        case 'update':
            try {
                updateCharge($pdo, $userId);
            } catch (Exception $e) {
                throw new Exception('Erro ao atualizar cobrança: ' . $e->getMessage());
            }
            break;
            
        case 'cancel':
            try {
                cancelCharge($pdo);
            } catch (Exception $e) {
                throw new Exception('Erro ao cancelar cobrança: ' . $e->getMessage());
            }
            break;
            
        case 'delete':
            try {
                deleteCharge($pdo);
            } catch (Exception $e) {
                throw new Exception('Erro ao deletar cobrança: ' . $e->getMessage());
            }
            break;
            
        case 'stats':
            try {
                getStats($pdo);
            } catch (Exception $e) {
                throw new Exception('Erro ao buscar estatísticas: ' . $e->getMessage());
            }
            break;
            
        default:
            throw new Exception('Ação inválida: ' . $action);
    }
    
} catch (Exception $e) {
    error_log("API Charges Error: " . $e->getMessage() . " | Trace: " . $e->getTraceAsString());
    http_response_code(400);
    ob_clean(); // Limpar qualquer output anterior
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_type' => get_class($e),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
} catch (Error $e) {
    error_log("API Charges Fatal Error: " . $e->getMessage() . " | Trace: " . $e->getTraceAsString());
    http_response_code(500);
    ob_clean(); // Limpar qualquer output anterior
    echo json_encode([
        'success' => false,
        'message' => 'Erro interno do servidor: ' . $e->getMessage(),
        'error_type' => get_class($e),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}

// Flush do buffer
ob_end_flush();

/**
 * Buscar clientes (autocomplete)
 */
function searchClients($pdo) {
    $query = $_GET['q'] ?? '';
    
    if (strlen($query) < 2) {
        echo json_encode(['success' => false, 'message' => 'Query muito curta']);
        return;
    }
    
    $stmt = $pdo->prepare("
        SELECT id, name, email, phone, cpf_cnpj
        FROM clients
        WHERE name LIKE ? OR email LIKE ?
        ORDER BY name
        LIMIT 10
    ");
    
    $searchTerm = "%{$query}%";
    $stmt->execute([$searchTerm, $searchTerm]);
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'clients' => $clients
    ]);
}

/**
 * Buscar projetos de um cliente
 */
function getProjects($pdo) {
    $clientId = $_GET['client_id'] ?? 0;
    
    error_log("getProjects chamado com client_id: " . $clientId);
    
    if (!$clientId) {
        error_log("Cliente não informado");
        echo json_encode(['success' => false, 'message' => 'Cliente não informado']);
        return;
    }
    
    // Verificar se o cliente existe
    $stmt = $pdo->prepare("SELECT name FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$client) {
        error_log("Cliente ID $clientId não encontrado");
        echo json_encode(['success' => false, 'message' => 'Cliente não encontrado']);
        return;
    }
    
    error_log("Cliente encontrado: " . $client['name']);
    
    $stmt = $pdo->prepare("
        SELECT id, name, status
        FROM projects
        WHERE client_id = ?
        ORDER BY name
    ");
    
    $stmt->execute([$clientId]);
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("Projetos encontrados: " . count($projects));
    
    echo json_encode([
        'success' => true,
        'projects' => $projects,
        'client_name' => $client['name']
    ]);
}

/**
 * Salvar cobrança (rascunho ou criar)
 */
function saveCharge($pdo, $userId, $status = 'draft') {
    $chargeType = $_POST['charge_type'] ?? 'existing_client';
    $clientId = $_POST['client_id'] ?? null;
    $projectId = $_POST['project_id'] ?? null;
    
    // Converter strings vazias para null (evita erro de foreign key)
    if (empty($clientId)) $clientId = null;
    if (empty($projectId)) $projectId = null;
    
    // Converter para inteiro se não for null
    if ($clientId !== null) $clientId = intval($clientId);
    if ($projectId !== null) $projectId = intval($projectId);
    
    // Dados do cliente
    $customerName = $_POST['customer_name'] ?? '';
    $customerEmail = $_POST['customer_email'] ?? '';
    $customerPhone = $_POST['customer_phone'] ?? '';
    $customerDocument = $_POST['customer_document'] ?? '';
    
    // Se for cliente existente, buscar dados
    if ($chargeType === 'existing_client' && $clientId) {
        $stmt = $pdo->prepare("SELECT name, email, phone, cpf_cnpj FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($client) {
            $customerName = $client['name'];
            $customerEmail = $client['email'];
            $customerPhone = $client['phone'];
            $customerDocument = $client['cpf_cnpj'];
        }
    }
    
    // Validações
    if (empty($customerName) || empty($customerEmail)) {
        throw new Exception('Nome e e-mail do cliente são obrigatórios');
    }
    
    $description = $_POST['description'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $dueDate = $_POST['due_date'] ?? '';
    $paymentMethod = $_POST['payment_method'] ?? 'UNDEFINED';
    
    if (empty($description) || empty($dueDate)) {
        throw new Exception('Descrição e data de vencimento são obrigatórios');
    }
    
    // Calcular total dos itens
    $items = $_POST['items'] ?? [];
    $totalAmount = 0;
    
    foreach ($items as $item) {
        $quantity = floatval($item['quantity'] ?? 1);
        $unitPrice = floatval($item['unit_price'] ?? 0);
        $totalAmount += $quantity * $unitPrice;
    }
    
    if ($totalAmount <= 0) {
        throw new Exception('O valor total deve ser maior que zero');
    }
    
    $pdo->beginTransaction();
    
    try {
        // Inserir cobrança
        $stmt = $pdo->prepare("
            INSERT INTO one_time_charges (
                client_id, project_id, charge_type,
                customer_name, customer_email, customer_phone, customer_document,
                description, notes, total_amount, due_date,
                status, payment_method, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $clientId, $projectId, $chargeType,
            $customerName, $customerEmail, $customerPhone, $customerDocument,
            $description, $notes, $totalAmount, $dueDate,
            $status, $paymentMethod, $userId
        ]);
        
        $chargeId = $pdo->lastInsertId();
        
        // Inserir itens
        $stmtItem = $pdo->prepare("
            INSERT INTO charge_items (charge_id, description, quantity, unit_price, total_price, sort_order)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $sortOrder = 0;
        foreach ($items as $item) {
            $quantity = floatval($item['quantity'] ?? 1);
            $unitPrice = floatval($item['unit_price'] ?? 0);
            $totalPrice = $quantity * $unitPrice;
            
            $stmtItem->execute([
                $chargeId,
                $item['description'] ?? '',
                $quantity,
                $unitPrice,
                $totalPrice,
                $sortOrder++
            ]);
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => $status === 'draft' ? 'Rascunho salvo com sucesso' : 'Cobrança criada com sucesso',
            'charge_id' => $chargeId
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Registra um pagamento que o cliente já fez por fora (PIX direto, dinheiro, etc.),
 * sem gerar nenhuma cobrança no Asaas. Cria a linha em one_time_charges direto com
 * status='paid', pra contar no "recebido" do Valor do Projeto (ver getProjectValueSummary()).
 */
function registerManualCharge($pdo, $userId) {
    $clientId = $_POST['client_id'] ?? null;
    $projectId = $_POST['project_id'] ?? null;

    if (empty($clientId)) {
        throw new Exception('Cliente é obrigatório');
    }
    $clientId = intval($clientId);
    $projectId = !empty($projectId) ? intval($projectId) : null;

    $stmt = $pdo->prepare("SELECT name, email, phone, cpf_cnpj FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$client) {
        throw new Exception('Cliente não encontrado');
    }

    $description = trim($_POST['description'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $paidAt = $_POST['paid_at'] ?? date('Y-m-d');
    $paymentMethod = $_POST['payment_method'] ?? 'PIX';

    if ($description === '') {
        throw new Exception('Descrição é obrigatória (ex: "Entrada", "Parcela 2")');
    }
    if ($amount <= 0) {
        throw new Exception('Valor deve ser maior que zero');
    }

    $stmt = $pdo->prepare("
        INSERT INTO one_time_charges (
            client_id, project_id, charge_type,
            customer_name, customer_email, customer_phone, customer_document,
            description, notes, total_amount, due_date,
            status, payment_method, paid_at, paid_value, created_by
        ) VALUES (?, ?, 'client_project', ?, ?, ?, ?, ?, ?, ?, ?, 'paid', ?, ?, ?, ?)
    ");
    $stmt->execute([
        $clientId, $projectId,
        $client['name'], $client['email'], $client['phone'] ?? '', $client['cpf_cnpj'] ?? '',
        $description, 'Registrado manualmente — pagamento recebido fora do Asaas', $amount, $paidAt,
        $paymentMethod, $paidAt . ' 00:00:00', $amount, $userId
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Pagamento registrado com sucesso',
        'charge_id' => $pdo->lastInsertId()
    ]);
}

/**
 * Criar cobrança e gerar no Asaas
 */
function createCharge($pdo, $userId) {
    error_log("createCharge iniciado");
    
    // Verificar se arquivos necessários existem
    if (!file_exists(__DIR__ . '/checkout/AsaasAPI.php')) {
        throw new Exception('Arquivo AsaasAPI.php não encontrado');
    }
    if (!file_exists(__DIR__ . '/load_asaas_config.php')) {
        throw new Exception('Arquivo load_asaas_config.php não encontrado');
    }
    
    require_once __DIR__ . '/checkout/AsaasAPI.php';
    require_once __DIR__ . '/load_asaas_config.php';
    
    // Verificar se constantes do Asaas existem
    if (!defined('ASAAS_API_KEY')) {
        throw new Exception('ASAAS_API_KEY não configurada - verifique o arquivo .env');
    }
    if (!defined('ASAAS_SANDBOX')) {
        throw new Exception('ASAAS_SANDBOX não configurada');
    }
    
    if (empty(ASAAS_API_KEY)) {
        throw new Exception('ASAAS_API_KEY está vazia - configure em Configurações → Asaas');
    }
    
    $chargeType = $_POST['charge_type'] ?? 'existing_client';
    $clientId = $_POST['client_id'] ?? null;
    $projectId = $_POST['project_id'] ?? null;
    
    // Converter strings vazias para null (evita erro de foreign key)
    if (empty($clientId)) $clientId = null;
    if (empty($projectId)) $projectId = null;
    
    // Converter para inteiro se não for null
    if ($clientId !== null) $clientId = intval($clientId);
    if ($projectId !== null) $projectId = intval($projectId);
    
    error_log("Tipo: $chargeType, Cliente ID: " . ($clientId ?? 'NULL') . ", Projeto ID: " . ($projectId ?? 'NULL'));
    
    // Dados do cliente
    $customerName = $_POST['customer_name'] ?? '';
    $customerEmail = $_POST['customer_email'] ?? '';
    $customerPhone = $_POST['customer_phone'] ?? '';
    $customerDocument = $_POST['customer_document'] ?? '';
    
    // Se for cliente existente, buscar dados
    if (($chargeType === 'existing_client' || $chargeType === 'client_project') && $clientId) {
        $stmt = $pdo->prepare("SELECT name, email, phone, cpf_cnpj FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($client) {
            $customerName = $client['name'];
            $customerEmail = $client['email'];
            $customerPhone = $client['phone'] ?? '';
            $customerDocument = $client['cpf_cnpj'] ?? '';
            error_log("Cliente encontrado: $customerName");
        } else {
            throw new Exception("Cliente ID $clientId não encontrado");
        }
    }
    
    // Validações
    if (empty($customerName) || empty($customerEmail)) {
        throw new Exception('Nome e e-mail do cliente são obrigatórios');
    }
    
    $description = $_POST['description'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $dueDate = $_POST['due_date'] ?? '';
    $paymentMethod = $_POST['payment_method'] ?? 'UNDEFINED';
    
    if (empty($description) || empty($dueDate)) {
        throw new Exception('Descrição e data de vencimento são obrigatórios');
    }
    
    // Calcular total dos itens
    $items = $_POST['items'] ?? [];
    $totalAmount = 0;
    
    foreach ($items as $item) {
        $quantity = floatval($item['quantity'] ?? 1);
        $unitPrice = floatval($item['unit_price'] ?? 0);
        $totalAmount += $quantity * $unitPrice;
    }
    
    if ($totalAmount <= 0) {
        throw new Exception('O valor total deve ser maior que zero');
    }
    
    $pdo->beginTransaction();
    
    try {
        // 1. Criar/buscar cliente no Asaas
        $asaas = new AsaasAPI(ASAAS_API_KEY, ASAAS_SANDBOX);
        
        $asaasCustomerId = null;
        
        // Tentar buscar cliente existente por CPF/CNPJ
        if (!empty($customerDocument)) {
            $existingCustomer = $asaas->findCustomerByCpfCnpj($customerDocument);
            if ($existingCustomer) {
                $asaasCustomerId = $existingCustomer['id'];
            }
        }
        
        // Se não encontrou, criar novo cliente
        if (!$asaasCustomerId) {
            $customerData = [
                'name' => $customerName,
                'email' => $customerEmail,
                'phone' => $customerPhone,
                'cpf_cnpj' => $customerDocument,
                'address' => []
            ];
            
            $asaasCustomer = $asaas->createCustomer($customerData);
            
            if (!isset($asaasCustomer['id'])) {
                throw new Exception('Erro ao criar cliente no Asaas: ' . ($asaasCustomer['errors'][0]['description'] ?? 'Erro desconhecido'));
            }
            
            $asaasCustomerId = $asaasCustomer['id'];
        }
        
        // 2. Criar cobrança no Asaas
        $paymentData = [
            'billing_type' => $paymentMethod === 'UNDEFINED' ? 'BOLETO' : $paymentMethod,
            'value' => $totalAmount,
            'due_date' => $dueDate,
            'description' => $description,
            'external_reference' => 'charge_' . time()
        ];
        
        $asaasPayment = $asaas->createPayment($asaasCustomerId, $paymentData);
        
        if (!isset($asaasPayment['id'])) {
            throw new Exception('Erro ao criar cobrança no Asaas: ' . ($asaasPayment['errors'][0]['description'] ?? 'Erro desconhecido'));
        }
        
        // 3. Salvar cobrança no banco
        $stmt = $pdo->prepare("
            INSERT INTO one_time_charges (
                client_id, project_id, charge_type,
                customer_name, customer_email, customer_phone, customer_document,
                description, notes, total_amount, due_date,
                status, payment_method, 
                asaas_customer_id, asaas_payment_id, asaas_invoice_url, asaas_invoice_number,
                created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $clientId, $projectId, $chargeType,
            $customerName, $customerEmail, $customerPhone, $customerDocument,
            $description, $notes, $totalAmount, $dueDate,
            'pending', $paymentMethod,
            $asaasCustomerId, $asaasPayment['id'], 
            $asaasPayment['invoiceUrl'] ?? null, 
            $asaasPayment['invoiceNumber'] ?? null,
            $userId
        ]);
        
        $chargeId = $pdo->lastInsertId();
        
        // 4. Inserir itens
        $stmtItem = $pdo->prepare("
            INSERT INTO charge_items (charge_id, description, quantity, unit_price, total_price, sort_order)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $sortOrder = 0;
        foreach ($items as $item) {
            $quantity = floatval($item['quantity'] ?? 1);
            $unitPrice = floatval($item['unit_price'] ?? 0);
            $totalPrice = $quantity * $unitPrice;
            
            $stmtItem->execute([
                $chargeId,
                $item['description'] ?? '',
                $quantity,
                $unitPrice,
                $totalPrice,
                $sortOrder++
            ]);
        }
        
        $pdo->commit();

        if (!empty($customerEmail) && function_exists('triggerAutomation')) {
            require_once __DIR__ . '/helpers/automation_helper.php';
            triggerAutomation('invoice.created', [
                'client' => ['id' => $clientId, 'name' => $customerName, 'email' => $customerEmail],
                'invoice' => [
                    'amount' => number_format($totalAmount, 2, ',', '.'),
                    'due_date' => date('d/m/Y', strtotime($dueDate)),
                    'description' => $description,
                    'url' => $asaasPayment['invoiceUrl'] ?? ''
                ],
                'email' => $customerEmail
            ]);
        }

        echo json_encode([
            'success' => true,
            'message' => 'Cobrança criada com sucesso no Asaas',
            'charge_id' => $chargeId,
            'asaas_payment_id' => $asaasPayment['id'],
            'invoice_url' => $asaasPayment['invoiceUrl'] ?? null,
            'bankslip_url' => $asaasPayment['bankSlipUrl'] ?? null,
            'pix_qrcode' => $asaasPayment['encodedImage'] ?? null
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Listar cobranças
 */
function listCharges($pdo) {
    $status = $_GET['status'] ?? 'all';
    $type = $_GET['type'] ?? 'all';
    $dateStart = $_GET['date_start'] ?? '';
    $dateEnd = $_GET['date_end'] ?? '';
    $projectId = $_GET['project_id'] ?? '';
    $clientId = $_GET['client_id'] ?? '';

    $where = ['1=1'];
    $params = [];

    if ($status !== 'all') {
        $where[] = 'status = ?';
        $params[] = $status;
    }

    if ($type !== 'all') {
        $where[] = 'charge_type = ?';
        $params[] = $type;
    }

    if ($dateStart) {
        $where[] = 'due_date >= ?';
        $params[] = $dateStart;
    }

    if ($dateEnd) {
        $where[] = 'due_date <= ?';
        $params[] = $dateEnd;
    }

    if ($projectId !== '') {
        $where[] = 'project_id = ?';
        $params[] = (int) $projectId;
    }

    if ($clientId !== '') {
        $where[] = 'client_id = ?';
        $params[] = (int) $clientId;
    }
    
    $sql = "SELECT * FROM charges_view WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $charges = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular estatísticas
    $stats = [
        'total_amount' => 0,
        'total_count' => 0,
        'pending_amount' => 0,
        'pending_count' => 0,
        'paid_amount' => 0,
        'paid_count' => 0,
        'overdue_amount' => 0,
        'overdue_count' => 0
    ];
    
    foreach ($charges as $charge) {
        $stats['total_amount'] += $charge['total_amount'];
        $stats['total_count']++;
        
        if ($charge['status'] === 'pending') {
            $stats['pending_amount'] += $charge['total_amount'];
            $stats['pending_count']++;
        } elseif ($charge['status'] === 'paid') {
            $stats['paid_amount'] += $charge['total_amount'];
            $stats['paid_count']++;
        } elseif ($charge['status'] === 'overdue') {
            $stats['overdue_amount'] += $charge['total_amount'];
            $stats['overdue_count']++;
        }
    }
    
    echo json_encode([
        'success' => true,
        'charges' => $charges,
        'stats' => $stats
    ]);
}

/**
 * Buscar cobrança específica
 */
function getCharge($pdo) {
    $id = $_GET['id'] ?? 0;
    
    if (!$id) {
        throw new Exception('ID não informado');
    }
    
    $stmt = $pdo->prepare("SELECT * FROM charges_view WHERE id = ?");
    $stmt->execute([$id]);
    $charge = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$charge) {
        throw new Exception('Cobrança não encontrada');
    }
    
    // Buscar itens
    $stmt = $pdo->prepare("SELECT * FROM charge_items WHERE charge_id = ? ORDER BY sort_order");
    $stmt->execute([$id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $charge['items'] = $items;
    
    echo json_encode([
        'success' => true,
        'charge' => $charge
    ]);
}

/**
 * Atualizar cobrança
 */
function updateCharge($pdo, $userId) {
    $id = $_POST['id'] ?? 0;
    
    if (!$id) {
        throw new Exception('ID não informado');
    }
    
    // Verificar se existe e se está em rascunho
    $stmt = $pdo->prepare("SELECT status FROM one_time_charges WHERE id = ?");
    $stmt->execute([$id]);
    $charge = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$charge) {
        throw new Exception('Cobrança não encontrada');
    }
    
    if ($charge['status'] !== 'draft') {
        throw new Exception('Apenas rascunhos podem ser editados');
    }
    
    // TODO: Implementar atualização completa
    
    echo json_encode([
        'success' => true,
        'message' => 'Cobrança atualizada com sucesso'
    ]);
}

/**
 * Cancelar cobrança
 */
function cancelCharge($pdo) {
    $id = $_GET['id'] ?? $_POST['id'] ?? 0;
    
    if (!$id) {
        throw new Exception('ID não informado');
    }
    
    $stmt = $pdo->prepare("SELECT asaas_payment_id, status FROM one_time_charges WHERE id = ?");
    $stmt->execute([$id]);
    $charge = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$charge) {
        throw new Exception('Cobrança não encontrada');
    }
    
    // Se tiver ID do Asaas, tentar cancelar lá primeiro
    if (!empty($charge['asaas_payment_id']) && $charge['status'] !== 'paid') {
        try {
            require_once __DIR__ . '/checkout/AsaasAPI.php';
            require_once __DIR__ . '/load_asaas_config.php';
            
            $asaas = new AsaasAPI(ASAAS_API_KEY, ASAAS_SANDBOX);
            $asaas->cancelPayment($charge['asaas_payment_id']);
        } catch (Exception $e) {
            error_log("Erro ao cancelar no Asaas: " . $e->getMessage());
            // Se for erro de cobrança já paga ou inexistente, podemos querer avisar o usuário
            // mas aqui vamos permitir o cancelamento local
        }
    }
    
    $stmt = $pdo->prepare("
        UPDATE one_time_charges 
        SET status = 'cancelled' 
        WHERE id = ? AND status NOT IN ('paid', 'cancelled')
    ");
    
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Cobrança não pode ser cancelada (já paga ou já cancelada)');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Cobrança cancelada com sucesso'
    ]);
}

/**
 * Deletar cobrança (remove do sistema e cancela no Asaas)
 */
function deleteCharge($pdo) {
    $id = $_GET['id'] ?? $_POST['id'] ?? 0;
    
    if (!$id) {
        throw new Exception('ID não informado');
    }
    
    $stmt = $pdo->prepare("SELECT asaas_payment_id, status FROM one_time_charges WHERE id = ?");
    $stmt->execute([$id]);
    $charge = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$charge) {
        throw new Exception('Cobrança não encontrada');
    }
    
    // Tentar cancelar no Asaas se houver ID
    if (!empty($charge['asaas_payment_id']) && $charge['status'] !== 'paid') {
        try {
            require_once __DIR__ . '/checkout/AsaasAPI.php';
            require_once __DIR__ . '/load_asaas_config.php';
            
            $asaas = new AsaasAPI(ASAAS_API_KEY, ASAAS_SANDBOX);
            $asaas->cancelPayment($charge['asaas_payment_id']);
        } catch (Exception $e) {
            error_log("Erro ao cancelar no Asaas durante deleção: " . $e->getMessage());
        }
    }
    
    $pdo->beginTransaction();
    try {
        // Deletar itens
        $stmt = $pdo->prepare("DELETE FROM charge_items WHERE charge_id = ?");
        $stmt->execute([$id]);
        
        // Deletar a cobrança
        $stmt = $pdo->prepare("DELETE FROM one_time_charges WHERE id = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Cobrança removida com sucesso'
        ]);
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Estatísticas gerais
 */
function getStats($pdo) {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_count,
            SUM(total_amount) as total_amount,
            SUM(CASE WHEN status = 'pending' THEN total_amount ELSE 0 END) as pending_amount,
            SUM(CASE WHEN status = 'paid' THEN total_amount ELSE 0 END) as paid_amount,
            SUM(CASE WHEN status = 'overdue' THEN total_amount ELSE 0 END) as overdue_amount,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
            COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_count,
            COUNT(CASE WHEN status = 'overdue' THEN 1 END) as overdue_count
        FROM one_time_charges
    ");
    
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
}
?>

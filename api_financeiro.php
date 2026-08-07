<?php
// API Financeiro Otimizada - v2.0 (com suporte a baixa manual)
ini_set('display_errors', 0);
ini_set('session.gc_maxlifetime', 7200);
ini_set('session.cookie_lifetime', 7200);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

session_set_cookie_params([
    'lifetime' => 7200,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Renovar sessão se ativa
if (isset($_SESSION['user_id'])) {
    $_SESSION['last_activity'] = time();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'message' => 'Sessao expirada. Por favor, faca login novamente.',
        'redirect' => 'login.php'
    ]);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';

// Esta API é usada tanto por financeiro.php (módulo Financeiro) quanto de
// dentro de ficha_cliente.php (módulo Clientes) — antes desta checagem,
// QUALQUER usuário com role='admin' (mesmo um Tipo de Usuário restrito sem
// nenhuma das duas permissões marcadas) conseguia usar a API direto.
if (!userHasPermission('financeiro') && !userHasPermission('clientes')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

// Restrições (ver helpers/permission_restrictions.php) — usadas nas actions
// chamadas de dentro da ficha do cliente (save_payment_note,
// create_manual_client_payment, delete_manual_client_payment).
$hideValues = userMustHideClientValues();
$scopedToAllocated = userMustScopeToAllocatedProjects();

// Ler API Key
$envFile = __DIR__ . '/.env';
$apiKey = '';
if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (preg_match('/ASAAS_API_KEY=(.*)/', $envContent, $matches)) {
        $apiKey = trim($matches[1]);
    }
}
// ============================================================
// FUNÇÕES AUXILIARES
// ============================================================

function fetchAsaas($endpoint, $apiKey) {
    $ch = curl_init('https://www.asaas.com/api/v3' . $endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'access_token: ' . $apiKey,
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode >= 400) {
        return ['error' => true, 'message' => $response, 'httpCode' => $httpCode];
    }
    return json_decode($response, true);
}

function deleteAsaasPayment($paymentId, $apiKey) {
    $ch = curl_init('https://www.asaas.com/api/v3/payments/' . $paymentId);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'access_token: ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ['httpCode' => $httpCode, 'body' => json_decode($response, true)];
}

function getAsaasPayment($paymentId, $apiKey) {
    return fetchAsaas('/payments/' . $paymentId, $apiKey);
}

function ensureExpenseCategoriesTable($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS expense_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE, 
        active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Seed defaults if empty
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM expense_categories");
        if ($stmt->fetchColumn() == 0) {
            $defaults = ['Operacional', 'Pessoal', 'Marketing', 'Serviços', 'Impostos', 'Asaas', 'Outros'];
            $insert = $pdo->prepare("INSERT INTO expense_categories (name) VALUES (?)");
            foreach ($defaults as $d) {
                if($d === 'Pessoal') $d = 'Pessoal'; // Fix typo if any
                $insert->execute([$d]);
            }
        }
    } catch (Exception $e) {}
}

function ensureManualPaymentsTable($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS manual_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        asaas_payment_id VARCHAR(50) NULL,
        asaas_customer_id VARCHAR(50) NULL,
        client_id INT NULL,
        charge_id INT NULL,
        client_name VARCHAR(200) NOT NULL,
        client_email VARCHAR(200) NULL,
        client_document VARCHAR(20) NULL,
        description VARCHAR(500) NULL,
        billing_type VARCHAR(50) NULL,
        original_value DECIMAL(10,2) NOT NULL,
        paid_value DECIMAL(10,2) NOT NULL,
        due_date DATE NULL,
        paid_at DATETIME NOT NULL,
        payment_method VARCHAR(50) DEFAULT 'PIX_DIRETO',
        notes TEXT NULL,
        asaas_deleted TINYINT(1) DEFAULT 0,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_asaas_payment (asaas_payment_id),
        INDEX idx_client (client_id),
        INDEX idx_paid_at (paid_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensurePaymentNotesTable($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS payment_notes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        asaas_payment_id VARCHAR(50) NOT NULL UNIQUE,
        note TEXT NULL,
        receipt_url VARCHAR(500) NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_asaas_pymt_note (asaas_payment_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensureBankAccountsTable($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS bank_accounts (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        name          VARCHAR(100) NOT NULL,
        bank_name     VARCHAR(100) NOT NULL,
        account_type  ENUM('pix','corrente','poupanca','carteira') DEFAULT 'pix',
        agency        VARCHAR(20)  NULL,
        account_number VARCHAR(30) NULL,
        account_digit  VARCHAR(5)  NULL,
        holder_name   VARCHAR(150) NULL,
        holder_doc    VARCHAR(20)  NULL,
        pix_key       VARCHAR(200) NULL,
        pix_key_type  ENUM('cpf','cnpj','email','celular','aleatoria') NULL,
        description   VARCHAR(300) NULL,
        color         VARCHAR(7)   DEFAULT '#6366f1',
        icon          VARCHAR(50)  DEFAULT 'fa-university',
        is_default    TINYINT(1)   DEFAULT 0,
        active        TINYINT(1)   DEFAULT 1,
        created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
        updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Migrations: adicionar colunas que possam nao existir ainda
    $migrations = [
        "ALTER TABLE bank_accounts ADD COLUMN agency VARCHAR(20) NULL AFTER account_type",
        "ALTER TABLE bank_accounts ADD COLUMN account_number VARCHAR(30) NULL AFTER agency",
        "ALTER TABLE bank_accounts ADD COLUMN account_digit VARCHAR(5) NULL AFTER account_number",
        "ALTER TABLE bank_accounts ADD COLUMN holder_name VARCHAR(150) NULL AFTER account_digit",
        "ALTER TABLE bank_accounts ADD COLUMN holder_doc VARCHAR(20) NULL AFTER holder_name",
        "ALTER TABLE bank_accounts ADD COLUMN pix_key_type ENUM('cpf','cnpj','email','celular','aleatoria') NULL AFTER pix_key",
        "ALTER TABLE bank_accounts ADD COLUMN is_default TINYINT(1) DEFAULT 0 AFTER color",
        "ALTER TABLE manual_payments ADD COLUMN bank_account_id INT NULL AFTER payment_method",
        "ALTER TABLE expenses ADD COLUMN bank_account_id INT NULL AFTER category",
    ];
    foreach ($migrations as $sql) {
        try { $pdo->exec($sql); } catch(Exception $e) {}
    }

    // Seed: Asaas como banco padrao (somente se nao existir nenhum registro)
    try {
        $cnt = $pdo->query("SELECT COUNT(*) FROM bank_accounts")->fetchColumn();
        if ($cnt == 0) {
            $pdo->exec("INSERT INTO bank_accounts (name, bank_name, account_type, pix_key_type, description, color, icon, is_default, active)
                VALUES ('Asaas (Padrao)', 'Asaas Tecnologia', 'pix', 'aleatoria', 'Conta digital Asaas — cobrancas automaticas', '#6366f1', 'fa-bolt', 1, 1)");
        }
    } catch(Exception $e) {}
}


function addItem($p, $type, &$summary, &$allPayments, $localClients) {
    $val = floatval($p['value'] ?? 0);
    $netVal = isset($p['netValue']) ? floatval($p['netValue']) : $val;
    $fee = $val - $netVal;
    
    // Identificar cliente
    $custID = $p['customer'] ?? '';
    $custName = 'Cliente Externo';
    $custDoc = '';
    $custPhone = '';
    
    if (isset($localClients[$custID])) {
        $custName = $localClients[$custID]['name'];
        $custDoc = $localClients[$custID]['cpf_cnpj'];
        $custPhone = !empty($localClients[$custID]['mobile_phone']) ? $localClients[$custID]['mobile_phone'] : ($localClients[$custID]['phone'] ?? '');
    }
    
    $statusLabel = $p['status'];
    if ($type === 'RECEIVED') $statusLabel = 'Recebido';
    elseif ($type === 'PENDING') $statusLabel = 'A Receber';
    elseif ($type === 'OVERDUE') $statusLabel = 'Vencido';
    
    $item = [
        'id' => $p['id'],
        'customer_name' => $custName,
        'customer_cpf_cnpj' => $custDoc,
        'customer_id' => $custID,
        'description' => $p['description'] ?? 'Cobranca',
        'value' => $val,
        'net_value' => $netVal,
        'fee' => $fee,
        'status' => $p['status'],
        'status_label' => $statusLabel,
        'due_date' => $p['dueDate'],
        'payment_date' => $p['paymentDate'] ?? $p['clientPaymentDate'] ?? null,
        'invoice_url' => $p['invoiceUrl'] ?? $p['bankSlipUrl'] ?? null,
        'billing_type' => $p['billingType'] ?? null,
        'is_manual' => false,
        'customer_phone' => $custPhone
    ];
    
    // Atualizar sumario
    if ($type === 'RECEIVED') {
        $summary['received_value'] += $val;
        $summary['received_net_value'] += $netVal;
        $summary['received_fees'] += $fee;
        $summary['received_count']++;
    } elseif ($type === 'PENDING') {
        $summary['pending_value'] += $val;
        $summary['pending_net_value'] += $netVal;
        $summary['pending_count']++;
    } elseif ($type === 'OVERDUE') {
        $summary['overdue_value'] += $val;
        $summary['overdue_count']++;
    }
    
    $allPayments[] = $item;
}

// ============================================================
// ROTEADOR DE AÇÕES
// ============================================================

$action = $_GET['action'] ?? 'list';

switch ($action) {

// ============================================================
// ACTION: list_banks — Listar contas bancárias cadastradas
// ============================================================
case 'list_banks':
    try {
        $pdo = Database::getInstance()->getConnection();
        ensureBankAccountsTable($pdo);
        $stmt = $pdo->query("SELECT * FROM bank_accounts ORDER BY name ASC");
        $banks = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'banks' => $banks]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: save_bank — Criar ou editar conta bancária
// ============================================================
case 'save_bank':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);

    try {
        $pdo = Database::getInstance()->getConnection();
        ensureBankAccountsTable($pdo);

        // Modo toggle rápido: só ativo/inativo sem outros campos
        $isToggle = ($id > 0) && isset($input['active']) && !isset($input['name']);
        if ($isToggle) {
            $pdo->prepare("UPDATE bank_accounts SET active=? WHERE id=?")->execute([intval($input['active']), $id]);
            echo json_encode(['success' => true, 'id' => $id]);
            exit;
        }

        // Modo toggle is_default
        $isDefaultToggle = ($id > 0) && isset($input['is_default']) && !isset($input['name']);
        if ($isDefaultToggle) {
            $pdo->exec("UPDATE bank_accounts SET is_default=0");
            $pdo->prepare("UPDATE bank_accounts SET is_default=1 WHERE id=?")->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        }

        // Salvar / atualizar completo
        $name          = trim($input['name'] ?? '');
        $bank_name     = trim($input['bank_name'] ?? '');
        $account_type  = $input['account_type'] ?? 'pix';
        $agency        = trim($input['agency'] ?? '');
        $account_number= trim($input['account_number'] ?? '');
        $account_digit = trim($input['account_digit'] ?? '');
        $holder_name   = trim($input['holder_name'] ?? '');
        $holder_doc    = preg_replace('/\D/', '', $input['holder_doc'] ?? '');
        $pix_key       = trim($input['pix_key'] ?? '');
        $pix_key_type  = $input['pix_key_type'] ?? null;
        $description   = trim($input['description'] ?? '');
        $color         = $input['color'] ?? '#6366f1';
        $is_default    = !empty($input['is_default']) ? 1 : 0;
        $active        = isset($input['active']) ? intval($input['active']) : 1;

        if (empty($name) || empty($bank_name)) {
            echo json_encode(['success' => false, 'message' => 'Nome e banco sao obrigatorios']);
            exit;
        }

        // Se marcar como padrão, desmarcar os demais
        if ($is_default) {
            $pdo->exec("UPDATE bank_accounts SET is_default=0");
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE bank_accounts
                SET name=?, bank_name=?, account_type=?, agency=?, account_number=?, account_digit=?,
                    holder_name=?, holder_doc=?, pix_key=?, pix_key_type=?, description=?, color=?,
                    is_default=?, active=?
                WHERE id=?");
            $stmt->execute([
                $name, $bank_name, $account_type, $agency ?: null, $account_number ?: null,
                $account_digit ?: null, $holder_name ?: null, $holder_doc ?: null,
                $pix_key ?: null, $pix_key_type ?: null, $description ?: null,
                $color, $is_default, $active, $id
            ]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO bank_accounts
                (name, bank_name, account_type, agency, account_number, account_digit,
                 holder_name, holder_doc, pix_key, pix_key_type, description, color, is_default, active)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $name, $bank_name, $account_type, $agency ?: null, $account_number ?: null,
                $account_digit ?: null, $holder_name ?: null, $holder_doc ?: null,
                $pix_key ?: null, $pix_key_type ?: null, $description ?: null,
                $color, $is_default, $active
            ]);
            $id = $pdo->lastInsertId();
        }
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: delete_bank — Remover conta bancária
// ============================================================
case 'delete_bank':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    if ($id <= 0) { echo json_encode(['success' => false, 'message' => 'ID invalido']); exit; }
    try {
        $pdo = Database::getInstance()->getConnection();
        $pdo->prepare("DELETE FROM bank_accounts WHERE id=?")->execute([$id]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: manual_confirm — Dar baixa manual em pagamento
// ============================================================
case 'manual_confirm':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Metodo nao permitido']);
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $asaasPaymentId = $input['asaas_payment_id'] ?? '';
    $paidValue       = floatval($input['paid_value'] ?? 0);
    $paidAt          = $input['paid_at'] ?? date('Y-m-d H:i:s');
    $paymentMethod   = $input['payment_method'] ?? 'PIX_DIRETO';
    $notes           = $input['notes'] ?? '';
    
    if (empty($asaasPaymentId)) {
        echo json_encode(['success' => false, 'message' => 'ID do pagamento Asaas e obrigatorio']);
        exit;
    }
    if ($paidValue <= 0) {
        echo json_encode(['success' => false, 'message' => 'Valor pago deve ser maior que zero']);
        exit;
    }
    
    try {
        $pdo = Database::getInstance()->getConnection();
        ensureManualPaymentsTable($pdo);
        
        // 1. Buscar dados do pagamento no Asaas
        if (empty($apiKey)) {
            echo json_encode(['success' => false, 'message' => 'API Key nao configurada']);
            exit;
        }
        
        $asaasPayment = getAsaasPayment($asaasPaymentId, $apiKey);
        
        if (isset($asaasPayment['error'])) {
            echo json_encode(['success' => false, 'message' => 'Pagamento nao encontrado no Asaas']);
            exit;
        }
        
        $originalValue = floatval($asaasPayment['value'] ?? 0);
        $customerId    = $asaasPayment['customer'] ?? '';
        $description   = $asaasPayment['description'] ?? '';
        $dueDate       = $asaasPayment['dueDate'] ?? null;
        $billingType   = $asaasPayment['billingType'] ?? '';
        
        // Buscar nome do cliente local
        $clientName = 'Cliente Externo';
        $clientEmail = '';
        $clientDoc = '';
        $clientId = null;
        
        if (!empty($customerId)) {
            $stmt = $pdo->prepare("SELECT id, name, email, cpf_cnpj FROM clients WHERE asaas_customer_id = ? LIMIT 1");
            $stmt->execute([$customerId]);
            $localClient = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($localClient) {
                $clientId = $localClient['id'];
                $clientName = $localClient['name'];
                $clientEmail = $localClient['email'] ?? '';
                $clientDoc = $localClient['cpf_cnpj'] ?? '';
            }
        }
        
        // 2. Verificar se já existe baixa manual para este pagamento
        $stmt = $pdo->prepare("SELECT id FROM manual_payments WHERE asaas_payment_id = ?");
        $stmt->execute([$asaasPaymentId]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Este pagamento ja possui baixa manual registrada']);
            exit;
        }
        
        $pdo->beginTransaction();
        
        // 3. Deletar pagamento no Asaas
        $asaasDeleted = 0;
        $deleteResult = deleteAsaasPayment($asaasPaymentId, $apiKey);
        
        if ($deleteResult['httpCode'] >= 200 && $deleteResult['httpCode'] < 300) {
            $asaasDeleted = 1;
            error_log("Pagamento Asaas $asaasPaymentId deletado com sucesso");
        } else {
            error_log("Falha ao deletar pagamento Asaas $asaasPaymentId: HTTP " . $deleteResult['httpCode']);
            // Não bloqueia — registra a baixa mesmo se não conseguir deletar do Asaas
        }
        
        // 4. Registrar pagamento manual no banco
        $stmt = $pdo->prepare("
            INSERT INTO manual_payments (
                asaas_payment_id, asaas_customer_id, client_id, client_name, client_email,
                client_document, description, billing_type, original_value, paid_value,
                due_date, paid_at, payment_method, notes, asaas_deleted, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $asaasPaymentId, $customerId, $clientId, $clientName, $clientEmail,
            $clientDoc, $description, $billingType, $originalValue, $paidValue,
            $dueDate, $paidAt, $paymentMethod, $notes, $asaasDeleted, $_SESSION['user_id']
        ]);
        $manualId = $pdo->lastInsertId();
        
        // 5. Se existir cobrança avulsa vinculada, atualizar status
        $stmt = $pdo->prepare("SELECT id FROM one_time_charges WHERE asaas_payment_id = ? LIMIT 1");
        $stmt->execute([$asaasPaymentId]);
        $charge = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($charge) {
            $stmt = $pdo->prepare("
                UPDATE one_time_charges 
                SET status = 'paid', paid_at = ?, paid_value = ?, payment_method = 'PIX_DIRETO'
                WHERE id = ?
            ");
            $stmt->execute([$paidAt, $paidValue, $charge['id']]);
            
            // Vincular manual_payment à cobrança
            $stmt = $pdo->prepare("UPDATE manual_payments SET charge_id = ? WHERE id = ?");
            $stmt->execute([$charge['id'], $manualId]);
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Baixa manual registrada com sucesso!' . ($asaasDeleted ? ' Cobranca removida do Asaas.' : ' (Nao foi possivel remover do Asaas, verifique manualmente)'),
            'manual_payment_id' => $manualId,
            'asaas_deleted' => $asaasDeleted
        ]);
        
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Erro na baixa manual: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Erro ao registrar baixa: ' . $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: list (default) — Listar pagamentos Asaas + manuais
// ============================================================
// ============================================================
// ACTION: create_expense — Criar nova despesa
// ============================================================
case 'create_expense':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Metodo nao permitido']);
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $description    = trim($input['description'] ?? '');
    $amount         = floatval($input['amount'] ?? 0);
    $date           = $input['date'] ?? date('Y-m-d');
    $category       = trim($input['category'] ?? 'Operacional');
    $recurring      = !empty($input['recurring']) ? 1 : 0;
    $bank_account_id= intval($input['bank_account_id'] ?? 0) ?: null;
    
    if (empty($description) || $amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Descricao e valor sao obrigatorios']);
        exit;
    }
    
    try {
        $pdo = Database::getInstance()->getConnection();
        ensureBankAccountsTable($pdo);
        $stmt = $pdo->prepare("INSERT INTO expenses (description, amount, date, category, recurring, bank_account_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$description, $amount, $date, $category, $recurring, $bank_account_id]);
        
        echo json_encode(['success' => true, 'message' => 'Despesa registrada com sucesso']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao registrar despesa: ' . $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: delete_expense
// ============================================================
case 'delete_expense':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit;
    }
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID invalido']);
        exit;
    }
    
    try {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Despesa removida']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: add_category
// ============================================================
case 'add_category':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit;
    }
    $input = json_decode(file_get_contents('php://input'), true);
    $name = trim($input['name'] ?? '');
    
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Nome da categoria obrigatorio']);
        exit;
    }
    
    try {
        $pdo = Database::getInstance()->getConnection();
        ensureExpenseCategoriesTable($pdo);
        
        $stmt = $pdo->prepare("INSERT INTO expense_categories (name) VALUES (?)");
        $stmt->execute([$name]);
        
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'name' => $name]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            echo json_encode(['success' => false, 'message' => 'Categoria ja existe']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
        }
    }
    exit;

// ============================================================
// ACTION: delete_payment — Remover pagamento (Asaas ou Manual)
// ============================================================
case 'delete_payment':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? '';
    
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID invalido']);
        exit;
    }
    
    try {
        $pdo = Database::getInstance()->getConnection();
        $message = "Pagamento removido com sucesso";
        
        if (strpos($id, 'manual_') === 0) {
            // Pagamento Manual
            $manualId = intval(substr($id, 7));
            
            // Buscar se tem link com one_time_charges
            $stmt = $pdo->prepare("SELECT charge_id FROM manual_payments WHERE id = ?");
            $stmt->execute([$manualId]);
            $chargeId = $stmt->fetchColumn();
            
            $pdo->beginTransaction();
            if ($chargeId) {
                $pdo->prepare("DELETE FROM charge_items WHERE charge_id = ?")->execute([$chargeId]);
                $pdo->prepare("DELETE FROM one_time_charges WHERE id = ?")->execute([$chargeId]);
            }
            $pdo->prepare("DELETE FROM manual_payments WHERE id = ?")->execute([$manualId]);
            $pdo->commit();
            
            $message = "Pagamento manual removido com sucesso";
        } else {
            // Pagamento Asaas
            if (empty($apiKey)) { throw new Exception("API Key nao configurada"); }
            
            // 1. Tentar cancelar no Asaas
            $deleteResult = deleteAsaasPayment($id, $apiKey);
            
            // 2. Se tiver vinculado a one_time_charges, remover também
            $stmt = $pdo->prepare("SELECT id FROM one_time_charges WHERE asaas_payment_id = ?");
            $stmt->execute([$id]);
            $chargeId = $stmt->fetchColumn();
            
            if ($chargeId || $id) {
                $pdo->beginTransaction();
                if ($chargeId) {
                    $pdo->prepare("DELETE FROM charge_items WHERE charge_id = ?")->execute([$chargeId]);
                    $pdo->prepare("DELETE FROM one_time_charges WHERE id = ?")->execute([$chargeId]);
                }
                // Também remover de manual_payments se por acaso existir algum registro órfão
                $pdo->prepare("DELETE FROM manual_payments WHERE asaas_payment_id = ?")->execute([$id]);
                $pdo->commit();
            }
            
            if ($deleteResult['httpCode'] >= 400) {
                $err = $deleteResult['body']['errors'][0]['description'] ?? 'Erro desconhecido no Asaas';
                $message = "Removido localmente, mas houve erro no Asaas: $err";
            } else {
                $message = "Pagamento removido do Asaas e do sistema local";
            }
        }
        
        echo json_encode(['success' => true, 'message' => $message]);
    } catch (Exception $e) {
        if(isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: create_manual_revenue — Registrar entrada manual (PIX/Avulso)
// ============================================================
case 'create_manual_revenue':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $clientName      = trim($input['client_name'] ?? ''); 
    $value           = floatval($input['value'] ?? 0);
    $paidAt          = $input['paid_at'] ?? date('Y-m-d H:i:s');
    $description     = trim($input['description'] ?? '');
    $bank_account_id = intval($input['bank_account_id'] ?? 0) ?: null;
    
    if (empty($clientName) || $value <= 0) {
        echo json_encode(['success' => false, 'message' => 'Nome do cliente e valor sao obrigatorios']);
        exit;
    }
    
    try {
        $pdo = Database::getInstance()->getConnection();
        ensureManualPaymentsTable($pdo);
        ensureExpenseCategoriesTable($pdo);
        ensureBankAccountsTable($pdo);
        
        try {
            $stmtCat = $pdo->query("SELECT name FROM expense_categories ORDER BY name ASC");
            if($stmtCat) $categoriesList = $stmtCat->fetchAll(PDO::FETCH_COLUMN);
        } catch(Exception $e) {}
        
        $userId = $_SESSION['user_id'] ?? 1;

        // Buscar nome do banco se informado
        $bankName = null;
        if ($bank_account_id) {
            $stmtB = $pdo->prepare("SELECT name FROM bank_accounts WHERE id=? LIMIT 1");
            $stmtB->execute([$bank_account_id]);
            $bankName = $stmtB->fetchColumn() ?: null;
        }
        
        $stmt = $pdo->prepare("INSERT INTO manual_payments (
            client_name, original_value, paid_value, paid_at, 
            description, billing_type, payment_method, bank_account_id,
            created_by, asaas_deleted
        ) VALUES (?, ?, ?, ?, ?, 'PIX', 'PIX_DIRETO', ?, ?, 0)");
        
        $stmt->execute([
            $clientName, 
            $value, 
            $value,
            $paidAt,
            $description,
            $bank_account_id,
            $userId
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Receita registrada com sucesso' . ($bankName ? " via $bankName" : '')]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao registrar: ' . $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: save_payment_note — Registrar anotação local e comprovante
// ============================================================
case 'save_payment_note':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit;
    }
    if ($hideValues) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Seu perfil de acesso não permite editar dados financeiros.']);
        exit;
    }

    $paymentId = $_POST['id'] ?? '';
    $note = trim($_POST['note'] ?? '');
    
    if (empty($paymentId)) {
        echo json_encode(['success' => false, 'message' => 'ID de pagamento invalido.']);
        exit;
    }
    
    try {
        $pdo = Database::getInstance()->getConnection();
        ensurePaymentNotesTable($pdo);
        
        $receiptUrl = null;
        
        // Verifica se existe registro anterior para pegar o arquivo atual
        $stmt = $pdo->prepare("SELECT receipt_url FROM payment_notes WHERE asaas_payment_id = ?");
        $stmt->execute([$paymentId]);
        $existing = $stmt->fetch();
        if ($existing && $existing['receipt_url']) {
            $receiptUrl = $existing['receipt_url'];
        }
        
        if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/receipts/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $filename = uniqid('receipt_') . '_' . basename($_FILES['receipt']['name']);
            $targetPath = $uploadDir . $filename;
            
            if (move_uploaded_file($_FILES['receipt']['tmp_name'], $targetPath)) {
                $receiptUrl = 'uploads/receipts/' . $filename;
            } else {
                echo json_encode(['success' => false, 'message' => 'Erro ao fazer upload do comprovante.']);
                exit;
            }
        }
        
        if ($existing) {
            $stmt = $pdo->prepare("UPDATE payment_notes SET note = ?, receipt_url = ? WHERE asaas_payment_id = ?");
            $stmt->execute([$note, $receiptUrl, $paymentId]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO payment_notes (asaas_payment_id, note, receipt_url) VALUES (?, ?, ?)");
            $stmt->execute([$paymentId, $note, $receiptUrl]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Nota/Comprovante salvo com sucesso!']);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao salvar: ' . $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: create_manual_client_payment — Criar pagamento manual/PIX direto do cliente
// ============================================================
case 'create_manual_client_payment':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit;
    }
    if ($hideValues) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Seu perfil de acesso não permite registrar pagamentos.']);
        exit;
    }

    $clientId = (int)($_POST['client_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $rawVal = str_replace(['R$', ' ', '.'], '', $_POST['value'] ?? '0');
    $rawVal = str_replace(',', '.', $rawVal);
    $value = (float)$rawVal;
    $dueDate = $_POST['due_date'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'RECEIVED';
    $paidAt = $_POST['paid_at'] ?? ($status === 'RECEIVED' ? date('Y-m-d H:i:s') : null);
    $paymentMethod = $_POST['payment_method'] ?? 'PIX_DIRETO';
    $notes = trim($_POST['notes'] ?? '');

    if ($clientId <= 0 || empty($description) || $value <= 0) {
        echo json_encode(['success' => false, 'message' => 'Por favor, preencha todos os campos obrigatórios (Cliente, Descrição e Valor).']);
        exit;
    }

    if ($scopedToAllocated) {
        $pdoScope = Database::getInstance()->getConnection();
        $allocatedClientIds = getAllocatedClientIds($pdoScope, $_SESSION['user_id']);
        if (!in_array($clientId, $allocatedClientIds, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso negado: cliente fora da sua alocação.']);
            exit;
        }
    }

    try {
        $pdo = Database::getInstance()->getConnection();
        ensureManualPaymentsTable($pdo);
        
        $stmtC = $pdo->prepare("SELECT name, email, cpf_cnpj, asaas_id, asaas_customer_id FROM clients WHERE id = ?");
        $stmtC->execute([$clientId]);
        $client = $stmtC->fetch(PDO::FETCH_ASSOC);
        if (!$client) {
            echo json_encode(['success' => false, 'message' => 'Cliente não encontrado.']);
            exit;
        }
        
        $asaasCustId = $client['asaas_customer_id'] ?? $client['asaas_id'] ?? null;
        $clientName = $client['name'];
        $clientEmail = $client['email'] ?? null;
        $clientDoc = $client['cpf_cnpj'] ?? null;
        
        $receiptUrl = null;
        if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/receipts/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $filename = uniqid('manual_receipt_') . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', basename($_FILES['receipt']['name']));
            $targetPath = $uploadDir . $filename;
            if (move_uploaded_file($_FILES['receipt']['tmp_name'], $targetPath)) {
                $receiptUrl = 'uploads/receipts/' . $filename;
            }
        }
        
        try { $pdo->exec("ALTER TABLE manual_payments ADD COLUMN status VARCHAR(20) DEFAULT 'RECEIVED'"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE manual_payments ADD COLUMN receipt_url VARCHAR(500) NULL"); } catch (Exception $e) {}
        
        $userId = $_SESSION['user_id'] ?? 1;
        $stmt = $pdo->prepare("INSERT INTO manual_payments (
            client_id, asaas_customer_id, client_name, client_email, client_document,
            description, billing_type, payment_method, original_value, paid_value,
            due_date, paid_at, status, notes, receipt_url, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $clientId,
            $asaasCustId,
            $clientName,
            $clientEmail,
            $clientDoc,
            $description,
            $paymentMethod,
            $paymentMethod,
            $value,
            $value,
            $dueDate,
            $paidAt,
            $status,
            $notes,
            $receiptUrl,
            $userId
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Pagamento manual / PIX registrado com sucesso!']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao salvar pagamento: ' . $e->getMessage()]);
    }
    exit;

case 'delete_manual_client_payment':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit;
    }
    if ($hideValues) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Seu perfil de acesso não permite remover pagamentos.']);
        exit;
    }

    $manualId = (int)($_POST['id'] ?? 0);
    if ($manualId <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID inválido']);
        exit;
    }

    try {
        $pdo = Database::getInstance()->getConnection();

        if ($scopedToAllocated) {
            $stmtCheck = $pdo->prepare("SELECT client_id FROM manual_payments WHERE id = ?");
            $stmtCheck->execute([$manualId]);
            $row = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            $allocatedClientIds = getAllocatedClientIds($pdo, $_SESSION['user_id']);
            if (!$row || !in_array((int) ($row['client_id'] ?? 0), $allocatedClientIds, true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
        }

        $stmt = $pdo->prepare("DELETE FROM manual_payments WHERE id = ?");
        $stmt->execute([$manualId]);
        echo json_encode(['success' => true, 'message' => 'Pagamento manual removido com sucesso!']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao remover: ' . $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: sync — Sincronizar com Asaas manualmente
// ============================================================
case 'sync':
    try {
        // Chamar o script de sincronização de saídas
        ob_start();
        include __DIR__ . '/sync_asaas_outflows.php';
        $output = ob_get_clean();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Sincronização de saídas concluída.',
            'details' => $output
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro na sincronização: ' . $e->getMessage()]);
    }
    exit;

// ============================================================
// ACTION: list (default)
// ============================================================
case 'list':
default:
    if (empty($apiKey)) { echo json_encode(['success' => false, 'message' => 'API Key nao configurada']); exit; }
    
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-t');
    
    // Mapear clientes e categorias
    $localClientsMap = [];
    $allClientsList = [];
    $categoriesList = [];
    $pdo = null;
    
    try {
        $pdo = Database::getInstance()->getConnection();
        ensureExpenseCategoriesTable($pdo);
        try { 
            $stmtCat = $pdo->query("SELECT name FROM expense_categories ORDER BY name ASC"); 
            if($stmtCat) $categoriesList = $stmtCat->fetchAll(PDO::FETCH_COLUMN); 
        } catch(Exception $e) {}
        // Ensure tables
        ensureManualPaymentsTable($pdo);
        $pdo->exec("CREATE TABLE IF NOT EXISTS expenses (id INT AUTO_INCREMENT PRIMARY KEY, asaas_id VARCHAR(50) NULL, description VARCHAR(255), amount DECIMAL(10,2), date DATE, category VARCHAR(100), recurring TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_asaas_id (asaas_id))");
        
        $stmt = $pdo->query("SELECT id, asaas_id, asaas_customer_id, name, cpf_cnpj, phone, mobile_phone FROM clients ORDER BY name ASC");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if(!empty($row['asaas_customer_id'])) {
                $localClientsMap[$row['asaas_customer_id']] = $row;
            }
            if(!empty($row['asaas_id']) && strpos($row['asaas_id'], 'cus_') === 0) {
                $localClientsMap[$row['asaas_id']] = $row;
            }
            $allClientsList[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'document' => $row['cpf_cnpj'],
                'phone' => !empty($row['mobile_phone']) ? $row['mobile_phone'] : ($row['phone'] ?? '')
            ];
        }
    } catch (Exception $e) {}
    
    $summary = [
        'received_value'       => 0.0,
        'received_net_value'   => 0.0,
        'received_fees'        => 0.0,  // total fees (processing + notification)
        'processing_fees'      => 0.0,  // taxa de boleto/PIX (R$1,99 por pagamento pago)
        'notification_fees'    => 0.0,  // taxa de mensagem Asaas (R$0,99 por cobr.)
        'received_count'       => 0,
        'pending_value'        => 0.0,
        'pending_net_value'    => 0.0,
        'pending_count'        => 0,
        'overdue_value'        => 0.0,
        'overdue_count'        => 0,
        'total_value'          => 0.0,
        'total_net_value'      => 0.0,
        'total_count'          => 0,
        'manual_value'         => 0.0,
        'manual_count'         => 0,
        'total_expenses'       => 0.0,
        'profit'               => 0.0
    ];
    $allPayments = [];
    
    // 1. Buscar Recebidos (Asaas)
    $receivedUrl = "/payments?paymentDate[ge]=$startDate&paymentDate[le]=$endDate&status=RECEIVED,CONFIRMED&limit=500";
    $resReceived = fetchAsaas($receivedUrl, $apiKey);
    
    if (isset($resReceived['data']) && is_array($resReceived['data'])) {
        foreach ($resReceived['data'] as $p) {
            if (isset($p['netValue'])) {
                $grossVal      = floatval($p['value'] ?? 0);
                $netFromAsaas  = floatval($p['netValue']);
                $notifFee      = 0.99;  // taxa de mensagem Asaas por cobrança
                $processingFee = $grossVal - $netFromAsaas; // ex: R$1,99 boleto já descontado pelo Asaas

                // Acumula as duas taxas separadamente
                $summary['processing_fees']   += $processingFee;
                $summary['notification_fees']  += $notifFee;

                // Ajusta netValue para descontar também a taxa de mensagem
                $p['netValue'] = $netFromAsaas - $notifFee;
            }
            addItem($p, 'RECEIVED', $summary, $allPayments, $localClientsMap);
        }
    }
    
    // 2. Buscar Pendentes e Vencidos
    $dueUrl = "/payments?dueDate[le]=$endDate&status=PENDING,OVERDUE&limit=500";
    $resDue = fetchAsaas($dueUrl, $apiKey);
    
    if (isset($resDue['data']) && is_array($resDue['data'])) {
        foreach ($resDue['data'] as $p) {
            $type = ($p['status'] === 'OVERDUE') ? 'OVERDUE' : 'PENDING';
            addItem($p, $type, $summary, $allPayments, $localClientsMap);
        }
    }
    
    // 3. Manuais
    try {
        if(!$pdo) throw new Exception("DB not connected");
        $stmt = $pdo->prepare("SELECT * FROM manual_payments WHERE paid_at >= ? AND paid_at <= ? ORDER BY paid_at DESC");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        $manualPayments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($manualPayments as $mp) {
            $net = floatval($mp['paid_value']); 
            
            $allPayments[] = [
                'id' => 'manual_' . $mp['id'],
                'manual_id' => $mp['id'],
                'customer_name' => $mp['client_name'],
                'value' => floatval($mp['original_value']),
                'net_value' => $net,
                'fee' => 0,
                'status' => 'RECEIVED',
                'status_label' => 'Manual',
                'due_date' => substr($mp['paid_at'], 0, 10), // For manual revenue, due date is payment date usually
                'payment_date' => substr($mp['paid_at'], 0, 10),
                'invoice_url' => null,
                'billing_type' => $mp['payment_method'],
                'is_manual' => true,
                'manual_notes' => $mp['notes'],
                'asaas_deleted' => (bool)$mp['asaas_deleted'],
                'description' => $mp['description'] // Ensure description is passed
            ];
            
            $summary['received_value'] += floatval($mp['paid_value']); 
            $summary['received_net_value'] += $net;
            $summary['received_count']++;
            $summary['manual_value'] += $net;
            $summary['manual_count']++;
        }
        
        // 4. Buscar Despesas
        $stmt = $pdo->prepare("SELECT * FROM expenses WHERE date >= ? AND date <= ? ORDER BY date DESC");
        $stmt->execute([$startDate, $endDate]);
        $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($expenses as $exp) {
            $val = floatval($exp['amount']);
            $summary['total_expenses'] += $val;
        }

    } catch (Exception $e) {}
    
    // Totais Finais
    $summary['total_value'] = $summary['received_value'] + $summary['pending_value'] + $summary['overdue_value'];
    $summary['total_net_value'] = $summary['received_net_value'] + $summary['pending_net_value'] + $summary['overdue_value']; 
    $summary['total_count'] = $summary['received_count'] + $summary['pending_count'] + $summary['overdue_count'];
    
    // Lucro = Recebido Liquido - Despesas
    $summary['profit'] = $summary['received_net_value'] - $summary['total_expenses'];
    
    // Chart Data (Daily)
    $chartData = [];
    try {
        $startInterval = new DateTime($startDate);
        $endInterval = new DateTime($endDate);
        $endInterval->modify('+1 day');
        $interval = new DatePeriod($startInterval, new DateInterval('P1D'), $endInterval);
        foreach ($interval as $date) {
            $key = $date->format('Y-m-d');
            $chartData[$key] = [
                'date' => $date->format('d/m'),
                'received' => 0.0, 
                'expenses' => 0.0,
                'pending' => 0.0
            ];
        }
    } catch(Exception $e) {}
    
    // Populate Chart
    foreach ($allPayments as $p) {
        $d = substr(($p['payment_date'] ?: $p['due_date']), 0, 10);
        if (isset($chartData[$d])) {
            if ($p['status'] === 'RECEIVED' || $p['status'] === 'CONFIRMED') {
                $chartData[$d]['received'] += $p['net_value']; 
            } else {
                $chartData[$d]['pending'] += $p['value'];
            }
        }
    }
    
    if(isset($expenses)) {
        foreach($expenses as $exp) {
            $d = $exp['date'];
            if(isset($chartData[$d])) {
                $chartData[$d]['expenses'] += floatval($exp['amount']);
            }
        }
    }

    usort($allPayments, function($a, $b) {
        $dA = $a['payment_date'] ?: $a['due_date'];
        $dB = $b['payment_date'] ?: $b['due_date'];
        return strtotime($dB) - strtotime($dA);
    });

    $response = [
        'success' => true,
        'summary' => $summary,
        'payments' => $allPayments,
        'expenses' => $expenses ?? [],
        'clients_list' => $allClientsList,
        'categories' => $categoriesList ?? [],
        'chart' => array_values($chartData)
    ];
    
    $json = json_encode($response);
    if ($json === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'JSON Error: ' . json_last_error_msg()]);
    } else {
        echo $json;
    }
    exit;

} // end switch

<?php

// API para gerenciar clientes
header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';
// Carrega configurações (.env) e dados do Asaas
$config = require __DIR__ . '/config/config.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexão com o banco: ' . $e->getMessage()]);
    exit;
}

/**
 * Helpers de configuração dinâmica
 */
function columnExists(PDO $pdo, string $table, string $column): bool {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return in_array($column, $columns);
    } catch (Throwable $e) {
        return false;
    }
}

// Variáveis globais usadas ao longo do arquivo
$asaasApiKey  = $config['asaas']['api_key'] ?? '';
$asaasEnv     = strtolower($config['asaas']['env'] ?? 'production');
$asaasBaseUrl = $config['asaas']['base_url'] ?? ($asaasEnv === 'production'
    ? 'https://www.asaas.com/api/v3'
    : 'https://sandbox.asaas.com/api/v3');

// Flags de colunas opcionais (evita notices e facilita compatibilidade de schema)
$hasAsaasCustomerColumn  = columnExists($pdo, 'clients', 'asaas_customer_id');
$hasClientUserIdColumn   = columnExists($pdo, 'clients', 'user_id');
$hasPrimaryUserIdColumn  = columnExists($pdo, 'clients', 'primary_user_id');
$hasUsersMustChangeColumn = columnExists($pdo, 'users', 'must_change_password');
$hasUsersStatusColumn     = columnExists($pdo, 'users', 'status');

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        listarClientes();
        break;
    case 'create':
        criarCliente();
        break;
    case 'delete':
        excluirCliente();
        break;
    case 'create_user':
        criarUsuarioCliente();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function listarClientes() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT id, name, email, cpf_cnpj, phone, mobile_phone, city, state, status FROM clients ORDER BY name ASC");
        $stmt->execute();
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'clients' => $clients
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao listar clientes: ' . $e->getMessage()]);
    }
}

// Função para validar CPF
function validarCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    if (strlen($cpf) != 11) return false;
    if (preg_match('/(\d)\1{10}/', $cpf)) return false; // CPFs com todos dígitos iguais
    
    // Validar primeiro dígito
    $soma = 0;
    for ($i = 0; $i < 9; $i++) {
        $soma += $cpf[$i] * (10 - $i);
    }
    $resto = $soma % 11;
    $digito1 = ($resto < 2) ? 0 : 11 - $resto;
    
    if ($cpf[9] != $digito1) return false;
    
    // Validar segundo dígito
    $soma = 0;
    for ($i = 0; $i < 10; $i++) {
        $soma += $cpf[$i] * (11 - $i);
    }
    $resto = $soma % 11;
    $digito2 = ($resto < 2) ? 0 : 11 - $resto;
    
    if ($cpf[10] != $digito2) return false;
    
    return true;
}

// Função para validar CNPJ
function validarCNPJ($cnpj) {
    $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
    
    if (strlen($cnpj) != 14) return false;
    if (preg_match('/(\d)\1{13}/', $cnpj)) return false;
    
    // Validar primeiro dígito
    $soma = 0;
    $peso = 5;
    for ($i = 0; $i < 12; $i++) {
        $soma += $cnpj[$i] * $peso;
        $peso = ($peso == 2) ? 9 : $peso - 1;
    }
    $resto = $soma % 11;
    $digito1 = ($resto < 2) ? 0 : 11 - $resto;
    
    if ($cnpj[12] != $digito1) return false;
    
    // Validar segundo dígito
    $soma = 0;
    $peso = 6;
    for ($i = 0; $i < 13; $i++) {
        $soma += $cnpj[$i] * $peso;
        $peso = ($peso == 2) ? 9 : $peso - 1;
    }
    $resto = $soma % 11;
    $digito2 = ($resto < 2) ? 0 : 11 - $resto;
    
    if ($cnpj[13] != $digito2) return false;
    
    return true;
}

function criarCliente() {
    global $pdo, $asaasApiKey, $asaasBaseUrl, $hasAsaasCustomerColumn, $hasClientUserIdColumn, $hasPrimaryUserIdColumn, $hasUsersMustChangeColumn, $hasUsersStatusColumn;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados não fornecidos']);
        return;
    }
    
    // Validar campos obrigatórios
    $required = ['name', 'cpfCnpj', 'email', 'mobilePhone'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Campo obrigatório: $field"]);
            return;
        }
    }
    
    // Validar CPF/CNPJ
    $personType = $data['personType'] ?? 'FISICA';
    if ($personType === 'FISICA') {
        if (!validarCPF($data['cpfCnpj'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'CPF inválido']);
            return;
        }
    } else {
        if (!validarCNPJ($data['cpfCnpj'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'CNPJ inválido']);
            return;
        }
    }
    
    try {
        // Verificar se CPF/CNPJ já existe
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE cpf_cnpj = ?");
        $stmt->execute([$data['cpfCnpj']]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'CPF/CNPJ já cadastrado']);
            return;
        }
        
        // Verificar se email já existe
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'E-mail já cadastrado']);
            return;
        }
        // Verificar se email ja existe na tabela de usuarios
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'E-mail ja cadastrado como usuario']);
            return;
        }

        
        $asaasId = null;
        
        // Criar cliente no Asaas se API Key estiver configurada
        if (!empty($asaasApiKey)) {
            // Preparar dados básicos
            $asaasData = [
                'name' => $data['name'],
                'cpfCnpj' => $data['cpfCnpj'],
                'personType' => $data['personType'] ?? 'FISICA'
            ];
            
            // Email é obrigatório no Asaas
            if (!empty($data['email'])) {
                $asaasData['email'] = $data['email'];
            }
            
            // Telefone celular (formato: apenas números)
            if (!empty($data['mobilePhone'])) {
                $asaasData['mobilePhone'] = preg_replace('/[^0-9]/', '', $data['mobilePhone']);
            }
            
            // Adicionar campos opcionais se fornecidos
            if (!empty($data['phone'])) {
                $asaasData['phone'] = preg_replace('/[^0-9]/', '', $data['phone']);
            }
            if (!empty($data['postalCode'])) {
                $asaasData['postalCode'] = preg_replace('/[^0-9]/', '', $data['postalCode']);
            }
            if (!empty($data['address'])) {
                $asaasData['address'] = $data['address'];
            }
            if (!empty($data['addressNumber'])) {
                $asaasData['addressNumber'] = $data['addressNumber'];
            }
            if (!empty($data['complement'])) {
                $asaasData['complement'] = $data['complement'];
            }
            if (!empty($data['province'])) {
                $asaasData['province'] = $data['province'];
            }
            if (!empty($data['city'])) {
                $asaasData['city'] = $data['city'];
            }
            if (!empty($data['state'])) {
                $asaasData['state'] = $data['state'];
            }
            
            // Log dos dados enviados
            error_log("Dados enviados para Asaas: " . json_encode($asaasData));
            
            $ch = curl_init($asaasBaseUrl . '/customers');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($asaasData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'access_token: ' . $asaasApiKey
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            // Log para debug
            error_log("Asaas API Response - HTTP Code: $httpCode");
            error_log("Asaas API Response - Body: $response");
            if ($curlError) {
                error_log("Asaas API cURL Error: $curlError");
            }
            
            // Asaas retorna 200 ou 201 para sucesso
            if ($httpCode === 200 || $httpCode === 201) {
                $asaasResponse = json_decode($response, true);
                $asaasId = $asaasResponse['id'] ?? null;
                error_log("Cliente criado no Asaas com ID: $asaasId");
            } else {
                // Log estendido para diagnóstico
                error_log("[ASAAS][CLIENT_CREATE] HTTP $httpCode | Body: $response | Payload: " . json_encode($asaasData));
                
                $msg = 'Falha ao criar cliente no Asaas.';
                $respObj = json_decode($response, true);
                if (isset($respObj['errors'][0]['description'])) {
                    $msg .= ' ' . $respObj['errors'][0]['description'];
                }
                
                http_response_code($httpCode ?: 400);
                echo json_encode(['success' => false, 'message' => $msg, 'asaas_http_code' => $httpCode, 'asaas_body' => $respObj ?: $response]);
                return;
            }
        }
        
        $pdo->beginTransaction();
        // Criar usuario de login (tabela users)
        $defaultPassword = preg_replace('/[^0-9]/', '', $data['cpfCnpj']);
        $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);

        $userColumns = ['name', 'email', 'password', 'role'];
        $userParams = [$data['name'], $data['email'], $hashedPassword, 'client'];

        if ($hasUsersStatusColumn) {
            $userColumns[] = 'status';
            $userParams[] = 'active';
        }

        if ($hasUsersMustChangeColumn) {
            $userColumns[] = 'must_change_password';
            $userParams[] = 1;
        }

        $userPlaceholders = implode(', ', array_fill(0, count($userColumns), '?'));
        $stmt = $pdo->prepare("INSERT INTO users (" . implode(', ', $userColumns) . ") VALUES ($userPlaceholders)");
        $stmt->execute($userParams);
        $userId = $pdo->lastInsertId();

        // Inserir cliente no banco de dados
        $asaasCustomerId = $asaasId;
        $columns = ['asaas_id'];
        $params = [$asaasId];
        if ($hasClientUserIdColumn) {
            $columns[] = 'user_id';
            $params[] = $userId;
        }
        if ($hasAsaasCustomerColumn) {
            $columns[] = 'asaas_customer_id';
            $params[] = $asaasCustomerId;
        }
        $columns = array_merge($columns, [
            'name',
            'email',
            'cpf_cnpj',
            'phone',
            'mobile_phone',
            'postal_code',
            'address',
            'city',
            'state',
            'status',
            'origin',
            'created_at',
            'updated_at'
        ]);
        
        $fullAddress = $data['address'] ?? '';
        if (!empty($data['addressNumber'])) {
            $fullAddress .= ', ' . $data['addressNumber'];
        }
        if (!empty($data['complement'])) {
            $fullAddress .= ' - ' . $data['complement'];
        }
        if (!empty($data['province'])) {
            $fullAddress .= ', ' . $data['province'];
        }
        
        $now = date('Y-m-d H:i:s');
        $params = array_merge($params, [
            $data['name'],
            $data['email'],
            $data['cpfCnpj'],
            $data['phone'] ?? null,
            $data['mobilePhone'],
            $data['postalCode'] ?? null,
            $fullAddress ?: null,
            $data['city'] ?? null,
            $data['state'] ?? null,
            'active',
            (!empty($asaasId) ? 'asaas' : 'manual'),
            $now,
            $now
        ]);

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $stmt = $pdo->prepare("INSERT INTO clients (" . implode(', ', $columns) . ") VALUES ($placeholders)");
        $stmt->execute($params);
        
        $clientId = $pdo->lastInsertId();
        
        // Criar usuário principal automaticamente
        // IMPORTANTE: Sub-usuários NÃO são sincronizados com Asaas
        // Apenas o cliente principal é sincronizado (acima)
        // Sub-usuários são apenas para acesso ao sistema
        $primaryUserId = null;
        try {
            // Senha padrão: CPF/CNPJ sem formatação
            $defaultPassword = preg_replace('/[^0-9]/', '', $data['cpfCnpj']);
            $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO client_users (
                    client_id, name, email, phone, mobile_phone, password, 
                    role, is_primary, is_active, must_change_password, 
                    created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, 'principal', 1, 1, 1, NOW(), NOW())
            ");
            
            $stmt->execute([
                $clientId,
                $data['name'],
                $data['email'],
                $data['phone'] ?? null,
                $data['mobilePhone'],
                $hashedPassword
            ]);
            
            $primaryUserId = $pdo->lastInsertId();
            
            // Atualizar cliente com o ID do usuário principal
            if ($hasPrimaryUserIdColumn) {
                $stmt = $pdo->prepare("UPDATE clients SET primary_user_id = ? WHERE id = ?");
                $stmt->execute([$primaryUserId, $clientId]);
            }
            
            error_log("Usuário principal criado - ID: $primaryUserId, Email: {$data['email']}, Senha padrão: $defaultPassword");
            
        } catch (Exception $e) {
            error_log("Erro ao criar usuário principal: " . $e->getMessage());
            // Não falha a criação do cliente se houver erro ao criar usuário
        }
        
        $pdo->commit();
        $responseData = [
            'success' => true,
            'message' => 'Cliente criado com sucesso',
            'client_id' => $clientId,
            'user_id' => $userId ?? null,
            'asaas_id' => $asaasId,
            'primary_user_id' => $primaryUserId,
            'default_password' => preg_replace('/[^0-9]/', '', $data['cpfCnpj'])
        ];
        
        // Log de sucesso
        error_log("Cliente criado com sucesso - ID: $clientId, Asaas ID: " . ($asaasId ?? 'não sincronizado'));
        
        echo json_encode($responseData);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao criar cliente: ' . $e->getMessage()]);
    }
}

function excluirCliente() {
    global $pdo;
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do cliente não informado']);
        return;
    }
    
    try {
        // Verificar se o cliente existe
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$client) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cliente não encontrado']);
            return;
        }

        // Verificar se tem projeto com cobrança PAGA
        $stmtCheck = $pdo->prepare("
            SELECT COUNT(*) 
            FROM one_time_charges 
            WHERE client_id = ? AND status = 'paid'
        ");
        $stmtCheck->execute([$id]);
        if ($stmtCheck->fetchColumn() > 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Este cliente possui projetos com cobranças pagas e não pode ser excluído.']);
            return;
        }
        
        // Excluir assinaturas relacionadas
        $stmt = $pdo->prepare("DELETE FROM subscriptions WHERE client_id = ?");
        $stmt->execute([$id]);
        
        // Excluir usuário relacionado
        // Tenta obter o ID do usuário da coluna user_id
        $userIdToDelete = $client['user_id'] ?? null;
        
        // Se user_id estiver vazio, tenta encontrar pelo email (fallback de segurança)
        if (empty($userIdToDelete) && !empty($client['email'])) {
            // Verifica na tabela users se existe um 'client' com este email
            $stmtUser = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role = 'client'");
            $stmtUser->execute([$client['email']]);
            $userFound = $stmtUser->fetch(PDO::FETCH_ASSOC);
            if ($userFound) {
                $userIdToDelete = $userFound['id'];
            }
        }

        if (!empty($userIdToDelete)) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userIdToDelete]);
        }
        
        // Excluir cliente
        $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Cliente excluído com sucesso']);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao excluir cliente: ' . $e->getMessage()]);
    }
}

function criarUsuarioCliente() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['client_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }
    
    $clientId = $data['client_id'];
    
    try {
        // Buscar dados do cliente
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$client) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cliente não encontrado']);
            return;
        }
        
        // Verificar se já tem usuário
        if (!empty($client['user_id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Cliente já possui usuário criado']);
            return;
        }
        
        // Verificar se tem CPF/CNPJ
        if (empty($client['cpf_cnpj'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Cliente não possui CPF/CNPJ cadastrado']);
            return;
        }
        
        // Verificar se o email já está em uso
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$client['email']]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email já está em uso por outro usuário']);
            return;
        }
        
        // Usar CPF/CNPJ como senha padrão (apenas números)
        $defaultPassword = preg_replace('/[^0-9]/', '', $client['cpf_cnpj']);
        $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, password, role, must_change_password, created_at, updated_at)
            VALUES (?, ?, ?, 'client', 1, NOW(), NOW())
        ");
        $stmt->execute([$client['name'], $client['email'], $hashedPassword]);
        
        $userId = $pdo->lastInsertId();
        
        // Atualizar cliente com o user_id
        $stmt = $pdo->prepare("UPDATE clients SET user_id = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$userId, $clientId]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Usuário criado com sucesso',
            'email' => $client['email'],
            'default_password' => $defaultPassword,
            'user_id' => $userId
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao criar usuário: ' . $e->getMessage()]);
    }
}
?>

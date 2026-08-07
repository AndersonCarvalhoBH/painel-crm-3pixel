<?php
header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexão com o banco']);
    exit;
}

// Restrições de permissão (Tipos de Usuário > checkboxes "Ocultar valores" /
// "Ver só alocados") — aplicadas aqui pra valer tanto na tela quanto pra quem
// tentar chamar a API direto (ver CLAUDE.md / auditoria de permissões).
$scopedToAllocated = userMustScopeToAllocatedProjects();
$hideValues = userMustHideClientValues();
$allocatedClientIds = $scopedToAllocated ? getAllocatedClientIds($pdo, $_SESSION['user_id']) : null;

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'search':
        $q = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) {
            echo json_encode(['success' => true, 'data' => []]);
            exit;
        }

        try {
            if ($scopedToAllocated && empty($allocatedClientIds)) {
                echo json_encode(['success' => true, 'data' => []]);
                exit;
            }

            $like = "%{$q}%";
            $params = [$like, $like, $like];
            $sql = "SELECT id, name, email FROM clients WHERE (name LIKE ? OR email LIKE ? OR cpf_cnpj LIKE ?)";
            if ($scopedToAllocated) {
                $sql .= " AND id IN (" . implode(',', array_fill(0, count($allocatedClientIds), '?')) . ")";
                $params = array_merge($params, $allocatedClientIds);
            }
            $sql .= " LIMIT 10";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $results]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'list':
        try {
            require_once __DIR__ . '/helpers/client_situacao_helper.php';

            if ($scopedToAllocated && empty($allocatedClientIds)) {
                echo json_encode(['success' => true, 'clients' => []]);
                exit;
            }

            $sql = "SELECT id, name, email, cpf_cnpj, phone, status, origin, current_subscription_value, created_at FROM clients";
            $params = [];
            if ($scopedToAllocated) {
                $sql .= " WHERE id IN (" . implode(',', array_fill(0, count($allocatedClientIds), '?')) . ")";
                $params = $allocatedClientIds;
            }
            $sql .= " ORDER BY name ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Situação (Assinatura Ativa/Cancelada, Avulso, Suspenso, Inadimplente) — combina
            // clients.status com o valor de assinatura ativo do cliente (soma dos projetos
            // ativos, mantida por BillingManager::recalculateClientSubscription()). Calculada
            // ANTES de mascarar o valor, pois a situação em si (ex: "Assinatura Ativa") não é
            // um valor monetário e continua útil pra quem não pode ver o número.
            $billingHistory = fetchClientsWithBillingHistory($pdo);
            foreach ($clients as &$c) {
                $situacao = resolveClientSituacao(
                    $c['status'],
                    $c['current_subscription_value'],
                    isset($billingHistory[(int) $c['id']])
                );
                $c['situacao_key'] = $situacao['key'];
                $c['situacao_label'] = $situacao['label'];
                $c['situacao_color'] = $situacao['color'];

                if ($hideValues) {
                    unset($c['current_subscription_value']);
                }
            }
            unset($c);

            echo json_encode([
                'success' => true,
                'clients' => $clients
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Erro ao listar clientes: ' . $e->getMessage()
            ]);
        }
        break;
    
    case 'toggle_status':
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $clientId = (int)($data['client_id'] ?? 0);
            
            $inputIsActive = $data['is_active'] ?? true;
            $isActive = ($inputIsActive === true || $inputIsActive === 'true' || $inputIsActive === 1 || $inputIsActive === '1');
            $newStatus = $isActive ? 'active' : 'inactive';
            
            if (!$clientId) {
                throw new Exception('ID do cliente não informado');
            }
            
            $stmt = $pdo->prepare("UPDATE clients SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$newStatus, $clientId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Status do cliente atualizado para ' . $newStatus
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Erro ao atualizar status: ' . $e->getMessage()
            ]);
        }
        break;

    case 'update_status':
        // Permite definir qualquer status válido diretamente (ex: reverter overdue → active manualmente)
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $clientId = (int)($data['client_id'] ?? 0);
            $newStatus = trim($data['status'] ?? '');

            $allowed = ['active', 'inactive', 'overdue', 'suspended'];
            if (!$clientId) {
                echo json_encode(['success' => false, 'message' => 'ID do cliente não informado']);
                exit;
            }
            if (!in_array($newStatus, $allowed)) {
                echo json_encode(['success' => false, 'message' => 'Status inválido. Use: ' . implode(', ', $allowed)]);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE clients SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$newStatus, $clientId]);

            echo json_encode([
                'success' => true,
                'message' => 'Status atualizado para ' . $newStatus,
                'new_status' => $newStatus
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
        }
        break;
        
    case 'delete':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            exit;
        }
        
        $clientId = $_POST['id'] ?? null;
        if (!$clientId) {
            echo json_encode(['success' => false, 'message' => 'ID do cliente inválido']);
            exit;
        }
        
        try {
            // Verificar dependências críticas (opcional, mas recomendado)
            // Por enquanto, hard delete direto na tabela clients
            $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
            if ($stmt->execute([$clientId])) {
                echo json_encode(['success' => true, 'message' => 'Cliente removido com sucesso']);
            } else {
                 throw new Exception('Falha ao executar exclusão no banco de dados');
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro ao excluir cliente: ' . $e->getMessage()]);
        }
        break;

    case 'create_user':
        // Implementação básica de criação de usuário para o cliente
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
             http_response_code(405);
             echo json_encode(['success' => false, 'message' => 'Método não permitido']);
             exit;
        }
        
        $clientId = $_POST['client_id'] ?? null;
        if (!$clientId) {
             echo json_encode(['success' => false, 'message' => 'ID inválido']);
             exit;
        }
        
        try {
            // Lógica simplificada: verificar se existe, criar usuário
            // (Esta lógica requer mais detalhes sobre a tabela users, vou deixar um placeholder funcional)
            // TODO: Implementar criação real de usuário
             echo json_encode(['success' => false, 'message' => 'Funcionalidade em desenvolvimento na API']);
        } catch (Exception $e) {
             echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
        }
        break;
        
    case 'create':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            exit;
        }

        try {
            // Coletar dados do formulário
            $name     = trim($_POST['name'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            // O modal envia 'cpfCpf' (typo histórico) – aceitar ambos
            $cpfCnpj  = trim($_POST['cpfCnpj'] ?? $_POST['cpfCpf'] ?? $_POST['cpf_cnpj'] ?? '');
            $phone    = trim($_POST['phone'] ?? '');
            $mobile   = trim($_POST['mobile'] ?? $_POST['mobile_phone'] ?? '');
            $cep      = trim($_POST['cep'] ?? '');
            $address  = trim($_POST['address'] ?? '');
            $number   = trim($_POST['addressNumber'] ?? '');
            $complement = trim($_POST['complement'] ?? '');
            $province = trim($_POST['province'] ?? '');
            $city     = trim($_POST['city'] ?? '');
            $state    = trim($_POST['state'] ?? '');
            $personType = trim($_POST['personType'] ?? 'FISICA');

            if (empty($name) || empty($email)) {
                echo json_encode(['success' => false, 'message' => 'Nome e e-mail são obrigatórios.']);
                exit;
            }

            // ── Carregar API Key do Asaas ──────────────────────────────────
            $asaasApiKey = '';
            $asaasSandbox = true;
            $envFile = __DIR__ . '/.env';
            if (file_exists($envFile)) {
                $envContent = file_get_contents($envFile);
                if (preg_match('/ASAAS_API_KEY=\s*(.+)/', $envContent, $m)) {
                    $asaasApiKey = trim(trim($m[1]), '"\'');
                }
                if (preg_match('/ASAAS_SANDBOX=\s*(.+)/', $envContent, $m)) {
                    $sb = strtolower(trim($m[1]));
                    $asaasSandbox = ($sb === 'true' || $sb === '1' || $sb === 'yes');
                } elseif (preg_match('/ASAAS_ENV=\s*(.+)/', $envContent, $m)) {
                    $env = strtolower(trim($m[1]));
                    $asaasSandbox = ($env !== 'production' && $env !== 'prod');
                }
            }

            // ── Tentar criar no Asaas ──────────────────────────────────────
            $asaasId = null;
            $asaasWarning = null;

            if (!empty($asaasApiKey)) {
                $asaasBaseUrl = $asaasSandbox
                    ? 'https://sandbox.asaas.com/api/v3'
                    : 'https://www.asaas.com/api/v3';

                // Verificar se já existe no Asaas pelo CPF/CNPJ
                if (!empty($cpfCnpj)) {
                    $onlyDigits = preg_replace('/\D/', '', $cpfCnpj);
                    $ch = curl_init($asaasBaseUrl . '/customers?cpfCnpj=' . $onlyDigits . '&limit=1');
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_HTTPHEADER => [
                            'access_token: ' . $asaasApiKey,
                            'Content-Type: application/json'
                        ],
                        CURLOPT_TIMEOUT => 15,
                        CURLOPT_SSL_VERIFYPEER => false
                    ]);
                    $searchResp = curl_exec($ch);
                    curl_close($ch);
                    $searchData = json_decode($searchResp, true);
                    if (!empty($searchData['data'][0]['id'])) {
                        $asaasId = $searchData['data'][0]['id'];
                    }
                }

                // Se não encontrou, criar novo
                if (!$asaasId) {
                    $payload = [
                        'name'        => $name,
                        'email'       => $email,
                        'cpfCnpj'     => preg_replace('/\D/', '', $cpfCnpj),
                        'phone'       => preg_replace('/\D/', '', $phone),
                        'mobilePhone' => preg_replace('/\D/', '', $mobile),
                        'postalCode'  => preg_replace('/\D/', '', $cep),
                        'address'     => $address,
                        'addressNumber' => $number,
                        'complement'  => $complement,
                        'province'    => $province,
                        'personType'  => $personType
                    ];
                    // Remover campos vazios para não causar erro no Asaas
                    $payload = array_filter($payload, fn($v) => $v !== '');

                    $ch = curl_init($asaasBaseUrl . '/customers');
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POST           => true,
                        CURLOPT_POSTFIELDS     => json_encode($payload),
                        CURLOPT_HTTPHEADER    => [
                            'access_token: ' . $asaasApiKey,
                            'Content-Type: application/json'
                        ],
                        CURLOPT_TIMEOUT        => 20,
                        CURLOPT_SSL_VERIFYPEER => false
                    ]);
                    $asaasResp = curl_exec($ch);
                    $asaasCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $curlErr   = curl_error($ch);
                    curl_close($ch);

                    if ($curlErr) {
                        $asaasWarning = 'Não foi possível conectar ao Asaas: ' . $curlErr;
                    } elseif ($asaasCode === 200 || $asaasCode === 201) {
                        $asaasData = json_decode($asaasResp, true);
                        $asaasId   = $asaasData['id'] ?? null;
                    } else {
                        // Tentar extrair mensagem de erro do Asaas
                        $asaasData = json_decode($asaasResp, true);
                        $errMsg = 'Erro HTTP ' . $asaasCode;
                        if (!empty($asaasData['errors'])) {
                            $errMsg = implode(', ', array_column($asaasData['errors'], 'description'));
                        } elseif (!empty($asaasData['error'])) {
                            $errMsg = $asaasData['error'];
                        }
                        $asaasWarning = 'Cliente não sincronizado ao Asaas: ' . $errMsg;
                    }
                }
            }

            // ── Inserir no banco local ─────────────────────────────────────
            // Verificar se e-mail já existe
            $stmtCheck = $pdo->prepare("SELECT id FROM clients WHERE email = ?");
            $stmtCheck->execute([$email]);
            if ($stmtCheck->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Já existe um cliente com este e-mail.']);
                exit;
            }

            $origin = $asaasId ? 'asaas' : 'manual';

            // Descobrir quais colunas existem na tabela para montar INSERT dinâmico
            $existingCols = [];
            foreach ($pdo->query("DESCRIBE clients") as $col) {
                $existingCols[] = $col['Field'];
            }
            $has = fn($c) => in_array($c, $existingCols);

            // Montar INSERT dinamicamente
            $insertCols   = [];
            $insertVals   = [];
            $insertParams = [];

            $addField = function($col, $val) use (&$insertCols, &$insertVals, &$insertParams, $has) {
                if ($has($col)) { $insertCols[] = $col; $insertVals[] = '?'; $insertParams[] = $val; }
            };
            $addLiteral = function($col, $literal) use (&$insertCols, &$insertVals, $has) {
                if ($has($col)) { $insertCols[] = $col; $insertVals[] = $literal; }
            };

            $addField('asaas_id',           $asaasId);
            $addField('asaas_customer_id',   $asaasId);
            $addField('name',               $name);
            $addField('email',              $email);
            $addField('cpf_cnpj',           preg_replace('/\D/', '', $cpfCnpj));
            $addField('phone',              preg_replace('/\D/', '', $phone));
            $addField('mobile_phone',       preg_replace('/\D/', '', $mobile));
            $addField('address',            $address);
            $addField('address_number',     $number);
            $addField('complement',         $complement);
            $addField('neighborhood',       $province);
            $addField('city',               $city);
            $addField('state',              $state);
            // postal_code é o nome original; cep é o alias adicionado pela migração
            $addField('postal_code',        preg_replace('/\D/', '', $cep));
            $addField('cep',                preg_replace('/\D/', '', $cep));
            $addField('person_type',        $personType);
            $addField('origin',             $origin);
            $addLiteral('status',           "'active'");
            $addLiteral('created_at',       'NOW()');

            $sql  = 'INSERT INTO clients (' . implode(', ', $insertCols) . ') '
                  . 'VALUES (' . implode(', ', $insertVals) . ')';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($insertParams);


            $newClientId = $pdo->lastInsertId();

            $response = [
                'success'   => true,
                'message'   => $asaasId
                    ? 'Cliente criado e sincronizado com o Asaas!'
                    : 'Cliente criado localmente.',
                'client_id' => $newClientId,
                'asaas_id'  => $asaasId
            ];
            if ($asaasWarning) {
                $response['warning'] = $asaasWarning;
            }

            echo json_encode($response);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro ao criar cliente: ' . $e->getMessage()]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}
?>

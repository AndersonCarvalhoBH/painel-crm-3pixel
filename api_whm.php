<?php
header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Nao autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/whm.php';
require_once __DIR__ . '/classes/WhmService.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexao com o banco']);
    exit;
}

function logBillingEvent(PDO $pdo, $clientId, $projectId, $type, $payload = []) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'billing_events'");
        if (!$stmt->fetchColumn()) {
            return;
        }
        $stmt = $pdo->prepare("INSERT INTO billing_events (project_id, client_id, type, payload_json) VALUES (:project_id, :client_id, :type, :payload)");
        $stmt->execute([
            'project_id' => $projectId,
            'client_id' => $clientId,
            'type' => $type,
            'payload' => json_encode($payload)
        ]);
    } catch (Throwable $e) {
        // ignore
    }
}

function resolveWhmConfig(PDO $pdo, array $client) {
    $config = function_exists('loadWhmConfig') ? loadWhmConfig() : [];
    if (!empty($client['whm_server_id'])) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM whm_servers WHERE id = ? AND is_active = 1");
            $stmt->execute([$client['whm_server_id']]);
            $server = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($server) {
                $secret = $config['secret'] ?? '';
                $token = $server['api_token_encrypted'] ? whmDecrypt($server['api_token_encrypted'], $secret) : ($config['api_token'] ?? '');
                return [
                    'base_url' => rtrim($server['api_base_url'], '/'),
                    'api_user' => $server['api_user'],
                    'api_token' => $token,
                    'secret' => $secret
                ];
            }
        } catch (Throwable $e) {
            // ignore e usar config padrao
        }
    }
    return $config;
}

$action = $_GET['action'] ?? '';
$data = json_decode(file_get_contents('php://input'), true) ?? [];
$clientId = $data['client_id'] ?? ($_GET['client_id'] ?? null);
$projectId = $data['project_id'] ?? ($_GET['project_id'] ?? null);

if (!$clientId && $projectId) {
    $stmt = $pdo->prepare("SELECT client_id FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $clientId = $row['client_id'] ?? null;
}
if (!$clientId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'client_id obrigatorio']);
    exit;
}

$projectWhm = null;
if ($projectId) {
    $stmt = $pdo->prepare("SELECT whm_account_ref, whm_server_id FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);
    $projectWhm = $stmt->fetch(PDO::FETCH_ASSOC);
}

$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$client) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Cliente nao encontrado']);
    exit;
}

$whmAccount = $projectWhm['whm_account_ref'] ?? $client['whm_account_ref'] ?? null;
$whmServerId = $projectWhm['whm_server_id'] ?? $client['whm_server_id'] ?? null;

$whmConfig = resolveWhmConfig($pdo, ['whm_server_id' => $whmServerId] + $client);
$whmService = new WhmService($whmConfig['base_url'] ?? '', $whmConfig['api_user'] ?? '', $whmConfig['api_token'] ?? '');

switch ($action) {
    case 'suspend':
        if (empty($whmAccount)) {
            http_response_code(400);
            logBillingEvent($pdo, $clientId, null, 'SUSPEND_FAILED', ['reason' => 'missing_whm_account_ref']);
            echo json_encode(['success' => false, 'message' => 'Cliente sem whm_account_ref']);
            exit;
        }
        logBillingEvent($pdo, $clientId, null, 'SUSPEND_REQUESTED', ['account' => $whmAccount, 'reason' => 'Manual']);
        $result = $whmService->suspendAccount($whmAccount, 'Suspensao manual');
        if (!empty($result['success'])) {
            $stmt = $pdo->prepare("UPDATE clients SET service_status = 'SUSPENDED', delinquency_status = 'SUSPENDED', suspension_reason = 'Manual', suspension_applied_at = NOW() WHERE id = ?");
            $stmt->execute([$clientId]);
            logBillingEvent($pdo, $clientId, null, 'SUSPEND_SUCCESS', $result);
        } else {
            logBillingEvent($pdo, $clientId, null, 'SUSPEND_FAILED', $result);
        }
        echo json_encode(['success' => !empty($result['success']), 'result' => $result]);
        break;
    case 'unsuspend':
                $whmAccount = $projectWhm['whm_account_ref'] ?? $client['whm_account_ref'] ?? null;
        $whmServerId = $projectWhm['whm_server_id'] ?? $client['whm_server_id'] ?? null;
        if (empty($whmAccount)) {
            http_response_code(400);
            logBillingEvent($pdo, $clientId, null, 'UNSUSPEND_FAILED', ['reason' => 'missing_whm_account_ref']);
            echo json_encode(['success' => false, 'message' => 'Cliente sem whm_account_ref']);
            exit;
        }
        logBillingEvent($pdo, $clientId, null, 'UNSUSPEND_REQUESTED', ['account' => $whmAccount]);
        $result = $whmService->unsuspendAccount($whmAccount);
        if (!empty($result['success'])) {
            $stmt = $pdo->prepare("UPDATE clients SET service_status = 'ACTIVE', delinquency_status = 'OK', unsuspended_at = NOW() WHERE id = ?");
            $stmt->execute([$clientId]);
            logBillingEvent($pdo, $clientId, null, 'UNSUSPEND_SUCCESS', $result);
        } else {
            logBillingEvent($pdo, $clientId, null, 'UNSUSPEND_FAILED', $result);
        }
        echo json_encode(['success' => !empty($result['success']), 'result' => $result]);
        break;
    case 'status':
        echo json_encode(['success' => true, 'service_status' => $client['service_status'], 'delinquency_status' => $client['delinquency_status']]);
        break;
    case 'create_account':
        $username = $data['username'] ?? '';
        $domain = $data['domain'] ?? '';
        $password = $data['password'] ?? '';
        $plan = $data['plan'] ?? '';
        $contactemail = $data['contactemail'] ?? $client['email'] ?? '';
        
        if (empty($username) || empty($domain) || empty($plan)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'username, domain e plan sao obrigatorios']);
            exit;
        }
        
        // Gerar senha se não fornecida
        if (empty($password)) {
            $password = bin2hex(random_bytes(8));
        }
        
        $createParams = [
            'username' => $username,
            'domain' => $domain,
            'password' => $password,
            'plan' => $plan,
            'contactemail' => $contactemail
        ];
        
        // Adicionar parâmetros opcionais se fornecidos
        $optionalParams = ['cpmod', 'maxftp', 'maxsql', 'maxpop', 'maxlst', 'maxsub', 'maxpark', 'maxaddon', 'bwlimit', 'hasshell'];
        foreach ($optionalParams as $param) {
            if (isset($data[$param])) {
                $createParams[$param] = $data[$param];
            }
        }
        
        logBillingEvent($pdo, $clientId, $projectId, 'CREATE_ACCOUNT_REQUESTED', ['username' => $username, 'domain' => $domain]);
        $result = $whmService->createAccount($createParams);
        
        if (!empty($result['success'])) {
            // Atualizar cliente com referência da conta WHM
            $stmt = $pdo->prepare("UPDATE clients SET whm_account_ref = ? WHERE id = ?");
            $stmt->execute([$username, $clientId]);
            
            // Se houver projeto, atualizar também
            if ($projectId) {
                $stmt = $pdo->prepare("UPDATE projects SET whm_account_ref = ? WHERE id = ?");
                $stmt->execute([$username, $projectId]);
            }
            
            logBillingEvent($pdo, $clientId, $projectId, 'CREATE_ACCOUNT_SUCCESS', $result);

            if (!empty($client['email'])) {
                require_once __DIR__ . '/helpers/automation_helper.php';
                triggerAutomation('hosting.created', [
                    'client' => $client,
                    'hosting' => ['domain' => $domain, 'plan' => $plan, 'username' => $username],
                    'email' => $client['email']
                ]);
            }

            echo json_encode(['success' => true, 'result' => $result, 'username' => $username, 'password' => $password]);
        } else {
            logBillingEvent($pdo, $clientId, $projectId, 'CREATE_ACCOUNT_FAILED', $result);
            echo json_encode(['success' => false, 'result' => $result]);
        }
        break;
    case 'get_limits':
        $result = $whmService->getAccountLimits();
        echo json_encode(['success' => !empty($result['success']), 'result' => $result]);
        break;
    case 'list_packages':
        $result = $whmService->listPackages();
        echo json_encode(['success' => !empty($result['success']), 'result' => $result]);
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acao invalida']);
        break;
}

?>

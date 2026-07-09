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

function tableExists(PDO $pdo, $table) {
    $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
    return (bool) $stmt->fetchColumn();
}

function ensureHostingAccountsTable(PDO $pdo) {
    if (tableExists($pdo, 'hosting_accounts')) {
        return true;
    }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS hosting_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            whm_server_id INT NOT NULL DEFAULT 0,
            username VARCHAR(100) NOT NULL,
            domain VARCHAR(255) NULL,
            plan VARCHAR(100) NULL,
            ip VARCHAR(45) NULL,
            email VARCHAR(255) NULL,
            disk_used VARCHAR(50) NULL,
            disk_limit VARCHAR(50) NULL,
            suspended TINYINT(1) DEFAULT 0,
            suspend_reason VARCHAR(255) NULL,
            owner VARCHAR(100) NULL,
            start_date VARCHAR(50) NULL,
            last_synced_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_server_user (whm_server_id, username),
            INDEX idx_username (username),
            INDEX idx_domain (domain),
            INDEX idx_suspended (suspended)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {
        return false;
    }
    return tableExists($pdo, 'hosting_accounts');
}

function resolveWhmConfigForServer(PDO $pdo, $serverId = null) {
    $config = function_exists('loadWhmConfig') ? loadWhmConfig() : [];
    if (!empty($serverId) && tableExists($pdo, 'whm_servers')) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM whm_servers WHERE id = ? AND is_active = 1");
            $stmt->execute([$serverId]);
            $server = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($server) {
                $secret = $config['secret'] ?? '';
                $token = $server['api_token_encrypted'] ? whmDecrypt($server['api_token_encrypted'], $secret) : ($config['api_token'] ?? '');
                return [
                    'base_url' => rtrim($server['api_base_url'], '/'),
                    'api_user' => $server['api_user'],
                    'api_token' => $token,
                    'server_id' => (int)$serverId
                ];
            }
        } catch (Throwable $e) {
            // ignore
        }
    }
    return [
        'base_url' => $config['base_url'] ?? '',
        'api_user' => $config['api_user'] ?? '',
        'api_token' => $config['api_token'] ?? '',
        'server_id' => 0
    ];
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if ($action === 'list') {
    if (!ensureHostingAccountsTable($pdo)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Falha ao criar tabela hosting_accounts. Verifique permissao do banco.']);
        exit;
    }

    $search = trim($_GET['search'] ?? '');
    $status = trim($_GET['status'] ?? '');

    $conditions = [];
    $params = [];
    if ($search !== '') {
        $conditions[] = "(ha.username LIKE :q OR ha.domain LIKE :q OR ha.email LIKE :q)";
        $params['q'] = '%' . $search . '%';
    }
    if ($status === 'suspended') {
        $conditions[] = "ha.suspended = 1";
    } elseif ($status === 'active') {
        $conditions[] = "ha.suspended = 0";
    }
    $whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

    $sql = "
        SELECT 
            ha.*,
            p.project_id,
            p.project_name,
            p.client_id,
            p.project_count,
            c.name as client_name
        FROM hosting_accounts ha
        LEFT JOIN (
            SELECT 
                whm_account_ref,
                MIN(id) as project_id,
                MIN(name) as project_name,
                MIN(client_id) as client_id,
                COUNT(*) as project_count
            FROM projects
            WHERE deleted_at IS NULL
              AND whm_account_ref IS NOT NULL
              AND whm_account_ref <> ''
            GROUP BY whm_account_ref
        ) p ON p.whm_account_ref = ha.username
        LEFT JOIN clients c ON c.id = p.client_id
        {$whereSql}
        ORDER BY ha.username ASC
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->execute();
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $summary = [
        'total' => 0,
        'active' => 0,
        'suspended' => 0,
        'linked' => 0
    ];
    foreach ($accounts as $acc) {
        $summary['total']++;
        if (!empty($acc['suspended'])) {
            $summary['suspended']++;
        } else {
            $summary['active']++;
        }
        if (!empty($acc['project_id'])) {
            $summary['linked']++;
        }
    }

    echo json_encode(['success' => true, 'accounts' => $accounts, 'summary' => $summary]);
    exit;
}

if ($action === 'import') {
    if (!ensureHostingAccountsTable($pdo)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Falha ao criar tabela hosting_accounts. Verifique permissao do banco.']);
        exit;
    }

    $serverId = isset($_GET['server_id']) ? (int)$_GET['server_id'] : (int)($_POST['server_id'] ?? 0);
    $config = resolveWhmConfigForServer($pdo, $serverId);
    $whm = new WhmService($config['base_url'] ?? '', $config['api_user'] ?? '', $config['api_token'] ?? '');
    $result = $whm->listAccounts();

    if (empty($result['success'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Falha ao consultar WHM',
            'error' => $result['error'] ?? null,
            'http_code' => $result['http_code'] ?? null,
            'data' => $result['data'] ?? null,
            'raw' => $result['raw'] ?? null
        ]);
        exit;
    }

    $payload = $result['data'] ?? [];
    $accounts = $payload['data']['acct'] ?? $payload['acct'] ?? $payload['data'] ?? [];
    if (!is_array($accounts)) {
        $accounts = [];
    }

    $stmt = $pdo->prepare("INSERT INTO hosting_accounts (
            whm_server_id, username, domain, plan, ip, email, disk_used, disk_limit,
            suspended, suspend_reason, owner, start_date, last_synced_at
        ) VALUES (
            :whm_server_id, :username, :domain, :plan, :ip, :email, :disk_used, :disk_limit,
            :suspended, :suspend_reason, :owner, :start_date, NOW()
        ) ON DUPLICATE KEY UPDATE
            domain = VALUES(domain),
            plan = VALUES(plan),
            ip = VALUES(ip),
            email = VALUES(email),
            disk_used = VALUES(disk_used),
            disk_limit = VALUES(disk_limit),
            suspended = VALUES(suspended),
            suspend_reason = VALUES(suspend_reason),
            owner = VALUES(owner),
            start_date = VALUES(start_date),
            last_synced_at = NOW(),
            updated_at = NOW()
    ");

    $imported = 0;
    foreach ($accounts as $acc) {
        $username = $acc['user'] ?? $acc['username'] ?? null;
        if (!$username) {
            continue;
        }
        $stmt->execute([
            'whm_server_id' => (int)($config['server_id'] ?? 0),
            'username' => $username,
            'domain' => $acc['domain'] ?? null,
            'plan' => $acc['plan'] ?? null,
            'ip' => $acc['ip'] ?? null,
            'email' => $acc['email'] ?? null,
            'disk_used' => $acc['diskused'] ?? $acc['disk_used'] ?? null,
            'disk_limit' => $acc['disklimit'] ?? $acc['disk_limit'] ?? null,
            'suspended' => !empty($acc['suspended']) ? 1 : 0,
            'suspend_reason' => $acc['suspendreason'] ?? $acc['suspend_reason'] ?? null,
            'owner' => $acc['owner'] ?? null,
            'start_date' => $acc['startdate'] ?? null
        ]);
        $imported++;
    }

    echo json_encode(['success' => true, 'imported' => $imported]);
    exit;
}

if ($action === 'delete') {
    if (!ensureHostingAccountsTable($pdo)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Tabela hosting_accounts nao encontrada']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? ($_POST['id'] ?? null);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'id obrigatorio']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM hosting_accounts WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'packages') {
    $serverId = isset($_GET['server_id']) ? (int)$_GET['server_id'] : (int)($_POST['server_id'] ?? 0);
    $config = resolveWhmConfigForServer($pdo, $serverId);
    $whm = new WhmService($config['base_url'] ?? '', $config['api_user'] ?? '', $config['api_token'] ?? '');
    $result = $whm->listPackages();
    if (empty($result['success'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Falha ao consultar WHM',
            'error' => $result['error'] ?? null,
            'http_code' => $result['http_code'] ?? null,
            'data' => $result['data'] ?? null,
            'raw' => $result['raw'] ?? null
        ]);
        exit;
    }

    $payload = $result['data'] ?? [];
    $packages = $payload['data']['pkg'] ?? $payload['pkg'] ?? $payload['data'] ?? [];
    if (!is_array($packages)) {
        $packages = [];
    }

    $list = [];
    foreach ($packages as $pkg) {
        if (is_string($pkg)) {
            $list[] = ['name' => $pkg];
            continue;
        }
        $name = $pkg['name'] ?? $pkg['pkg'] ?? $pkg['package'] ?? null;
        if (!$name && isset($pkg['id'])) {
            $name = $pkg['id'];
        }
        if (!$name) {
            continue;
        }
        $list[] = [
            'name' => $name,
            'disk' => $pkg['disk'] ?? null,
            'bandwidth' => $pkg['bandwidth'] ?? null
        ];
    }

    echo json_encode(['success' => true, 'packages' => $list]);
    exit;
}

if ($action === 'suspend' || $action === 'unsuspend') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? ($_POST['id'] ?? null);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'id obrigatorio']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM hosting_accounts WHERE id = ?");
    $stmt->execute([$id]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Conta nao encontrada']);
        exit;
    }

    $config = resolveWhmConfigForServer($pdo, $account['whm_server_id']);
    $whm = new WhmService($config['base_url'] ?? '', $config['api_user'] ?? '', $config['api_token'] ?? '');

    if ($action === 'suspend') {
        $result = $whm->suspendAccount($account['username'], 'Suspensao manual via painel');
    } else {
        $result = $whm->unsuspendAccount($account['username']);
    }

    if (!empty($result['success'])) {
        $newStatus = ($action === 'suspend' ? 1 : 0);
        $stmt = $pdo->prepare("UPDATE hosting_accounts SET suspended = ?, last_synced_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        echo json_encode(['success' => true, 'result' => $result]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro no WHM', 'result' => $result]);
    }
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Acao invalida']);
?>

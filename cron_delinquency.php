<?php
// Cron para checar inadimplencia e suspender/reativar no WHM

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/whm.php';
require_once __DIR__ . '/classes/WhmService.php';
require_once __DIR__ . '/helpers/automation_helper.php';

$now = new DateTime('now');
$today = $now->format('Y-m-d');

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    echo "Erro DB: " . $e->getMessage() . "\n";
    exit(1);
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

function resolveWhmConfigForClient(PDO $pdo, array $defaultConfig, array $row, array &$cache) {
    $serverId = $row['project_whm_server_id'] ?? null;
    if (empty($serverId)) {
        return $defaultConfig;
    }
    if (isset($cache[$serverId])) {
        return $cache[$serverId];
    }
    try {
        $stmt = $pdo->prepare("SELECT * FROM whm_servers WHERE id = ? AND is_active = 1");
        $stmt->execute([$serverId]);
        $server = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($server) {
            $secret = $defaultConfig['secret'] ?? '';
            $token = $server['api_token_encrypted'] ? whmDecrypt($server['api_token_encrypted'], $secret) : ($defaultConfig['api_token'] ?? '');
            $cache[$serverId] = [
                'base_url' => rtrim($server['api_base_url'], '/'),
                'api_user' => $server['api_user'],
                'api_token' => $token,
                'secret' => $secret
            ];
            return $cache[$serverId];
        }
    } catch (Throwable $e) {
        // ignore
    }
    return $defaultConfig;
}

$whmConfig = function_exists('loadWhmConfig') ? loadWhmConfig() : [];
$whmConfigCache = [];

$sql = "
    SELECT 
        pb.*,
        p.id as project_id,
        p.client_id,
        p.whm_account_ref AS project_whm_account_ref,
        p.whm_server_id AS project_whm_server_id,
        p.domain AS project_domain,
        c.service_status,
        c.delinquency_status,
        c.name AS client_name,
        c.email AS client_email
    FROM project_billing pb
    INNER JOIN projects p ON p.id = pb.project_id
    INNER JOIN clients c ON c.id = p.client_id
    WHERE pb.is_active = 1
      AND pb.mode <> 'NONE'
      AND pb.next_billing_date IS NOT NULL
      AND p.status = 'active'
      AND p.deleted_at IS NULL
";

$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $row) {
    $dueDate = new DateTime($row['next_billing_date']);
    $graceDays = (int)($row['grace_period_days'] ?? 0);
    $clientId = $row['client_id'];
    $projectId = $row['project_id'];

    if ($now <= $dueDate) {
        continue;
    }

    $graceLimit = clone $dueDate;
    if ($graceDays > 0) {
        $graceLimit->modify('+' . $graceDays . ' days');
    }

    if ($now <= $graceLimit) {
        if ($row['delinquency_status'] === 'OK') {
            $stmt = $pdo->prepare("UPDATE clients SET delinquency_status = 'GRACE', delinquent_since = :since WHERE id = :id");
            $stmt->execute(['since' => $dueDate->format('Y-m-d'), 'id' => $clientId]);
            logBillingEvent($pdo, $clientId, $projectId, 'PAYMENT_DUE', ['due_date' => $dueDate->format('Y-m-d')]);
        }
        continue;
    }

    // Inadimplente
    if (!in_array($row['delinquency_status'], ['DELINQUENT', 'SUSPENDED'], true)) {
        $stmt = $pdo->prepare("UPDATE clients SET delinquency_status = 'DELINQUENT', delinquent_since = :since WHERE id = :id");
        $stmt->execute(['since' => $dueDate->format('Y-m-d'), 'id' => $clientId]);
        logBillingEvent($pdo, $clientId, $projectId, 'PAYMENT_OVERDUE', ['due_date' => $dueDate->format('Y-m-d')]);
    }

    // Suspender no WHM
    if (!empty($row['project_whm_account_ref']) && $row['service_status'] !== 'SUSPENDED') {
        logBillingEvent($pdo, $clientId, $projectId, 'SUSPEND_REQUESTED', ['account' => $row['project_whm_account_ref']]);
        $cfg = resolveWhmConfigForClient($pdo, $whmConfig, $row, $whmConfigCache);
        $whmService = new WhmService($cfg['base_url'] ?? '', $cfg['api_user'] ?? '', $cfg['api_token'] ?? '');
        $result = $whmService->suspendAccount($row['project_whm_account_ref'], 'Inadimplencia');

        if (!empty($result['success'])) {
            $stmt = $pdo->prepare("UPDATE clients SET service_status = 'SUSPENDED', delinquency_status = 'SUSPENDED', suspension_reason = 'Inadimplencia', suspension_applied_at = NOW() WHERE id = :id");
            $stmt->execute(['id' => $clientId]);
            logBillingEvent($pdo, $clientId, $projectId, 'SUSPEND_SUCCESS', $result);

            if (!empty($row['client_email'])) {
                triggerAutomation('hosting.suspended', [
                    'client' => ['id' => $clientId, 'name' => $row['client_name'], 'email' => $row['client_email']],
                    'hosting' => ['domain' => $row['project_domain'] ?? ''],
                    'email' => $row['client_email']
                ]);
            }
        } else {
            logBillingEvent($pdo, $clientId, $projectId, 'SUSPEND_FAILED', $result);
        }
    }
}

echo "OK\n";
?>

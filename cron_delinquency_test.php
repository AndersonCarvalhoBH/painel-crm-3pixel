<?php
header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Nao autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexao com o banco']);
    exit;
}

$now = new DateTime('now');
$limit = isset($_GET['limit']) ? max(1, min(500, (int)$_GET['limit'])) : null;

$sql = "
    SELECT 
        pb.*, 
        p.id as project_id,
        p.client_id,
        p.whm_account_ref AS project_whm_account_ref,
        c.service_status,
        c.delinquency_status
    FROM project_billing pb
    INNER JOIN projects p ON p.id = pb.project_id
    INNER JOIN clients c ON c.id = p.client_id
    WHERE pb.is_active = 1
      AND pb.mode <> 'NONE'
      AND pb.next_billing_date IS NOT NULL
      AND p.status = 'active'
      AND p.deleted_at IS NULL
";

if ($limit) {
    $sql .= " LIMIT " . (int)$limit;
}

$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$items = [];
$counts = [
    'total' => 0,
    'ok' => 0,
    'grace' => 0,
    'delinquent' => 0,
    'suspendable' => 0
];

foreach ($rows as $row) {
    $counts['total']++;
    $dueDate = new DateTime($row['next_billing_date']);
    $graceDays = (int)($row['grace_period_days'] ?? 0);
    $graceLimit = clone $dueDate;
    if ($graceDays > 0) {
        $graceLimit->modify('+' . $graceDays . ' days');
    }

    $computed = 'OK';
    if ($now > $dueDate && $now <= $graceLimit) {
        $computed = 'GRACE';
    } elseif ($now > $graceLimit) {
        $computed = 'DELINQUENT';
    }

    if ($computed === 'OK') {
        $counts['ok']++;
    } elseif ($computed === 'GRACE') {
        $counts['grace']++;
    } else {
        $counts['delinquent']++;
    }

    $shouldSuspend = $computed === 'DELINQUENT' && $row['service_status'] !== 'SUSPENDED' && !empty($row['project_whm_account_ref']);
    if ($shouldSuspend) {
        $counts['suspendable']++;
    }

    $items[] = [
        'client_id' => $row['client_id'],
        'project_id' => $row['project_id'],
        'next_billing_date' => $dueDate->format('Y-m-d'),
        'grace_limit' => $graceLimit->format('Y-m-d'),
        'current_delinquency_status' => $row['delinquency_status'],
        'computed_status' => $computed,
        'service_status' => $row['service_status'],
        'whm_account_ref' => $row['project_whm_account_ref'],
        'should_suspend' => $shouldSuspend
    ];
}

echo json_encode([
    'success' => true,
    'now' => $now->format('c'),
    'counts' => $counts,
    'items' => $items
]);
?>

<?php
header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id'])) {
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

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get':
        getBriefing();
        break;
    case 'save':
        saveBriefing();
        break;
    case 'submit':
        submitBriefing();
        break;
    case 'approve':
        approveBriefing();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acao invalida']);
        break;
}

function getBriefing() {
    global $pdo;
    $projectId = $_GET['project_id'] ?? null;
    if (!$projectId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'project_id obrigatorio']);
        return;
    }

    $stmt = $pdo->prepare("SELECT * FROM project_briefings WHERE project_id = ? ORDER BY version DESC LIMIT 1");
    $stmt->execute([$projectId]);
    $briefing = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'briefing' => $briefing]);
}

function saveBriefing() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || empty($data['project_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'project_id obrigatorio']);
        return;
    }
    $projectId = $data['project_id'];
    $content = $data['content_json'] ?? null;
    $notes = $data['notes'] ?? null;

    $stmt = $pdo->prepare("SELECT * FROM project_briefings WHERE project_id = ? ORDER BY version DESC LIMIT 1");
    $stmt->execute([$projectId]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing && $existing['status'] !== 'DRAFT') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Briefing nao pode ser editado fora do status DRAFT']);
        return;
    }

    if ($existing) {
        $stmt = $pdo->prepare("UPDATE project_briefings SET content_json = ?, notes = ?, updated_by_user_id = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([
            $content ? json_encode($content) : null,
            $notes,
            $_SESSION['user_id'],
            $existing['id']
        ]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO project_briefings (project_id, version, status, content_json, notes, created_by_user_id) VALUES (?, 1, 'DRAFT', ?, ?, ?)");
        $stmt->execute([
            $projectId,
            $content ? json_encode($content) : null,
            $notes,
            $_SESSION['user_id']
        ]);
    }

    echo json_encode(['success' => true, 'message' => 'Briefing salvo']);
}

function submitBriefing() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $projectId = $data['project_id'] ?? null;
    if (!$projectId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'project_id obrigatorio']);
        return;
    }

    $stmt = $pdo->prepare("SELECT status FROM project_briefings WHERE project_id = ? ORDER BY version DESC LIMIT 1");
    $stmt->execute([$projectId]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$current || $current['status'] !== 'DRAFT') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Briefing precisa estar em DRAFT para envio']);
        return;
    }

    $stmt = $pdo->prepare("UPDATE project_briefings SET status = 'SUBMITTED', submitted_at = NOW(), updated_by_user_id = ? WHERE project_id = ?");
    $stmt->execute([$_SESSION['user_id'], $projectId]);
    echo json_encode(['success' => true, 'message' => 'Briefing enviado']);
}

function approveBriefing() {
    global $pdo;
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Apenas admin pode aprovar']);
        return;
    }
    $data = json_decode(file_get_contents('php://input'), true);
    $projectId = $data['project_id'] ?? null;
    if (!$projectId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'project_id obrigatorio']);
        return;
    }

    $stmt = $pdo->prepare("SELECT status FROM project_briefings WHERE project_id = ? ORDER BY version DESC LIMIT 1");
    $stmt->execute([$projectId]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$current || $current['status'] !== 'SUBMITTED') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Briefing precisa estar em SUBMITTED para aprovar']);
        return;
    }

    $stmt = $pdo->prepare("UPDATE project_briefings SET status = 'APPROVED', approved_at = NOW(), updated_by_user_id = ? WHERE project_id = ?");
    $stmt->execute([$_SESSION['user_id'], $projectId]);
    echo json_encode(['success' => true, 'message' => 'Briefing aprovado']);
}

?>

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

$userRole = $_SESSION['role'] ?? '';

// Resolve o client_id do usuario logado (apenas quando role = client), para checagem de posse.
function currentClientId() {
    global $pdo, $userRole;
    static $clientId = null;
    static $resolved = false;
    if ($resolved) return $clientId;
    $resolved = true;
    if ($userRole === 'client') {
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $clientId = $stmt->fetchColumn() ?: null;
    }
    return $clientId;
}

// Retorna o client_id dono do projeto, ou null se o projeto nao existir.
function ownerClientIdOfProject($projectId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT client_id FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);
    $v = $stmt->fetchColumn();
    return $v !== false ? (int)$v : null;
}

$action = $_GET['action'] ?? '';

// Criacao/edicao/exclusao de proposta e acao da equipe (agencia), nao do cliente.
if (in_array($action, ['create', 'update', 'delete'], true) && $userRole === 'client') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

switch ($action) {
    case 'list':
        listProposals();
        break;
    case 'create':
        createProposal();
        break;
    case 'update':
        updateProposal();
        break;
    case 'delete':
        deleteProposal();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acao invalida']);
        break;
}

function getUploadDir($clientId, $projectId) {
    $dir = __DIR__ . '/uploads/clients/' . $clientId . '/projects/' . $projectId . '/proposals';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

function handleFileUpload($clientId, $projectId) {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Erro no upload do arquivo');
    }
    if ($_FILES['file']['size'] > 5 * 1024 * 1024) {
        throw new Exception('Arquivo excede 5MB');
    }

    $dir = getUploadDir($clientId, $projectId);
    $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
    $filename = 'proposal_' . time() . '_' . bin2hex(random_bytes(4)) . ($ext ? '.' . $ext : '');
    $path = $dir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $path)) {
        throw new Exception('Falha ao salvar arquivo');
    }
    $relative = str_replace('\\', '/', str_replace(__DIR__, '', $dir));
    return $relative . '/' . $filename;
}

function listProposals() {
    global $pdo;
    $projectId = $_GET['project_id'] ?? null;
    if (!$projectId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'project_id obrigatorio']);
        return;
    }
    $ownerId = ownerClientIdOfProject($projectId);
    if ($ownerId === null) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Projeto nao encontrado']);
        return;
    }
    $myClientId = currentClientId();
    if ($myClientId !== null && $ownerId !== $myClientId) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acesso negado']);
        return;
    }
    $stmt = $pdo->prepare("SELECT * FROM project_proposals WHERE project_id = ? ORDER BY created_at DESC");
    $stmt->execute([$projectId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'proposals' => $rows]);
}

function createProposal() {
    global $pdo;
    $data = $_POST;
    $projectId = $data['project_id'] ?? null;
    $title = $data['title'] ?? null;
    if (!$projectId || !$title) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'project_id e title obrigatorios']);
        return;
    }
    $allowedStatus = ['DRAFT', 'SENT', 'ACCEPTED', 'REJECTED', 'EXPIRED'];
    $status = strtoupper($data['status'] ?? 'DRAFT');
    if (!in_array($status, $allowedStatus, true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'status invalido']);
        return;
    }

    $stmt = $pdo->prepare("SELECT client_id FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$project) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Projeto nao encontrado']);
        return;
    }

    $fileUrl = null;
    try {
        $fileUrl = handleFileUpload($project['client_id'], $projectId);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        return;
    }

    $stmt = $pdo->prepare("INSERT INTO project_proposals (project_id, title, status, amount, currency, valid_until, content_html, file_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $projectId,
        $title,
        $status,
        $data['amount'] ?? null,
        $data['currency'] ?? 'BRL',
        $data['valid_until'] ?? null,
        $data['content_html'] ?? null,
        $fileUrl
    ]);

    echo json_encode(['success' => true, 'message' => 'Proposta criada']);
}

function updateProposal() {
    global $pdo;
    $data = $_POST ?: json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'id obrigatorio']);
        return;
    }

    $stmt = $pdo->prepare("SELECT project_id FROM project_proposals WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Proposta nao encontrada']);
        return;
    }

    $stmt = $pdo->prepare("SELECT client_id FROM projects WHERE id = ?");
    $stmt->execute([$row['project_id']]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    $fileUrl = null;
    if (!empty($_FILES)) {
        try {
            $fileUrl = handleFileUpload($project['client_id'], $row['project_id']);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            return;
        }
    }
    $fields = [];
    $params = [];
    if (isset($data['title'])) {
        $fields[] = 'title = ?';
        $params[] = $data['title'];
    }
    if (isset($data['status'])) {
        $allowedStatus = ['DRAFT', 'SENT', 'ACCEPTED', 'REJECTED', 'EXPIRED'];
        $status = strtoupper($data['status']);
        if (!in_array($status, $allowedStatus, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'status invalido']);
            return;
        }
        $fields[] = 'status = ?';
        $params[] = $status;
    }
    if (array_key_exists('amount', $data)) {
        $fields[] = 'amount = ?';
        $params[] = $data['amount'];
    }
    if (array_key_exists('currency', $data)) {
        $fields[] = 'currency = ?';
        $params[] = $data['currency'] ?? 'BRL';
    }
    if (array_key_exists('valid_until', $data)) {
        $fields[] = 'valid_until = ?';
        $params[] = $data['valid_until'] ?: null;
    }
    if (array_key_exists('content_html', $data)) {
        $fields[] = 'content_html = ?';
        $params[] = $data['content_html'];
    }
    if ($fileUrl) {
        $fields[] = 'file_url = ?';
        $params[] = $fileUrl;
    }
    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nenhum campo para atualizar']);
        return;
    }
    $fields[] = 'updated_at = NOW()';
    $params[] = $id;

    $stmt = $pdo->prepare("UPDATE project_proposals SET " . implode(', ', $fields) . " WHERE id = ?");
    $stmt->execute($params);

    echo json_encode(['success' => true, 'message' => 'Proposta atualizada']);
}

function deleteProposal() {
    global $pdo;
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'id obrigatorio']);
        return;
    }

    $stmt = $pdo->prepare("DELETE FROM project_proposals WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true, 'message' => 'Proposta removida']);
}

?>

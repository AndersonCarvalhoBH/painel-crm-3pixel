<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/notification_helper.php';

// Allow CORS if needed, or just same origin
// header("Access-Control-Allow-Origin: *");

$action = $_GET['action'] ?? '';

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';
    if (!$action) {
        $data = json_decode(file_get_contents('php://input'), true);
        $action = $data['action'] ?? '';
    }
}

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexão']);
    exit;
}

switch ($action) {
    case 'get':
        getDocumentByHash();
        break;
    case 'accept':
        acceptDocument();
        break;
    case 'reject':
        rejectDocument();
        break;
    case 'save_checklist':
        saveChecklist();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function getDocumentByHash() {
    global $pdo;
    $hash = $_GET['h'] ?? '';
    
    if (!$hash) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Hash não fornecido']);
        return;
    }
    
    $doc = null;

    $stmt = $pdo->prepare("SELECT id, title, content_html as content, amount as value, valid_until, status, 'CHECKLIST' as type, created_at FROM project_checklists WHERE hash = ?");
    $stmt->execute([$hash]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doc) {
        $stmt = $pdo->prepare("SELECT id, title, content_html as content, amount as value, valid_until, status, 'PROPOSAL' as type, created_at FROM project_proposals WHERE hash = ?");
        $stmt->execute([$hash]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$doc) {
        $stmt = $pdo->prepare("SELECT id, title, content_html as content, amount as value, NULL as valid_until, status, 'CONTRACT' as type, created_at FROM project_contracts WHERE hash = ?");
        $stmt->execute([$hash]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$doc) {
        $stmt = $pdo->prepare("SELECT id, title, content, value, valid_until, status, type, created_at FROM documents WHERE hash = ?");
        $stmt->execute([$hash]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    if (!$doc) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Documento não encontrado ou inválido']);
        return;
    }
    
    echo json_encode(['success' => true, 'document' => $doc]);
}

function saveChecklist() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $hash = $input['hash'] ?? '';
    $checkDataJson = $input['check_data'] ?? '{}';
    
    if (!$hash) {
        echo json_encode(['success' => false, 'message' => 'Hash não fornecido']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE project_checklists SET check_data = ? WHERE hash = ?");
        $stmt->execute([$checkDataJson, $hash]);
        echo json_encode(['success' => true, 'message' => 'Checklist salvo com sucesso']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro ao salvar checklist: ' . $e->getMessage()]);
    }
    exit;
}

function updateDocumentStatus($hash, $status, $ip = null) {
    global $pdo;
    
    // Tentar checklists
    $stmt = $pdo->prepare("SELECT id, title, project_id, 'CHECKLIST' as type FROM project_checklists WHERE hash = ?");
    $stmt->execute([$hash]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($doc) {
        if ($status === 'ACCEPTED') {
            $update = $pdo->prepare("UPDATE project_checklists SET status = ?, accepted_at = NOW(), accepted_ip = ? WHERE id = ?");
            $update->execute([$status, $ip, $doc['id']]);
        } else {
            $update = $pdo->prepare("UPDATE project_checklists SET status = ? WHERE id = ?");
            $update->execute([$status, $doc['id']]);
        }
        return $doc;
    }
    
    // Tentar propostas
    $stmt = $pdo->prepare("SELECT id, title, project_id, 'PROPOSAL' as type FROM project_proposals WHERE hash = ?");
    $stmt->execute([$hash]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($doc) {
        if ($status === 'ACCEPTED') {
            $update = $pdo->prepare("UPDATE project_proposals SET status = ?, accepted_at = NOW(), accepted_ip = ? WHERE id = ?");
            $update->execute([$status, $ip, $doc['id']]);
        } else {
            $update = $pdo->prepare("UPDATE project_proposals SET status = ? WHERE id = ?");
            $update->execute([$status, $doc['id']]);
        }
        return $doc;
    }

    // Tentar contratos
    $stmt = $pdo->prepare("SELECT id, title, project_id, 'CONTRACT' as type FROM project_contracts WHERE hash = ?");
    $stmt->execute([$hash]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($doc) {
        if ($status === 'ACCEPTED') {
            $update = $pdo->prepare("UPDATE project_contracts SET status = ?, accepted_at = NOW(), accepted_ip = ? WHERE id = ?");
            $update->execute([$status, $ip, $doc['id']]);
        } else {
            $update = $pdo->prepare("UPDATE project_contracts SET status = ? WHERE id = ?");
            $update->execute([$status, $doc['id']]);
        }
        return $doc;
    }

    // Tentar tabela antiga
    $stmt = $pdo->prepare("SELECT id, title, client_id, lead_id, 'OLD' as type FROM documents WHERE hash = ?");
    $stmt->execute([$hash]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($doc) {
        if ($status === 'ACCEPTED') {
            $update = $pdo->prepare("UPDATE documents SET status = ?, accepted_at = NOW(), accepted_ip = ? WHERE id = ?");
            // Para manter compatibilidade com accepted (minúsculo) na tabela velha se necessário
            $update->execute(['accepted', $ip, $doc['id']]);
        } else {
            $update = $pdo->prepare("UPDATE documents SET status = ? WHERE id = ?");
            $update->execute(['rejected', $doc['id']]);
        }
        return $doc;
    }

    return null;
}

function acceptDocument() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $hash = $data['hash'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    if (!$hash) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Hash inválido']);
        return;
    }
    
    // Update
    $doc = updateDocumentStatus($hash, 'ACCEPTED', $ip);
    
    if (!$doc) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Documento não encontrado']);
        return;
    }
    
    // Notify Admins
    // Assuming we have a notification function or logic
    // We can insert into notifications table directly or use helper if included
    // Helper 'notification_helper.php' usually requires session or specific user context, but we can query admins
    
    $stmt = $pdo->query("SELECT id FROM users WHERE role IN ('admin','manager') AND status = 'active'");
    $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($admins as $adminId) {
        // Direct insert to avoid session dependency if helper uses session
        // But notification_helper usually takes target_user_id.
        // Let's try sending standard notification
        sendNotification($adminId, 'Proposta Aceita', "A proposta '{$doc['title']}' foi aceita pelo cliente.", 'success', "/document_edit.php?id={$doc['id']}");
    }

    // Try to auto-convert Lead if needed? (apenas OLD context)
    if (isset($doc['lead_id']) && $doc['lead_id']) {
        // Logic to update Lead status to 'won'?
        $stmt = $pdo->prepare("UPDATE leads SET status = 'won' WHERE id = ?");
        $stmt->execute([$doc['lead_id']]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Documento aceito com sucesso!']);
}

function rejectDocument() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $hash = $data['hash'] ?? '';
    
    if (!$hash) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Hash inválido']);
        return;
    }
    
    $doc = updateDocumentStatus($hash, 'REJECTED');
    
    if (!$doc) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Documento não encontrado']);
        return;
    }
    
    // Notify
    $stmt = $pdo->query("SELECT id FROM users WHERE role IN ('admin','manager') AND status = 'active'");
    $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($admins as $adminId) {
        sendNotification($adminId, 'Proposta Recusada', "A proposta '{$doc['title']}' foi recusada.", 'error', "/document_edit.php?id={$doc['id']}");
    }
    
    echo json_encode(['success' => true, 'message' => 'Documento recusado.']);
}

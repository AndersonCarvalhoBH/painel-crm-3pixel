<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/config/database.php';
// Mail Helper? Later.

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Conexão DB falhou']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        listDocuments();
        break;
    case 'list_templates':
        listTemplates();
        break;
    case 'create':
        createDocument();
        break;
    case 'get':
        getDocument();
        break;
    case 'update':
        updateDocument();
        break;
    case 'delete':
        deleteDocument();
        break;
    case 'search_leads_clients':
        searchLeadsClients();
        break;
    case 'get_target_email':
        getTargetEmail();
        break;
    case 'send_email':
        sendEmail();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function listDocuments() {
    global $pdo;
    $type = $_GET['type'] ?? 'proposal';
    $search = $_GET['search'] ?? '';

    $sql = "SELECT d.id, d.title, d.type, d.status, d.value, d.created_at, d.hash, 
            c.name as client_name, c.id as client_id,
            l.name as lead_name, l.id as lead_id
            FROM documents d
            LEFT JOIN clients c ON d.client_id = c.id
            LEFT JOIN leads l ON d.lead_id = l.id
            WHERE 1=1";
    
    $params = [];
    
    if ($type) {
        $sql .= " AND d.type = ?";
        $params[] = $type;
    }

    $leadId = $_GET['lead_id'] ?? null;
    if ($leadId) {
        $sql .= " AND d.lead_id = ?";
        $params[] = $leadId;
    }
    
    if ($search) {
        $sql .= " AND (d.title LIKE ? OR c.name LIKE ? OR l.name LIKE ?)";
        $term = "%$search%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }
    
    $sql .= " ORDER BY d.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format names
    foreach ($docs as &$doc) {
        $doc['target_name'] = $doc['client_name'] ?? $doc['lead_name'] ?? 'Sem Nome';
        $doc['target_type'] = $doc['client_id'] ? 'client' : ($doc['lead_id'] ? 'lead' : 'unknown');
    }
    
    echo json_encode(['success' => true, 'documents' => $docs]);
}

function listTemplates() {
    global $pdo;
    $type = $_GET['type'] ?? 'proposal';
    
    $stmt = $pdo->prepare("SELECT id, name FROM document_templates WHERE type = ? ORDER BY name ASC");
    $stmt->execute([$type]);
    $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'templates' => $templates]);
}

function createDocument() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $type = $data['type'] ?? 'proposal';
    $templateId = $data['template_id'] ?? 0;
    
    $targetType = $data['target_type']; // 'client' or 'lead'
    $targetId = $data['target_id'];
    
    if (!$targetType || !$targetId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }
    
    // Fetch Template
    $tpl = null;
    if ($templateId > 0) {
        $stmt = $pdo->prepare("SELECT * FROM document_templates WHERE id = ?");
        $stmt->execute([$templateId]);
        $tpl = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    if (!$tpl) {
        // Fallback Default
        $tpl = [
            'name' => 'Documento Padrão',
            'content' => '
                <h1 style="text-align: center;">Proposta Comercial</h1>
                <p><strong>Cliente:</strong> {{client_name}}</p>
                <p><strong>Data:</strong> {{date}}</p>
                <hr>
                <p>Prezado(a),</p>
                <p>Segue proposta conforme solicitado.</p>
                <h3>Valor Total: R$ {{total_value}}</h3>
                <p>Validade: {{valid_until}}</p>
            ',
            'type' => $type
        ];
    }

    // Fetch Target Data
    $targetName = "N/A";
    $targetValue = 0.00;
    
    if ($targetType === 'client') {
        $stmt = $pdo->prepare("SELECT name FROM clients WHERE id = ?");
        $stmt->execute([$targetId]);
        $client = $stmt->fetch();
        $targetName = $client['name'] ?? 'Cliente Desconhecido';
    } else { // lead
        $stmt = $pdo->prepare("SELECT name, value FROM leads WHERE id = ?");
        $stmt->execute([$targetId]);
        $lead = $stmt->fetch();
        $targetName = $lead['name'] ?? 'Lead Desconhecido';
        $targetValue = $lead['value'] ?? 0.00;
    }

    // Prepare Content (Variable substitution)
    $content = $tpl['content'];
    $valFormatted = number_format($targetValue, 2, ',', '.');
    $validDate = date('d/m/Y', strtotime('+15 days')); // Default validity
    $formattedTitle = $tpl['name'] . " - " . $targetName;

    // Common Replacements
    $replacements = [
        '{{client_name}}' => $targetName,
        '{{lead_name}}' => $targetName,
        '{{name}}' => $targetName,
        '{{value}}' => $valFormatted,
        '{{total_value}}' => $valFormatted,
        '{{project_name}}' => $formattedTitle, // Assuming title as project name context
        '{{title}}' => $formattedTitle,
        '{{created_at}}' => date('d/m/Y'),
        '{{date}}' => date('d/m/Y'),
        '{{valid_until}}' => $validDate
    ];
    
    foreach ($replacements as $key => $val) {
        $content = str_replace($key, $val, $content);
    }
    
    // Insert
    $title = $formattedTitle;
    $hash = bin2hex(random_bytes(16)); // Secure hash 
    
    $sql = "INSERT INTO documents (
        type, client_id, lead_id, title, status, content, value, valid_until, hash, created_at
    ) VALUES (?, ?, ?, ?, 'draft', ?, ?, ?, ?, NOW())";
    
    $clientId = ($targetType === 'client') ? $targetId : null;
    $leadId = ($targetType === 'lead') ? $targetId : null;
    
    $validSqlDate = date('Y-m-d', strtotime('+15 days'));
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $type,
        $clientId,
        $leadId,
        $title,
        $content,
        $targetValue,
        $validSqlDate,
        $hash
    ]);
    
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Documento criado']);
}

function getDocument() {
    global $pdo;
    $id = $_GET['id'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
    $stmt->execute([$id]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$doc) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Documento não encontrado']);
        return;
    }
    
    echo json_encode(['success' => true, 'document' => $doc]);
}

function updateDocument() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID inválido']);
        return;
    }
    
    // Allowed fields
    $allowed = ['title', 'content', 'value', 'status', 'valid_until'];
    $fields = [];
    $params = [];
    
    foreach ($allowed as $field) {
        if (array_key_exists($field, $data)) {
            $fields[] = "$field = ?";
            $params[] = $data[$field];
        }
    }
    
    if (empty($fields)) {
        echo json_encode(['success' => true, 'message' => 'Nada para atualizar']);
        return;
    }
    
    $params[] = $id;
    $sql = "UPDATE documents SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    echo json_encode(['success' => true, 'message' => 'Documento salvo']);
}

function deleteDocument() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    $stmt = $pdo->prepare("DELETE FROM documents WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Documento excluído']);
}

function searchLeadsClients() {
    global $pdo;
    $term = $_GET['term'] ?? '';
    
    if (strlen($term) < 2) {
        echo json_encode([]);
        return;
    }
    
    $results = [];
    
    // Search Clients
    $stmt = $pdo->prepare("SELECT id, name, 'client' as type FROM clients WHERE name LIKE ? LIMIT 5");
    $stmt->execute(["%$term%"]);
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Search Leads
    $stmt = $pdo->prepare("SELECT id, name, 'lead' as type FROM leads WHERE name LIKE ? LIMIT 5");
    $stmt->execute(["%$term%"]);
    $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $merged = array_merge($clients, $leads);
    echo json_encode($merged); 
}

function getTargetEmail() {
    global $pdo;
    $id = $_GET['id'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT client_id, lead_id FROM documents WHERE id = ?");
    $stmt->execute([$id]);
    $doc = $stmt->fetch();
    
    $email = '';
    if ($doc['client_id']) {
        $stmt = $pdo->prepare("SELECT email FROM clients WHERE id = ?");
        $stmt->execute([$doc['client_id']]);
        $email = $stmt->fetchColumn();
    } elseif ($doc['lead_id']) {
        $stmt = $pdo->prepare("SELECT email FROM leads WHERE id = ?");
        $stmt->execute([$doc['lead_id']]);
        $email = $stmt->fetchColumn();
    }
    
    echo json_encode(['success' => true, 'email' => $email]);
}

function sendEmail() {
    require_once __DIR__ . '/classes/MailSender.php';
    
    $data = json_decode(file_get_contents('php://input'), true);
    $recipient = $data['email'] ?? '';
    $link = $data['link'] ?? '';
    $id = $data['id'] ?? 0;
    
    if (!$recipient || !$link) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email e link são obrigatórios']);
        return;
    }
    
    // Get doc title
    global $pdo;
    $stmt = $pdo->prepare("SELECT title, type FROM documents WHERE id = ?");
    $stmt->execute([$id]);
    $doc = $stmt->fetch();
    $typeLabel = ($doc['type'] === 'proposal') ? 'Proposta' : 'Contrato';
    
    $subject = "$typeLabel: " . $doc['title'];
    $html = "
    <h2>Olá,</h2>
    <p>Segure o link para visualizar sua $typeLabel:</p>
    <p><a href='$link' style='background:#2563eb;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Visualizar $typeLabel</a></p>
    <p>Ou acesse: $link</p>
    <p>Atenciosamente,<br>Equipe</p>
    ";

    try {
        $mailer = new MailSender();
        $mailer->send([
            'to' => $recipient,
            'subject' => $subject,
            'html' => $html
        ]);
        
        // Update status to 'sent' if draft
        $stmt = $pdo->prepare("UPDATE documents SET status = 'sent' WHERE id = ? AND status = 'draft'");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Email enviado']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao enviar: ' . $e->getMessage()]);
    }
}

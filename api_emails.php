<?php
// API para modulo de emails
header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Nao autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/EmailTemplateRenderer.php';
// require_once __DIR__ . '/classes/EmailEventDispatcher.php'; // Assuming this exists or will be needed
require_once __DIR__ . '/classes/MailSender.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexao com o banco']);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'version') {
    echo json_encode(['version' => '2.0.1', 'date' => date('Y-m-d H:i:s')]);
    exit;
}

// Helper for JSON input
function jsonInput() {
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?? [];
}

switch ($action) {
    case 'list_templates':
        listTemplates();
        break;
    case 'get_template':
        getTemplate();
        break;
    case 'save_template':
        saveTemplate();
        break;
    case 'publish_template': // Often same as saving with status published
    case 'toggle_template':
        toggleTemplate();
        break;
    case 'delete_template': // Added missing case
        deleteTemplate();
        break;
    case 'list_automations':
        listAutomations();
        break;
    case 'save_automation':
        saveAutomation();
        break;
    case 'toggle_automation':
        toggleAutomation();
        break;
    case 'list_queue':
        listQueue();
        break;
    case 'retry_queue':
        retryQueue();
        break;
    case 'cancel_queue':
        cancelQueue();
        break;
    case 'get_layout':
        getLayout();
        break;
    case 'save_layout':
        saveLayout();
        break;
    case 'list_logs':
        listLogs();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acao invalida']);
        break;
}

// --- Template Functions ---

function listTemplates() {
    global $pdo;
    try {
        // Fetch valid templates. Assuming 'is_current' might be a versioning flag, but let's just get all distinct or active ones.
        // For simplicity, let's select all.
        $stmt = $pdo->query("SELECT id, name, subject, category, status, updated_at FROM email_templates ORDER BY category, name");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'templates' => $rows]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getTemplate() {
    global $pdo;
    $id = $_GET['id'] ?? 0;
    $stmt = $pdo->prepare("SELECT * FROM email_templates WHERE id = ?");
    $stmt->execute([$id]);
    $tpl = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($tpl) {
        echo json_encode(['success' => true, 'template' => $tpl]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Template nao encontrado']);
    }
}

function saveTemplate() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? null;
    $name = $data['name'] ?? 'Sem nome';
    $subject = $data['subject'] ?? '';
    $content = $data['content'] ?? '';
    $category = $data['category'] ?? 'geral';
    $status = $data['status'] ?? 'draft';

    try {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE email_templates SET name=?, subject=?, content=?, category=?, status=?, updated_at=NOW() WHERE id=?");
            $stmt->execute([$name, $subject, $content, $category, $status, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO email_templates (name, subject, content, category, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt->execute([$name, $subject, $content, $category, $status]);
            $id = $pdo->lastInsertId();
        }
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function deleteTemplate() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? 0;
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'ID invalido']);
        return;
    }
    $pdo->prepare("DELETE FROM email_templates WHERE id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
}

function toggleTemplate() {
    // Usually toggles status between draft and published
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? 0;
    // Implementation depends on specific toggle logic needed.
    // For now assuming a save_template handle status is enough.
    // But if there is a specific endpoint:
    echo json_encode(['success' => false, 'message' => 'Use save_template to change status']);
}

// --- Automation Functions ---

function listAutomations() {
    global $pdo;
    try {
        // Join with templates to get template name
        $sql = "SELECT a.*, t.name as template_name 
                FROM email_automations a 
                LEFT JOIN email_templates t ON a.template_id = t.id 
                ORDER BY a.event_code";
        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'automations' => $rows]);
    } catch (Exception $e) {
         // If table doesn't exist or other error
         echo json_encode(['success' => false, 'message' => $e->getMessage(), 'automations' => []]);
    }
}

function saveAutomation() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? null;
    $event_code = $data['event_code'] ?? '';
    $template_id = $data['template_id'] ?? null;
    $delay = $data['delay_minutes'] ?? 0;
    $active = $data['is_active'] ?? 1;

    if ($id) {
        $stmt = $pdo->prepare("UPDATE email_automations SET event_code=?, template_id=?, delay_minutes=?, is_active=? WHERE id=?");
        $stmt->execute([$event_code, $template_id, $delay, $active, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO email_automations (event_code, template_id, delay_minutes, is_active) VALUES (?, ?, ?, ?)");
        $stmt->execute([$event_code, $template_id, $delay, $active]);
    }
    echo json_encode(['success' => true]);
}

function toggleAutomation() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? 0;
    $active = $data['active'] ?? 0;
    
    $pdo->prepare("UPDATE email_automations SET is_active = ? WHERE id = ?")->execute([$active ? 1 : 0, $id]);
    echo json_encode(['success' => true]);
}

// --- Queue Functions ---

function listQueue() {
    global $pdo;
    $status = $_GET['status'] ?? '';
    $sql = "SELECT * FROM email_queue";
    if ($status === 'pending') {
        $sql .= " WHERE status IN ('pending', 'retrying')";
    } else {
         $sql .= " ORDER BY created_at DESC LIMIT 100";
    }
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'queue' => $rows]);
}

function retryQueue() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? 0;
    $pdo->prepare("UPDATE email_queue SET status='pending', attempts=0, next_attempt_at=NOW() WHERE id=?")->execute([$id]);
    echo json_encode(['success' => true]);
}

function cancelQueue() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? 0;
    $pdo->prepare("UPDATE email_queue SET status='canceled' WHERE id=?")->execute([$id]);
    echo json_encode(['success' => true]);
}

// --- Layout & Logs (New) ---

function getLayout() {
    global $pdo;
    $stmt = $pdo->query("SELECT type, content FROM email_layouts");
    $layouts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    echo json_encode(['success' => true, 'layouts' => $layouts]);
}

function saveLayout() {
    global $pdo;
    $data = jsonInput();
    $header = $data['header'] ?? null;
    $footer = $data['footer'] ?? null;
    
    if ($header !== null) {
        $pdo->prepare("INSERT INTO email_layouts (type, content) VALUES ('header', ?) ON DUPLICATE KEY UPDATE content = VALUES(content)")->execute([$header]);
    }
    if ($footer !== null) {
        $pdo->prepare("INSERT INTO email_layouts (type, content) VALUES ('footer', ?) ON DUPLICATE KEY UPDATE content = VALUES(content)")->execute([$footer]);
    }
    echo json_encode(['success' => true]);
}

function listLogs() {
    global $pdo;
    // Include open tracking columns
    try {
        $stmt = $pdo->query("SELECT id, event_code, to_emails, status, sent_at, opened_at, error_message FROM email_logs ORDER BY created_at DESC LIMIT 200");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'logs' => $rows]);
    } catch (PDOException $e) {
        // Fallback if columns don't exist yet
        $stmt = $pdo->query("SELECT id, event_code, to_emails, status, sent_at, error_message FROM email_logs ORDER BY created_at DESC LIMIT 200");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'logs' => $rows]);
    }
}

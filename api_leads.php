<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/notification_helper.php';
require_once __DIR__ . '/classes/EmailQueueService.php';
require_once __DIR__ . '/classes/EmailTemplateRenderer.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $emailQueue = new EmailQueueService($pdo);
    $renderer = new EmailTemplateRenderer($pdo);
} catch (Exception $e) {
    http_response_code(200); // Send 200 to allow frontend to read message
    echo json_encode(['success' => false, 'message' => 'Erro de conexão com banco de dados']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        listLeads();
        break;
    case 'get':
        getLead();
        break;
    case 'create':
        createLead();
        break;
    case 'update':
        updateLead();
        break;
    case 'delete':
        deleteLead();
        break;
    case 'add_interaction':
        addInteraction();
        break;
    case 'get_users':
        getUsers();
        break;
    case 'get_sources':
        getSources();
        break;
    case 'get_stats':
        getStats();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function listLeads() {
    global $pdo;
    $status = $_GET['status'] ?? null;
    $search = $_GET['search'] ?? null;
    
    // Join with service_types if needed, or just fetch basic info
    $sql = "SELECT l.*, u.name as assigned_to_name, c.name as converted_client_name
            FROM leads l 
            LEFT JOIN users u ON l.assigned_to = u.id 
            LEFT JOIN clients c ON l.converted_client_id = c.id 
            WHERE 1=1";
    $params = [];
    
    if ($status) {
        $sql .= " AND l.status = ?";
        $params[] = $status;
    }
    
    if ($search) {
        $sql .= " AND (l.name LIKE ? OR l.company_name LIKE ? OR l.email LIKE ?)";
        $term = "%$search%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }
    
    $sql .= " ORDER BY l.created_at DESC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'leads' => $leads]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getUsers() {
    global $pdo;
    $stmt = $pdo->query("SELECT id, name FROM users WHERE status = 'active' AND role != 'client' ORDER BY name ASC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'users' => $users]);
}

function getSources() {
    global $pdo;
    $sources = ['manual', 'site', 'indicacao', 'facebook', 'google', 'outros', 'whatsapp', 'instagram', 'linkedin'];
    
    // Get existing sources from DB
    try {
        $stmt = $pdo->query("SELECT DISTINCT source FROM leads ORDER BY source ASC");
        $dbSources = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $allSources = array_unique(array_merge($sources, $dbSources));
        sort($allSources);
        $allSources = array_filter($allSources, function($v) { return !empty($v); });
        
        echo json_encode(['success' => true, 'sources' => array_values($allSources)]);
    } catch (Exception $e) {
        echo json_encode(['success' => true, 'sources' => $sources]);
    }
}

function getLead() {
    global $pdo;
    $id = $_GET['id'] ?? 0;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
        $stmt->execute([$id]);
        $lead = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$lead) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Lead não encontrado']);
            return;
        }
        
        $stmt = $pdo->prepare("SELECT li.*, u.name as user_name FROM lead_interactions li LEFT JOIN users u ON li.user_id = u.id WHERE li.lead_id = ? ORDER BY li.created_at DESC");
        $stmt->execute([$id]);
        $interactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $lead['interactions'] = $interactions;
        
        echo json_encode(['success' => true, 'lead' => $lead]);
    } catch (Exception $e) {
         http_response_code(500);
         echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function createLead() {
    global $pdo, $emailQueue, $renderer;
    
    // Enable error logging for this function
    ini_set('log_errors', 1);
    ini_set('error_log', 'debug_lead_errors.log');

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (empty($data['name'])) {
        http_response_code(200);
        echo json_encode(['success' => false, 'message' => 'Nome é obrigatório']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        $sql = "INSERT INTO leads (
            name, company_name, email, website, phone, mobile_phone, 
            status, source, value, notes, assigned_to, 
            address, city, state, country, zip_code, service_type_id,
            created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

        // Sanitize nullable fields
        $serviceTypeId = !empty($data['service_type_id']) ? $data['service_type_id'] : null;
        $source = !empty($data['source']) ? $data['source'] : 'manual';
        $assignedTo = !empty($data['assigned_to']) ? $data['assigned_to'] : $_SESSION['user_id'];
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['name'],
            $data['company_name'] ?? null,
            $data['email'] ?? null,
            $data['website'] ?? null,
            $data['phone'] ?? null,
            $data['mobile_phone'] ?? null,
            $data['status'] ?? 'new',
            $source,
            $data['value'] ?? 0.00,
            $data['notes'] ?? null, 
            $assignedTo,
            $data['address'] ?? null,
            $data['city'] ?? null,
            $data['state'] ?? null,
            $data['country'] ?? 'Brasil',
            $data['zip_code'] ?? null,
            $serviceTypeId
        ]);
        
        $leadId = $pdo->lastInsertId();
        
        // Initial Note
        if (!empty($data['notes'])) {
            try {
                $stmt = $pdo->prepare("INSERT INTO lead_interactions (lead_id, user_id, type, description, created_at) VALUES (?, ?, 'note', 'Lead criado com descrição inicial.', NOW())");
                $stmt->execute([$leadId, $_SESSION['user_id']]);
            } catch (Exception $e) {
                // Ignore
            }
        }
        
        $pdo->commit();
        
        // --- Notifications (Isolated) ---
        try {
            // Find admins
            $stmt = $pdo->query("SELECT id, email FROM users WHERE role IN ('admin','manager') AND status = 'active'");
            $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // In-app Notification
            foreach ($admins as $admin) {
                @sendNotification($admin['id'], 'Novo Lead', "Lead {$data['name']} criado por {$_SESSION['user_name']}", 'info', '/leads.php?id=' . $leadId);
            }
            
            // Email Notification
            $stmt = $pdo->prepare("SELECT id, subject, body_html FROM email_templates WHERE template_key = 'lead_new_admin'");
            $stmt->execute();
            $tpl = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($tpl) {
                $context = [
                    'name' => $data['name'],
                    'email' => $data['email'] ?? 'N/A', 
                    'source' => $source,
                    'value' => $data['value'] ?? '0.00',
                    'app_url' => 'https://painel.3pixeldesign.com.br' // Hardcoded for safety or fetch from settings
                ];
                
                // Safe Render
                 try {
                    $renderResult = $renderer->render($tpl, $context);
                    foreach ($admins as $admin) {
                        if (!empty($admin['email'])) {
                            $emailQueue->enqueue([
                                'template_id' => $tpl['id'],
                                'to' => [$admin['email']],
                                'subject' => $renderResult['subject'],
                                'html' => $renderResult['html']
                            ]);
                        }
                    }
                } catch (Exception $e) {
                    error_log("Render/Queue Error: " . $e->getMessage());
                }
            }
            
        } catch (Exception $e) {
            error_log("Notification Error: " . $e->getMessage());
        }
        
        echo json_encode(['success' => true, 'lead_id' => $leadId, 'message' => 'Lead criado com sucesso']);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Create Lead Error: " . $e->getMessage());
        file_put_contents('debug_lead_error.txt', date('Y-m-d H:i:s') . ' ' . $e->getMessage() . "\n", FILE_APPEND);
        
        http_response_code(200);
        echo json_encode(['success' => false, 'message' => 'Erro ao criar: ' . $e->getMessage()]);
    }
}

function updateLead() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    if (!$id) {
        http_response_code(200);
        echo json_encode(['success' => false, 'message' => 'ID inválido']);
        return;
    }
    
    try {
        // Fetch current state for logging
        $stmt = $pdo->prepare("SELECT status, assigned_to FROM leads WHERE id = ?");
        $stmt->execute([$id]);
        $currentLead = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $allowedFields = [
            'name', 'company_name', 'email', 'website', 
            'phone', 'mobile_phone', 'status', 'source', 'value', 'notes', 
            'assigned_to', 'address', 'city', 'state', 'country', 'zip_code', 'service_type_id',
            'cpf_cnpj'
        ];
        
        $fields = [];
        $params = [];
        
        foreach ($allowedFields as $field) {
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
        
        $sql = "UPDATE leads SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Logging Status Change
        if ($currentLead && isset($data['status']) && $data['status'] !== $currentLead['status']) {
            try {
                $stmt = $pdo->prepare("INSERT INTO lead_interactions (lead_id, user_id, type, description, created_at) VALUES (?, ?, 'status', ?, NOW())");
                $desc = "Status alterado de '{$currentLead['status']}' para '{$data['status']}'";
                $stmt->execute([$id, $_SESSION['user_id'], $desc]);
            } catch (Exception $e) {}
        }
        
        echo json_encode(['success' => true, 'message' => 'Lead atualizado']);
        
    } catch (Exception $e) {
        http_response_code(200);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function deleteLead() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Lead excluído']);
    } catch (Exception $e) {
        http_response_code(200);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function addInteraction() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['lead_id']) || empty($data['description'])) {
        http_response_code(200);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO lead_interactions (lead_id, user_id, type, description, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([
            $data['lead_id'],
            $_SESSION['user_id'],
            $data['type'] ?? 'note',
            $data['description']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Interação registrada']);
    } catch (Exception $e) {
        http_response_code(200);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getStats() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM leads");
        $total = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM leads WHERE status NOT IN ('won', 'lost')");
        $active = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM leads WHERE status = 'won'");
        $won = $stmt->fetchColumn();

        $stmt = $pdo->query("SELECT SUM(value) FROM leads WHERE status NOT IN ('won', 'lost')");
        $pipelineValue = $stmt->fetchColumn() ?: 0.00;
        
        $conversionRate = $total > 0 ? ($won / $total) * 100 : 0;
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total' => $total,
                'active' => $active,
                'won' => $won,
                'pipeline_value' => (float)$pipelineValue,
                'conversion_rate' => round($conversionRate, 1)
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

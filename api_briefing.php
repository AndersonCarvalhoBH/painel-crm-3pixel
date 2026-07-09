<?php
// api_briefing.php - Backend for Briefing Management
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Logger.php';

header('Content-Type: application/json');

$userId = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;
$action = $_GET['action'] ?? '';

try {
    $pdo = Database::getInstance()->getConnection();
    $logger = new Logger($pdo);

    switch ($action) {
        // =========================================================
        // ADMIN ACTIONS (TEMPLATES)
        // =========================================================
        case 'list_templates':
            // Allow all internal users
            $allowedRoles = ['admin', 'manager', 'support', 'atendimento', 'vendedor', 'designer', 'developer'];
            if (!in_array($role, $allowedRoles)) {
                 throw new Exception('Unauthorized. Role: ' . $role);
            }
            $stmt = $pdo->query("SELECT * FROM briefing_templates WHERE is_active = 1 ORDER BY created_at DESC");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'templates' => $data, 'debug_role' => $role]);
            break;

        case 'save_template':
            if ($role !== 'admin') throw new Exception('Unauthorized');
            $id = $_POST['id'] ?? null;
            $title = $_POST['title'];
            $description = $_POST['description'] ?? '';
            $json = $_POST['structure_json'];
            
            // Validate JSON
            $decoded = json_decode($json, true);
            if (!$decoded) throw new Exception('Invalid JSON structure');
            
            $fieldsCount = count($decoded);

            if ($id) {
                $stmt = $pdo->prepare("UPDATE briefing_templates SET title=?, description=?, structure_json=?, fields_count=? WHERE id=?");
                $stmt->execute([$title, $description, $json, $fieldsCount, $id]);
                $logger->log('info', 'BRIEFING_TEMPLATE', "Template '$title' updated", ['id' => $id]);
            } else {
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
                $stmt = $pdo->prepare("INSERT INTO briefing_templates (title, slug, description, structure_json, fields_count) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$title, $slug, $description, $json, $fieldsCount]);
                $logger->log('info', 'BRIEFING_TEMPLATE', "Template '$title' created");
            }
            echo json_encode(['success' => true]);
            break;

        case 'delete_template':
            if ($role !== 'admin') throw new Exception('Unauthorized');
            $id = $_POST['id'];
            // Soft delete
            $stmt = $pdo->prepare("UPDATE briefing_templates SET is_active = 0 WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            break;

        // =========================================================
        // BRIEFING INSTANCE ACTIONS
        // =========================================================
        case 'create_briefing_link':
            // Admin creates a link for a client
            if ($role !== 'admin') throw new Exception('Unauthorized');
            $clientId = $_POST['client_id']; // Not strictly needed for briefings table as project_id links to client, but kept for compat
            $projectId = $_POST['project_id'];
            $templateId = $_POST['template_id'];
            
            // Validate Inputs
            if (!$projectId || !$templateId) throw new Exception('Project ID and Template ID required');

            // 1. Fetch Template Snapshot
            $stmtTpl = $pdo->prepare("SELECT title, slug, structure_json FROM briefing_templates WHERE id = ?");
            $stmtTpl->execute([$templateId]);
            $tpl = $stmtTpl->fetch(PDO::FETCH_ASSOC);
            if (!$tpl) throw new Exception('Template not found');

            $snapshot = json_encode([
                'template_id' => $templateId,
                'template_name' => $tpl['title'],
                'template_slug' => $tpl['slug'],
                'fields' => json_decode($tpl['structure_json'])
            ]); // Matching api_briefings.php format

            // 2. Check if a draft exists or create new
            // Optionally, we could always create new. But "Generate Link" might be clicked multiple times.
            // Let's create NEW if explicitly requested, otherwise reuse draft?
            // Actually, admin might want to send a link to an EXISTING briefing.
            // But here we are "Creating a link". 
            // Let's create a NEW instance to be safe, unless we pass a briefing_id.
            
            $briefingId = $_POST['briefing_id'] ?? null;
            $token = bin2hex(random_bytes(32));

            if ($briefingId) {
                // Update existing briefing with token if missing
                $stmt = $pdo->prepare("UPDATE briefings SET unique_token = ? WHERE id = ? AND unique_token IS NULL");
                $stmt->execute([$token, $briefingId]);
                
                // Fetch current token in case it wasn't null
                $stmt = $pdo->prepare("SELECT unique_token FROM briefings WHERE id = ?");
                $stmt->execute([$briefingId]);
                $token = $stmt->fetchColumn();
            } else {
                // Create new
                $stmt = $pdo->prepare("
                    INSERT INTO briefings (project_id, template_id, unique_token, template_snapshot, status, created_by_user_id, sent_at, created_at) 
                    VALUES (?, ?, ?, ?, 'sent', ?, NOW(), NOW())
                ");
                $stmt->execute([$projectId, $templateId, $token, $snapshot, $userId]);
            }
            
            $link = "https://painel.3pixeldesign.com.br/briefing_publico.php?token=" . $token;
            
            // Increment usage count
            $pdo->prepare("UPDATE briefing_templates SET usage_count = usage_count + 1 WHERE id = ?")->execute([$templateId]);

            $logger->log('info', 'BRIEFING_SENT', "Briefing link generated for project #$projectId", ['template_id' => $templateId]);
            
            echo json_encode(['success' => true, 'link' => $link, 'token' => $token]);
            break;

        // =========================================================
        // PUBLIC/CLIENT ACTIONS (PLAYER)
        // =========================================================
        case 'get_briefing_data':
            // Public access via token
            $token = $_GET['token'] ?? '';
            if (!$token) throw new Exception('Token required');
            
            $stmt = $pdo->prepare("
                SELECT b.*, t.title as template_title, t.description as template_desc, t.structure_json, c.name as client_name 
                FROM client_briefings b
                JOIN briefing_templates t ON b.template_id = t.id
                JOIN clients c ON b.client_id = c.id
                WHERE b.unique_token = ?
            ");
            $stmt->execute([$token]);
            $briefing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$briefing) throw new Exception('Briefing not found or expired');
            
            echo json_encode(['success' => true, 'briefing' => $briefing]);
            break;

        case 'save_briefing_answers':
            // Public access via token
            $token = $_POST['token'] ?? '';
            $answers = $_POST['answers_json'];
            $isFinal = $_POST['submit'] === 'true'; // If true, lock it
            
            // Verify
            $stmt = $pdo->prepare("SELECT id, status FROM client_briefings WHERE unique_token = ?");
            $stmt->execute([$token]);
            $briefing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$briefing) throw new Exception('Invalid Token');
            if ($briefing['status'] === 'completed') throw new Exception('This briefing is already finalized');
            
            $status = $isFinal ? 'completed' : 'in_progress';
            $completedAt = $isFinal ? date('Y-m-d H:i:s') : null;
            
            $sqlUpdate = "UPDATE client_briefings SET answers_json = ?, status = ?";
            if ($isFinal) $sqlUpdate .= ", completed_at = NOW()";
            $sqlUpdate .= " WHERE id = ?";
            
            $pdo->prepare($sqlUpdate)->execute([$answers, $status, $briefing['id']]);
            
            if ($isFinal) {
                // Notify Admin
                // notification logic here...
                $logger->log('success', 'BRIEFING_COMPLETED', "Briefing #{$briefing['id']} finalized by client.");
            }
            
            echo json_encode(['success' => true]);
            break;

        default:
            throw new Exception('Invalid Action');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

<?php
// api_public_leads.php - Endpoint para Captura de Leads (Site/Landing Page)
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/notification_helper.php';
require_once __DIR__ . '/classes/EmailQueueService.php';
require_once __DIR__ . '/classes/EmailTemplateRenderer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    $emailQueue = new EmailQueueService($pdo);
    $renderer = new EmailTemplateRenderer($pdo);

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (empty($data['name']) || (empty($data['email']) && empty($data['phone']))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nome e contato (email ou telefone) são obrigatórios']);
        exit;
    }

    $pdo->beginTransaction();

    // 1. Insert Lead
    $stmt = $pdo->prepare("INSERT INTO leads (name, email, phone, mobile_phone, company_name, source, notes, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'new', NOW(), NOW())");
    $stmt->execute([
        $data['name'],
        $data['email'] ?? null,
        $data['phone'] ?? null,
        $data['mobile_phone'] ?? null,
        $data['company_name'] ?? null,
        $data['source'] ?? 'site',
        $data['message'] ?? null // Map message to notes? Or separate field? Using notes for now.
    ]);
    $leadId = $pdo->lastInsertId();

    // 2. Add Interaction (Initial Message)
    if (!empty($data['message'])) {
        // Needs a user_id. Use a system user or NULL? 
        // lead_interactions.user_id is NOT NULL foreign key to users.
        // I need a default system user. Usually ID 1 (Admin).
        // Check if I can find an admin ID.
        $stmtUser = $pdo->query("SELECT id FROM users WHERE role='admin' LIMIT 1");
        $adminId = $stmtUser->fetchColumn() ?: 1; 

        $stmt = $pdo->prepare("INSERT INTO lead_interactions (lead_id, user_id, type, description, created_at) VALUES (?, ?, 'note', ?, NOW())");
        $stmt->execute([$leadId, $adminId, 'Mensagem do Site: ' . $data['message']]);
    }

    // 3. Notifications (Admin)
    // Internal
    $stmt = $pdo->query("SELECT id, email FROM users WHERE role IN ('admin','manager') AND status = 'active'");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($admins as $admin) {
        // Helper function might need session? 
        // sendNotification inserts into DB. It should work if DB is connected.
        // But notification_helper might assume $_SESSION['user_id'] exists for 'created_by'.
        // Let's check notification_helper.php
    }

    // Email Notification
    $stmt = $pdo->prepare("SELECT id FROM email_templates WHERE template_key = 'lead_new_admin'");
    $stmt->execute();
    $tplId = $stmt->fetchColumn();

    if ($tplId) {
        $context = [
            'name' => $data['name'],
            'email' => $data['email'] ?? 'N/A',
            'source' => $data['source'] ?? 'site',
            'value' => '0,00',
            'app_url' => 'https://painel.3pixeldesign.com.br'
        ];
        
        // Use renderer
        $renderResult = $renderer->render($tplId, $context);

        foreach ($admins as $admin) {
            if (!empty($admin['email'])) {
                $emailQueue->enqueue([
                    'template_id' => $tplId,
                    'to' => [$admin['email']],
                    'subject' => $renderResult['subject'],
                    'html' => $renderResult['html']
                ]);
            }
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Recebido com sucesso']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    error_log("Public Lead Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro interno']);
}

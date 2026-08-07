<?php
// API - Tickets/Chamados (Unified & Enhanced)
// Date: 2026-02-12
ini_set('session.gc_maxlifetime', 7200);
ini_set('session.cookie_lifetime', 7200);
session_set_cookie_params([
    'lifetime' => 7200,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Renova a sessao a cada request autenticado (evita expirar no meio do preenchimento de um formulario longo)
if (isset($_SESSION['user_id'])) {
    $_SESSION['last_activity'] = time();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';
require_once __DIR__ . '/helpers/notification_helper.php'; // Notification Support
require_once __DIR__ . '/helpers/automation_helper.php';

header('Content-Type: application/json; charset=utf-8');

// Verificação de Autenticação
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Sua sessão expirou. Por favor, faça login novamente.',
        'session_expired' => true
    ]);
    exit;
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? '';
$action = $_GET['action'] ?? '';

try {
    $pdo = Database::getInstance()->getConnection();

    // Restrição "ver só chamados dos projetos alocados" (ver
    // helpers/permission_restrictions.php) — lida via `global` dentro das
    // funções abaixo. Só se aplica a usuários internos (role != 'client').
    $chamadosScoped = $userRole !== 'client' && userMustScopeChamadosToAllocated();
    $chamadosAllocatedProjectIds = $chamadosScoped ? getAllocatedProjectIds($pdo, $userId) : [];

    switch ($action) {
        // --- LEITURA ---
        case 'list':
            listTickets($pdo, $userId, $userRole);
            break;
            
        case 'get':
            getTicket($pdo, $userId, $userRole);
            break;
            
        case 'stats':
            getStats($pdo, $userId, $userRole);
            break;

        case 'list_users': // Para dropdowns de admin
            if ($userRole !== 'admin') { http_response_code(403); exit; }
            $stmt = $pdo->query("SELECT id, name FROM users WHERE role IN ('admin','manager') AND status = 'active' ORDER BY name");
            echo json_encode(['success' => true, 'users' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'list_clients': // Para dropdowns de admin
            if ($userRole !== 'admin') { http_response_code(403); exit; }
            $stmt = $pdo->query("SELECT id, name FROM clients ORDER BY name");
            echo json_encode(['success' => true, 'clients' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;
            
        // --- ESCRITA ---
        case 'create':
            createTicket($pdo, $userId, $userRole);
            break;
            
        case 'reply':
            replyTicket($pdo, $userId, $userRole);
            break;
            
        // --- ADMIN UPDATE ---
        case 'update_status':
        case 'update_priority':
        case 'assign':
            updateTicketField($pdo, $userId, $userRole, $action);
            break;

        case 'convert_to_task':
            convertToTask($pdo, $userId, $userRole);
            break;
            
        case 'delete':
            deleteTicket($pdo, $userId, $userRole);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Ação inválida']);
            break;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
}

// =================================================================================
// FUNÇÕES AUXILIARES
// =================================================================================

function listTickets($pdo, $userId, $userRole) {
    global $chamadosScoped, $chamadosAllocatedProjectIds;

    $params = [];
    $where = ["1=1"];

    // Filters
    if ($userRole === 'client') {
        $where[] = "c.user_id = ?";
        $params[] = $userId;
    } else {
        if (!empty($_GET['client_id'])) {
            $where[] = "t.client_id = ?";
            $params[] = $_GET['client_id'];
        }
    }

    // Restrição "só chamados dos projetos alocados" (ver
    // helpers/permission_restrictions.php).
    if ($chamadosScoped) {
        if (empty($chamadosAllocatedProjectIds)) {
            echo json_encode(['success' => true, 'tickets' => []]);
            return;
        }
        $where[] = "t.project_id IN (" . implode(',', array_fill(0, count($chamadosAllocatedProjectIds), '?')) . ")";
        $params = array_merge($params, $chamadosAllocatedProjectIds);
    }

    if (!empty($_GET['project_id'])) {
        $where[] = "t.project_id = ?";
        $params[] = $_GET['project_id'];
    }
    
    if (!empty($_GET['status'])) {
        $where[] = "t.status = ?";
        $params[] = $_GET['status'];
    }
    
    if (!empty($_GET['priority'])) {
        $where[] = "t.priority = ?";
        $params[] = $_GET['priority'];
    }
    
    if (!empty($_GET['assigned_to'])) {
        if ($_GET['assigned_to'] === 'unassigned') {
            $where[] = "(t.assigned_to IS NULL OR t.assigned_to = 0)";
        } else {
            $where[] = "t.assigned_to = ?";
            $params[] = $_GET['assigned_to'];
        }
    }
    
    if (!empty($_GET['filter_overdue']) && $_GET['filter_overdue'] === 'true') {
        $where[] = "t.status IN ('open', 'in_progress') AND t.last_reply_at < DATE_SUB(NOW(), INTERVAL 48 HOUR)";
    }
    
    // Limit & Order
    $sql = "
        SELECT 
            t.id, t.subject, t.status, t.priority, t.created_at, t.last_reply_at, t.message,
            c.name as client_name,
            u.name as assigned_to_name,
            lr.name as last_reply_by_name,
            (SELECT COUNT(*) FROM ticket_replies WHERE ticket_id = t.id) as replies_count
        FROM support_tickets t
        LEFT JOIN clients c ON t.client_id = c.id
        LEFT JOIN users u ON t.assigned_to = u.id
        LEFT JOIN users lr ON t.last_reply_by = lr.id
        WHERE " . implode(" AND ", $where) . "
        ORDER BY t.last_reply_at DESC, t.created_at DESC
        LIMIT 100
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    echo json_encode(['success' => true, 'tickets' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

function getTicket($pdo, $userId, $userRole) {
    global $chamadosScoped, $chamadosAllocatedProjectIds;

    $id = $_GET['id'] ?? 0;

    // 1. Get Ticket
    $stmt = $pdo->prepare("
        SELECT t.*, c.name as client_name, c.email as client_email, 
               u.name as assigned_to_name, p.name as project_name
        FROM support_tickets t
        LEFT JOIN clients c ON t.client_id = c.id
        LEFT JOIN users u ON t.assigned_to = u.id
        LEFT JOIN projects p ON t.project_id = p.id
        WHERE t.id = ?
    ");
    $stmt->execute([$id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$ticket) {
        echo json_encode(['success' => false, 'message' => 'Chamado não encontrado']);
        return;
    }
    
    // 2. Permission Check
    if ($userRole === 'client') {
        // Verify via user_id -> client_id relation
        $stmtC = $pdo->prepare("SELECT id FROM clients WHERE user_id = ?");
        $stmtC->execute([$userId]);
        $client = $stmtC->fetch(PDO::FETCH_ASSOC);
        
        if (!$client || $client['id'] != $ticket['client_id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso negado']);
            return;
        }
    } elseif ($chamadosScoped && !in_array((int) ($ticket['project_id'] ?? 0), $chamadosAllocatedProjectIds, true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acesso negado']);
        return;
    }

    // 3. Get Replies
    // Admin sees all (internal + public). Client sees only public (is_internal = 0).
    $replySql = "
        SELECT r.*, u.name as user_name, u.role as user_role 
        FROM ticket_replies r 
        LEFT JOIN users u ON r.user_id = u.id 
        WHERE r.ticket_id = ?
    ";
    if ($userRole === 'client') {
        $replySql .= " AND r.is_internal = 0";
    }
    $replySql .= " ORDER BY r.created_at ASC";
    
    $stmtR = $pdo->prepare($replySql);
    $stmtR->execute([$id]);
    $replies = $stmtR->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. Get Attachments
    $stmtA = $pdo->prepare("SELECT * FROM ticket_attachments WHERE ticket_id = ? ORDER BY uploaded_at DESC");
    $stmtA->execute([$id]);
    $attachments = $stmtA->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'ticket' => $ticket,
        'replies' => $replies,
        'attachments' => $attachments
    ]);
}

function createTicket($pdo, $userId, $userRole) {
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    $priority = $_POST['priority'] ?? 'medium';
    $projectId = !empty($_POST['project_id']) ? $_POST['project_id'] : null;
    $department = $_POST['department'] ?? null;
    $service = $_POST['service'] ?? null;
    $clientId = null;
    
    if (empty($subject) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Assunto e mensagem obrigatórios']);
        return;
    }
    
    // Determine Client
    if ($userRole === 'client') {
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE user_id = ?");
        $stmt->execute([$userId]);
        $client = $stmt->fetch();
        if (!$client) { echo json_encode(['success'=>false, 'message'=>'Cliente não vinculado']); return; }
        $clientId = $client['id'];
    } else {
        $clientId = $_POST['client_id'] ?? null;
        if (!$clientId) { echo json_encode(['success'=>false, 'message'=>'Cliente obrigatório']); return; }
    }
    
    // Auto-assign logic (optional)
    $assignedTo = null;
    
    $stmt = $pdo->prepare("
        INSERT INTO support_tickets 
        (client_id, subject, message, status, priority, project_id, department, service, assigned_to, created_at, last_reply_at)
        VALUES (?, ?, ?, 'open', ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    $stmt->execute([$clientId, $subject, $message, $priority, $projectId, $department, $service, $assignedTo]);
    $ticketId = $pdo->lastInsertId();
    
    // Uploads
    if (isset($_FILES['attachments'])) {
        processAttachments($pdo, $ticketId, null, $_FILES['attachments'], $userId);
    }
    
    // Notifications (Admins)
    try {
        $admins = $pdo->query("SELECT id FROM users WHERE role IN ('admin','manager') AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
        foreach($admins as $admId) {
            sendNotification($admId, 'Novo Chamado', "Ticket #$ticketId criado: $subject", 'info');
        }
    } catch(Exception $e) {}
    
    // Automation Trigger
    if (function_exists('triggerAutomation')) {
        // Fetch full Client/User details for context
        $clientCtx = null;
        if ($clientId) {
            $stmtC = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
            $stmtC->execute([$clientId]);
            $clientCtx = $stmtC->fetch(PDO::FETCH_ASSOC);
        }
        
        $context = [
            'ticket' => ['id' => $ticketId, 'subject' => $subject, 'message' => $message, 'priority' => $priority, 'status' => 'open'],
            'client' => $clientCtx,
            'user' => ['id' => $userId, 'role' => $userRole]
        ];
        triggerAutomation('ticket.created', $context);
    }
    
    echo json_encode(['success' => true, 'ticket_id' => $ticketId]);
}

function replyTicket($pdo, $userId, $userRole) {
    global $chamadosScoped, $chamadosAllocatedProjectIds;

    $ticketId = (int) ($_POST['ticket_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    $isInternal = isset($_POST['is_internal']) && $_POST['is_internal'] === 'true' && $userRole !== 'client';

    if (!$ticketId || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
        return;
    }

    if ($chamadosScoped) {
        $stmtProj = $pdo->prepare("SELECT project_id FROM support_tickets WHERE id = ?");
        $stmtProj->execute([$ticketId]);
        $projId = (int) $stmtProj->fetchColumn();
        if (!in_array($projId, $chamadosAllocatedProjectIds, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso negado']);
            return;
        }
    }

    // Insert Reply
    $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, user_id, message, is_internal, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$ticketId, $userId, $message, $isInternal ? 1 : 0]);
    $replyId = $pdo->lastInsertId();
    
    // Update Ticket Meta
    // If Admin replies (publicly): status -> waiting_client
    // If Client replies: status -> open (or in_progress, depending on flow)
    $newStatus = null;
    if (!$isInternal) {
        if ($userRole === 'client') {
            $newStatus = 'open'; 
        } else {
            $newStatus = 'waiting_client';
        }
    }
    
    $sqlUpd = "UPDATE support_tickets SET last_reply_at = NOW(), last_reply_by = ?";
    $paramsUpd = [$userId];
    
    if ($newStatus) {
        $sqlUpd .= ", status = ?";
        $paramsUpd[] = $newStatus;
    }
    
    $sqlUpd .= " WHERE id = ?";
    $paramsUpd[] = $ticketId;
    
    $stmtUpd = $pdo->prepare($sqlUpd);
    $stmtUpd->execute($paramsUpd);
    
    // Uploads
    if (isset($_FILES['attachments'])) {
        processAttachments($pdo, $ticketId, $replyId, $_FILES['attachments'], $userId);
    }
    
    // Notifications Logic
    try {
        $stmtNotif = $pdo->prepare("SELECT client_id, assigned_to FROM support_tickets WHERE id = ?");
        $stmtNotif->execute([$ticketId]);
        $ticket = $stmtNotif->fetch(PDO::FETCH_ASSOC);
        if ($userRole === 'client') {
            // Notify Assigned Staff or Admins
            $target = $ticket['assigned_to'];
            if ($target) {
                sendNotification($target, 'Nova Resposta', "Cliente respondeu ao ticket #$ticketId", 'info');
            } else {
                 // Notify all admins since no one is assigned
                 $admins = $pdo->query("SELECT id FROM users WHERE role='admin' AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
                 foreach($admins as $admId) sendNotification($admId, 'Nova Resposta', "Cliente respondeu ao ticket #$ticketId", 'info');
            }
        } else {
            // Notify Client (if not internal note)
            if (!$isInternal) {
                $stmtCu = $pdo->prepare("SELECT user_id FROM clients WHERE id = ?");
                $stmtCu->execute([$ticket['client_id']]);
                $clientUser = $stmtCu->fetchColumn();
                if ($clientUser) {
                    sendNotification($clientUser, 'Atualização no Chamado', "Nova resposta no ticket #$ticketId", 'success');
                }
            }
        }
    } catch(Exception $e) {}
    
    // Automation Trigger
    if (function_exists('triggerAutomation')) {
        $stmtT = $pdo->prepare("SELECT t.*, c.name as client_name, c.email as client_email FROM support_tickets t LEFT JOIN clients c ON t.client_id = c.id WHERE t.id = ?");
        $stmtT->execute([$ticketId]);
        $ticketCtx = $stmtT->fetch(PDO::FETCH_ASSOC);
        
        if ($ticketCtx) {
            $context = [
                'ticket' => $ticketCtx,
                'reply' => ['message' => $message, 'is_internal' => $isInternal],
                'client' => ['name' => $ticketCtx['client_name'], 'email' => $ticketCtx['client_email'], 'id' => $ticketCtx['client_id']]
            ];
            
            $event = ($userRole === 'client') ? 'ticket.replied_by_client' : 'ticket.replied_by_staff';
            triggerAutomation($event, $context);
        }
    }
    
    echo json_encode(['success' => true, 'reply_id' => $replyId]);
}

function updateTicketField($pdo, $userId, $userRole, $action) {
    if ($userRole !== 'admin') { http_response_code(403); exit; }
    global $chamadosScoped, $chamadosAllocatedProjectIds;

    $ticketId = (int) ($_POST['ticket_id'] ?? 0);

    if ($chamadosScoped) {
        $stmtProj = $pdo->prepare("SELECT project_id FROM support_tickets WHERE id = ?");
        $stmtProj->execute([$ticketId]);
        $projId = (int) $stmtProj->fetchColumn();
        if (!in_array($projId, $chamadosAllocatedProjectIds, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso negado']);
            return;
        }
    }

    $field = '';
    $value = '';
    $readableField = ''; // For chat log
    
    if ($action === 'update_status') {
        $field = 'status';
        $value = $_POST['status'];
        $readableField = 'Status';
    } elseif ($action === 'update_priority') {
        $field = 'priority';
        $value = $_POST['priority'];
        $readableField = 'Prioridade';
    } elseif ($action === 'assign') {
        $field = 'assigned_to';
        $value = $_POST['assigned_to'] ?: null;
        $readableField = 'Responsável';
    }
    
    if (!$ticketId || !$field) {
        echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
        return;
    }
    
    // Log System Event in Chat
    // Use [SISTEMA] prefix for frontend to style differently if needed
    $msg = "[SISTEMA] Alterou $readableField para: " . ($value ?: 'Ninguém');
    
    // Special handling for assignee name
    if($field === 'assigned_to' && $value) {
        $stmtU = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $stmtU->execute([$value]);
        $uName = $stmtU->fetchColumn();
        $msg = "[SISTEMA] Alterou Responsável para: $uName";
    }

    $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, user_id, message, is_internal, created_at) VALUES (?, ?, ?, 1, NOW())");
    $stmt->execute([$ticketId, $userId, $msg]);
    
    $stmt = $pdo->prepare("UPDATE support_tickets SET $field = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$value, $ticketId]);

    // Automation Trigger
    if (function_exists('triggerAutomation') && in_array($field, ['status', 'assigned_to'], true)) {
        $stmtT = $pdo->prepare("SELECT t.*, c.name as client_name, c.email as client_email FROM support_tickets t LEFT JOIN clients c ON t.client_id = c.id WHERE t.id = ?");
        $stmtT->execute([$ticketId]);
        $ticketCtx = $stmtT->fetch(PDO::FETCH_ASSOC);

        if ($ticketCtx) {
            $context = [
                'ticket' => $ticketCtx,
                'client' => ['name' => $ticketCtx['client_name'], 'email' => $ticketCtx['client_email'], 'id' => $ticketCtx['client_id']]
            ];

            if ($field === 'assigned_to' && $value) {
                triggerAutomation('ticket.assigned', $context);
            } elseif ($field === 'status') {
                triggerAutomation('ticket.status_changed', $context);
                if ($value === 'closed') {
                    triggerAutomation('ticket.closed', $context);
                }
            }
        }
    }

    echo json_encode(['success' => true]);
}

function convertToTask($pdo, $userId, $userRole) {
    if ($userRole !== 'admin') { http_response_code(403); exit; }
    global $chamadosScoped, $chamadosAllocatedProjectIds;

    $ticketId = (int) ($_POST['ticket_id'] ?? 0);

    // Get Ticket Data
    $stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE id = ?");
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) { echo json_encode(['success'=>false]); return; }

    if ($chamadosScoped && !in_array((int) ($ticket['project_id'] ?? 0), $chamadosAllocatedProjectIds, true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acesso negado']);
        return;
    }

    // Find Project (if any)
    $projectId = $ticket['project_id'];
    if (!$projectId && $ticket['client_id']) {
        $stmtP = $pdo->prepare("SELECT id FROM projects WHERE client_id = ? AND status = 'active' LIMIT 1");
        $stmtP->execute([$ticket['client_id']]);
        $projectId = $stmtP->fetchColumn();
    }
    
    // Create Task
    $desc = "Origem: Chamado #{$ticketId}\n\n" . $ticket['message'];
    $stmtT = $pdo->prepare("
        INSERT INTO project_tasks (project_id, title, description, priority, status, created_by, created_at)
        VALUES (?, ?, ?, ?, 'not_started', ?, NOW())
    ");
    $stmtT->execute([$projectId, $ticket['subject'], $desc, $ticket['priority'], $userId]);
    $taskId = $pdo->lastInsertId();
    
    // Close Ticket
    $pdo->prepare("UPDATE support_tickets SET status = 'closed', updated_at = NOW() WHERE id = ?")->execute([$ticketId]);
    
    // Log in Chat
    $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, user_id, message, is_internal, created_at) VALUES (?, ?, ?, 1, NOW())");
    $stmt->execute([$ticketId, $userId, "[SISTEMA] Ticket convertido na Tarefa #$taskId e Fechado"]);
    
    echo json_encode(['success' => true, 'task_id' => $taskId]);
}

function deleteTicket($pdo, $userId, $userRole) {
    if ($userRole !== 'admin') { http_response_code(403); exit; }
    global $chamadosScoped, $chamadosAllocatedProjectIds;

    $ticketId = (int) ($_POST['ticket_id'] ?? $_GET['id'] ?? 0);

    if (!$ticketId) {
        echo json_encode(['success' => false, 'message' => 'ID inválido']);
        return;
    }

    if ($chamadosScoped) {
        $stmtProj = $pdo->prepare("SELECT project_id FROM support_tickets WHERE id = ?");
        $stmtProj->execute([$ticketId]);
        $projId = (int) $stmtProj->fetchColumn();
        if (!in_array($projId, $chamadosAllocatedProjectIds, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso negado']);
            return;
        }
    }

    try {
        $pdo->beginTransaction();
        
        // 1. Apagar Anexos (Arquivos Físicos)
        $stmtA = $pdo->prepare("SELECT file_path FROM ticket_attachments WHERE ticket_id = ?");
        $stmtA->execute([$ticketId]);
        $attachments = $stmtA->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($attachments as $path) {
            $fullPath = __DIR__ . '/' . $path;
            if (file_exists($fullPath) && is_file($fullPath)) {
                unlink($fullPath);
            }
        }
        
        // 2. Apagar Registros do Banco
        $pdo->prepare("DELETE FROM ticket_attachments WHERE ticket_id = ?")->execute([$ticketId]);
        $pdo->prepare("DELETE FROM ticket_replies WHERE ticket_id = ?")->execute([$ticketId]);
        $pdo->prepare("DELETE FROM support_tickets WHERE id = ?")->execute([$ticketId]);
        
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Chamado deletado com sucesso']);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erro ao deletar: ' . $e->getMessage()]);
    }
}

function getStats($pdo, $userId, $userRole) {
    global $chamadosScoped, $chamadosAllocatedProjectIds;

    // Basic stats logic
    $where = "1=1";
    $params = [];

    if ($userRole === 'client') {
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE user_id = ?");
        $stmt->execute([$userId]);
        $clientId = $stmt->fetchColumn();
        if ($clientId) {
            $where .= " AND client_id = ?";
            $params[] = $clientId;
        }
    } elseif ($chamadosScoped) {
        if (empty($chamadosAllocatedProjectIds)) {
            echo json_encode(['success' => true, 'stats' => [
                'total' => 0, 'open' => 0, 'in_progress' => 0, 'waiting_client' => 0,
                'resolved' => 0, 'closed' => 0, 'overdue' => 0, 'solved_month' => 0
            ]]);
            return;
        }
        $where .= " AND project_id IN (" . implode(',', array_fill(0, count($chamadosAllocatedProjectIds), '?')) . ")";
        $params = array_merge($params, $chamadosAllocatedProjectIds);
    }

    // 1. Status Counts
    $sql = "SELECT status, COUNT(*) as count FROM support_tickets WHERE $where GROUP BY status";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // [status => count]
    
    // 2. Calculate Overdue (SLA > 48h and still open/in_progress)
    $sqlOverdue = "SELECT COUNT(*) FROM support_tickets 
                   WHERE $where 
                   AND status IN ('open', 'in_progress') 
                   AND last_reply_at < DATE_SUB(NOW(), INTERVAL 48 HOUR)";
    $stmtO = $pdo->prepare($sqlOverdue);
    $stmtO->execute($params);
    $overdue = $stmtO->fetchColumn();

    // 3. Solved This Month (Productivity)
    $sqlSolved = "SELECT COUNT(*) FROM support_tickets 
                  WHERE $where 
                  AND status = 'resolved' 
                  AND updated_at >= DATE_FORMAT(NOW(), '%Y-%m-01 00:00:00')";
    $stmtS = $pdo->prepare($sqlSolved);
    $stmtS->execute($params);
    $solvedMonth = $stmtS->fetchColumn();
    
    // Format output
    $total = array_sum($rows);
    $stats = [
        'total' => $total,
        'open' => (int)($rows['open'] ?? 0),
        'in_progress' => (int)($rows['in_progress'] ?? 0),
        'waiting_client' => (int)($rows['waiting_client'] ?? 0),
        'resolved' => (int)($rows['resolved'] ?? 0),
        'closed' => (int)($rows['closed'] ?? 0),
        'overdue' => (int)$overdue,
        'solved_month' => (int)$solvedMonth
    ];
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

function processAttachments($pdo, $ticketId, $replyId, $files, $userId) {
    if (!is_array($files['name'])) {
        // Normalize single file upload to array structure
        $files = [
            'name' => [$files['name']],
            'type' => [$files['type']],
            'tmp_name' => [$files['tmp_name']],
            'error' => [$files['error']],
            'size' => [$files['size']]
        ];
    }

    $uploadDir = __DIR__ . '/uploads/tickets/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    foreach ($files['name'] as $i => $name) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
        
        $tmp = $files['tmp_name'][$i];
        $size = $files['size'][$i];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        
        // Security Check
        if (in_array($ext, ['exe','php','bat','sh'])) continue; 
        
        $newName = uniqid('att_') . '.' . $ext;
        if (move_uploaded_file($tmp, $uploadDir . $newName)) {
            $stmt = $pdo->prepare("
                INSERT INTO ticket_attachments (ticket_id, reply_id, file_path, file_name, file_size, file_type, uploaded_by, uploaded_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$ticketId, $replyId, 'uploads/tickets/' . $newName, $name, $size, $ext, $userId]);
        }
    }
}
?>

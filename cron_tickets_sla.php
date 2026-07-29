<?php
// cron_tickets_sla.php - Automation for Ticket SLA and Auto-Close
// Run this hourly via Cron Job
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/notification_helper.php';
require_once __DIR__ . '/helpers/automation_helper.php';
require_once __DIR__ . '/classes/Logger.php';

header('Content-Type: application/json');

try {
    $pdo = Database::getInstance()->getConnection();
    $logger = new Logger($pdo);
    
    // ---------------------------------------------------------
    // 1. AUTO-CLOSE TICKETS IF CLIENT DOES NOT REPLY IN 48H
    // ---------------------------------------------------------
    // Criteria: Status is NOT closed/resolved, Last reply was by ADMIN (or support), and > 48h
    
    // First, identify admin users to distinguish last_reply_by
    $admins = $pdo->query("SELECT id FROM users WHERE role IN ('admin','support')")->fetchAll(PDO::FETCH_COLUMN);
    $adminIds = implode(',', $admins);
    
    if (empty($adminIds)) $adminIds = '0'; // Should not happen

    $limitDate = date('Y-m-d H:i:s', strtotime('-48 hours'));

    // Find tickets waiting for client > 48h
    // Assuming status might be 'waiting_client' OR inferring from last_reply_by
    $sql = "SELECT t.*, u.id as client_user_id, c.id as client_id_ctx, c.name as client_name, c.email as client_email
            FROM support_tickets t
            LEFT JOIN clients c ON t.client_id = c.id
            LEFT JOIN users u ON c.user_id = u.id
            WHERE t.status NOT IN ('closed', 'resolved')
            AND t.last_reply_at < ?
            AND t.last_reply_by IN ($adminIds)";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$limitDate]);
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $closedCount = 0;
    
    foreach ($candidates as $ticket) {
        // Close Ticket
        $update = $pdo->prepare("UPDATE support_tickets SET status = 'closed', updated_at = NOW() WHERE id = ?");
        $update->execute([$ticket['id']]);
        
        // Add closing note
        $note = "Ticket fechado automaticamente por inatividade (48h sem resposta). Caso precise, pode reabri-lo.";
        $insert = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, user_id, message, is_internal, created_at) VALUES (?, NULL, ?, 1, NOW())");
        $insert->execute([$ticket['id'], $note]);

        // Notify Client by Email
        if ($ticket['client_user_id']) {
            sendNotification(
                $ticket['client_user_id'], 
                'Chamado Encerrado', 
                "Seu chamado #{$ticket['id']} foi encerrado por falta de interação.", 
                'info'
            );
            
            // Simulating email send (replace with Mailer logic)
            // mail($clientEmail, "Chamado Encerrado #{$ticket['id']}", $note);
        }
        
        $logger->log('info', 'TICKET_AUTOCLOSE', "Ticket #{$ticket['id']} closed automatically.");

        if (function_exists('triggerAutomation')) {
            triggerAutomation('ticket.closed', [
                'ticket' => $ticket,
                'client' => ['id' => $ticket['client_id_ctx'], 'name' => $ticket['client_name'], 'email' => $ticket['client_email']]
            ]);
        }

        $closedCount++;
    }

    // ---------------------------------------------------------
    // 2. ALERT ADMIN IF TICKET OPEN > 48H (SLA BREACH)
    // ---------------------------------------------------------
    // Criteria: Status is 'open' or 'in_progress', Last reply was by CLIENT (or null/new), and > 48h
    
    $sqlSla = "SELECT t.* 
               FROM support_tickets t
               WHERE t.status IN ('open', 'in_progress') 
               AND t.last_reply_at < ? 
               AND (t.last_reply_by NOT IN ($adminIds) OR t.last_reply_by IS NULL)";
               
    $stmtSla = $pdo->prepare($sqlSla);
    $stmtSla->execute([$limitDate]);
    $slaBreaches = $stmtSla->fetchAll(PDO::FETCH_ASSOC);
    
    $notifiedCount = 0;
    
    foreach ($slaBreaches as $ticket) {
        $msg = "ALERTA SLA: O chamado #{$ticket['id']} está pendente há mais de 48h!";
        
        // Notify Assigned User
        if ($ticket['assigned_to']) {
            sendNotification($ticket['assigned_to'], 'SLA Vencido', $msg, 'error');
        }
        
        // Notify Admins
        foreach ($admins as $adminId) {
            // Avoid duplicate notification if admin is assigned
            if ($adminId != $ticket['assigned_to']) {
                sendNotification($adminId, 'SLA Vencido', $msg, 'error');
            }
        }
        
        $notifiedCount++;
    }

    echo json_encode([
        'status' => 'success', 
        'auto_closed' => $closedCount, 
        'sla_alerts' => $notifiedCount
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

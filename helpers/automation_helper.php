<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/EmailQueueService.php';
require_once __DIR__ . '/../classes/EmailTemplateRenderer.php';

if (!function_exists('triggerAutomation')) {
    /**
     * Dispara automações configuradas para um determinado evento via EmailQueueService.
     * Retorna true se alguma automação foi acionada.
     */
    function triggerAutomation($eventCode, $context = []) {
        try {
            $pdo = Database::getInstance()->getConnection();
            
            // 1. Buscar automações ativas para o evento
            $stmt = $pdo->prepare("SELECT * FROM email_automations WHERE event_code = ? AND is_active = 1");
            $stmt->execute([$eventCode]);
            $automations = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($automations)) {
                return false;
            }
            
            $queueService = new EmailQueueService($pdo);
            $renderer = new EmailTemplateRenderer();
            $triggeredCount = 0;
            
            foreach ($automations as $auto) {
                // 2. Buscar Template
                $stmt = $pdo->prepare("SELECT * FROM email_templates WHERE id = ?");
                $stmt->execute([$auto['template_id']]);
                $template = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$template) continue;
                
                // 3. Determinar destinatários
                $recipients = [];
                $targets = json_decode($auto['recipients_json'] ?? '{"to":["client"]}', true);
                if (!isset($targets['to'])) $targets['to'] = ['client'];
                
                foreach ($targets['to'] as $targetType) {
                    if ($targetType === 'client') {
                        // Logic for client email
                        if (!empty($context['email'])) $recipients[] = $context['email'];
                        elseif (!empty($context['client']['email'])) $recipients[] = $context['client']['email'];
                        elseif (!empty($context['user']['email'])) $recipients[] = $context['user']['email'];
                    }
                    elseif ($targetType === 'admin') {
                        // Fetch all admins
                        $admins = $pdo->query("SELECT email FROM users WHERE role IN ('admin','manager') AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
                        foreach ($admins as $email) if ($email) $recipients[] = $email;
                    }
                    elseif ($targetType === 'responsavel') {
                        // Fetch assigned staff
                        if (!empty($context['ticket']['assigned_to'])) {
                            $stmtUser = $pdo->prepare("SELECT email FROM users WHERE id = ?");
                            $stmtUser->execute([$context['ticket']['assigned_to']]);
                            $email = $stmtUser->fetchColumn();
                            if ($email) $recipients[] = $email;
                        }
                    }
                }
                
                $recipients = array_unique(array_filter($recipients));
                if (empty($recipients)) continue;
                
                // 4. Renderizar e Enfileirar para CADA destinatário (indivudualmente para evitar vazamento de dados em TO field)
                foreach ($recipients as $toEmail) {
                    $rendered = $renderer->render($template, $context);
                    
                    $queueService->enqueue([
                        'event_code' => $eventCode,
                        'automation_id' => $auto['id'],
                        'template_id' => $auto['template_id'],
                        'client_id' => $context['client']['id'] ?? ($context['client_id'] ?? null),
                        'to' => [trim($toEmail)],
                        'subject' => $rendered['subject'],
                        'html' => $rendered['html'],
                        'text' => $rendered['text'],
                        'scheduled_at' => ($auto['delay_minutes'] > 0) ? date('Y-m-d H:i:s', strtotime("+{$auto['delay_minutes']} minutes")) : date('Y-m-d H:i:s'),
                        'payload' => $context
                    ]);
                    $triggeredCount++;
                }
            }
            
            // Process immediately if triggered (UX improvement)
            if ($triggeredCount > 0) {
                try {
                    $queueService->processQueue(3); // Try to send up to 3 emails immediately
                } catch(Exception $e) { error_log('Immediate process error: '.$e->getMessage()); }
            }
            
            return $triggeredCount > 0;
        } catch (Exception $e) {
            error_log("triggerAutomation Error: " . $e->getMessage());
            return false;
        }
    }
}
?>

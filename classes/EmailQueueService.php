<?php

require_once __DIR__ . '/EmailTemplateRenderer.php';
require_once __DIR__ . '/MailSender.php';

class EmailQueueService {
    private $pdo;
    private $renderer;
    private $mailer;

    public function __construct(PDO $pdo, EmailTemplateRenderer $renderer = null, MailSender $mailer = null) {
        $this->pdo = $pdo;
        $this->renderer = $renderer ?: new EmailTemplateRenderer();
        $this->mailer = $mailer ?: new MailSender();
    }

    public function enqueue(array $data) {
        $stmt = $this->pdo->prepare("INSERT INTO email_queue (
            event_code, automation_id, template_id, client_id, project_id, ticket_id, invoice_id,
            to_emails, cc_emails, bcc_emails, subject, body_html, body_text, payload_json,
            status, attempts, max_attempts, scheduled_at, created_at, updated_at
        ) VALUES (
            :event_code, :automation_id, :template_id, :client_id, :project_id, :ticket_id, :invoice_id,
            :to_emails, :cc_emails, :bcc_emails, :subject, :body_html, :body_text, :payload_json,
            'pending', 0, :max_attempts, :scheduled_at, NOW(), NOW()
        )");

        $stmt->execute([
            'event_code'   => $data['event_code'] ?? null,
            'automation_id'=> $data['automation_id'] ?? null,
            'template_id'  => $data['template_id'] ?? null,
            'client_id'    => $data['client_id'] ?? null,
            'project_id'   => $data['project_id'] ?? null,
            'ticket_id'    => $data['ticket_id'] ?? null,
            'invoice_id'   => $data['invoice_id'] ?? null,
            'to_emails'    => implode(',', $data['to'] ?? []),
            'cc_emails'    => implode(',', $data['cc'] ?? []),
            'bcc_emails'   => implode(',', $data['bcc'] ?? []),
            'subject'      => $data['subject'] ?? null,
            'body_html'    => $data['html'] ?? null,
            'body_text'    => $data['text'] ?? null,
            'payload_json' => !empty($data['payload']) ? json_encode($data['payload']) : null,
            'max_attempts' => (int)($data['max_attempts'] ?? 3),
            'scheduled_at' => $data['scheduled_at'] ?? date('Y-m-d H:i:s')
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function processQueue($limit = 20) {
        $stmt = $this->pdo->prepare("SELECT * FROM email_queue
            WHERE status = 'pending' AND (scheduled_at IS NULL OR scheduled_at <= NOW())
            ORDER BY created_at ASC
            LIMIT {$limit}");
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($items as $item) {
            $this->processItem($item);
        }

        return count($items);
    }

    private function processItem(array $item) {
        $queueId = (int)$item['id'];

        $update = $this->pdo->prepare("UPDATE email_queue SET status = 'sending', attempts = attempts + 1, updated_at = NOW() WHERE id = ?");
        $update->execute([$queueId]);
        
        // 1. Create Log Entry (Sending)
        $logId = 0;
        try {
            $stmt = $this->pdo->prepare("INSERT INTO email_logs (queue_id, event_code, template_id, to_emails, cc_emails, bcc_emails, subject, body_html, body_text, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'sent', NOW())");
            $stmt->execute([
                $queueId,
                $item['event_code'] ?? null,
                $item['template_id'] ?? null,
                $item['to_emails'] ?? null,
                $item['cc_emails'] ?? null,
                $item['bcc_emails'] ?? null,
                $item['subject'] ?? null,
                $item['body_html'] ?? null,
                $item['body_text'] ?? null
            ]);
            $logId = $this->pdo->lastInsertId();
        } catch (Exception $e) {
            error_log('EmailQueueService log insert error: ' . $e->getMessage());
        }

        $message = [
            'to'      => $this->splitEmails($item['to_emails']),
            'cc'      => $this->splitEmails($item['cc_emails']),
            'bcc'     => $this->splitEmails($item['bcc_emails']),
            'subject' => $item['subject'] ?? '',
            'html'    => $item['body_html'] ?? '',
            'text'    => $item['body_text'] ?? ''
        ];
        
        // 2. Inject Tracking Pixel
        if ($logId && !empty($message['html'])) {
            $pixelUrl = "https://painel.3pixeldesign.com.br/track_email.php?id=$logId";
            $pixelTag = '<img src="' . $pixelUrl . '" width="1" height="1" style="display:none;" alt="" />';
            if (stripos($message['html'], '</body>') !== false) {
                $message['html'] = str_ireplace('</body>', $pixelTag . '</body>', $message['html']);
            } else {
                $message['html'] .= $pixelTag;
            }
        }

        // 3. Send
        $result = $this->mailer->send($message);

        // 4. Update Queue & Log
        if (!empty($result['success'])) {
            $stmt = $this->pdo->prepare("UPDATE email_queue SET status = 'sent', sent_at = NOW(), updated_at = NOW() WHERE id = ?");
            $stmt->execute([$queueId]);
            
            if ($logId) {
                $this->pdo->prepare("UPDATE email_logs SET status = 'sent', sent_at = NOW() WHERE id = ?")->execute([$logId]);
            }
        } else {
            $error = $result['error'] ?? 'Falha desconhecida';
            $attempts = (int)$item['attempts'] + 1;
            $maxAttempts = (int)$item['max_attempts'];
            if ($attempts >= $maxAttempts) {
                $stmt = $this->pdo->prepare("UPDATE email_queue SET status = 'failed', last_error = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$error, $queueId]);
            } else {
                $stmt = $this->pdo->prepare("UPDATE email_queue SET status = 'pending', last_error = ?, scheduled_at = DATE_ADD(NOW(), INTERVAL 5 MINUTE), updated_at = NOW() WHERE id = ?");
                $stmt->execute([$error, $queueId]);
            }
            
            if ($logId) {
                $this->pdo->prepare("UPDATE email_logs SET status = 'failed', error_message = ?, sent_at = NOW() WHERE id = ?")->execute([$error, $logId]);
            }
        }
    }

    private function splitEmails($value) {
        if (!$value) {
            return [];
        }
        $parts = array_map('trim', explode(',', $value));
        return array_values(array_filter($parts));
    }
}

?>

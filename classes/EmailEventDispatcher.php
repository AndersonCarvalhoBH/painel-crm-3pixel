<?php

require_once __DIR__ . '/EmailTemplateRenderer.php';
require_once __DIR__ . '/EmailQueueService.php';

class EmailEventDispatcher {
    private $pdo;
    private $renderer;
    private $queueService;
    private $adminEmailsCache = null;

    public function __construct(PDO $pdo, EmailTemplateRenderer $renderer = null, EmailQueueService $queueService = null) {
        $this->pdo = $pdo;
        $this->renderer = $renderer ?: new EmailTemplateRenderer();
        $this->queueService = $queueService ?: new EmailQueueService($pdo, $this->renderer);
    }

    public function dispatch($eventCode, array $context = []) {
        $stmt = $this->pdo->prepare("SELECT a.*, t.subject, t.body_html, t.body_text
            FROM email_automations a
            INNER JOIN email_templates t ON t.id = a.template_id
            WHERE a.event_code = ? AND a.is_active = 1 AND t.status = 'published'");
        $stmt->execute([$eventCode]);
        $automations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$automations) {
            return 0;
        }

        $context = $this->hydrateContext($context);

        $queued = 0;
        foreach ($automations as $automation) {
            if (!$this->checkConditions($automation['conditions_json'] ?? null, $context)) {
                continue;
            }

            $recipients = $this->resolveRecipients($automation['recipients_json'] ?? null, $context);
            if (empty($recipients['to'])) {
                continue;
            }

            $rendered = $this->renderer->render([
                'subject' => $automation['subject'] ?? '',
                'body_html' => $automation['body_html'] ?? '',
                'body_text' => $automation['body_text'] ?? ''
            ], $context);

            $delay = (int)($automation['delay_minutes'] ?? 0);
            $scheduledAt = $delay > 0 ? date('Y-m-d H:i:s', time() + ($delay * 60)) : date('Y-m-d H:i:s');

            $this->queueService->enqueue([
                'event_code' => $eventCode,
                'automation_id' => $automation['id'],
                'template_id' => $automation['template_id'],
                'client_id' => $context['cliente']['id'] ?? null,
                'project_id' => $context['projeto']['id'] ?? null,
                'ticket_id' => $context['ticket']['id'] ?? null,
                'invoice_id' => $context['fatura']['id'] ?? null,
                'to' => $recipients['to'],
                'cc' => $recipients['cc'],
                'bcc' => $recipients['bcc'],
                'subject' => $rendered['subject'],
                'html' => $rendered['html'],
                'text' => $rendered['text'],
                'payload' => $context,
                'max_attempts' => (int)($automation['max_attempts'] ?? 3),
                'scheduled_at' => $scheduledAt
            ]);
            $queued++;
        }

        return $queued;
    }

    private function hydrateContext(array $context) {
        // 1. Load System Settings (Global Context)
        try {
            $stmt = $this->pdo->query("SELECT setting_key, setting_value FROM app_settings");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                // Injeta diretamente no contexto raiz, ex: {{company_name}}
                $context[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            // Se falhar o load, seguimos sem settings
        }

        // 2. Load Client/Lead Data if ID is present
        if (empty($context['cliente'])) {
            if (!empty($context['client_id'])) {
                $stmt = $this->pdo->prepare("SELECT id, name, email FROM clients WHERE id = ?");
                $stmt->execute([$context['client_id']]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $context['cliente'] = [
                        'id' => $row['id'],
                        'nome' => $row['name'],
                        'email' => $row['email']
                    ];
                }
            } elseif (!empty($context['lead_id'])) {
                $stmt = $this->pdo->prepare("SELECT id, name, email FROM leads WHERE id = ?");
                $stmt->execute([$context['lead_id']]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $context['cliente'] = [
                        'id' => $row['id'],
                        'nome' => $row['name'],
                        'email' => $row['email'],
                        'is_lead' => true
                    ];
                }
            }
        }
        return $context;
    }

    private function resolveRecipients($json, array $context) {
        $config = [];
        if ($json) {
            $config = json_decode($json, true);
        }
        $config = is_array($config) ? $config : [];

        $to = $this->resolveRecipientGroup($config['to'] ?? [], $context);
        $cc = $this->resolveRecipientGroup($config['cc'] ?? [], $context);
        $bcc = $this->resolveRecipientGroup($config['bcc'] ?? [], $context);

        if (!empty($config['custom_to']) && is_array($config['custom_to'])) {
            $to = array_merge($to, $config['custom_to']);
        }
        if (!empty($config['custom_cc']) && is_array($config['custom_cc'])) {
            $cc = array_merge($cc, $config['custom_cc']);
        }
        if (!empty($config['custom_bcc']) && is_array($config['custom_bcc'])) {
            $bcc = array_merge($bcc, $config['custom_bcc']);
        }

        return [
            'to' => $this->uniqueEmails($to),
            'cc' => $this->uniqueEmails($cc),
            'bcc' => $this->uniqueEmails($bcc)
        ];
    }

    private function resolveRecipientGroup($targets, array $context) {
        $emails = [];
        foreach ((array)$targets as $target) {
            if ($target === 'client' && !empty($context['cliente']['email'])) {
                $emails[] = $context['cliente']['email'];
            } elseif ($target === 'admin') {
                $emails = array_merge($emails, $this->getAdminEmails());
            } elseif ($target === 'responsavel') {
                $email = $context['responsavel']['email'] ?? null;
                if ($email) {
                    $emails[] = $email;
                }
            }
        }
        return $emails;
    }

    private function getAdminEmails() {
        if ($this->adminEmailsCache !== null) {
            return $this->adminEmailsCache;
        }
        $stmt = $this->pdo->query("SELECT email FROM users WHERE role = 'admin' AND status = 'active'");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $emails = [];
        foreach ($rows as $row) {
            if (!empty($row['email'])) {
                $emails[] = $row['email'];
            }
        }
        $this->adminEmailsCache = $emails;
        return $emails;
    }

    private function checkConditions($json, array $context) {
        if (!$json) {
            return true;
        }
        $rules = json_decode($json, true);
        if (!is_array($rules) || empty($rules)) {
            return true;
        }
        foreach ($rules as $rule) {
            $field = $rule['field'] ?? '';
            $operator = $rule['operator'] ?? 'equals';
            $value = $rule['value'] ?? null;
            $current = $this->resolvePath($context, $field);
            if (!$this->evaluateRule($current, $operator, $value)) {
                return false;
            }
        }
        return true;
    }

    private function evaluateRule($current, $operator, $value) {
        switch ($operator) {
            case 'equals':
                return (string)$current === (string)$value;
            case 'not_equals':
                return (string)$current !== (string)$value;
            case 'contains':
                return strpos((string)$current, (string)$value) !== false;
            default:
                return true;
        }
    }

    private function resolvePath(array $context, $path) {
        if (!$path) {
            return null;
        }
        $parts = explode('.', $path);
        $current = $context;
        foreach ($parts as $part) {
            if (is_array($current) && array_key_exists($part, $current)) {
                $current = $current[$part];
                continue;
            }
            return null;
        }
        return $current;
    }

    private function uniqueEmails(array $list) {
        $clean = [];
        foreach ($list as $email) {
            $email = trim((string)$email);
            if ($email !== '') {
                $clean[] = $email;
            }
        }
        return array_values(array_unique($clean));
    }
}

?>

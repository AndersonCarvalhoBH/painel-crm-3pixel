<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailSender {
    private $smtpConfig;

    public function __construct(array $smtpConfig = []) {
        $this->smtpConfig = $smtpConfig;
    }

    public function send(array $message) {
        try {
            $mailer = $this->buildMailer();
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }

        $to = $message['to'] ?? [];
        $cc = $message['cc'] ?? [];
        $bcc = $message['bcc'] ?? [];

        foreach ($to as $email) {
            $mailer->addAddress($email);
        }
        foreach ($cc as $email) {
            $mailer->addCC($email);
        }
        foreach ($bcc as $email) {
            $mailer->addBCC($email);
        }

        $mailer->Subject = $message['subject'] ?? '';
        $mailer->Body = $message['html'] ?? '';
        $mailer->AltBody = $message['text'] ?? '';
        $mailer->isHTML(true);

        try {
            $mailer->send();
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $mailer->ErrorInfo ?: $e->getMessage()];
        }
    }

    private function buildMailer() {
        if (!class_exists(PHPMailer::class)) {
            $autoload = __DIR__ . '/../vendor/autoload.php';
            if (file_exists($autoload)) {
                require_once $autoload;
            }
        }

        if (!class_exists(PHPMailer::class)) {
            throw new Exception('PHPMailer nao instalado');
        }

        $mailer = new PHPMailer(true);
        $mailer->CharSet = 'UTF-8';

        // 1. Tentar carregar do banco de dados (Prioridade Máxima)
        $dbConfig = $this->loadFromDatabase();

        // 2. Usar config passada no construtor ou do banco
        $host = $this->smtpConfig['host'] ?? $dbConfig['host'] ?? (getenv('SMTP_HOST') ?: '');
        $port = $this->smtpConfig['port'] ?? $dbConfig['port'] ?? (getenv('SMTP_PORT') ?: '');
        $user = $this->smtpConfig['user'] ?? $dbConfig['user'] ?? (getenv('SMTP_USER') ?: '');
        $pass = $this->smtpConfig['pass'] ?? $dbConfig['pass'] ?? (getenv('SMTP_PASS') ?: '');
        $secure = $this->smtpConfig['secure'] ?? $dbConfig['secure'] ?? (getenv('SMTP_SECURE') ?: '');
        $fromEmail = $this->smtpConfig['from_email'] ?? $dbConfig['from_email'] ?? (getenv('SMTP_FROM_EMAIL') ?: '');
        $fromName = $this->smtpConfig['from_name'] ?? $dbConfig['from_name'] ?? (getenv('SMTP_FROM_NAME') ?: '');
        $replyTo = $this->smtpConfig['reply_to'] ?? $dbConfig['reply_to'] ?? (getenv('SMTP_REPLY_TO') ?: '');

        // 3. Fallback para config/smtp.php se ainda estiver vazio
        if (empty($host) || empty($user) || empty($pass) || empty($fromEmail)) {
            if (!function_exists('loadSmtpConfig')) {
                $smtpConfigFile = __DIR__ . '/../config/smtp.php';
                if (file_exists($smtpConfigFile)) {
                    require_once $smtpConfigFile;
                }
            }
            if (function_exists('loadSmtpConfig')) {
                $cfg = loadSmtpConfig();
                $host = $host ?: ($cfg['host'] ?? '');
                $port = $port ?: ($cfg['port'] ?? '');
                $user = $user ?: ($cfg['user'] ?? '');
                $pass = $pass ?: ($cfg['pass'] ?? '');
                $secure = $secure ?: ($cfg['secure'] ?? '');
                $fromEmail = $fromEmail ?: ($cfg['from_email'] ?? '');
                $fromName = $fromName ?: ($cfg['from_name'] ?? '');
                $replyTo = $replyTo ?: ($cfg['reply_to'] ?? '');
            }
        }

        if (!$host) {
            throw new Exception('SMTP_HOST nao configurado');
        }

        $mailer->isSMTP();
        $mailer->Host = $host;
        $mailer->Port = $port ? (int)$port : 587;
        $mailer->SMTPAuth = true;
        $mailer->Username = $user;
        $mailer->Password = $pass;
        if (!empty($secure) && $secure !== 'none') {
            $mailer->SMTPSecure = $secure;
        }

        $mailer->setFrom($fromEmail ?: $user, $fromName ?: 'CRM');
        if (!empty($replyTo)) {
            $mailer->addReplyTo($replyTo);
        }

        return $mailer;
    }

    private function loadFromDatabase() {
        try {
            if (!class_exists('Database')) {
                $dbFile = __DIR__ . '/../config/database.php';
                if (file_exists($dbFile)) require_once $dbFile;
            }
            if (class_exists('Database')) {
                $pdo = Database::getInstance()->getConnection();
                $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key LIKE 'smtp.%'");
                $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                $config = [];
                foreach($rows as $k => $v) {
                    $config[str_replace('smtp.', '', $k)] = $v;
                }
                return $config;
            }
        } catch (Exception $e) {
            // Ignore DB errors
        }
        return [];
    }
}
?>

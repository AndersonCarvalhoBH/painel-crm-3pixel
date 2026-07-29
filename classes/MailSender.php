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

        // 1. Config passada explicitamente no construtor (maior prioridade — uso pontual/teste)
        // 2. loadSmtpConfig() (config/smtp.php) é a fonte única de verdade: banco de dados
        //    (app_settings, salvo pela tela de Configurações) > .env > config/smtp.json
        if (!function_exists('loadSmtpConfig')) {
            $smtpConfigFile = __DIR__ . '/../config/smtp.php';
            if (file_exists($smtpConfigFile)) {
                require_once $smtpConfigFile;
            }
        }
        $cfg = function_exists('loadSmtpConfig') ? loadSmtpConfig() : [];

        $host = $this->smtpConfig['host'] ?? $cfg['host'] ?? '';
        $port = $this->smtpConfig['port'] ?? $cfg['port'] ?? '';
        $user = $this->smtpConfig['user'] ?? $cfg['user'] ?? '';
        $pass = $this->smtpConfig['pass'] ?? $cfg['pass'] ?? '';
        $secure = $this->smtpConfig['secure'] ?? $cfg['secure'] ?? '';
        $fromEmail = $this->smtpConfig['from_email'] ?? $cfg['from_email'] ?? '';
        $fromName = $this->smtpConfig['from_name'] ?? $cfg['from_name'] ?? '';
        $replyTo = $this->smtpConfig['reply_to'] ?? $cfg['reply_to'] ?? '';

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
}
?>

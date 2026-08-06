<?php
/**
 * Diagnostico READ-ONLY-ish: mostra a config de SMTP em uso (sem revelar a senha)
 * e reenvia o e-mail de teste capturando o dialogo COMPLETO com o servidor SMTP
 * (SMTPDebug), pra entender por que "enviado com sucesso" nao chega na caixa de
 * entrada nem no spam. Rodar uma vez, logado como admin, pelo navegador.
 */

session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/smtp.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Acesso negado. Faca login no painel como admin e abra esta pagina pelo navegador.\n";
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

$cfg = loadSmtpConfig();

echo "=== Config SMTP em uso (sem a senha) ===\n";
echo "host: {$cfg['host']}\n";
echo "port: {$cfg['port']}\n";
echo "secure: {$cfg['secure']}\n";
echo "user: {$cfg['user']}\n";
echo "pass: " . (empty($cfg['pass']) ? '(VAZIA)' : '(preenchida, ' . strlen($cfg['pass']) . ' caracteres)') . "\n";
echo "from_email: {$cfg['from_email']}\n";
echo "from_name: {$cfg['from_name']}\n";
echo "reply_to: {$cfg['reply_to']}\n";
echo "\n";

if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
    $autoload = __DIR__ . '/vendor/autoload.php';
    if (file_exists($autoload)) require_once $autoload;
}

if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
    echo "ERRO: PHPMailer nao encontrado (vendor/autoload.php).\n";
    exit;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

$destino = 'andersondesigner@gmail.com';

$debugLog = [];
$mailer = new PHPMailer(true);
$mailer->CharSet = 'UTF-8';
$mailer->isSMTP();
$mailer->Host = $cfg['host'];
$mailer->Port = $cfg['port'] ? (int) $cfg['port'] : 587;
$mailer->SMTPAuth = true;
$mailer->Username = $cfg['user'];
$mailer->Password = $cfg['pass'];
if (!empty($cfg['secure']) && $cfg['secure'] !== 'none') {
    $mailer->SMTPSecure = $cfg['secure'];
}
$mailer->setFrom($cfg['from_email'] ?: $cfg['user'], $cfg['from_name'] ?: 'CRM');
if (!empty($cfg['reply_to'])) {
    $mailer->addReplyTo($cfg['reply_to']);
}
$mailer->addAddress($destino);
$mailer->Subject = '[DIAG SMTP] Teste de entrega — 3 Pixel Design';
$mailer->Body = '<p>Teste de diagnostico de entrega — ' . date('d/m/Y H:i:s') . '</p>';
$mailer->isHTML(true);

$mailer->SMTPDebug = SMTP::DEBUG_CONNECTION; // captura o dialogo completo
$mailer->Debugoutput = function ($str, $level) use (&$debugLog) {
    $debugLog[] = trim($str);
};

echo "=== Enviando com debug ligado ===\n";
try {
    $ok = $mailer->send();
    echo $ok ? "RESULTADO: send() retornou true\n\n" : "RESULTADO: send() retornou false\n\n";
} catch (Throwable $e) {
    echo "RESULTADO: excecao — " . $e->getMessage() . "\n\n";
}

echo "=== Dialogo SMTP completo ===\n";
echo implode("\n", $debugLog) . "\n\n";

echo "=== ErrorInfo do PHPMailer ===\n";
echo ($mailer->ErrorInfo ?: '(vazio)') . "\n";

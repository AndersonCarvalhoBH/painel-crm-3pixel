<?php
/**
 * Diagnostico READ-ONLY: consulta a API do Resend pra ver o status real de
 * entrega de uma mensagem especifica (por id) e lista os dominios
 * verificados na conta. Usa a mesma senha SMTP (que no Resend E a API key)
 * ja configurada no sistema — nao expoe a chave em lugar nenhum.
 *
 * Uso: diag_resend_status.php?id=976d5e9a-057e-4549-8e17-9014e34c6cb4
 */

session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/smtp.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Acesso negado.\n";
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

$cfg = loadSmtpConfig();
$apiKey = $cfg['pass'] ?? ''; // No Resend, a senha SMTP É a API key.

if (empty($apiKey)) {
    echo "ERRO: nao consegui carregar a senha SMTP (API key do Resend) da config.\n";
    exit;
}

function resendApiGet(string $path, string $apiKey): array {
    $ch = curl_init("https://api.resend.com{$path}");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return ['code' => $code, 'body' => $res, 'error' => $err];
}

$emailId = $_GET['id'] ?? '976d5e9a-057e-4549-8e17-9014e34c6cb4';

echo "=== Status da mensagem {$emailId} (API Resend) ===\n";
$r = resendApiGet("/emails/{$emailId}", $apiKey);
echo "HTTP {$r['code']}\n";
if ($r['error']) {
    echo "Erro curl: {$r['error']}\n";
}
if ($r['body']) {
    $decoded = json_decode($r['body'], true);
    echo json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
}

echo "\n=== Dominios verificados na conta Resend ===\n";
$d = resendApiGet("/domains", $apiKey);
echo "HTTP {$d['code']}\n";
if ($d['body']) {
    $decoded = json_decode($d['body'], true);
    if (isset($decoded['data']) && is_array($decoded['data'])) {
        foreach ($decoded['data'] as $dom) {
            echo "  - {$dom['name']} | status={$dom['status']} | region=" . ($dom['region'] ?? '-') . "\n";
        }
    } else {
        echo json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    }
}

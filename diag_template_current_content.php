<?php
/**
 * Diagnostico READ-ONLY: mostra o conteudo EXATO gravado agora em
 * email_templates para o template "Boas-vindas - Cliente" (id=22 /
 * key=client_welcome_client), pra confirmar se apply_welcome_email_template.php
 * realmente gravou o texto esperado ou se o problema e outra coisa
 * (cache do navegador, outro template com nome parecido, etc.).
 */

session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Acesso negado.\n";
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

try {
    $pdo = Database::getInstance()->getConnection();

    echo "=== TODOS os templates que casam com 'Boas-vindas'/'welcome' ===\n";
    $stmt = $pdo->prepare("SELECT id, template_key, name, status, updated_at FROM email_templates WHERE name LIKE ? OR template_key LIKE ? ORDER BY id");
    $stmt->execute(['%Boas-vindas%', '%welcome%']);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        echo "  #{$r['id']} key={$r['template_key']} \"{$r['name']}\" status={$r['status']} updated_at={$r['updated_at']}\n";
    }

    echo "\n=== Conteudo completo do #22 ===\n";
    $stmt = $pdo->prepare("SELECT id, subject, body_html, updated_at FROM email_templates WHERE id = 22");
    $stmt->execute();
    $tpl = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tpl) {
        echo "Template #22 nao encontrado.\n";
        exit;
    }

    echo "updated_at: {$tpl['updated_at']}\n";
    echo "subject: {$tpl['subject']}\n";
    echo "tamanho do body_html: " . strlen($tpl['body_html']) . " caracteres\n";
    echo "contem 'Definir minha senha e acessar': " . (strpos($tpl['body_html'], 'Definir minha senha e acessar') !== false ? 'SIM' : 'nao') . "\n";
    echo "contem 'Acessar o Painel': " . (strpos($tpl['body_html'], 'Acessar o Painel') !== false ? 'SIM' : 'nao') . "\n";
    echo "contem '{{password}}': " . (strpos($tpl['body_html'], '{{password}}') !== false ? 'SIM (!!)' : 'nao') . "\n";
    echo "contem '{{set_password_link}}': " . (strpos($tpl['body_html'], '{{set_password_link}}') !== false ? 'SIM' : 'nao') . "\n";
    echo "contem '{{email}}' solto: " . (strpos($tpl['body_html'], '{{email}}') !== false ? 'SIM (!!)' : 'nao') . "\n";
    echo "contem '{{cliente.email}}': " . (strpos($tpl['body_html'], '{{cliente.email}}') !== false ? 'SIM' : 'nao') . "\n";
    echo "contem <!DOCTYPE: " . (stripos($tpl['body_html'], '<!DOCTYPE') !== false ? 'SIM' : 'nao') . "\n";

    echo "\n=== body_html COMPLETO (bruto) ===\n";
    echo $tpl['body_html'] . "\n";
} catch (Throwable $e) {
    echo "ERRO: " . $e->getMessage() . "\n";
}

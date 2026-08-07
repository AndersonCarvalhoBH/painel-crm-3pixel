<?php
/**
 * Auto-limpeza: apaga do servidor os scripts pontuais de diagnostico/migracao
 * criados durante o trabalho do e-mail de boas-vindas (ja cumpriram a
 * funcao: template aplicado, colunas criadas, campanha enviada e
 * confirmada). Apaga a si mesmo por ultimo.
 *
 * Rodar uma vez, logado como admin, pelo navegador.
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

$files = [
    'apply_welcome_email_template.php',
    'diag_asaas_subscription_id.php',
    'diag_client_billing_state.php',
    'diag_email_delivery.php',
    'diag_email_events.php',
    'diag_resend_status.php',
    'diag_template_current_content.php',
    'fix_clients_asaas_columns.php',
    'fix_projects_development_value_column.php',
    'fix_users_reset_token_columns.php',
    'send_test_client_invite_email.php',
    'send_welcome_all_clients.php',
    'test_send_welcome_client39.php',
];

echo "=== Limpando scripts pontuais do e-mail de boas-vindas ===\n\n";

foreach ($files as $f) {
    $path = __DIR__ . '/' . $f;
    if (!file_exists($path)) {
        echo "JA SUMIU - {$f}\n";
        continue;
    }
    if (@unlink($path)) {
        echo "APAGADO  - {$f}\n";
    } else {
        echo "FALHOU   - {$f} (sem permissao?)\n";
    }
}

echo "\nApagando a si mesmo (cleanup_welcome_email_scripts.php)...\n";
@unlink(__FILE__);
echo "Feito. Se ainda aparecer no diretorio, apague manualmente pelo FTP.\n";

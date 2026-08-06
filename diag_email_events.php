<?php
/**
 * Diagnostico READ-ONLY: lista email_events, email_templates e email_automations
 * pra saber o que ja existe antes de criar o evento/template de boas-vindas.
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

    echo "=== email_events ===\n";
    $stmt = $pdo->query("SELECT code, name, category, is_active FROM email_events ORDER BY category, name");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        echo "  [{$r['category']}] {$r['code']} — {$r['name']}" . ($r['is_active'] ? '' : ' (inativo)') . "\n";
    }

    echo "\n=== email_templates ===\n";
    $stmt = $pdo->query("SELECT id, name, subject, is_active FROM email_templates ORDER BY id");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        echo "  #{$r['id']} {$r['name']} — assunto: \"{$r['subject']}\"" . (isset($r['is_active']) && !$r['is_active'] ? ' (inativo)' : '') . "\n";
    }

    echo "\n=== email_automations ===\n";
    $stmt = $pdo->query("SELECT id, event_code, template_id, is_active FROM email_automations ORDER BY id");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        echo "  #{$r['id']} evento={$r['event_code']} template_id={$r['template_id']}" . ($r['is_active'] ? '' : ' (inativo)') . "\n";
    }
} catch (Throwable $e) {
    echo "ERRO: " . $e->getMessage() . "\n";
}

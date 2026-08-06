<?php
/**
 * Diagnostico READ-ONLY do estado de cobranca de um cliente especifico.
 * Uso: diag_client_billing_state.php?client_id=22
 * Nao altera nada, so mostra o que esta gravado no banco.
 */

session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Acesso negado. Faca login no painel como admin e abra esta pagina pelo navegador.\n";
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

$clientId = (int) ($_GET['client_id'] ?? 0);
if (!$clientId) {
    echo "Uso: diag_client_billing_state.php?client_id=NUMERO\n";
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();

    echo "=== clients (id={$clientId}) ===\n";
    $stmt = $pdo->prepare("SELECT id, name, status, asaas_customer_id, asaas_subscription_id, current_subscription_value FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$client) {
        echo "Cliente nao encontrado.\n";
        exit;
    }
    foreach ($client as $k => $v) {
        echo "  {$k}: " . var_export($v, true) . "\n";
    }

    echo "\n=== projects (client_id={$clientId}) ===\n";
    $stmt = $pdo->prepare("SELECT id, name, status, plan_id, deleted_at FROM projects WHERE client_id = ?");
    $stmt->execute([$clientId]);
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($projects as $p) {
        echo "  Projeto #{$p['id']} '{$p['name']}' - status={$p['status']} plan_id={$p['plan_id']} deleted_at=" . var_export($p['deleted_at'], true) . "\n";

        $stmtPB = $pdo->prepare("SELECT id, mode, plan_id, manual_amount, is_active, updated_at FROM project_billing WHERE project_id = ? ORDER BY id DESC");
        $stmtPB->execute([$p['id']]);
        $pbRows = $stmtPB->fetchAll(PDO::FETCH_ASSOC);
        if (empty($pbRows)) {
            echo "    (sem linhas em project_billing)\n";
        }
        foreach ($pbRows as $pb) {
            echo "    project_billing #{$pb['id']}: mode={$pb['mode']} plan_id=" . var_export($pb['plan_id'], true) . " manual_amount=" . var_export($pb['manual_amount'], true) . " is_active={$pb['is_active']} updated_at={$pb['updated_at']}\n";
        }
    }

    echo "\n=== subscriptions (client_id={$clientId}) ===\n";
    try {
        $stmt = $pdo->prepare("SELECT id, plan_id, asaas_subscription_id, status, amount, created_at, updated_at FROM subscriptions WHERE client_id = ? ORDER BY id DESC");
        $stmt->execute([$clientId]);
        $subs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($subs)) echo "  (nenhuma)\n";
        foreach ($subs as $s) {
            echo "  #{$s['id']} asaas_subscription_id=" . var_export($s['asaas_subscription_id'], true) . " status={$s['status']} amount={$s['amount']} created_at={$s['created_at']} updated_at={$s['updated_at']}\n";
        }
    } catch (Throwable $e) {
        echo "  ERRO: " . $e->getMessage() . "\n";
    }

    echo "\n=== billing_logs (client_id={$clientId}) ===\n";
    try {
        $stmt = $pdo->prepare("SELECT id, old_value, new_value, reason, project_id, created_at FROM billing_logs WHERE client_id = ? ORDER BY id DESC LIMIT 20");
        $stmt->execute([$clientId]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($logs)) echo "  (nenhum registro)\n";
        foreach ($logs as $l) {
            echo "  #{$l['id']} old={$l['old_value']} new={$l['new_value']} reason=\"{$l['reason']}\" project_id=" . var_export($l['project_id'], true) . " created_at={$l['created_at']}\n";
        }
    } catch (Throwable $e) {
        echo "  ERRO (tabela pode nao existir): " . $e->getMessage() . "\n";
    }

    echo "\n=== Recalculo AO VIVO (calculateClientTotal, nao grava nada) ===\n";
    try {
        require_once __DIR__ . '/classes/BillingManager.php';
        $config_all = require __DIR__ . '/config/config.php';
        $asaasApiKey = $config_all['asaas']['api_key'] ?? '';
        $bm = new BillingManager($pdo, $asaasApiKey, $config_all['asaas']['env'] ?? 'production');
        $total = $bm->calculateClientTotal($clientId);
        echo "  calculateClientTotal({$clientId}) = {$total}\n";
    } catch (Throwable $e) {
        echo "  ERRO: " . $e->getMessage() . "\n";
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo "ERRO GERAL: " . $e->getMessage() . "\n";
}

<?php
/**
 * Migração pontual (rodar uma única vez, pelo navegador, logado como admin):
 * garante que clients.asaas_subscription_id e clients.current_subscription_value
 * existem, exatamente como a ALTER TABLE original de
 * database/create_projects_architecture.sql previa. Sem esses campos, a página
 * "Cancelar Assinatura" (api_projects.php?action=cancel_subscription) e o resto
 * do BillingManager (mudar de plano, recalcular assinatura) quebram com
 * "SQLSTATE[42S22]: Unknown column".
 *
 * Idempotente: pode rodar mais de uma vez sem problema, só cria o que faltar.
 * Depois de confirmar que funcionou, este arquivo pode ser apagado/quarentenado.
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

try {
    $pdo = Database::getInstance()->getConnection();
    $dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();

    echo "Banco: {$dbName}\n\n";
    echo "=== Verificando colunas em `clients` ===\n";

    $stmt = $pdo->prepare("
        SELECT COLUMN_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'clients'
    ");
    $stmt->execute([$dbName]);
    $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $columnsToEnsure = [
        'asaas_customer_id'          => "ADD COLUMN `asaas_customer_id` VARCHAR(50) NULL",
        'asaas_subscription_id'      => "ADD COLUMN `asaas_subscription_id` VARCHAR(50) NULL",
        'current_subscription_value' => "ADD COLUMN `current_subscription_value` DECIMAL(10,2) DEFAULT 0.00",
    ];

    $created = [];
    foreach ($columnsToEnsure as $col => $alterClause) {
        if (in_array($col, $existing, true)) {
            echo "OK     - {$col} ja existe.\n";
            continue;
        }
        echo "FALTA  - {$col} nao existe. Criando...\n";
        $pdo->exec("ALTER TABLE clients {$alterClause}");
        echo "CRIADA - {$col} adicionada com sucesso.\n";
        $created[] = $col;
    }

    echo "\n=== Resultado ===\n";
    if (empty($created)) {
        echo "Nada precisou ser criado - as colunas ja existiam. Se o erro persistir, o problema e outro.\n";
    } else {
        echo "Colunas criadas: " . implode(', ', $created) . "\n";
        echo "Tente 'Cancelar Assinatura' de novo no projeto.\n";
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo "ERRO: " . $e->getMessage() . "\n";
}

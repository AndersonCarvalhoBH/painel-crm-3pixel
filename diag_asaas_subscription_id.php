<?php
/**
 * Diagnostico READ-ONLY: mostra em quais tabelas do banco existe (ou nao) uma
 * coluna chamada asaas_subscription_id, e lista as colunas completas de
 * subscriptions/project_billing/projects. Nao altera nada.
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

    echo "=== Tabelas que TEM uma coluna chamada asaas_subscription_id ===\n";
    $stmt = $pdo->prepare("
        SELECT TABLE_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = ? AND COLUMN_NAME = 'asaas_subscription_id'
        ORDER BY TABLE_NAME
    ");
    $stmt->execute([$dbName]);
    $tablesWithColumn = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($tablesWithColumn)) {
        echo "(nenhuma)\n";
    } else {
        foreach ($tablesWithColumn as $t) echo "- {$t}\n";
    }

    echo "\n=== Colunas completas de `subscriptions` ===\n";
    dumpColumns($pdo, $dbName, 'subscriptions');

    echo "\n=== Colunas completas de `project_billing` ===\n";
    dumpColumns($pdo, $dbName, 'project_billing');

    echo "\n=== Colunas completas de `projects` (so nomes) ===\n";
    dumpColumns($pdo, $dbName, 'projects');

} catch (Throwable $e) {
    http_response_code(500);
    echo "ERRO: " . $e->getMessage() . "\n";
}

function dumpColumns(PDO $pdo, string $dbName, string $table): void {
    try {
        $stmt = $pdo->prepare("
            SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
            ORDER BY ORDINAL_POSITION
        ");
        $stmt->execute([$dbName, $table]);
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($cols)) {
            echo "(tabela '{$table}' nao existe)\n";
            return;
        }
        foreach ($cols as $c) {
            echo "- {$c['COLUMN_NAME']} ({$c['COLUMN_TYPE']})\n";
        }
    } catch (Throwable $e) {
        echo "ERRO ao listar {$table}: " . $e->getMessage() . "\n";
    }
}

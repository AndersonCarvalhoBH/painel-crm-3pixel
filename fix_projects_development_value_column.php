<?php
/**
 * Migração pontual (rodar uma única vez, pelo navegador, logado como admin):
 * cria projects.development_value — o "Valor do Projeto" (desenvolvimento fechado,
 * separado da mensalidade de manutenção). Idempotente.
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

    $stmt = $pdo->prepare("
        SELECT COLUMN_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'projects' AND COLUMN_NAME = 'development_value'
    ");
    $stmt->execute([$dbName]);
    $exists = (bool) $stmt->fetchColumn();

    if ($exists) {
        echo "OK - projects.development_value ja existe. Nada a fazer.\n";
    } else {
        $pdo->exec("ALTER TABLE projects ADD COLUMN `development_value` DECIMAL(10,2) NULL COMMENT 'Valor total de desenvolvimento (fechado), separado da mensalidade de manutencao' AFTER plan_id");
        echo "CRIADA - projects.development_value adicionada com sucesso.\n";
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo "ERRO: " . $e->getMessage() . "\n";
}

<?php
/**
 * Migração pontual (rodar uma única vez, pelo navegador, logado como admin):
 * garante que users.reset_token e users.reset_token_expires existem.
 *
 * Sem essas colunas, TODO o fluxo de "Esqueci minha senha" do cliente
 * (forgot_password_cliente.php / reset_password_cliente.php) e o novo
 * e-mail de boas-vindas (client.welcome, que gera um link de definir senha
 * pelo mesmo mecanismo) quebram com SQLSTATE[42S22]: Unknown column
 * 'reset_token'.
 *
 * Idempotente — pode rodar mais de uma vez sem problema.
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
    $dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();

    echo "Banco: {$dbName}\n\n";
    echo "=== Verificando colunas em `users` ===\n";

    $stmt = $pdo->prepare("
        SELECT COLUMN_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users'
    ");
    $stmt->execute([$dbName]);
    $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $columnsToEnsure = [
        'reset_token'         => "ADD COLUMN `reset_token` VARCHAR(64) NULL",
        'reset_token_expires' => "ADD COLUMN `reset_token_expires` DATETIME NULL",
    ];

    $created = [];
    foreach ($columnsToEnsure as $col => $alterClause) {
        if (in_array($col, $existing, true)) {
            echo "OK     - {$col} ja existe.\n";
            continue;
        }
        echo "FALTA  - {$col} nao existe. Criando...\n";
        $pdo->exec("ALTER TABLE users {$alterClause}");
        echo "CRIADA - {$col} adicionada com sucesso.\n";
        $created[] = $col;
    }

    echo "\n=== Resultado ===\n";
    if (empty($created)) {
        echo "Nada precisou ser criado - as colunas ja existiam. Se o erro persistir, o problema e outro.\n";
    } else {
        echo "Colunas criadas: " . implode(', ', $created) . "\n";
        echo "Tente rodar test_send_welcome_client39.php de novo.\n";
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo "ERRO: " . $e->getMessage() . "\n";
}

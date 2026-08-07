<?php
/**
 * Script pontual de TESTE: dispara o e-mail de boas-vindas (client.welcome) de
 * verdade para o cliente id=39, como se ele tivesse acabado de se cadastrar.
 * Usa exatamente o mesmo caminho real (triggerAutomation) que
 * sync_asaas.php::ensureClientLogin() e api_public_register.php usam, gerando
 * um token de definir-senha de verdade (valido por 7 dias). NAO envia senha
 * nenhuma por e-mail.
 *
 * Rodar uma vez, logado como admin, pelo navegador.
 */

session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/automation_helper.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Acesso negado.\n";
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

$clientId = 39;

try {
    $pdo = Database::getInstance()->getConnection();
    $config = require __DIR__ . '/config/config.php';

    $stmt = $pdo->prepare("
        SELECT c.id AS client_id, c.name AS client_name, c.email AS client_email, c.user_id,
               u.id AS user_id_real, u.email AS user_email, u.status AS user_status
        FROM clients c
        LEFT JOIN users u ON u.id = c.user_id
        WHERE c.id = ?
    ");
    $stmt->execute([$clientId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo "Cliente id={$clientId} nao encontrado.\n";
        exit;
    }

    echo "=== Cliente encontrado ===\n";
    echo "id: {$row['client_id']}\n";
    echo "nome: {$row['client_name']}\n";
    echo "email (clients.email): {$row['client_email']}\n";
    echo "user_id: " . var_export($row['user_id'], true) . "\n";
    echo "email de login (users.email): " . ($row['user_email'] ?? '(sem conta de login)') . "\n";
    echo "status da conta: " . ($row['user_status'] ?? '-') . "\n\n";

    if (empty($row['user_id_real'])) {
        echo "Esse cliente ainda NAO tem conta de login (clients.user_id vazio).\n";
        echo "Nao dá pra testar o link de 'definir senha' sem uma conta users existente.\n";
        echo "Me avisa se quiser que eu crie o acesso dele primeiro.\n";
        exit;
    }

    $loginEmail = $row['user_email'];

    // Gera um token de definicao de senha de verdade (mesmo mecanismo do
    // forgot_password_cliente.php / sync_asaas.php::ensureClientLogin).
    $resetToken = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
    $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?")
        ->execute([$resetToken, $expires, $row['user_id_real']]);

    $baseUrl = rtrim($config['app']['url'] ?? 'https://painel.3pixeldesign.com.br', '/');
    $setPasswordLink = $baseUrl . '/reset_password_cliente.php?token=' . $resetToken;
    $loginUrl = $baseUrl . '/login_cliente.php';

    echo "Link de definir senha gerado (valido 7 dias): {$setPasswordLink}\n\n";

    $context = [
        'client' => ['id' => $row['client_id'], 'name' => $row['client_name'], 'email' => $loginEmail],
        'email' => $loginEmail,
        'set_password_link' => $setPasswordLink,
        'login_url' => $loginUrl
    ];

    $triggered = triggerAutomation('client.welcome', $context);

    if ($triggered) {
        echo "OK - triggerAutomation('client.welcome') disparou com sucesso (via fila/automacao configurada).\n";
        echo "E-mail enviado para: {$loginEmail}\n";
    } else {
        echo "AVISO - triggerAutomation retornou false (nenhuma automacao ativa encontrada pra client.welcome,\n";
        echo "ou nenhum template vinculado). Nada foi enviado.\n";
    }
} catch (Throwable $e) {
    echo "ERRO: " . $e->getMessage() . "\n";
}

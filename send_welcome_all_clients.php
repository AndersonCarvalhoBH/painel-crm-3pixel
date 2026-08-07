<?php
/**
 * Script pontual: envia o e-mail de boas-vindas (client.welcome) para TODOS
 * os clientes que ja tem conta de login (clients.user_id preenchido).
 *
 * Por padrao roda em modo PREVIEW (so lista quem receberia, nao envia nada).
 * Pra enviar de verdade: acrescente ?confirm=sim na URL.
 *
 * Gera um link de definir-senha real (token, valido 7 dias) pra cada
 * cliente e dispara via triggerAutomation('client.welcome', ...) - o mesmo
 * caminho ja validado no teste do cliente id=39. Nao envia senha nenhuma.
 *
 * Rodar pelo navegador, logado como admin.
 */

session_start();
set_time_limit(300);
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

$confirmado = ($_GET['confirm'] ?? '') === 'sim';

try {
    $pdo = Database::getInstance()->getConnection();
    $config = require __DIR__ . '/config/config.php';
    $baseUrl = rtrim($config['app']['url'] ?? 'https://painel.3pixeldesign.com.br', '/');

    $stmt = $pdo->query("
        SELECT c.id AS client_id, c.name AS client_name, u.id AS user_id, u.email AS login_email
        FROM clients c
        INNER JOIN users u ON u.id = c.user_id
        WHERE u.role = 'client' AND u.email IS NOT NULL AND u.email <> ''
        ORDER BY c.name ASC
    ");
    $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Total de clientes com conta de login: " . count($recipients) . "\n\n";

    if (!$confirmado) {
        echo "=== MODO PREVIEW (nada foi enviado) ===\n";
        echo "Lista de quem receberia o e-mail de boas-vindas:\n\n";
        foreach ($recipients as $i => $r) {
            echo ($i + 1) . ". {$r['client_name']} <{$r['login_email']}>\n";
        }
        echo "\nPra enviar de verdade pra essa lista, acesse:\n";
        echo "{$baseUrl}/send_welcome_all_clients.php?confirm=sim\n";
        exit;
    }

    echo "=== ENVIANDO DE VERDADE ===\n\n";
    $ok = 0;
    $falhas = [];

    foreach ($recipients as $r) {
        try {
            $resetToken = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
            $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?")
                ->execute([$resetToken, $expires, $r['user_id']]);

            $context = [
                'client' => ['id' => $r['client_id'], 'name' => $r['client_name'], 'email' => $r['login_email']],
                'email' => $r['login_email'],
                'set_password_link' => $baseUrl . '/reset_password_cliente.php?token=' . $resetToken,
                'login_url' => $baseUrl . '/login_cliente.php'
            ];

            $triggered = triggerAutomation('client.welcome', $context);

            if ($triggered) {
                echo "OK   - {$r['client_name']} <{$r['login_email']}>\n";
                $ok++;
            } else {
                echo "FALHA - {$r['client_name']} <{$r['login_email']}> (triggerAutomation retornou false)\n";
                $falhas[] = $r['login_email'];
            }
        } catch (Throwable $e) {
            echo "ERRO  - {$r['client_name']} <{$r['login_email']}>: " . $e->getMessage() . "\n";
            $falhas[] = $r['login_email'];
        }
    }

    echo "\n=== Resumo ===\n";
    echo "Enviados com sucesso: {$ok}\n";
    echo "Falhas: " . count($falhas) . "\n";
    if ($falhas) {
        echo "  " . implode(", ", $falhas) . "\n";
    }
} catch (Throwable $e) {
    echo "ERRO GERAL: " . $e->getMessage() . "\n";
}

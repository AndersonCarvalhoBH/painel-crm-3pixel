<?php
/**
 * admin_impersonate.php
 * Impersonação de cliente — permite ao admin visualizar o painel do cliente
 * sem precisar da senha. Somente admins autenticados podem usar.
 *
 * Uso:
 *   GET  admin_impersonate.php?client_id=XXX   → entra como cliente
 *   GET  admin_impersonate.php?stop=1           → sai da impersonação e volta ao admin
 */

session_start();
require_once __DIR__ . '/config/database.php';

// ─── Verificação de segurança ──────────────────────────────────────────────

// Parar impersonação: restaurar sessão de admin
if (isset($_GET['stop'])) {
    if (!empty($_SESSION['_impersonating_admin'])) {
        $admin = $_SESSION['_impersonating_admin'];
        session_regenerate_id(true);
        $_SESSION = $admin; // restaura TODA a sessão do admin
    }
    header('Location: ' . ($_SESSION['_return_url'] ?? 'admin.php'));
    exit;
}

// Para iniciar: deve ser admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die('Acesso negado.');
}

// Verificar no banco que é realmente admin
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'admin' LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$admin) { http_response_code(403); die('Acesso negado.'); }
} catch (Exception $e) {
    http_response_code(500);
    die('Erro de servidor.');
}

$clientId = (int)($_GET['client_id'] ?? 0);
if ($clientId <= 0) {
    http_response_code(400);
    die('client_id inválido.');
}

// Buscar o cliente e o usuário associado
try {
    $stmt = $pdo->prepare("
        SELECT c.id AS client_id, c.name AS client_name,
               u.id AS user_id, u.name AS user_name, u.email AS user_email
        FROM clients c
        INNER JOIN users u ON u.id = c.user_id
        WHERE c.id = ? AND u.role = 'client'
        LIMIT 1
    ");
    $stmt->execute([$clientId]);
    $clientData = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die('Erro ao buscar cliente.');
}

if (!$clientData) {
    die('Cliente não encontrado ou sem usuário associado.');
}

// Registrar log da ação
try {
    require_once __DIR__ . '/classes/Logger.php';
    $logger = new Logger($pdo);
    $logger->log(
        'warning',
        'ADMIN_IMPERSONATE',
        'Admin iniciou impersonação de cliente',
        ['client_id' => $clientId, 'client_name' => $clientData['client_name']],
        $_SESSION['user_id'],
        $_SESSION['user_name'] ?? 'Admin'
    );
} catch (Exception $e) { /* não bloquear */ }

// Salvar sessão do admin completa para restaurar depois
$adminSession = $_SESSION;
$returnUrl    = $_SERVER['HTTP_REFERER'] ?? ('ficha_cliente.php?id=' . $clientId);

// Regenerar ID de sessão por segurança
session_regenerate_id(true);

// Substituir sessão para o cliente
$_SESSION = [
    'user_id'       => $clientData['user_id'],
    'role'          => 'client',
    'client_id'     => $clientData['client_id'],
    'client_name'   => $clientData['client_name'],
    'user_name'     => $clientData['user_name'],
    'user_email'    => $clientData['user_email'],

    // Metadados de impersonação
    '_impersonating_admin' => $adminSession,
    '_impersonating'       => true,
    '_impersonated_by'     => ($adminSession['user_name'] ?? 'Admin'),
    '_return_url'          => $returnUrl,
];

header('Location: dashboard_cliente_enhanced.php');
exit;

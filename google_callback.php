<?php
// google_callback.php - Captura o código de autenticação do Google
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/GoogleMeetService.php';

if (!isset($_SESSION['user_id'])) {
    die("Sessão expirada ou acesso negado.");
}

$code = $_GET['code'] ?? '';
$error = $_GET['error'] ?? '';

if ($error) {
    header("Location: config_integracoes.php?error=" . urlencode("Erro Google: " . $error));
    exit;
}

if (!$code) {
    header("Location: config_integracoes.php?error=no_code_received");
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    $meetService = new GoogleMeetService($pdo, $_SESSION['user_id']);
    
    // Troca o código pelo token e salva no banco
    $meetService->authenticate($code);
    
    // Sucesso! Redireciona de volta
    header("Location: config_integracoes.php?success=google_connected");
    exit;
    
} catch (Exception $e) {
    error_log("Google Callback Error: " . $e->getMessage());
    header("Location: config_integracoes.php?error=" . urlencode($e->getMessage()));
    exit;
}

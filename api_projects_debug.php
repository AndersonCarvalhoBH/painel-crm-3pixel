<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// DEBUG VERSION - MOSTRA TODOS OS ERROS
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "=== DEBUG API PROJECTS ===\n\n";

session_start();

echo "Session Check:\n";
echo "- user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "\n";
echo "- role: " . ($_SESSION['role'] ?? 'NOT SET') . "\n\n";

if (!isset($_SESSION['user_id'])) {
    die("ERRO: Sessão não iniciada. Faça login primeiro.\n");
}

echo "Loading dependencies...\n";

try {
    require_once __DIR__ . '/config/database.php';
    echo "✓ database.php loaded\n";
} catch (Throwable $e) {
    die("ERRO ao carregar database.php: " . $e->getMessage() . "\n");
}

try {
    require_once __DIR__ . '/config/config.php';
    echo "✓ config.php loaded\n";
} catch (Throwable $e) {
    die("ERRO ao carregar config.php: " . $e->getMessage() . "\n");
}

try {
    require_once __DIR__ . '/config/whm.php';
    echo "✓ whm.php loaded\n";
} catch (Throwable $e) {
    echo "⚠ whm.php não encontrado (pode ser OK): " . $e->getMessage() . "\n";
}

try {
    require_once __DIR__ . '/classes/BillingManager.php';
    echo "✓ BillingManager.php loaded\n";
} catch (Throwable $e) {
    die("ERRO ao carregar BillingManager.php: " . $e->getMessage() . "\n" . $e->getTraceAsString());
}

try {
    require_once __DIR__ . '/classes/WhmService.php';
    echo "✓ WhmService.php loaded\n";
} catch (Throwable $e) {
    echo "⚠ WhmService.php não encontrado (pode ser OK): " . $e->getMessage() . "\n";
}

try {
    require_once __DIR__ . '/helpers/notification_helper.php';
    echo "✓ notification_helper.php loaded\n";
} catch (Throwable $e) {
    echo "⚠ notification_helper.php não encontrado (pode ser OK): " . $e->getMessage() . "\n";
}

echo "\nConnecting to database...\n";
try {
    $pdo = Database::getInstance()->getConnection();
    echo "✓ Database connected\n";
} catch (Throwable $e) {
    die("ERRO ao conectar banco: " . $e->getMessage() . "\n");
}

echo "\nLoading config...\n";
$config = require __DIR__ . '/config/config.php';
$apiKey = $config['asaas']['api_key'] ?? '';
$asaasEnv = $config['asaas']['env'] ?? 'production';

echo "- Asaas API Key: " . (empty($apiKey) ? 'NÃO CONFIGURADA' : substr($apiKey, 0, 10) . '...') . "\n";
echo "- Asaas ENV: {$asaasEnv}\n";

if (empty($apiKey)) {
    die("\nERRO: API Key do Asaas não está configurada!\n");
}

echo "\nInstanciando BillingManager...\n";
try {
    $billingManager = new BillingManager($pdo, $apiKey, $asaasEnv);
    echo "✓ BillingManager instanciado com sucesso\n";
} catch (Throwable $e) {
    die("\n❌ ERRO FATAL ao instanciar BillingManager:\n" . 
        "Mensagem: " . $e->getMessage() . "\n" .
        "Arquivo: " . $e->getFile() . ":" . $e->getLine() . "\n" .
        "Stack Trace:\n" . $e->getTraceAsString() . "\n");
}

echo "\n\n=== TESTE COMPLETO ===\n";
echo "Tudo carregado com sucesso!\n";
echo "\nAgora testando query de projetos...\n";

$clientId = $_GET['client_id'] ?? 27;
echo "Client ID: {$clientId}\n";

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE client_id = ?");
    $stmt->execute([$clientId]);
    $count = $stmt->fetchColumn();
    echo "✓ Total de projetos encontrados: {$count}\n";
} catch (Throwable $e) {
    die("\n❌ ERRO ao buscar projetos: " . $e->getMessage() . "\n");
}

echo "\n=== FIM DO DEBUG ===\n";

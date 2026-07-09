<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Diagnóstico de emergência do sistema
 */

echo "<h1>🚨 Diagnóstico de Emergência</h1>";
echo "<pre>";

echo "1. Verificando conexão com banco...\n";
try {
    require_once __DIR__ . '/config/database.php';
    $pdo = Database::getInstance()->getConnection();
    echo "   ✅ Banco conectado\n";
    
    // Testar query simples
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $count = $stmt->fetch();
    echo "   ✅ Query executada: {$count['total']} usuários\n";
    
} catch (Exception $e) {
    echo "   ❌ Erro no banco: " . $e->getMessage() . "\n";
}

echo "\n2. Verificando arquivos principais...\n";
$files = [
    'admin.php',
    'ficha_cliente.php',
    'dashboard_cliente.php',
    'login_cliente.php',
    'api_users.php'
];

foreach ($files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "   ✅ {$file} existe\n";
    } else {
        echo "   ❌ {$file} NÃO existe\n";
    }
}

echo "\n3. Testando admin.php...\n";
ob_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';
include __DIR__ . '/admin.php';
$output = ob_get_clean();

if (strpos($output, 'Dashboard') !== false || strpos($output, 'admin') !== false) {
    echo "   ✅ admin.php carregando\n";
} else {
    echo "   ❌ admin.php com erro\n";
    echo "   Output: " . substr($output, 0, 200) . "...\n";
}

echo "\n4. Verificando erros de sintaxe...\n";
foreach ($files as $file) {
    $fullPath = __DIR__ . '/' . $file;
    if (file_exists($fullPath)) {
        $output = shell_exec("php -l " . escapeshellarg($fullPath) . " 2>&1");
        if (strpos($output, 'No syntax errors') !== false) {
            echo "   ✅ {$file} - sem erros de sintaxe\n";
        } else {
            echo "   ❌ {$file} - ERRO DE SINTAXE:\n";
            echo "      " . trim($output) . "\n";
        }
    }
}

echo "\n🎉 Diagnóstico concluído!\n";
echo "   Se houver erros, precisamos corrigir imediatamente.\n";

echo "</pre>";
?>

<?php
/**
 * Auditoria de Segurança - Verificar todos os arquivos PHP principais
 */

header('Content-Type: text/html; charset=UTF-8');

echo "<h1>🔒 Auditoria de Segurança do Sistema</h1>";
echo "<style>
    body { font-family: monospace; padding: 20px; background: #f5f5f5; }
    .secure { color: green; }
    .warning { color: orange; }
    .danger { color: red; }
    .file { background: white; padding: 15px; margin: 10px 0; border-radius: 5px; border-left: 4px solid #ccc; }
    .file.secure { border-left-color: green; }
    .file.warning { border-left-color: orange; }
    .file.danger { border-left-color: red; }
</style>";

$filesToCheck = [
    // Páginas principais
    'admin.php' => 'Dashboard Admin',
    'clientes.php' => 'Gerenciamento de Clientes',
    'ficha_cliente.php' => 'Detalhes do Cliente',
    'dashboard_cliente.php' => 'Portal do Cliente',
    'login_cliente.php' => 'Login do Cliente',
    
    // APIs críticas
    'api_users.php' => 'API de Usuários',
    'api_clients.php' => 'API de Clientes',
    'api_projects.php' => 'API de Projetos',
    'api_planos.php' => 'API de Planos',
    'api_financeiro.php' => 'API Financeiro',
    'api_whm.php' => 'API WHM',
    'api_backup.php' => 'API Backup',
];

$results = [];

foreach ($filesToCheck as $file => $description) {
    $filePath = __DIR__ . '/' . $file;
    
    if (!file_exists($filePath)) {
        $results[$file] = [
            'description' => $description,
            'status' => 'danger',
            'message' => 'Arquivo não encontrado',
            'checks' => []
        ];
        continue;
    }
    
    $content = file_get_contents($filePath);
    $checks = [];
    $status = 'secure';
    
    // Check 1: session_start()
    if (strpos($content, 'session_start()') !== false) {
        $checks[] = '✅ Usa sessões';
    } else {
        $checks[] = '⚠️ Não usa sessões';
        $status = 'warning';
    }
    
    // Check 2: Verificação de role/permissão
    if (strpos($content, "role") !== false && 
        (strpos($content, "admin") !== false || strpos($content, "client") !== false)) {
        $checks[] = '✅ Verifica role de usuário';
    } else {
        $checks[] = '❌ NÃO verifica role';
        $status = 'danger';
    }
    
    // Check 3: Redirecionamento se não autorizado
    if (strpos($content, "header('Location:") !== false || 
        strpos($content, 'header("Location:') !== false) {
        $checks[] = '✅ Redireciona não autorizados';
    } else {
        $checks[] = '⚠️ Sem redirecionamento';
        if ($status === 'secure') $status = 'warning';
    }
    
    // Check 4: exit após header
    if (preg_match('/header\([\'"]Location:.*?\);\s*exit;/s', $content)) {
        $checks[] = '✅ Usa exit após redirect';
    } else {
        $checks[] = '⚠️ Falta exit após redirect';
        if ($status === 'secure') $status = 'warning';
    }
    
    // Check 5: SQL Injection protection (prepared statements)
    if (strpos($content, 'prepare(') !== false) {
        $checks[] = '✅ Usa prepared statements';
    } else {
        $checks[] = '⚠️ Verificar SQL injection';
        if ($status === 'secure') $status = 'warning';
    }
    
    // Check 6: XSS protection (htmlspecialchars)
    if (strpos($content, 'htmlspecialchars') !== false) {
        $checks[] = '✅ Protege contra XSS';
    } else {
        $checks[] = '⚠️ Verificar XSS';
        if ($status === 'secure') $status = 'warning';
    }
    
    // Check 7: CSRF token (para APIs)
    if (strpos($file, 'api_') === 0) {
        if (strpos($content, 'csrf') !== false || strpos($content, 'token') !== false) {
            $checks[] = '✅ Tem proteção CSRF';
        } else {
            $checks[] = '⚠️ Sem proteção CSRF';
            if ($status === 'secure') $status = 'warning';
        }
    }
    
    $results[$file] = [
        'description' => $description,
        'status' => $status,
        'message' => $status === 'secure' ? 'Seguro' : ($status === 'warning' ? 'Atenção necessária' : 'CRÍTICO'),
        'checks' => $checks
    ];
}

// Exibir resultados
$secureCount = 0;
$warningCount = 0;
$dangerCount = 0;

foreach ($results as $file => $result) {
    if ($result['status'] === 'secure') $secureCount++;
    elseif ($result['status'] === 'warning') $warningCount++;
    else $dangerCount++;
    
    echo "<div class='file {$result['status']}'>";
    echo "<h3>{$file}</h3>";
    echo "<p><strong>{$result['description']}</strong></p>";
    echo "<p class='{$result['status']}'><strong>{$result['message']}</strong></p>";
    echo "<ul>";
    foreach ($result['checks'] as $check) {
        echo "<li>{$check}</li>";
    }
    echo "</ul>";
    echo "</div>";
}

// Resumo
echo "<div style='background: white; padding: 20px; margin-top: 20px; border-radius: 5px;'>";
echo "<h2>📊 Resumo da Auditoria</h2>";
echo "<p><span class='secure'>✅ Seguros: {$secureCount}</span></p>";
echo "<p><span class='warning'>⚠️ Atenção: {$warningCount}</span></p>";
echo "<p><span class='danger'>❌ Críticos: {$dangerCount}</span></p>";
echo "<p><strong>Total verificado: " . count($results) . " arquivos</strong></p>";
echo "</div>";

// Recomendações
echo "<div style='background: #fff3cd; padding: 20px; margin-top: 20px; border-radius: 5px; border-left: 4px solid #ffc107;'>";
echo "<h2>💡 Recomendações</h2>";
echo "<ol>";
echo "<li>Todos os arquivos devem verificar <code>\$_SESSION['role']</code></li>";
echo "<li>Sempre usar <code>exit;</code> após <code>header('Location:...')</code></li>";
echo "<li>Usar prepared statements para todas as queries SQL</li>";
echo "<li>Usar <code>htmlspecialchars()</code> em todos os outputs</li>";
echo "<li>Implementar CSRF tokens em formulários e APIs</li>";
echo "<li>Adicionar rate limiting em APIs críticas</li>";
echo "<li>Implementar logs de auditoria para ações sensíveis</li>";
echo "</ol>";
echo "</div>";
?>

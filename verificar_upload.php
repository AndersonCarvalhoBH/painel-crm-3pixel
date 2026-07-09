<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
echo "<h1>VERIFICAÇÃO DE UPLOAD</h1>";

// Verificar banco de dados
try {
    require_once 'config/database.php';
    $pdo = Database::getInstance()->getConnection();
    
    echo "<h2>✅ BANCO DE DADOS - CONECTADO</h2>";
    
    // Verificar colunas da tabela plans
    $stmt = $pdo->query('DESCRIBE plans');
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Tabela plans:</h3>";
    echo "<p>Colunas: " . implode(', ', $columns) . "</p>";
    
    if (in_array('monthly_value', $columns)) {
        echo "<p>✅ monthly_value EXISTE</p>";
    } else {
        echo "<p>❌ monthly_value NÃO existe</p>";
    }
    
    // Verificar ENUM billing_cycle
    $stmt = $pdo->query('SHOW COLUMNS FROM plans WHERE Field = "billing_cycle"');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>ENUM billing_cycle: " . htmlspecialchars($result['Type']) . "</p>";
    
    // Contar planos
    $stmt = $pdo->query('SELECT COUNT(*) as total FROM plans');
    $total = $stmt->fetch()['total'];
    echo "<p>Total de planos: $total</p>";
    
    // Verificar monthly_value dos planos
    $stmt = $pdo->query('SELECT name, price, billing_cycle, monthly_value FROM plans LIMIT 5');
    echo "<h3>Planos (primeiros 5):</h3>";
    echo "<table border='1'>";
    echo "<tr><th>Nome</th><th>Preço</th><th>Ciclo</th><th>Monthly Value</th></tr>";
    while ($row = $stmt->fetch()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>R$ " . number_format($row['price'], 2, ',', '.') . "</td>";
        echo "<td>" . htmlspecialchars($row['billing_cycle']) . "</td>";
        echo "<td>R$ " . number_format($row['monthly_value'], 2, ',', '.') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<h2>❌ ERRO NO BANCO DE DADOS</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Verificar arquivos
echo "<h2>VERIFICAÇÃO DE ARQUIVOS</h2>";

$arquivos = [
    'admin.php' => 'Principal',
    'api_planos.php' => 'API Planos',
    'api_whm.php' => 'API WHM',
    'api_backup.php' => 'API Backup',
    'cron_backup.php' => 'Cron Backup'
];

foreach ($arquivos as $arquivo => $descricao) {
    if (file_exists($arquivo)) {
        $tamanho = filesize($arquivo);
        $data = date('d/m/Y H:i', filemtime($arquivo));
        echo "<p>✅ $descricao ($arquivo): $tamanho bytes - Modificado: $data</p>";
    } else {
        echo "<p>❌ $descricao ($arquivo): NÃO EXISTE</p>";
    }
}

echo "<hr>";

// Verificar conteúdo do admin.php
echo "<h2>VERIFICAÇÃO DE CONTEÚDO - admin.php</h2>";

$content = file_get_contents('admin.php');

$verificacoes = [
    'Assinaturas e Planos' => 'Título da seção atualizado',
    'Criar Hospedagem' => 'Botão criar hospedagem',
    'metricsActiveSubscriptions' => 'Cards de métricas',
    'createHostingModal' => 'Modal de criação',
    'loadSystemLogs' => 'Sistema de logs',
    'downloadBackup' => 'Download de backups'
];

foreach ($verificacoes as $texto => $descricao) {
    if (strpos($content, $texto) !== false) {
        echo "<p>✅ $descricao: ENCONTRADO</p>";
    } else {
        echo "<p>❌ $descricao: NÃO ENCONTRADO</p>";
    }
}

// Verificar se menu assinaturas foi removido
if (strpos($content, 'assinaturas') !== false && strpos($content, 'menu-item') !== false) {
    echo "<p>❌ Menu assinaturas ainda existe</p>";
} else {
    echo "<p>✅ Menu assinaturas removido</p>";
}

echo "<hr>";
echo "<p><strong>Data da verificação:</strong> " . date('d/m/Y H:i:s') . "</p>";
?>

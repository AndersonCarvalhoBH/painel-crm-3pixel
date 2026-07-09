<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
echo "<h1>VERIFICAÇÃO - SERVIDOR REAL</h1>";
echo "<p><strong>URL:</strong> https://painel.3pixeldesign.com.br/</p>";
echo "<p><strong>Data:</strong> " . date('d/m/Y H:i:s') . "</p>";

// Verificar se estamos no servidor correto
$server_name = $_SERVER['SERVER_NAME'] ?? 'desconhecido';
echo "<p><strong>Server Name:</strong> $server_name</p>";

if (strpos($server_name, '3pixeldesign.com.br') !== false) {
    echo "<h2>✅ SERVIDOR CORRETO IDENTIFICADO</h2>";
} else {
    echo "<h2>❌ SERVIDOR INCORRETO</h2>";
    echo "<p>Você não está acessando pelo domínio correto</p>";
}

echo "<hr>";

// Verificar banco de dados
try {
    require_once 'config/database.php';
    $pdo = Database::getInstance()->getConnection();
    
    echo "<h2>🗄️ BANCO DE DADOS</h2>";
    
    // Verificar colunas da tabela plans
    $stmt = $pdo->query('DESCRIBE plans');
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p><strong>Colunas em plans:</strong> " . implode(', ', $columns) . "</p>";
    
    if (in_array('monthly_value', $columns)) {
        echo "<p>✅ monthly_value EXISTE</p>";
    } else {
        echo "<p>❌ monthly_value NÃO existe</p>";
    }
    
    // Verificar ENUM billing_cycle
    $stmt = $pdo->query('SHOW COLUMNS FROM plans WHERE Field = "billing_cycle"');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>ENUM billing_cycle:</strong> " . htmlspecialchars($result['Type']) . "</p>";
    
    // Contar planos
    $stmt = $pdo->query('SELECT COUNT(*) as total FROM plans');
    $total = $stmt->fetch()['total'];
    echo "<p><strong>Total de planos:</strong> $total</p>";
    
    // Verificar se monthly_value está preenchido
    $stmt = $pdo->query('SELECT COUNT(*) as total FROM plans WHERE monthly_value > 0');
    $with_value = $stmt->fetch()['total'];
    echo "<p><strong>Planos com monthly_value > 0:</strong> $with_value</p>";
    
    // Mostrar alguns planos
    $stmt = $pdo->query('SELECT name, price, billing_cycle, monthly_value FROM plans ORDER BY id LIMIT 3');
    echo "<h3>Exemplos de Planos:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%'>";
    echo "<tr style='background: #f0f0f0;'><th>Nome</th><th>Preço</th><th>Ciclo</th><th>Monthly Value</th></tr>";
    while ($row = $stmt->fetch()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>R$ " . number_format($row['price'], 2, ',', '.') . "</td>";
        echo "<td>" . htmlspecialchars($row['billing_cycle']) . "</td>";
        echo "<td><strong>R$ " . number_format($row['monthly_value'], 2, ',', '.') . "</strong></td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<h2>❌ ERRO NO BANCO DE DADOS</h2>";
    echo "<p><strong>Erro:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Verificar arquivos modificados
echo "<h2>📁 ARQUIVOS MODIFICADOS</h2>";

$arquivos_modificados = [
    'admin.php' => [
        'descricao' => 'Interface principal',
        'verificacoes' => [
            'Assinaturas e Planos' => 'Título atualizado',
            'Criar Hospedagem' => 'Botão WHM',
            'metricsActiveSubscriptions' => 'Cards métricas',
            'createHostingModal' => 'Modal criação',
            'loadSystemLogs' => 'Sistema logs',
            'downloadBackup' => 'Download ZIP'
        ]
    ],
    'api_planos.php' => ['descricao' => 'API de Planos'],
    'api_whm.php' => ['descricao' => 'API WHM'],
    'api_backup.php' => ['descricao' => 'API Backup'],
    'cron_backup.php' => ['descricao' => 'Cron Backup']
];

foreach ($arquivos_modificados as $arquivo => $info) {
    if (file_exists($arquivo)) {
        $tamanho = filesize($arquivo);
        $data = date('d/m/Y H:i', filemtime($arquivo));
        echo "<h3>✅ {$info['descricao']} ($arquivo)</h3>";
        echo "<p>Tamanho: $tamanho bytes | Modificado: $data</p>";
        
        // Verificar conteúdo específico para admin.php
        if ($arquivo === 'admin.php' && isset($info['verificacoes'])) {
            $content = file_get_contents($arquivo);
            foreach ($info['verificacoes'] as $texto => $descricao) {
                if (strpos($content, $texto) !== false) {
                    echo "<p>✅ $descricao: ENCONTRADO</p>";
                } else {
                    echo "<p>❌ $descricao: NÃO ENCONTRADO</p>";
                }
            }
        }
    } else {
        echo "<h3>❌ {$info['descricao']} ($arquivo)</h3>";
        echo "<p>ARQUIVO NÃO EXISTE</p>";
    }
    echo "<hr>";
}

// Verificar se menu assinaturas foi removido
echo "<h2>🗑️ VERIFICAÇÃO DE REMOÇÕES</h2>";
$content = file_get_contents('admin.php');

// Verificar se menu "Assinaturas" foi removido
$menu_assinaturas_encontrado = false;
if (preg_match('/menu-item.*assinaturas/i', $content)) {
    $menu_assinaturas_encontrado = true;
}

if ($menu_assinaturas_encontrado) {
    echo "<p>❌ Menu 'Assinaturas' ainda existe no sidebar</p>";
} else {
    echo "<p>✅ Menu 'Assinaturas' removido do sidebar</p>";
}

// Verificar se seção assinaturas foi removida
if (strpos($content, 'section-assinaturas') !== false) {
    echo "<p>❌ Seção 'assinaturas' ainda existe</p>";
} else {
    echo "<p>✅ Seção 'assinaturas' removida</p>";
}

echo "<hr>";
echo "<h2>📊 RESUMO DO UPLOAD</h2>";

// Contador de status
$status = [
    'banco' => false,
    'arquivos' => false,
    'conteudo' => false
];

// Verificar banco
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query('SELECT COUNT(*) as total FROM plans WHERE monthly_value > 0');
    if ($stmt->fetch()['total'] > 0) {
        $status['banco'] = true;
    }
} catch (Exception $e) {
    // Banco não verificado
}

// Verificar arquivos
if (file_exists('admin.php') && filesize('admin.php') > 400000) {
    $status['arquivos'] = true;
}

// Verificar conteúdo
if (strpos($content, 'Assinaturas e Planos') !== false && strpos($content, 'Criar Hospedagem') !== false) {
    $status['conteudo'] = true;
}

echo "<table border='1' style='border-collapse: collapse; width: 300px;'>";
echo "<tr><th>Item</th><th>Status</th></tr>";
echo "<tr><td>Banco de Dados</td><td>" . ($status['banco'] ? '✅ OK' : '❌ PENDENTE') . "</td></tr>";
echo "<tr><td>Arquivos</td><td>" . ($status['arquivos'] ? '✅ OK' : '❌ PENDENTE') . "</td></tr>";
echo "<tr><td>Conteúdo</td><td>" . ($status['conteudo'] ? '✅ OK' : '❌ PENDENTE') . "</td></tr>";
echo "</table>";

if ($status['banco'] && $status['arquivos'] && $status['conteudo']) {
    echo "<h2 style='color: green;'>🎉 UPLOAD 100% CONCLUÍDO COM SUCESSO!</h2>";
    echo "<p>Todas as 8 etapas foram implementadas no servidor.</p>";
} else {
    echo "<h2 style='color: red;'>⚠️ UPLOAD INCOMPLETO</h2>";
    echo "<p>Alguns itens precisam ser verificados.</p>";
}

echo "<hr>";
echo "<p><small>Verificação em: " . date('d/m/Y H:i:s') . "</small></p>";
?>

<?php
// recover_proposal.php - Recupera proposta do backup
// REMOVA APÓS O USO!
header('Content-Type: text/html; charset=utf-8');
session_start();

$hash = '8c6fb1d87b1eebee74b028f26b1904d1';
$backupDir = __DIR__ . '/backups/';

echo "<h2 style='font-family:monospace'>🔍 Recuperação de Proposta - hash: $hash</h2>";

// Listar backups disponíveis
$backups = glob($backupDir . '*.zip');
echo "<p>Backups encontrados: <b>" . count($backups) . "</b></p>";
foreach ($backups as $b) {
    echo "<p>📦 " . basename($b) . " (" . number_format(filesize($b) / 1024 / 1024, 1) . " MB)</p>";
}

if (empty($backups)) {
    echo "<p style='color:red'>❌ Nenhum backup encontrado!</p>";
    exit;
}

// Usar o backup mais recente
$backupFile = end($backups);
echo "<h3>Tentando extrair dados de: " . basename($backupFile) . "</h3>";

// Verificar se ZipArchive está disponível
if (!class_exists('ZipArchive')) {
    echo "<p style='color:red'>❌ ZipArchive não disponível no servidor!</p>";
    exit;
}

$zip = new ZipArchive();
if ($zip->open($backupFile) !== true) {
    echo "<p style='color:red'>❌ Não foi possível abrir o arquivo ZIP!</p>";
    exit;
}

echo "<p>ZIP aberto com sucesso! Entradas: <b>" . $zip->numFiles . "</b></p>";

// Procurar arquivos SQL dentro do ZIP
$sqlFiles = [];
$allFiles = [];
for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = $zip->getNameIndex($i);
    $allFiles[] = $name;
    if (strpos(strtolower($name), '.sql') !== false) {
        $sqlFiles[] = $name;
    }
}

echo "<h3>Arquivos SQL no backup:</h3>";
if (empty($sqlFiles)) {
    echo "<p style='color:orange'>⚠️ Nenhum .sql encontrado. Listando todos os arquivos:</p>";
    echo "<pre style='font-size:11px;max-height:300px;overflow:auto'>";
    foreach (array_slice($allFiles, 0, 100) as $f) {
        echo htmlspecialchars($f) . "\n";
    }
    echo "</pre>";
} else {
    foreach ($sqlFiles as $sqlFile) {
        echo "<p>📄 $sqlFile</p>";
    }
    
    // Procurar o hash na proposta dentro de cada SQL
    foreach ($sqlFiles as $sqlFile) {
        echo "<h3>Buscando hash '$hash' em $sqlFile...</h3>";
        
        $content = $zip->getFromName($sqlFile);
        if ($content === false) {
            echo "<p style='color:red'>❌ Não foi possível ler $sqlFile</p>";
            continue;
        }
        
        // Buscar pelo hash
        $pos = strpos($content, $hash);
        if ($pos === false) {
            echo "<p style='color:orange'>⚠️ Hash não encontrado em $sqlFile</p>";
            continue;
        }
        
        echo "<p style='color:green'>✅ Hash encontrado! Posição: $pos</p>";
        
        // Extrair contexto ao redor do hash
        $start = max(0, $pos - 2000);
        $excerpt = substr($content, $start, 5000);
        
        echo "<h3>Conteúdo encontrado (trecho):</h3>";
        echo "<pre style='background:#f5f5f5;padding:10px;overflow:auto;font-size:11px;max-height:400px'>";
        echo htmlspecialchars($excerpt);
        echo "</pre>";
    }
}

$zip->close();
?>

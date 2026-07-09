<?php
// recover_proposal_v2.php - Recupera proposta do backup de forma mais eficiente
// REMOVA APÓS O USO!
header('Content-Type: text/plain; charset=utf-8');
session_start();

$hash = '8c6fb1d87b1eebee74b028f26b1904d1';
$backupDir = __DIR__ . '/backups/';

echo "=== Recuperação de Proposta ===\n";
echo "Hash buscado: $hash\n\n";

$backups = glob($backupDir . '*.zip');
echo "Backups encontrados: " . count($backups) . "\n";
foreach ($backups as $b) {
    echo " - " . basename($b) . " (" . number_format(filesize($b)/1024/1024, 1) . " MB)\n";
}

if (empty($backups)) {
    echo "\nERRO: Nenhum backup encontrado!\n";
    exit;
}

if (!class_exists('ZipArchive')) {
    echo "\nERRO: ZipArchive não disponível!\n";
    exit;
}

// Tentar ambos os backups
foreach (array_reverse($backups) as $backupFile) {
    echo "\n=== Abrindo: " . basename($backupFile) . " ===\n";
    
    $zip = new ZipArchive();
    if ($zip->open($backupFile) !== true) {
        echo "ERRO: Nao foi possivel abrir o ZIP!\n";
        continue;
    }
    
    echo "Entradas no ZIP: " . $zip->numFiles . "\n";
    
    // Listar e procurar arquivos SQL
    $found = false;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        
        // Mostrar estrutura do zip (apenas primeiros 20)
        if ($i < 20) {
            $stat = $zip->statIndex($i);
            echo "  [$i] $name (" . number_format($stat['size']/1024, 0) . " KB)\n";
        }
        
        // Se for SQL, buscar o hash
        if (strpos(strtolower($name), '.sql') !== false) {
            echo "\nBuscando em SQL: $name\n";
            
            $content = $zip->getFromName($name);
            if ($content === false) {
                echo "  Nao foi possivel ler!\n";
                continue;
            }
            
            echo "  Tamanho: " . number_format(strlen($content)/1024/1024, 1) . " MB\n";
            
            // Buscar hash
            $pos = strpos($content, $hash);
            if ($pos === false) {
                echo "  Hash NAO encontrado!\n";
                continue;
            }
            
            echo "  HASH ENCONTRADO na posicao $pos!\n";
            $found = true;
            
            // Extrair a linha INSERT que contém o hash
            $start = max(0, $pos - 3000);
            $excerpt = substr($content, $start, 8000);
            
            // Salvar em arquivo para facilitar leitura
            $outputFile = __DIR__ . '/recovered_proposal.txt';
            file_put_contents($outputFile, $excerpt);
            echo "\n--- DADOS RECUPERADOS ---\n";
            echo $excerpt;
            echo "\n--- FIM DOS DADOS ---\n";
            echo "\nSalvo em: recovered_proposal.txt\n";
        }
    }
    
    if (!$found) {
        echo "\nHash nao encontrado neste backup.\n";
    }
    
    $zip->close();
    
    if ($found) break; // Parar se encontrou
}
?>

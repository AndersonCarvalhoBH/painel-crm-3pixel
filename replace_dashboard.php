<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// Script para substituir dashboard no admin.php
$adminFile = __DIR__ . '/admin.php';
$backupFile = __DIR__ . '/admin_backup_dashboard.php';

// Backup
copy($adminFile, $backupFile);
echo "Backup criado: admin_backup_dashboard.php\n";

// Ler arquivo
$content = file_get_contents($adminFile);

// Padrão de busca: procurar pela div section-dashboard até o próximo </div> de seção
$pattern = '/(<div id="section-dashboard"[^>]*>)(.*?)(<\/div>\s*<!-- End Dashboard Section -->)/s';

// Novo conteúdo
$newDashboard = '            <div id="section-dashboard" class="section-content">
                <?php include __DIR__ . \'/load_section_dashboard.php\'; ?>
            </div>
            <!-- End Dashboard Section -->';

// Substituir
$newContent = preg_replace($pattern, $newDashboard, $content, 1, $count);

if ($count > 0) {
    file_put_contents($adminFile, $newContent);
    echo "✅ Dashboard substituído com sucesso!\n";
    echo "Linhas modificadas: 1 bloco\n";
} else {
    echo "❌ Padrão não encontrado. Tentando método alternativo...\n";
    
    // Método alternativo: procurar pelo id e substituir até encontrar próxima seção
    $startMarker = '<div id="section-dashboard"';
    $endMarker = '<!-- End Dashboard Section -->';
    
    $startPos = strpos($content, $startMarker);
    $endPos = strpos($content, $endMarker, $startPos);
    
    if ($startPos !== false && $endPos !== false) {
        $endPos += strlen($endMarker);
        
        $before = substr($content, 0, $startPos);
        $after = substr($content, $endPos);
        
        $newContent = $before . $newDashboard . $after;
        file_put_contents($adminFile, $newContent);
        
        echo "✅ Dashboard substituído (método alternativo)!\n";
    } else {
        echo "❌ Erro: Não foi possível encontrar marcadores.\n";
        echo "Start: " . ($startPos !== false ? "encontrado" : "não encontrado") . "\n";
        echo "End: " . ($endPos !== false ? "encontrado" : "não encontrado") . "\n";
    }
}

echo "\nConcluído!\n";
?>

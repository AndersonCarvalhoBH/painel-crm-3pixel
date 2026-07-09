<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// Script para fazer substituição correta
$adminFile = __DIR__ . '/admin.php';
$content = file_get_contents($adminFile);

// Encontrar posições
$startLine886 = strpos($content, '<!-- Dashboard Section -->');
$endLine1060 = '</ div>';

// Encontrar a line 1060 (fechamento do dashboard)
// Procurar pelo padrão específico antes de "<!-- Clientes Section -->"
$endMarker = '<!-- Clientes Section -->';
$endPos = strpos($content, $endMarker);

if ($startLine886 !== false && $endPos !== false) {
    // Pegar conteúdo antes
    $before = substr($content, 0, $startLine886);
    
    // Pegar conteúdo depois
    $after = substr($content, $endPos);
    
    // Novo dashboard
    $newDashboard = '<!-- Dashboard Section -->
            <div id="section-dashboard" class="section-content">
                <?php include __DIR__ . \'/load_section_dashboard.php\'; ?>
            </div>

            ';
    
    // Juntar
    $newContent = $before . $newDashboard . $after;
    
    // Salvar
    file_put_contents($adminFile, $newContent);
    echo "✅ Dashboard substituído com sucesso!\n";
    echo "Posição inicial: $startLine886\n";
    echo "Posição final: $endPos\n";
    echo "Bytes removidos: " . ($endPos - $startLine886) . "\n";
} else {
    echo "❌ Erro: Marcadores não encontrados\n";
    echo "Start (886): " . ($startLine886 !== false ? "OK" : "FALHOU") . "\n";
    echo "End (Clientes): " . ($endPos !== false ? "OK" : "FALHOU") . "\n";
}
?>

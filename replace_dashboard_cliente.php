<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
//  Script para substituir seção dashboard no arquivo dashboard_cliente_enhanced.php

$file = __DIR__ . '/dashboard_cliente_enhanced.php';
$content = file_get_contents($file);

// Encontrar início e fim da seção dashboard
$startMarker = '<?php include __DIR__ . \'/dashboard_section_new.php\'; ?>';
$endMarker = '<!-- Projects Section -->';

$startPos = strpos($content, $startMarker);
$endPos = strpos($content, $endMarker);

if ($startPos !== false && $endPos !== false) {
    // Pegar conteúdo antes do dashboard
    $before = substr($content, 0, $startPos);
    
    // Pegar conteúdo depois (incluindo Projects Section)
    $after = substr($content, $endPos);
    
    // Novo dashboard com include
    $newDashboard = '<?php include __DIR__ . \'/dashboard_section_new.php\'; ?>

            ';
    
    // Juntar tudo
    $newContent = $before . $newDashboard . $after;
    
    // Salvar
    file_put_contents($file, $newContent);
    
    echo "✅ Dashboard substituído com sucesso!\n";
    echo "Bytes removidos: " . (strlen($content) - strlen($newContent)) . "\n";
} else {
    echo "❌ Erro: Marcadores não encontrados\n";
    echo "Start: " . ($startPos !== false ? "OK ($startPos)" : "FALHOU") . "\n";
    echo "End: " . ($endPos !== false ? "OK ($endPos)" : "FALHOU") . "\n";
}
?>

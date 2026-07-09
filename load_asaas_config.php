<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Carregar configuração do Asaas
 * Suporta tanto ASAAS_SANDBOX quanto ASAAS_ENV
 */

$envFile = __DIR__ . '/.env';

if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    
    // Extrair ASAAS_API_KEY (removendo espaços/caracteres especiais)
    if (preg_match('/ASAAS_API_KEY=\s*(.+)/', $envContent, $matches)) {
        $apiKey = trim($matches[1]);
        // Remover possíveis aspas
        $apiKey = trim($apiKey, '"\'');
        define('ASAAS_API_KEY', $apiKey);
    } else {
        define('ASAAS_API_KEY', '');
    }
    
    // Extrair ASAAS_SANDBOX (primeiro verifica explícito)
    $isSandbox = true; // Default seguro
    
    if (preg_match('/ASAAS_SANDBOX=\s*(.+)/', $envContent, $matches)) {
        $sandbox = strtolower(trim($matches[1]));
        $isSandbox = ($sandbox === 'true' || $sandbox === '1' || $sandbox === 'yes');
    } 
    // Se não encontrou ASAAS_SANDBOX, tenta ASAAS_ENV
    elseif (preg_match('/ASAAS_ENV=\s*(.+)/', $envContent, $matches)) {
        $env = strtolower(trim($matches[1]));
        // Se é production, NÃO é sandbox
        $isSandbox = ($env !== 'production' && $env !== 'prod');
    }
    
    define('ASAAS_SANDBOX', $isSandbox);
    
} else {
    define('ASAAS_API_KEY', '');
    define('ASAAS_SANDBOX', true);
}

// Debug - log detalhado
$keyPreview = empty(ASAAS_API_KEY) ? 'NOT SET' : substr(ASAAS_API_KEY, 0, 20) . '...';
error_log("Asaas config loaded - API Key: {$keyPreview} - Sandbox: " . (ASAAS_SANDBOX ? 'YES (sandbox.asaas.com)' : 'NO (www.asaas.com)'));
?>

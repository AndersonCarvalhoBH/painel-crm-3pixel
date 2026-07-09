<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();

echo "<pre>";
echo "=== DIAGNÓSTICO DO MÓDULO DE EMAILS ===\n\n";

// 1. Verificar tabelas
$tables = ['email_templates', 'email_events', 'email_automations', 'email_queue', 'email_logs', 'email_layouts'];
echo "1. VERIFICAÇÃO DE TABELAS:\n";
foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as c FROM {$table}");
        $count = $stmt->fetchColumn();
        echo "   ✓ {$table}: {$count} registros\n";
    } catch (Exception $e) {
        echo "   ✗ {$table}: NÃO EXISTE\n";
    }
}

// 2. Verificar config SMTP
echo "\n2. CONFIGURAÇÃO SMTP:\n";
$smtpFile = __DIR__ . '/config/smtp.php';
if (file_exists($smtpFile)) {
    require_once $smtpFile;
    if (function_exists('loadSmtpConfig')) {
        $cfg = loadSmtpConfig();
        echo "   Host: " . ($cfg['host'] ?? 'NÃO DEFINIDO') . "\n";
        echo "   Port: " . ($cfg['port'] ?? 'NÃO DEFINIDO') . "\n";
        echo "   User: " . ($cfg['user'] ?? 'NÃO DEFINIDO') . "\n";
        echo "   Pass: " . (strlen($cfg['pass'] ?? '') > 0 ? '********' : 'NÃO DEFINIDO') . "\n";
        echo "   From: " . ($cfg['from_email'] ?? 'NÃO DEFINIDO') . "\n";
    }
} else {
    echo "   ✗ Arquivo config/smtp.php NÃO EXISTE\n";
}

// 3. Verificar .env
echo "\n3. VARIÁVEIS DE AMBIENTE:\n";
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    echo "   ✓ Arquivo .env existe\n";
    $envContent = file_get_contents($envFile);
    // Procurar por RESEND ou SMTP
    if (preg_match('/RESEND_API_KEY=(.+)/i', $envContent, $matches)) {
        echo "   RESEND_API_KEY: " . substr($matches[1], 0, 10) . "...\n";
    } else {
        echo "   ✗ RESEND_API_KEY NÃO ENCONTRADA\n";
    }
} else {
    echo "   ✗ Arquivo .env NÃO EXISTE\n";
}

// 4. Verificar app_settings
echo "\n4. CONFIGURAÇÕES DO BANCO (app_settings):\n";
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE category = 'smtp' OR setting_key LIKE '%smtp%' OR setting_key LIKE '%email%'");
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($settings) > 0) {
        foreach ($settings as $s) {
            $val = $s['setting_value'];
            if (stripos($s['setting_key'], 'pass') !== false || stripos($s['setting_key'], 'key') !== false) {
                $val = strlen($val) > 0 ? '********' : 'VAZIO';
            }
            echo "   {$s['setting_key']}: {$val}\n";
        }
    } else {
        echo "   Nenhuma configuração SMTP encontrada\n";
    }
} catch (Exception $e) {
    echo "   Erro: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DO DIAGNÓSTICO ===\n";
echo "</pre>";
?>

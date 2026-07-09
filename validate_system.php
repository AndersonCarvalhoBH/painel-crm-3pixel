<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Script de Validação do Sistema
 * Verifica se todas as configurações estão corretas
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "🔍 VALIDAÇÃO DO SISTEMA CRM\n";
echo "============================\n\n";

$errors = [];
$warnings = [];
$success = [];

// 1. Verificar Banco de Dados
echo "1️⃣  Verificando Banco de Dados...\n";
try {
    require_once __DIR__ . '/config/database.php';
    $pdo = Database::getInstance()->getConnection();
    $success[] = "✅ Conexão com banco de dados OK";
    
    // Verificar tabelas essenciais
    $tables = [
        'users', 'clients', 'projects', 'plans', 'briefings',
        'ai_generated_documents', 'ai_processing_queue', 
        'proposals', 'contracts', 'checkouts'
    ];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            $success[] = "✅ Tabela '$table' existe";
        } else {
            $errors[] = "❌ Tabela '$table' NÃO existe";
        }
    }
    
} catch (Exception $e) {
    $errors[] = "❌ Erro no banco de dados: " . $e->getMessage();
}

echo "\n";

// 2. Verificar Arquivos de Cron
echo "2️⃣  Verificando Arquivos de Cron...\n";
$cronFiles = [
    'cron_process_ai_queue.php',
    'cron_sync_asaas.php',
    'cron_delinquency.php',
    'cron_email_queue.php',
    'cron_tickets_sla.php',
    'cron_suspension.php',
    'cron_backup.php',
    'cron_monitor.php'
];

foreach ($cronFiles as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        $success[] = "✅ Arquivo '$file' existe";
    } else {
        $errors[] = "❌ Arquivo '$file' NÃO existe";
    }
}

echo "\n";

// 3. Verificar Diretório de Logs
echo "3️⃣  Verificando Diretório de Logs...\n";
$logDir = __DIR__ . '/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
    $warnings[] = "⚠️  Diretório 'logs' criado";
} else {
    $success[] = "✅ Diretório 'logs' existe";
}

if (is_writable($logDir)) {
    $success[] = "✅ Diretório 'logs' tem permissão de escrita";
} else {
    $errors[] = "❌ Diretório 'logs' NÃO tem permissão de escrita";
}

echo "\n";

// 4. Verificar Classes Essenciais
echo "4️⃣  Verificando Classes...\n";
$classes = [
    'classes/AIService.php',
    'classes/EmailQueueService.php',
    'classes/WhmService.php',
    'classes/Logger.php'
];

foreach ($classes as $class) {
    if (file_exists(__DIR__ . '/' . $class)) {
        $success[] = "✅ Classe '$class' existe";
    } else {
        $warnings[] = "⚠️  Classe '$class' NÃO existe";
    }
}

echo "\n";

// 5. Verificar Templates
echo "5️⃣  Verificando Templates...\n";
$templates = [
    'templates/proposal_template.php',
    'templates/contract_template.php'
];

foreach ($templates as $template) {
    if (file_exists(__DIR__ . '/' . $template)) {
        $success[] = "✅ Template '$template' existe";
    } else {
        $warnings[] = "⚠️  Template '$template' NÃO existe";
    }
}

echo "\n";

// 6. Verificar Seções do Admin
echo "6️⃣  Verificando Seções do Admin...\n";
$sections = [
    'section_ai_integration.php',
    'section_cron_management.php',
    'section_checkout_links.php',
    'section_settings_new.php'
];

foreach ($sections as $section) {
    if (file_exists(__DIR__ . '/' . $section)) {
        $success[] = "✅ Seção '$section' existe";
    } else {
        $errors[] = "❌ Seção '$section' NÃO existe";
    }
}

echo "\n";

// 7. Verificar Configurações de IA
echo "7️⃣  Verificando Configurações de IA...\n";
try {
    $stmt = $pdo->query("SELECT config_value FROM system_config WHERE config_key = 'gemini_api_key'");
    $geminiKey = $stmt->fetchColumn();
    
    if ($geminiKey && strlen($geminiKey) > 10) {
        $success[] = "✅ API Key Gemini configurada";
    } else {
        $warnings[] = "⚠️  API Key Gemini NÃO configurada";
    }
    
    $stmt = $pdo->query("SELECT config_value FROM system_config WHERE config_key = 'openai_api_key'");
    $openaiKey = $stmt->fetchColumn();
    
    if ($openaiKey && strlen($openaiKey) > 10) {
        $success[] = "✅ API Key OpenAI configurada (opcional)";
    } else {
        $warnings[] = "⚠️  API Key OpenAI NÃO configurada (opcional)";
    }
    
} catch (Exception $e) {
    $warnings[] = "⚠️  Não foi possível verificar configurações de IA";
}

echo "\n";

// 8. Verificar Planos Ativos
echo "8️⃣  Verificando Planos...\n";
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM plans WHERE active = 1");
    $activePlans = $stmt->fetchColumn();
    
    if ($activePlans > 0) {
        $success[] = "✅ $activePlans plano(s) ativo(s) encontrado(s)";
    } else {
        $warnings[] = "⚠️  Nenhum plano ativo encontrado";
    }
    
} catch (Exception $e) {
    $warnings[] = "⚠️  Não foi possível verificar planos";
}

echo "\n";

// 9. Verificar Permissões de Arquivos
echo "9️⃣  Verificando Permissões...\n";
$writableDirs = ['logs', 'uploads', 'backups'];

foreach ($writableDirs as $dir) {
    $fullPath = __DIR__ . '/' . $dir;
    if (!is_dir($fullPath)) {
        mkdir($fullPath, 0755, true);
        $warnings[] = "⚠️  Diretório '$dir' criado";
    }
    
    if (is_writable($fullPath)) {
        $success[] = "✅ Diretório '$dir' tem permissão de escrita";
    } else {
        $errors[] = "❌ Diretório '$dir' NÃO tem permissão de escrita";
    }
}

echo "\n";

// 10. Verificar PHP Extensions
echo "🔟 Verificando Extensões PHP...\n";
$requiredExtensions = ['pdo', 'pdo_mysql', 'curl', 'json', 'mbstring'];

foreach ($requiredExtensions as $ext) {
    if (extension_loaded($ext)) {
        $success[] = "✅ Extensão '$ext' carregada";
    } else {
        $errors[] = "❌ Extensão '$ext' NÃO carregada";
    }
}

echo "\n";

// Resumo Final
echo "============================\n";
echo "📊 RESUMO DA VALIDAÇÃO\n";
echo "============================\n\n";

echo "✅ Sucessos: " . count($success) . "\n";
echo "⚠️  Avisos: " . count($warnings) . "\n";
echo "❌ Erros: " . count($errors) . "\n\n";

if (count($errors) > 0) {
    echo "❌ ERROS CRÍTICOS:\n";
    foreach ($errors as $error) {
        echo "   $error\n";
    }
    echo "\n";
}

if (count($warnings) > 0) {
    echo "⚠️  AVISOS:\n";
    foreach ($warnings as $warning) {
        echo "   $warning\n";
    }
    echo "\n";
}

// Conclusão
echo "============================\n";
if (count($errors) === 0) {
    echo "🎉 SISTEMA VALIDADO COM SUCESSO!\n";
    echo "============================\n\n";
    echo "Próximos passos:\n";
    echo "1. Configure as APIs de IA (Admin → Integrações IA)\n";
    echo "2. Configure os Cron Jobs no servidor\n";
    echo "3. Teste um checkout completo\n";
    echo "4. Verifique os logs dos crons\n\n";
} else {
    echo "⚠️  SISTEMA COM ERROS!\n";
    echo "============================\n\n";
    echo "Corrija os erros acima antes de usar o sistema.\n\n";
}

// Informações Adicionais
echo "📚 DOCUMENTAÇÃO:\n";
echo "   - README_SISTEMA_COMPLETO.md\n";
echo "   - GUIA_RAPIDO_CRON_E_CHECKOUT.md\n";
echo "   - CHECKLIST_CONFIGURACAO_FINAL.md\n";
echo "   - MANUAL_DE_USO_SISTEMA_COMPLETO.md\n\n";

echo "🔧 SUPORTE:\n";
echo "   - Logs: Admin → Configurações → Cron Jobs\n";
echo "   - Testes: Cada seção tem botão de teste\n";
echo "   - Monitoramento: Dashboard e estatísticas\n\n";

echo "Validação concluída em " . date('d/m/Y H:i:s') . "\n";

<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">Acesso negado</div>';
    exit;
}

$section = $_GET['section'] ?? 'dashboard';

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    switch ($section) {
        case 'dashboard':
            // Dashboard Executivo - Command Center
            include __DIR__ . '/load_section_dashboard.php';
            break;
            
        case 'tarefas':
            include __DIR__ . '/load_section_tarefas.php';
            break;
            
        case 'financeiro':
            include __DIR__ . '/load_section_financeiro.php';
            break;
            
        case 'ftp':
            include __DIR__ . '/load_section_ftp.php';
            break;
            
        case 'backup':
            include __DIR__ . '/load_section_backup.php';
            break;
            
        case 'configuracoes':
            include __DIR__ . '/load_section_backup.php';
            break;







        case 'documents':
            include __DIR__ . '/load_section_documents.php';
            break;
            
        default:
            // Outras seções mantêm o código original
            // Se o arquivo específico não existir, mostrar mensagem
            echo '<div class="p-8"><div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-6 py-4 rounded-lg">';
            echo '<p class="font-semibold"><i class="fas fa-exclamation-triangle mr-2"></i>Seção em desenvolvimento</p>';
            echo '<p class="text-sm mt-2">A seção "' . htmlspecialchars($section) . '" ainda não foi implementada.</p>';
            echo '</div></div>';
            break;
    }
    
} catch (Exception $e) {
    echo '<div class="p-8"><div class="bg-red-50 border border-red-200 text-red-800 px-6 py-4 rounded-lg">';
    echo '<p class="font-semibold"><i class="fas fa-exclamation-circle mr-2"></i>Erro</p>';
    echo '<p class="text-sm mt-2">' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '</div></div>';
}
?>

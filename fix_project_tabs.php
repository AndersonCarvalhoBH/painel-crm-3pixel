<?php
// fix_project_tabs.php - Corrige as abas do projeto
// REMOVA APÓS O USO!
header('Content-Type: text/html; charset=utf-8');
session_start();

require_once __DIR__ . '/config/database.php';

$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 20;

try {
    $pdo = Database::getInstance()->getConnection();

    // Todas as abas disponíveis no sistema
    $allTabs = ['overview', 'training', 'tasks', 'tickets', 'comments', 'files', 'notes', 'briefing', 'contracts', 'proposals', 'invoices', 'checklists'];
    
    // Verificar estado atual
    $stmt = $pdo->prepare("SELECT id, name, visible_tabs FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$project) {
        echo "<p style='color:red'>❌ Projeto #$projectId não encontrado!</p>";
        exit;
    }
    
    echo "<h2 style='font-family:monospace'>🔧 Corrigindo Abas - Projeto #$projectId: " . htmlspecialchars($project['name']) . "</h2>";
    echo "<p><b>visible_tabs ANTES:</b> " . htmlspecialchars($project['visible_tabs'] ?? 'NULL') . "</p>";
    
    if (isset($_GET['fix']) && $_GET['fix'] === '1') {
        // Atualizar com todas as abas
        $newTabs = json_encode($allTabs);
        $stmt = $pdo->prepare("UPDATE projects SET visible_tabs = ? WHERE id = ?");
        $stmt->execute([$newTabs, $projectId]);
        
        echo "<p style='color:green'><b>✅ CORRIGIDO!</b></p>";
        echo "<p><b>visible_tabs AGORA:</b> $newTabs</p>";
        echo "<p><a href='https://painel.3pixeldesign.com.br/project_admin.php?project_id=$projectId' target='_blank'>🔗 Clique aqui para verificar o projeto</a></p>";
    } else {
        echo "<p style='color:orange'>⚠️ Para corrigir, clique no botão abaixo:</p>";
        echo "<a href='?project_id=$projectId&fix=1' style='background:green;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;font-family:monospace;font-size:16px'>✅ RESTAURAR TODAS AS ABAS</a>";
        echo "<p style='font-family:monospace;margin-top:15px'>Abas que serão restauradas: " . implode(', ', $allTabs) . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erro: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

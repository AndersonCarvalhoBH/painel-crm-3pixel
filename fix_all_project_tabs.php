<?php
// fix_all_project_tabs.php - Restaura abas em TODOS os projetos
// REMOVA APÓS O USO!
header('Content-Type: text/html; charset=utf-8');
session_start();

require_once __DIR__ . '/config/database.php';

$allTabs = ['overview', 'training', 'tasks', 'tickets', 'comments', 'files', 'notes', 'briefing', 'contracts', 'proposals', 'invoices', 'checklists'];
$newTabsJson = json_encode($allTabs);

try {
    $pdo = Database::getInstance()->getConnection();

    // Listar todos os projetos e seu estado atual
    $projects = $pdo->query("SELECT id, name, visible_tabs FROM projects WHERE deleted_at IS NULL ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

    echo "<h2 style='font-family:monospace'>🔧 Corrigindo Abas - TODOS os Projetos</h2>";
    echo "<p>Total de projetos encontrados: <b>" . count($projects) . "</b></p>";

    if (isset($_GET['fix']) && $_GET['fix'] === 'all') {
        // EXECUTAR CORREÇÃO EM TODOS
        $stmt = $pdo->prepare("UPDATE projects SET visible_tabs = ? WHERE deleted_at IS NULL");
        $stmt->execute([$newTabsJson]);
        $affected = $stmt->rowCount();

        echo "<p style='color:green;font-size:18px'><b>✅ $affected projetos corrigidos com sucesso!</b></p>";
        echo "<p><b>Abas restauradas em todos:</b> " . implode(', ', $allTabs) . "</p>";
        echo "<br><p><b>Verificar projetos:</b></p><ul style='font-family:monospace'>";
        foreach ($projects as $p) {
            echo "<li><a href='https://painel.3pixeldesign.com.br/project_admin.php?project_id={$p['id']}' target='_blank'>#{$p['id']} - " . htmlspecialchars($p['name']) . "</a></li>";
        }
        echo "</ul>";
    } else {
        // MOSTRAR DIAGNÓSTICO ANTES DE APLICAR
        echo "<table border='1' cellpadding='6' style='font-family:monospace;font-size:12px;border-collapse:collapse;width:100%'>";
        echo "<tr style='background:#eee'><th>ID</th><th>Nome</th><th>visible_tabs atual</th><th>Status</th></tr>";
        
        $needsFix = 0;
        foreach ($projects as $p) {
            $current = $p['visible_tabs'];
            $decoded = json_decode($current ?? '[]', true);
            $isNull = $current === null;
            $isEmpty = !$isNull && empty($decoded);
            $isMissing = !$isNull && !$isEmpty && count($decoded) < count($allTabs);
            
            $statusText = '';
            $rowColor = '#fff';
            if ($isNull) { $statusText = '❌ NULL'; $rowColor = '#fee'; $needsFix++; }
            elseif ($isEmpty) { $statusText = '❌ VAZIO'; $rowColor = '#fee'; $needsFix++; }
            elseif ($isMissing) { $statusText = '⚠️ INCOMPLETO (' . count($decoded) . '/' . count($allTabs) . ' abas)'; $rowColor = '#ffe'; $needsFix++; }
            else { $statusText = '✅ OK'; $rowColor = '#efe'; }
            
            echo "<tr style='background:$rowColor'>";
            echo "<td>{$p['id']}</td>";
            echo "<td>" . htmlspecialchars($p['name']) . "</td>";
            echo "<td style='max-width:300px;word-break:break-all'>" . htmlspecialchars($current ?? 'NULL') . "</td>";
            echo "<td>$statusText</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<br><p><b>$needsFix projetos precisam de correção.</b></p>";
        echo "<br><a href='?fix=all' style='background:green;color:white;padding:12px 25px;text-decoration:none;border-radius:5px;font-family:monospace;font-size:16px;display:inline-block'>✅ CORRIGIR TODOS OS " . count($projects) . " PROJETOS</a>";
        echo "<p style='font-family:monospace;color:#555;margin-top:10px'>Abas que serão aplicadas: " . implode(', ', $allTabs) . "</p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erro: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

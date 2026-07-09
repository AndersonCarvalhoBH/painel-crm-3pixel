<?php
// search_hash_db.php - Busca o hash da proposta em todas as tabelas do banco
// REMOVA APÓS O USO!
header('Content-Type: text/plain; charset=utf-8');
session_start();
require_once __DIR__ . '/config/database.php';

$hash = '8c6fb1d87b1eebee74b028f26b1904d1';
$pdo = Database::getInstance()->getConnection();

echo "=== Buscando proposta hash: $hash ===\n\n";

// 1. Ver todas as tabelas
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Total de tabelas: " . count($tables) . "\n\n";

// 2. Verificar tabelas com dados de propostas/documentos
$relevant = [];
foreach ($tables as $t) {
    if (preg_match('/(propos|quot|document|contract)/i', $t)) {
        $cnt = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "Tabela $t: $cnt registros\n";
        if ($cnt > 0) {
            $cols = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_COLUMN);
            echo "  Colunas: " . implode(', ', $cols) . "\n";
            $sample = $pdo->query("SELECT * FROM `$t` LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($sample as $row) {
                echo "  => " . substr(json_encode($row, JSON_UNESCAPED_UNICODE), 0, 300) . "\n";
            }
        }
        echo "\n";
    }
}

// 3. Buscar o hash em TODAS as tabelas de texto
echo "\n=== Busca pelo hash em todas as tabelas ===\n";
$found = false;
foreach ($tables as $t) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
        $textCols = array_filter($cols, function($c) {
            return preg_match('/(varchar|text|char|longtext|mediumtext)/i', $c['Type']);
        });
        foreach ($textCols as $col) {
            $colName = $col['Field'];
            $cnt = $pdo->prepare("SELECT COUNT(*) FROM `$t` WHERE `$colName` LIKE ?");
            $cnt->execute(["%$hash%"]);
            if ($cnt->fetchColumn() > 0) {
                echo "\n*** HASH ENCONTRADO em tabela=$t coluna=$colName ***\n";
                $rows = $pdo->prepare("SELECT * FROM `$t` WHERE `$colName` LIKE ?");
                $rows->execute(["%$hash%"]);
                foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
                }
                $found = true;
            }
        }
    } catch (Exception $e) {
        // ignorar tabelas com erro
    }
}

if (!$found) {
    echo "\n=== Hash NAO encontrado em nenhuma tabela ===\n";
    echo "\n--- Estado atual da tabela documents ---\n";
    $cnt = $pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
    echo "Registros em documents: $cnt\n";
    
    // Verificar logs ou histórico
    echo "\n--- Verificando tabela notifications (pode ter log de criação) ---\n";
    $notif = $pdo->query("SELECT * FROM notifications WHERE message LIKE '%proposta%' OR message LIKE '%document%' ORDER BY created_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    if ($notif) {
        foreach ($notif as $n) {
            echo json_encode($n, JSON_UNESCAPED_UNICODE) . "\n";
        }
    } else {
        echo "Sem notificações relacionadas\n";
    }
}
?>

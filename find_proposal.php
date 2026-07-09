<?php
header('Content-Type: text/plain; charset=utf-8');
session_start();
require_once __DIR__ . '/config/database.php';

$pdo = Database::getInstance()->getConnection();
$hash = '8c6fb1d87b1eebee74b028f26b1904d1';

echo "=== DIAGNOSTICO PROPOSTAS ===\n\n";

// Listar tabelas com proposal
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Tabelas existentes com 'proposal' no nome:\n";
foreach ($tables as $t) {
    if (stripos($t, 'propos') !== false || stripos($t, 'document') !== false) {
        try {
            $cnt = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
            echo "  - $t: $cnt registros\n";
        } catch(Exception $e) {
            echo "  - $t: ERRO\n";
        }
    }
}

echo "\n=== Verificando cada tabela pelo hash ===\n";
foreach ($tables as $t) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $col) {
            $field = $col['Field'];
            if ($field === 'hash' || $field === 'token' || $field === 'public_hash') {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$t` WHERE `$field` = ?");
                $stmt->execute([$hash]);
                $cnt = $stmt->fetchColumn();
                if ($cnt > 0) {
                    echo "\n*** ENCONTRADO em tabela=$t campo=$field ***\n";
                    $row = $pdo->prepare("SELECT * FROM `$t` WHERE `$field` = ?");
                    $row->execute([$hash]);
                    echo json_encode($row->fetch(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
                }
            }
        }
    } catch(Exception $e) {}
}

echo "\n=== Dados na tabela documents ===\n";
$cnt = $pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
echo "Total: $cnt\n";
if ($cnt > 0) {
    $rows = $pdo->query("SELECT id, title, type, status, hash, created_at FROM documents LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        echo json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
    }
}

echo "\n=== Backup SQL - busca pelo hash ===\n";
$backups = glob(__DIR__ . '/backups/*.zip');
echo "Backups: " . count($backups) . "\n";
if (!empty($backups)) {
    foreach ($backups as $b) {
        echo "\n" . basename($b) . ":\n";
        $zip = new ZipArchive();
        if ($zip->open($b) !== true) { echo "  Erro ao abrir\n"; continue; }
        
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (stripos($name, '.sql') !== false) {
                $content = $zip->getFromName($name);
                $pos = strpos($content, $hash);
                if ($pos !== false) {
                    echo "  HASH ENCONTRADO em $name na posicao $pos!\n";
                    echo "  Trecho:\n" . substr($content, max(0, $pos - 500), 2000) . "\n";
                } else {
                    echo "  $name: hash nao encontrado (tamanho: " . number_format(strlen($content)) . " bytes)\n";
                    // Quantos INSERTs de proposal/document existem?
                    $propCount = substr_count(strtolower($content), 'project_proposals');
                    $docCount = substr_count(strtolower($content), 'into `documents`');
                    echo "    refs a project_proposals: $propCount\n";
                    echo "    refs a documents: $docCount\n";
                }
            }
        }
        $zip->close();
    }
}
?>

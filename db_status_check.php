<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    echo "--- STATUS DOS CLIENTES (Count) ---\n";
    $stmt = $pdo->query("SELECT status, COUNT(*) as total FROM clients GROUP BY status");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results as $row) {
        // Tratar NULL explicitamente
        $statusDisplay = ($row['status'] === null) ? 'NULL (Vazio)' : "'{$row['status']}'";
        echo "Status: $statusDisplay | Total: {$row['total']}\n";
    }
    
    echo "\n--- ESTRUTURA DA TABELA CLIENTES (Status) ---\n";
    $stmt = $pdo->query("DESCRIBE clients status");
    $col = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Tipo da Coluna: " . $col['Type'] . "\n";
    echo "Default: " . $col['Default'] . "\n";
    
    echo "\n--- TOTAL DE CLIENTES ---\n";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clients");
    $total = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total Geral: {$total['total']}\n";

} catch (Exception $e) {
    echo "Erro: " . $e->getMessage() . "\n";
}
?>

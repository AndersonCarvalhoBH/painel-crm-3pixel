<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// _setup_db.php - Adiciona colunas faltantes para o módulo de tarefas
require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    $columns = [
        'is_billable' => "TINYINT(1) DEFAULT 0",
        'hourly_rate' => "DECIMAL(10,2) DEFAULT 0.00",
        'estimated_hours' => "DECIMAL(10,2) DEFAULT 0.00",
        'time_tracked' => "INT DEFAULT 0", // Em segundos
        'checklist' => "TEXT",
        'tags' => "TEXT",
        'attachments' => "TEXT",
        'start_date' => "DATE",
        'completed_at' => "DATETIME"
    ];
    
    $added = [];
    $existing = [];
    
    foreach ($columns as $col => $def) {
        // Verificar se coluna existe
        $stmt = $pdo->query("SHOW COLUMNS FROM project_tasks LIKE '$col'");
        if ($stmt->rowCount() == 0) {
            // Adicionar coluna
            $pdo->exec("ALTER TABLE project_tasks ADD COLUMN $col $def");
            $added[] = $col;
        } else {
            $existing[] = $col;
        }
    }
    
    echo "Sucesso! <br>";
    echo "Adicionadas: " . implode(", ", $added) . "<br>";
    echo "Já existiam: " . implode(", ", $existing) . "<br>";
    
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage();
}
?>

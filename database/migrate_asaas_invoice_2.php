<?php
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Add columns to track Asaas invoices on project_invoices
    $pdo->exec("
        ALTER TABLE project_invoices
        MODIFY uploaded_by INT(11) NULL
    ");
    
    echo "Tabela project_invoices modificado: uploaded_by aceita NULL.\n";
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage() . "\n";
}
?>

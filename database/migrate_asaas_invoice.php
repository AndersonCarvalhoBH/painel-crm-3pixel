<?php
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Add columns to track Asaas invoices on project_invoices
    $pdo->exec("
        ALTER TABLE project_invoices
        ADD COLUMN asaas_invoice_id VARCHAR(100) NULL,
        ADD COLUMN status VARCHAR(50) DEFAULT 'PENDING'
    ");
    
    echo "Tabela project_invoices atualizada com sucesso com colunas asaas_invoice_id e status.\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Colunas já existem na tabela.\n";
    } else {
        echo "Erro: " . $e->getMessage() . "\n";
    }
}
?>

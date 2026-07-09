<?php
require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Identificar duplicados por asaas_id
    $sql = "SELECT asaas_id, COUNT(*) as cnt 
            FROM expenses 
            WHERE asaas_id IS NOT NULL AND asaas_id != ''
            GROUP BY asaas_id 
            HAVING cnt > 1";
            
    $stmt = $pdo->query($sql);
    $duplicates = $stmt->fetchAll();
    
    $removed = 0;
    foreach ($duplicates as $dup) {
        $asaasId = $dup['asaas_id'];
        // Manter o ID mais antigo, deletar os outros
        $delStmt = $pdo->prepare("DELETE FROM expenses 
                                WHERE asaas_id = ? 
                                AND id NOT IN (SELECT min_id FROM (SELECT MIN(id) as min_id FROM expenses WHERE asaas_id = ?) as t)");
        $delStmt->execute([$asaasId, $asaasId]);
        $removed += $delStmt->rowCount();
    }
    
    echo "Cleanup complete. Removed $removed duplicate entries.";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

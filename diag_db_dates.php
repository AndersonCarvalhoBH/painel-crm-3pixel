<?php
require_once __DIR__ . '/config/database.php';
try {
    $pdo = Database::getInstance()->getConnection();
    echo "<h1>Database Diagnostic</h1>";
    
    $stmt = $pdo->prepare("
        SELECT c.name as client, p.name as project, pb.next_billing_date 
        FROM projects p 
        JOIN project_billing pb ON pb.project_id = p.id 
        JOIN clients c ON p.client_id = c.id
        WHERE c.name LIKE ?
    ");
    
    $names = ['Eduardo Fernandes do Carmo', 'iete', 'FarmSat'];
    foreach ($names as $name) {
        $stmt->execute(["%$name%"]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<h3>Results for $name</h3>";
        echo "<pre>" . print_r($results, true) . "</pre>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

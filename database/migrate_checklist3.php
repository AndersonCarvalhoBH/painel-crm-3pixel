<?php
require "../config/database.php"; 
try {
    $pdo = Database::getInstance()->getConnection(); 
    $pdo->query("ALTER TABLE project_checklists ADD COLUMN accepted_at DATETIME;");
    $pdo->query("ALTER TABLE project_checklists ADD COLUMN accepted_ip VARCHAR(50);");
    echo "Columns added to project_checklists successfully\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist in project_checklists\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
?>

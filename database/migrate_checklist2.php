<?php
$db = require "../config/database.php"; 
$pdo = Database::getInstance()->getConnection(); 
$pdo->query("CREATE TABLE IF NOT EXISTS project_checklists (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    project_id INT NOT NULL, 
    title VARCHAR(255) NOT NULL, 
    status VARCHAR(50) DEFAULT 'DRAFT', 
    content_html LONGTEXT, 
    check_data LONGTEXT, 
    hash VARCHAR(64), 
    amount DECIMAL(10,2), 
    valid_until DATE, 
    accepted_at DATETIME, 
    accepted_ip VARCHAR(50), 
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP, 
    updated_at DATETIME ON UPDATE CURRENT_TIMESTAMP
)");
echo "Success";
?>

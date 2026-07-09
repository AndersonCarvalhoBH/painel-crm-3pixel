<?php
$db = require "../config/database.php"; 
$pdo = Database::getInstance()->getConnection(); 
$pdo->query("ALTER TABLE document_templates MODIFY COLUMN type ENUM('CONTRACT','PROPOSAL','CHECKLIST') NOT NULL");
$pdo->query("ALTER TABLE documents MODIFY COLUMN type ENUM('contract','proposal','checklist') NOT NULL DEFAULT 'contract'");
$pdo->query("ALTER TABLE documents ADD COLUMN IF NOT EXISTS check_data LONGTEXT NULL AFTER content");
echo "Success";
?>

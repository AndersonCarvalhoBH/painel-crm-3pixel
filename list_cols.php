<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
require "config/database.php"; 
try {
    $pdo = Database::getInstance()->getConnection(); 
    $stmt = $pdo->query("SHOW COLUMNS FROM document_templates");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage() . "\n";
}
?>

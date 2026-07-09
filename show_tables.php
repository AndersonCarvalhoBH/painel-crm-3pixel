<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
require_once __DIR__ . '/config/database.php';
try {
    $pdo = Database::getInstance()->getConnection();
    print_r($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

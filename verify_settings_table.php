<?php
header('Content-Type: text/plain; charset=utf-8');
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    // 1. Database name
    $dbName = $pdo->query("SELECT DATABASE()")->fetchColumn();
    echo "Active DB: $dbName\n\n";
    
    // 2. Describe app_settings
    echo "Describe app_settings:\n";
    $stmt = $pdo->query("DESCRIBE app_settings");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo "  - {$c['Field']} ({$c['Type']})\n";
    }
    echo "\n";
    
    // 3. Test insert
    echo "Testing Insert...\n";
    $stmt = $pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->execute(['test_verification_key', 'test_verification_value', 'test_verification_value']);
    echo "Insert Successful!\n";
    
    // Cleanup test key
    $pdo->exec("DELETE FROM app_settings WHERE setting_key = 'test_verification_key'");
    echo "Cleanup Successful!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

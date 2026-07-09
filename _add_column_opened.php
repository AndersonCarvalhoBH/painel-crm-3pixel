<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Add opened_at column
    try {
        $pdo->exec("ALTER TABLE email_logs ADD COLUMN opened_at DATETIME NULL AFTER sent_at");
        echo "Column 'opened_at' added successfully.<br>";
    } catch (Exception $e) {
        echo "Column 'opened_at' likely already exists: " . $e->getMessage() . "<br>";
    }

    // Verify it exists now
    $stmt = $pdo->query("SHOW COLUMNS FROM email_logs LIKE 'opened_at'");
    if ($stmt->fetch()) {
        echo "VERIFIED: Column 'opened_at' exists.<br>";
    } else {
        echo "ERROR: Column 'opened_at' still missing.<br>";
    }

} catch (Exception $e) {
    echo "Fatal Error: " . $e->getMessage();
}

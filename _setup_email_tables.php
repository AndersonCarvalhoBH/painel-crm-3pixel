<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// _setup_email_tables.php - Debug Version
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Step 1: Script started.<br>";

$dbFile = __DIR__ . '/config/database.php';
if (!file_exists($dbFile)) {
    die("Error: Config file not found at $dbFile");
}
echo "Step 2: Found config/database.php at $dbFile<br>";

try {
    require_once $dbFile;
    echo "Step 3: Included config/database.php.<br>";
} catch (Throwable $t) {
    die("Error including file: " . $t->getMessage());
}

try {
    if (!class_exists('Database')) {
        die("Error: Class Database not found after include.<br>");
    }
    echo "Step 4: Class Database exists.<br>";
    
    $db = Database::getInstance();
    echo "Step 5: Got Database instance.<br>";
    
    $pdo = $db->getConnection();
    echo "Step 6: Got PDO connection.<br>";

    $sqls = [
        "CREATE TABLE IF NOT EXISTS email_templates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            subject VARCHAR(255),
            content TEXT,
            category VARCHAR(50) DEFAULT 'geral',
            status VARCHAR(20) DEFAULT 'draft',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS email_automations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_code VARCHAR(50) NOT NULL,
            template_id INT,
            delay_minutes INT DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS email_queue (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_code VARCHAR(50),
            to_email VARCHAR(255),
            template_id INT,
            status ENUM('pending', 'sending', 'sent', 'failed', 'canceled') DEFAULT 'pending',
            attempts INT DEFAULT 0,
            last_error TEXT,
            next_attempt_at DATETIME,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS email_layouts (
            layout_key VARCHAR(50) PRIMARY KEY,
            html_content TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS app_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category VARCHAR(50) DEFAULT 'general',
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS email_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            queue_id INT NULL,
            event_code VARCHAR(50),
            template_id INT NULL,
            to_emails TEXT,
            cc_emails TEXT,
            bcc_emails TEXT,
            subject VARCHAR(255),
            body_html MEDIUMTEXT,
            body_text MEDIUMTEXT,
            status ENUM('sent', 'failed') DEFAULT 'sent',
            error_message TEXT,
            sent_at DATETIME NULL,
            opened_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )"
    ];

    foreach($sqls as $sql) {
        $pdo->exec($sql);
        echo "Executed SQL table check...<br>";
    }
    
    echo "SUCCESS: Tabelas de email criadas/verificadas com sucesso!";
    
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
} catch (Error $e) {
    echo "Fatal Error: " . $e->getMessage();
}
?>

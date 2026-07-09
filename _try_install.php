<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// _try_install.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Starting Install Check</h2>";

if (file_exists('config/database.php')) {
    echo "Found config/database.php<br>";
    require_once 'config/database.php';
} else {
    die("Config not found!");
}

try {
    if (!class_exists('Database')) {
        die("Database class not found after include.<br>");
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    echo "Database Connected!<br>";
    
    // Create Tables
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
    
    foreach ($sqls as $i => $sql) {
        $pdo->exec($sql);
        echo "Table query $i executed.<br>";
    }
    echo "<h3>ALL TABLES CREATED SUCCESSFULLY!</h3>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

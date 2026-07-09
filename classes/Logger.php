<?php

class Logger {
    private $pdo;
    private $tableName = 'system_logs';

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->ensureTableExists();
    }

    private function ensureTableExists() {
        // Create table if not exists
        // Added ip_address, user_agent, metadata for professional logging
        $sql = "CREATE TABLE IF NOT EXISTS {$this->tableName} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type ENUM('error', 'warning', 'info', 'success', 'debug') DEFAULT 'info',
            category VARCHAR(50) DEFAULT 'system',
            message TEXT,
            metadata JSON NULL,
            user_id INT NULL,
            user_name VARCHAR(255) NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (type),
            INDEX (category),
            INDEX (created_at),
            INDEX (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        
        try {
            $this->pdo->exec($sql);
        } catch (Exception $e) {
            // Table might exist or permission error
        }
    }

    public function log($type, $category, $message, $metadata = [], $userId = null, $userName = null) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Auto-fill user info if session is active and not provided
        if ($userId === null && isset($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
        }
        if ($userName === null && isset($_SESSION['user_name'])) {
            $userName = $_SESSION['user_name'];
        } elseif ($userName === null && isset($_SESSION['name'])) {
            $userName = $_SESSION['name'];
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $sql = "INSERT INTO {$this->tableName} 
                (type, category, message, metadata, user_id, user_name, ip_address, user_agent, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $type,
            $category,
            $message,
            !empty($metadata) ? json_encode($metadata) : null,
            $userId,
            $userName,
            $ip,
            $ua
        ]);
    }

    public function error($category, $message, $metadata = []) {
        $this->log('error', $category, $message, $metadata);
    }

    public function warning($category, $message, $metadata = []) {
        $this->log('warning', $category, $message, $metadata);
    }

    public function info($category, $message, $metadata = []) {
        $this->log('info', $category, $message, $metadata);
    }

    public function success($category, $message, $metadata = []) {
        $this->log('success', $category, $message, $metadata);
    }
}
?>

-- Support module schema updates

CREATE TABLE IF NOT EXISTS support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('open','in_progress','waiting_client','resolved','closed') DEFAULT 'open',
    priority ENUM('low','medium','high','urgent') DEFAULT 'medium',
    category VARCHAR(100) NULL,
    assigned_user_id INT NULL,
    channel VARCHAR(50) NULL,
    last_reply_at DATETIME NULL,
    last_reply_by ENUM('client','staff') NULL,
    closed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_client_id (client_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_admin TINYINT(1) DEFAULT 0,
    is_internal TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ticket_id (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure columns on existing tables
ALTER TABLE support_tickets MODIFY COLUMN status ENUM('open','in_progress','waiting_client','resolved','closed') DEFAULT 'open';
ALTER TABLE support_tickets ADD COLUMN IF NOT EXISTS category VARCHAR(100) NULL AFTER priority;
ALTER TABLE support_tickets ADD COLUMN IF NOT EXISTS assigned_user_id INT NULL AFTER category;
ALTER TABLE support_tickets ADD COLUMN IF NOT EXISTS channel VARCHAR(50) NULL AFTER assigned_user_id;
ALTER TABLE support_tickets ADD COLUMN IF NOT EXISTS last_reply_at DATETIME NULL AFTER updated_at;
ALTER TABLE support_tickets ADD COLUMN IF NOT EXISTS last_reply_by ENUM('client','staff') NULL AFTER last_reply_at;
ALTER TABLE support_tickets ADD COLUMN IF NOT EXISTS closed_at DATETIME NULL AFTER last_reply_by;
ALTER TABLE support_tickets ADD INDEX IF NOT EXISTS idx_assigned_user (assigned_user_id);

ALTER TABLE support_replies ADD COLUMN IF NOT EXISTS is_internal TINYINT(1) DEFAULT 0 AFTER is_admin;

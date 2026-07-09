-- Schema para logs de webhooks do Asaas

CREATE TABLE IF NOT EXISTS webhook_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50) NOT NULL,
    payment_id VARCHAR(100),
    customer_id VARCHAR(100),
    subscription_id VARCHAR(100),
    amount DECIMAL(10, 2) DEFAULT 0,
    status VARCHAR(50),
    description TEXT,
    payload JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_payment_id (payment_id),
    INDEX idx_customer_id (customer_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

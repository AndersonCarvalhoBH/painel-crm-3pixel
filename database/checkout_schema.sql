-- Schema para sistema de checkout externo
-- Criado em: 03/02/2024

-- Tabela para rastrear sessões de checkout
CREATE TABLE IF NOT EXISTS checkout_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_token VARCHAR(64) UNIQUE NOT NULL,
    plan_id INT NOT NULL,
    client_data JSON,                      -- Dados preenchidos pelo cliente
    payment_status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
    payment_method ENUM('pix', 'credit_card', 'boleto') NULL,
    asaas_payment_id VARCHAR(100),
    asaas_customer_id VARCHAR(100),
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE CASCADE,
    INDEX idx_session_token (session_token),
    INDEX idx_payment_status (payment_status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adicionar campo checkout_url na tabela plans
ALTER TABLE plans 
ADD COLUMN IF NOT EXISTS checkout_url VARCHAR(255) UNIQUE AFTER features,
ADD COLUMN IF NOT EXISTS checkout_enabled BOOLEAN DEFAULT TRUE AFTER checkout_url;

-- Criar índice para checkout_url
CREATE INDEX idx_checkout_url ON plans(checkout_url);

-- Gerar slugs para planos existentes (se houver)
UPDATE plans 
SET checkout_url = LOWER(REPLACE(REPLACE(name, ' ', '-'), 'ã', 'a'))
WHERE checkout_url IS NULL;

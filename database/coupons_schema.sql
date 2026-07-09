-- Sistema de Cupons de Desconto para Planos

-- Tabela de cupons
CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    
    -- Tipo de desconto
    discount_type ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
    discount_value DECIMAL(10,2) NOT NULL,
    
    -- Validade
    valid_from DATETIME NULL,
    valid_until DATETIME NULL,
    
    -- Limites de uso
    max_uses INT NULL COMMENT 'NULL = ilimitado',
    max_uses_per_user INT DEFAULT 1,
    current_uses INT DEFAULT 0,
    
    -- Restrições
    min_purchase_amount DECIMAL(10,2) NULL COMMENT 'Valor mínimo da compra',
    applicable_plans TEXT NULL COMMENT 'IDs dos planos separados por vírgula. NULL = todos',
    
    -- Status
    is_active TINYINT(1) DEFAULT 1,
    
    -- Auditoria
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_code (code),
    INDEX idx_active (is_active),
    INDEX idx_valid_until (valid_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de uso de cupons (histórico)
CREATE TABLE IF NOT EXISTS coupon_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT NOT NULL,
    user_id INT NULL,
    client_id INT NULL,
    subscription_id INT NULL,
    plan_id INT NOT NULL,
    
    -- Valores
    original_amount DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) NOT NULL,
    final_amount DECIMAL(10,2) NOT NULL,
    
    -- Dados do uso
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    
    FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL,
    FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE CASCADE,
    
    INDEX idx_coupon_id (coupon_id),
    INDEX idx_user_id (user_id),
    INDEX idx_client_id (client_id),
    INDEX idx_used_at (used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- View para estatísticas de cupons
CREATE OR REPLACE VIEW coupon_statistics AS
SELECT 
    c.id,
    c.code,
    c.description,
    c.discount_type,
    c.discount_value,
    c.is_active,
    c.max_uses,
    c.current_uses,
    COUNT(cu.id) as total_uses,
    COALESCE(SUM(cu.discount_amount), 0) as total_discount_given,
    COALESCE(SUM(cu.final_amount), 0) as total_revenue,
    MAX(cu.used_at) as last_used_at
FROM coupons c
LEFT JOIN coupon_usage cu ON c.id = cu.coupon_id
GROUP BY c.id, c.code, c.description, c.discount_type, c.discount_value, c.is_active, c.max_uses, c.current_uses;

-- Inserir cupons de exemplo
INSERT INTO coupons (code, description, discount_type, discount_value, valid_until, max_uses, is_active, applicable_plans) VALUES
('BEMVINDO10', 'Cupom de boas-vindas - 10% de desconto', 'percentage', 10.00, DATE_ADD(NOW(), INTERVAL 6 MONTH), NULL, 1, NULL),
('PRIMEIRACOMPRA', 'Primeira compra - R$ 50 de desconto', 'fixed', 50.00, DATE_ADD(NOW(), INTERVAL 3 MONTH), NULL, 1, NULL),
('VIP20', 'Cupom VIP - 20% de desconto', 'percentage', 20.00, DATE_ADD(NOW(), INTERVAL 1 YEAR), 100, 1, NULL)
ON DUPLICATE KEY UPDATE code=code;

-- Schema para planos e assinaturas

-- Tabela de planos
CREATE TABLE IF NOT EXISTS plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    billing_cycle ENUM('monthly', 'yearly') DEFAULT 'monthly',
    features JSON,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabela de assinaturas dos clientes
CREATE TABLE IF NOT EXISTS subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    plan_id INT NOT NULL,
    asaas_subscription_id VARCHAR(100),
    status ENUM('active', 'inactive', 'cancelled', 'overdue', 'pending') DEFAULT 'pending',
    next_billing_date DATE,
    amount DECIMAL(10,2) NOT NULL,
    billing_cycle ENUM('monthly', 'yearly') DEFAULT 'monthly',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (plan_id) REFERENCES plans(id)
);

-- Inserir planos padrão
INSERT INTO plans (name, description, price, billing_cycle, features) VALUES
('Plano Básico', 'Ideal para pequenos websites', 29.90, 'monthly', '["1GB Espaço", "10GB Tráfego", "1 Domínio", "Email Básico"]'),
('Plano Profissional', 'Perfeito para negócios em crescimento', 79.90, 'monthly', '["10GB Espaço", "100GB Tráfego", "5 Domínios", "Email Profissional", "SSL Grátis"]'),
('Plano Enterprise', 'Máximo desempenho para grandes projetos', 199.90, 'monthly', '["50GB Espaço", "Tráfego Ilimitado", "Domínios Ilimitados", "Email Corporativo", "SSL Premium", "CDN", "Backup Diário"]');

-- ============================================
-- ARQUITETURA DE PROJETOS COM COBRANÇA CONSOLIDADA
-- Cliente Master -> Múltiplos Projetos -> 1 Assinatura Asaas
-- ============================================

-- 1. ATUALIZAR TABELA CLIENTS
-- Adicionar campos necessários para cobrança consolidada
ALTER TABLE clients 
ADD COLUMN IF NOT EXISTS asaas_customer_id VARCHAR(50) NULL,
ADD COLUMN IF NOT EXISTS asaas_subscription_id VARCHAR(50) NULL,
ADD COLUMN IF NOT EXISTS current_subscription_value DECIMAL(10,2) DEFAULT 0.00,
ADD INDEX idx_asaas_customer (asaas_customer_id),
ADD INDEX idx_asaas_subscription (asaas_subscription_id);

-- 2. CRIAR TABELA PLANS
-- Planos disponíveis para projetos
CREATE TABLE IF NOT EXISTS plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    monthly_value DECIMAL(10,2) NOT NULL,
    active TINYINT(1) DEFAULT 1,
    features TEXT COMMENT 'JSON com features do plano',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. CRIAR TABELA PROJECTS
-- Projetos do cliente (cada projeto tem um plano)
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    plan_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    domain VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE RESTRICT,
    INDEX idx_client (client_id),
    INDEX idx_plan (plan_id),
    INDEX idx_status (status),
    INDEX idx_client_status (client_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. CRIAR TABELA PROJECT_NOTES
-- Anotações sobre projetos
CREATE TABLE IF NOT EXISTS project_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    note TEXT NOT NULL,
    created_by INT COMMENT 'user_id do admin que criou',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. CRIAR TABELA PROJECT_CREDENTIALS
-- Credenciais de acesso dos projetos (senhas criptografadas)
CREATE TABLE IF NOT EXISTS project_credentials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    label VARCHAR(100) NOT NULL COMMENT 'Ex: FTP, cPanel, WordPress',
    username VARCHAR(255),
    password TEXT COMMENT 'Senha criptografada',
    url VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. CRIAR TABELA BILLING_LOGS
-- Histórico de alterações de valor de cobrança
CREATE TABLE IF NOT EXISTS billing_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    old_value DECIMAL(10,2) NOT NULL,
    new_value DECIMAL(10,2) NOT NULL,
    reason VARCHAR(255) NOT NULL COMMENT 'Ex: Novo projeto, Alteração de plano, Desativação',
    project_id INT COMMENT 'Projeto relacionado à mudança',
    created_by INT COMMENT 'user_id do admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    INDEX idx_client (client_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. INSERIR PLANOS PADRÃO (EXEMPLO)
INSERT INTO plans (name, description, monthly_value, active, features) VALUES
('Básico', 'Hospedagem básica para sites simples', 29.90, 1, '{"storage": "5GB", "bandwidth": "50GB", "emails": 10, "databases": 1}'),
('Profissional', 'Hospedagem para sites profissionais', 59.90, 1, '{"storage": "20GB", "bandwidth": "200GB", "emails": 50, "databases": 5}'),
('Empresarial', 'Hospedagem para sites empresariais', 99.90, 1, '{"storage": "50GB", "bandwidth": "500GB", "emails": 100, "databases": 10}'),
('Premium', 'Hospedagem premium com recursos ilimitados', 199.90, 1, '{"storage": "100GB", "bandwidth": "1TB", "emails": "unlimited", "databases": "unlimited"}')
ON DUPLICATE KEY UPDATE name=name;

-- 8. CRIAR VIEWS ÚTEIS

-- View: Valor total por cliente
CREATE OR REPLACE VIEW client_total_values AS
SELECT 
    c.id as client_id,
    c.name as client_name,
    c.email,
    c.status as client_status,
    c.current_subscription_value,
    COUNT(p.id) as total_projects,
    COUNT(CASE WHEN p.status = 'active' THEN 1 END) as active_projects,
    COALESCE(SUM(CASE WHEN p.status = 'active' THEN pl.monthly_value ELSE 0 END), 0) as calculated_total
FROM clients c
LEFT JOIN projects p ON c.id = p.client_id
LEFT JOIN plans pl ON p.plan_id = pl.id
GROUP BY c.id;

-- View: Projetos com informações completas
CREATE OR REPLACE VIEW projects_full AS
SELECT 
    p.id,
    p.name as project_name,
    p.description,
    p.status,
    p.domain,
    p.created_at,
    c.id as client_id,
    c.name as client_name,
    c.email as client_email,
    c.status as client_status,
    pl.id as plan_id,
    pl.name as plan_name,
    pl.monthly_value,
    (SELECT COUNT(*) FROM project_notes WHERE project_id = p.id) as notes_count,
    (SELECT COUNT(*) FROM project_credentials WHERE project_id = p.id) as credentials_count
FROM projects p
INNER JOIN clients c ON p.client_id = c.id
INNER JOIN plans pl ON p.plan_id = pl.id;

-- ============================================
-- ÍNDICES ADICIONAIS PARA PERFORMANCE
-- ============================================

-- Índice composto para busca rápida de projetos ativos por cliente
CREATE INDEX IF NOT EXISTS idx_client_active_projects ON projects(client_id, status, plan_id);

-- Índice para logs de billing por data
CREATE INDEX IF NOT EXISTS idx_billing_logs_date ON billing_logs(created_at DESC);

-- ============================================
-- COMENTÁRIOS E DOCUMENTAÇÃO
-- ============================================

ALTER TABLE clients COMMENT = 'Cliente Master - pode ter múltiplos projetos com cobrança consolidada';
ALTER TABLE plans COMMENT = 'Planos disponíveis para projetos';
ALTER TABLE projects COMMENT = 'Projetos do cliente - cada projeto tem um plano';
ALTER TABLE project_notes COMMENT = 'Anotações sobre projetos';
ALTER TABLE project_credentials COMMENT = 'Credenciais de acesso dos projetos';
ALTER TABLE billing_logs COMMENT = 'Histórico de alterações de valor de cobrança';

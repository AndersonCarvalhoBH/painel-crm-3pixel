-- ============================================
-- SISTEMA DE COBRANÇAS AVULSAS
-- Tabelas para gerenciar cobranças pontuais
-- ============================================

-- Tabela Principal: Cobranças Avulsas
CREATE TABLE IF NOT EXISTS one_time_charges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    
    -- Vinculação com Cliente/Projeto
    client_id INT NULL COMMENT 'Cliente existente (opcional)',
    project_id INT NULL COMMENT 'Projeto específico (opcional)',
    charge_type ENUM('existing_client', 'client_project', 'new_client') NOT NULL COMMENT 'Tipo de cobrança',
    
    -- Dados do Cliente (usado quando é novo cliente)
    customer_name VARCHAR(200) NOT NULL COMMENT 'Nome do cliente',
    customer_email VARCHAR(200) NOT NULL COMMENT 'E-mail do cliente',
    customer_phone VARCHAR(20) NOT NULL COMMENT 'Telefone do cliente',
    customer_document VARCHAR(20) NULL COMMENT 'CPF ou CNPJ',
    customer_address TEXT NULL COMMENT 'Endereço completo',
    customer_city VARCHAR(100) NULL COMMENT 'Cidade',
    customer_state VARCHAR(2) NULL COMMENT 'Estado (UF)',
    customer_postal_code VARCHAR(10) NULL COMMENT 'CEP',
    
    -- Dados da Cobrança
    description TEXT NOT NULL COMMENT 'Descrição da cobrança para fatura',
    notes TEXT NULL COMMENT 'Observações internas (não aparece na fatura)',
    total_amount DECIMAL(10,2) NOT NULL COMMENT 'Valor total da cobrança',
    due_date DATE NOT NULL COMMENT 'Data de vencimento',
    
    -- Status da Cobrança
    status ENUM('draft', 'pending', 'paid', 'overdue', 'cancelled') DEFAULT 'draft' COMMENT 'Status atual',
    
    -- Integração com Asaas
    asaas_customer_id VARCHAR(50) NULL COMMENT 'ID do cliente no Asaas',
    asaas_payment_id VARCHAR(50) NULL COMMENT 'ID do pagamento no Asaas',
    asaas_invoice_url VARCHAR(500) NULL COMMENT 'URL da fatura no Asaas',
    asaas_invoice_number VARCHAR(50) NULL COMMENT 'Número da fatura',
    payment_method ENUM('BOLETO', 'PIX', 'CREDIT_CARD', 'UNDEFINED') DEFAULT 'UNDEFINED' COMMENT 'Forma de pagamento',
    
    -- Dados do Pagamento
    paid_at DATETIME NULL COMMENT 'Data e hora do pagamento',
    paid_value DECIMAL(10,2) NULL COMMENT 'Valor efetivamente pago',
    
    -- Controle e Auditoria
    created_by INT NOT NULL COMMENT 'Usuário que criou',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Data de criação',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Última atualização',
    
    -- Chaves Estrangeiras
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id),
    
    -- Índices para Performance
    INDEX idx_client (client_id),
    INDEX idx_project (project_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date),
    INDEX idx_created_by (created_by),
    INDEX idx_asaas_payment (asaas_payment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cobranças avulsas (serviços pontuais)';

-- Tabela de Itens da Cobrança
CREATE TABLE IF NOT EXISTS charge_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    charge_id INT NOT NULL COMMENT 'ID da cobrança',
    description VARCHAR(200) NOT NULL COMMENT 'Descrição do item',
    quantity DECIMAL(10,2) DEFAULT 1.00 COMMENT 'Quantidade',
    unit_price DECIMAL(10,2) NOT NULL COMMENT 'Valor unitário',
    total_price DECIMAL(10,2) NOT NULL COMMENT 'Valor total (quantidade x unitário)',
    sort_order INT DEFAULT 0 COMMENT 'Ordem de exibição',
    
    -- Chave Estrangeira
    FOREIGN KEY (charge_id) REFERENCES one_time_charges(id) ON DELETE CASCADE,
    
    -- Índice
    INDEX idx_charge (charge_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Itens das cobranças avulsas';

-- View para Consultas Otimizadas
CREATE OR REPLACE VIEW charges_view AS
SELECT 
    otc.id,
    otc.client_id,
    otc.project_id,
    otc.charge_type,
    
    -- Dados do Cliente
    COALESCE(c.name, otc.customer_name) as customer_name,
    COALESCE(c.email, otc.customer_email) as customer_email,
    COALESCE(c.phone, otc.customer_phone) as customer_phone,
    COALESCE(c.cpf_cnpj, otc.customer_document) as customer_document,
    
    -- Dados do Projeto
    p.name as project_name,
    
    -- Dados da Cobrança
    otc.description,
    otc.notes,
    otc.total_amount,
    otc.due_date,
    otc.status,
    
    -- Integração Asaas
    otc.asaas_customer_id,
    otc.asaas_payment_id,
    otc.asaas_invoice_url,
    otc.asaas_invoice_number,
    otc.payment_method,
    
    -- Pagamento
    otc.paid_at,
    otc.paid_value,
    
    -- Controle
    otc.created_by,
    u.name as created_by_name,
    otc.created_at,
    otc.updated_at,
    
    -- Labels Traduzidos
    CASE 
        WHEN otc.charge_type = 'new_client' THEN 'Novo Cliente'
        WHEN otc.charge_type = 'client_project' THEN 'Cliente + Projeto'
        ELSE 'Cliente Existente'
    END as type_label,
    
    CASE 
        WHEN otc.status = 'paid' THEN 'Pago'
        WHEN otc.status = 'pending' THEN 'Pendente'
        WHEN otc.status = 'overdue' THEN 'Vencido'
        WHEN otc.status = 'cancelled' THEN 'Cancelado'
        ELSE 'Rascunho'
    END as status_label,
    
    -- Informações Calculadas
    DATEDIFF(otc.due_date, CURDATE()) as days_until_due,
    CASE 
        WHEN otc.status = 'paid' THEN 'success'
        WHEN otc.status = 'pending' AND otc.due_date >= CURDATE() THEN 'warning'
        WHEN otc.status = 'pending' AND otc.due_date < CURDATE() THEN 'danger'
        WHEN otc.status = 'overdue' THEN 'danger'
        WHEN otc.status = 'cancelled' THEN 'secondary'
        ELSE 'info'
    END as status_color

FROM one_time_charges otc
LEFT JOIN clients c ON otc.client_id = c.id
LEFT JOIN projects p ON otc.project_id = p.id
LEFT JOIN users u ON otc.created_by = u.id;

-- Inserir dados de exemplo (opcional - comentado)
/*
INSERT INTO one_time_charges (
    charge_type, customer_name, customer_email, customer_phone, 
    description, total_amount, due_date, status, created_by
) VALUES (
    'new_client', 
    'João Silva', 
    'joao@example.com', 
    '11999999999',
    'Desenvolvimento de Landing Page',
    1500.00,
    DATE_ADD(CURDATE(), INTERVAL 7 DAY),
    'draft',
    1
);

INSERT INTO charge_items (charge_id, description, quantity, unit_price, total_price, sort_order) VALUES
(1, 'Design da Landing Page', 1, 800.00, 800.00, 1),
(1, 'Desenvolvimento Frontend', 1, 500.00, 500.00, 2),
(1, 'Hospedagem (1 ano)', 1, 200.00, 200.00, 3);
*/

-- ============================================
-- SISTEMA DE BAIXA MANUAL DE PAGAMENTOS
-- Registra pagamentos feitos fora do Asaas
-- (ex: PIX direto, transferência, dinheiro)
-- ============================================

CREATE TABLE IF NOT EXISTS manual_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Referência ao pagamento original no Asaas
    asaas_payment_id VARCHAR(50) NULL COMMENT 'ID do pagamento original no Asaas (deletado após baixa)',
    asaas_customer_id VARCHAR(50) NULL COMMENT 'ID do cliente no Asaas',
    
    -- Vinculação local
    client_id INT NULL COMMENT 'ID do cliente local (se existir)',
    charge_id INT NULL COMMENT 'ID da cobrança avulsa local (se existir)',
    
    -- Dados do pagamento
    client_name VARCHAR(200) NOT NULL COMMENT 'Nome do cliente',
    client_email VARCHAR(200) NULL COMMENT 'E-mail do cliente',
    client_document VARCHAR(20) NULL COMMENT 'CPF/CNPJ',
    description VARCHAR(500) NULL COMMENT 'Descrição da cobrança original',
    billing_type VARCHAR(50) NULL COMMENT 'Tipo original (BOLETO, PIX, etc)',
    
    -- Valores
    original_value DECIMAL(10,2) NOT NULL COMMENT 'Valor original da cobrança',
    paid_value DECIMAL(10,2) NOT NULL COMMENT 'Valor efetivamente recebido',
    
    -- Datas
    due_date DATE NULL COMMENT 'Data de vencimento original',
    paid_at DATETIME NOT NULL COMMENT 'Data/hora que o pagamento foi recebido',
    
    -- Método e observações
    payment_method VARCHAR(50) DEFAULT 'PIX_DIRETO' COMMENT 'Como foi pago (PIX_DIRETO, TRANSFERENCIA, DINHEIRO, OUTRO)',
    notes TEXT NULL COMMENT 'Observação do administrador',
    
    -- Flag se o pagamento Asaas foi deletado com sucesso
    asaas_deleted TINYINT(1) DEFAULT 0 COMMENT '1 se a cobrança foi removida do Asaas',
    
    -- Auditoria
    created_by INT NOT NULL COMMENT 'Usuário que registrou a baixa',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Índices
    INDEX idx_asaas_payment (asaas_payment_id),
    INDEX idx_client (client_id),
    INDEX idx_charge (charge_id),
    INDEX idx_paid_at (paid_at),
    INDEX idx_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='Pagamentos registrados manualmente (fora do gateway Asaas)';

-- Migração: adicionar campos adicionais à tabela clients
-- Seguro para rodar múltiplas vezes (IF NOT EXISTS)

ALTER TABLE clients
    ADD COLUMN IF NOT EXISTS asaas_customer_id VARCHAR(255) NULL AFTER asaas_id,
    ADD COLUMN IF NOT EXISTS address_number VARCHAR(20) NULL AFTER address,
    ADD COLUMN IF NOT EXISTS complement VARCHAR(100) NULL AFTER address_number,
    ADD COLUMN IF NOT EXISTS neighborhood VARCHAR(100) NULL AFTER complement,
    ADD COLUMN IF NOT EXISTS cep VARCHAR(10) NULL AFTER postal_code,
    ADD COLUMN IF NOT EXISTS person_type ENUM('FISICA','JURIDICA') NULL DEFAULT 'FISICA' AFTER cep,
    ADD COLUMN IF NOT EXISTS user_id INT NULL AFTER id;

-- Índice para user_id (caso não exista)
CREATE INDEX IF NOT EXISTS idx_user_id ON clients(user_id);

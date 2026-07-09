-- Adicionar campo user_id na tabela clients para vincular com usuários

ALTER TABLE clients 
ADD COLUMN user_id INT NULL AFTER asaas_id,
ADD INDEX idx_user_id (user_id),
ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

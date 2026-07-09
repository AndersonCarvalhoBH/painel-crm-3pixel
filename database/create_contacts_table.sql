-- Criar tabela de contatos adicionais dos clientes
CREATE TABLE IF NOT EXISTS client_contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(255),
    role VARCHAR(100),
    is_primary TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_client_id (client_id),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Adicionar campos de endereço detalhado na tabela clients (se não existirem)
ALTER TABLE clients 
ADD COLUMN IF NOT EXISTS address_number VARCHAR(20) AFTER address,
ADD COLUMN IF NOT EXISTS complement VARCHAR(100) AFTER address_number,
ADD COLUMN IF NOT EXISTS neighborhood VARCHAR(100) AFTER complement;

-- Tabela de sub-usuários/contatos dos clientes com autenticação
CREATE TABLE IF NOT EXISTS client_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(20),
    mobile_phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    role VARCHAR(100) DEFAULT 'user',
    is_primary TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    must_change_password TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_client_id (client_id),
    INDEX idx_email (email),
    INDEX idx_is_primary (is_primary),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adicionar campo para vincular cliente ao usuário principal (se não existir)
ALTER TABLE clients 
ADD COLUMN IF NOT EXISTS primary_user_id INT NULL AFTER user_id,
ADD INDEX IF NOT EXISTS idx_primary_user_id (primary_user_id);

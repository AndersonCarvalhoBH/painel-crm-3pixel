-- Migration: Refatoração Sistema de Tickets
-- Date: 2026-01-30
-- Description: Sistema profissional de tickets/chamados com respostas e anexos

-- Atualizar tabela support_tickets
ALTER TABLE support_tickets 
ADD COLUMN IF NOT EXISTS assigned_to INT AFTER status,
ADD COLUMN IF NOT EXISTS priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium' AFTER assigned_to,
ADD COLUMN IF NOT EXISTS last_reply_at DATETIME AFTER priority,
ADD COLUMN IF NOT EXISTS last_reply_by INT AFTER last_reply_at,
ADD COLUMN IF NOT EXISTS project_id INT AFTER client_id,
ADD INDEX idx_assigned_to (assigned_to),
ADD INDEX idx_priority (priority),
ADD INDEX idx_project_id (project_id),
ADD FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
ADD FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL;

-- Criar tabela de respostas
CREATE TABLE IF NOT EXISTS ticket_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_internal BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ticket_id (ticket_id),
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Criar tabela de anexos
CREATE TABLE IF NOT EXISTS ticket_attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    reply_id INT,
    file_path VARCHAR(255) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_size INT,
    file_type VARCHAR(100),
    uploaded_by INT NOT NULL,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ticket_id (ticket_id),
    INDEX idx_reply_id (reply_id),
    FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (reply_id) REFERENCES ticket_replies(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Criar tabela de templates de resposta rápida (para admin)
CREATE TABLE IF NOT EXISTS ticket_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(100),
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_category (category),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inserir templates padrão
INSERT INTO ticket_templates (title, content, category, created_by) VALUES
('Recebemos seu chamado', 'Olá! Recebemos seu chamado e nossa equipe já está analisando. Retornaremos em breve com uma solução.', 'geral', 1),
('Chamado em andamento', 'Seu chamado está em andamento. Nossa equipe está trabalhando na solução e manteremos você atualizado.', 'geral', 1),
('Chamado resolvido', 'Seu chamado foi resolvido! Por favor, verifique e nos informe se está tudo ok.', 'geral', 1),
('Mais informações necessárias', 'Para darmos continuidade ao seu chamado, precisamos de mais informações. Poderia nos fornecer mais detalhes?', 'geral', 1);

-- Tabela de Leads
CREATE TABLE IF NOT EXISTS leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    company_name VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(20),
    mobile_phone VARCHAR(20),
    status ENUM('new', 'contacted', 'qualified', 'proposal', 'negotiation', 'won', 'lost') DEFAULT 'new',
    source VARCHAR(100) DEFAULT 'manual',
    assigned_to INT,
    cpf_cnpj VARCHAR(20),
    value DECIMAL(10,2) DEFAULT 0.00,
    notes TEXT,
    converted_client_id INT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (converted_client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Histórico de Interações
CREATE TABLE IF NOT EXISTS lead_interactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT NOT NULL,
    user_id INT NOT NULL,
    type ENUM('note', 'call', 'email', 'whatsapp', 'meeting') DEFAULT 'note',
    description TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Template de Email: Novo Lead (Notificação para Admins)
INSERT INTO email_templates (template_key, name, category, status, subject, body_html, is_current, created_at, updated_at)
SELECT 'lead_new_admin', 'Novo Lead (Admin)', 'geral', 'published', 'Novo Lead: {{name}}', '<p>Um novo lead foi cadastrado no sistema.</p><p><strong>Nome:</strong> {{name}}<br><strong>Email:</strong> {{email}}<br><strong>Origem:</strong> {{source}}<br><strong>Valor Estimado:</strong> {{value}}</p><p><a href="{{app_url}}/leads.php" class="button">Ver Lead no Kanban</a></p>', 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM email_templates WHERE template_key = 'lead_new_admin');

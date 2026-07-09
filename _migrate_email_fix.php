<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// _migrate_email_fix.php - Corrige/atualiza o schema do módulo de emails
// Acesse via browser UMA VEZ para aplicar as migrações
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('<p style="color:red">Erro de conexão: ' . $e->getMessage() . '</p>');
}

$results = [];

// -------------------------------------------------------
// 1. Criar/Atualizar email_templates com schema completo
// -------------------------------------------------------
$migrations = [

    // email_templates - schema completo
    "CREATE TABLE IF NOT EXISTS email_templates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        template_key VARCHAR(100) NOT NULL DEFAULT '',
        name VARCHAR(255) NOT NULL,
        category ENUM('auth','financeiro','tickets','hosting','projeto','geral') NOT NULL DEFAULT 'geral',
        subject VARCHAR(255) NOT NULL DEFAULT '',
        body_html MEDIUMTEXT NULL,
        body_text MEDIUMTEXT NULL,
        status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
        version INT NOT NULL DEFAULT 1,
        is_current TINYINT(1) NOT NULL DEFAULT 1,
        created_by INT NULL,
        updated_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_template_key (template_key),
        INDEX idx_category (category),
        INDEX idx_status (status),
        INDEX idx_current (is_current)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    // Migrar coluna 'content' -> 'body_html' se necessário
    "ALTER TABLE email_templates ADD COLUMN IF NOT EXISTS template_key VARCHAR(100) NOT NULL DEFAULT '' AFTER id",
    "ALTER TABLE email_templates ADD COLUMN IF NOT EXISTS body_html MEDIUMTEXT NULL AFTER subject",
    "ALTER TABLE email_templates ADD COLUMN IF NOT EXISTS body_text MEDIUMTEXT NULL AFTER body_html",
    "ALTER TABLE email_templates ADD COLUMN IF NOT EXISTS is_current TINYINT(1) NOT NULL DEFAULT 1 AFTER version",
    "ALTER TABLE email_templates ADD COLUMN IF NOT EXISTS version INT NOT NULL DEFAULT 1 AFTER status",

    // Copiar dados de 'content' para 'body_html' se existir
    "UPDATE email_templates SET body_html = content WHERE body_html IS NULL AND content IS NOT NULL LIMIT 1000",
    
    // email_events - tabela de gatilhos
    "CREATE TABLE IF NOT EXISTS email_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(100) NOT NULL UNIQUE,
        name VARCHAR(255) NOT NULL,
        category VARCHAR(50) NOT NULL DEFAULT 'geral',
        description TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_category (category),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    // email_automations - schema completo
    "CREATE TABLE IF NOT EXISTS email_automations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_code VARCHAR(100) NOT NULL,
        template_id INT NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        recipients_json TEXT NULL,
        conditions_json TEXT NULL,
        delay_minutes INT NOT NULL DEFAULT 0,
        max_attempts INT NOT NULL DEFAULT 3,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_event (event_code),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    // Adicionar colunas faltantes em email_automations
    "ALTER TABLE email_automations ADD COLUMN IF NOT EXISTS recipients_json TEXT NULL AFTER is_active",
    "ALTER TABLE email_automations ADD COLUMN IF NOT EXISTS conditions_json TEXT NULL AFTER recipients_json",
    "ALTER TABLE email_automations ADD COLUMN IF NOT EXISTS max_attempts INT NOT NULL DEFAULT 3 AFTER delay_minutes",
    "ALTER TABLE email_automations ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",

    // email_queue - schema completo com nomes de coluna corretos
    "CREATE TABLE IF NOT EXISTS email_queue (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        event_code VARCHAR(100) NOT NULL DEFAULT '',
        automation_id INT NULL,
        template_id INT NULL,
        client_id INT NULL,
        project_id INT NULL,
        ticket_id INT NULL,
        invoice_id INT NULL,
        to_emails TEXT NULL,
        cc_emails TEXT NULL,
        bcc_emails TEXT NULL,
        subject VARCHAR(255) NULL,
        body_html MEDIUMTEXT NULL,
        body_text MEDIUMTEXT NULL,
        payload_json MEDIUMTEXT NULL,
        status ENUM('pending','sending','sent','failed','canceled') NOT NULL DEFAULT 'pending',
        attempts INT NOT NULL DEFAULT 0,
        max_attempts INT NOT NULL DEFAULT 3,
        scheduled_at DATETIME NULL,
        last_error TEXT NULL,
        sent_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_status (status),
        INDEX idx_scheduled (scheduled_at),
        INDEX idx_event (event_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    // email_logs com coluna opened_at
    "CREATE TABLE IF NOT EXISTS email_logs (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        queue_id BIGINT NULL,
        event_code VARCHAR(100) NULL,
        template_id INT NULL,
        to_emails TEXT NULL,
        cc_emails TEXT NULL,
        bcc_emails TEXT NULL,
        subject VARCHAR(255) NULL,
        body_html MEDIUMTEXT NULL,
        body_text MEDIUMTEXT NULL,
        status ENUM('sending','sent','failed') NOT NULL DEFAULT 'sent',
        error_message TEXT NULL,
        sent_at DATETIME NULL,
        opened_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_status (status),
        INDEX idx_event (event_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    // Adicionar opened_at se não existir
    "ALTER TABLE email_logs ADD COLUMN IF NOT EXISTS opened_at DATETIME NULL AFTER sent_at",
    "ALTER TABLE email_logs ADD COLUMN IF NOT EXISTS queue_id BIGINT NULL AFTER id",
    
    // email_layouts
    "CREATE TABLE IF NOT EXISTS email_layouts (
        layout_key VARCHAR(50) PRIMARY KEY,
        html_content TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    // app_settings
    "CREATE TABLE IF NOT EXISTS app_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category VARCHAR(50) DEFAULT 'general',
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

echo '<h2 style="font-family:monospace">Executando migrações...</h2><pre>';

foreach ($migrations as $sql) {
    try {
        $pdo->exec($sql);
        $preview = substr(trim($sql), 0, 80);
        echo "✅ OK: $preview...\n";
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        // Ignora erros de "column already exists" (MySQL 5.x não suporta IF NOT EXISTS em ALTER)
        if (strpos($msg, 'Duplicate column name') !== false || strpos($msg, 'already exists') !== false) {
            $preview = substr(trim($sql), 0, 80);
            echo "⚠️  SKIP (já existe): $preview...\n";
        } else {
            echo "❌ ERRO: $msg\n    SQL: " . substr(trim($sql), 0, 100) . "\n";
        }
    }
}

// -------------------------------------------------------
// 2. Popular email_events com os gatilhos do sistema
// -------------------------------------------------------
echo "\n<strong>Populando email_events...</strong>\n";

$events = [
    // Auth
    ['CLIENT_REGISTERED',    'Cliente Cadastrou-se',            'auth',       'Novo cliente registrado no sistema'],
    ['CLIENT_PASSWORD_RESET','Redefinição de Senha',            'auth',       'Cliente solicitou redefinição de senha'],
    ['CLIENT_LOGIN_NEW',     'Novo Login Detectado',            'auth',       'Login em novo dispositivo/IP'],
    // Financeiro
    ['INVOICE_CREATED',      'Fatura Criada',                   'financeiro', 'Nova fatura/cobrança criada'],
    ['INVOICE_DUE_SOON',     'Fatura Próxima do Vencimento',    'financeiro', 'Fatura vence em 3 dias'],
    ['INVOICE_OVERDUE',      'Fatura Vencida',                  'financeiro', 'Fatura não foi paga e está vencida'],
    ['INVOICE_PAID',         'Fatura Paga',                     'financeiro', 'Pagamento confirmado'],
    ['SUBSCRIPTION_RENEWED', 'Assinatura Renovada',             'financeiro', 'Assinatura renovada com sucesso'],
    ['SUBSCRIPTION_CANCELED','Assinatura Cancelada',            'financeiro', 'Assinatura cancelada'],
    // Projetos
    ['PROJECT_CREATED',      'Projeto Criado',                  'projeto',    'Novo projeto criado'],
    ['PROJECT_STATUS_CHANGE','Status do Projeto Alterado',      'projeto',    'Status do projeto foi atualizado'],
    ['PROJECT_COMPLETED',    'Projeto Concluído',               'projeto',    'Projeto marcado como concluído'],
    ['PROJECT_DELIVERY',     'Entrega de Projeto',              'projeto',    'Projeto entregue ao cliente'],
    // Tickets/Suporte
    ['TICKET_OPENED',        'Ticket Aberto',                   'tickets',    'Novo ticket de suporte aberto'],
    ['TICKET_REPLIED',       'Resposta ao Ticket',              'tickets',    'Ticket respondido pela equipe'],
    ['TICKET_CLOSED',        'Ticket Encerrado',                'tickets',    'Ticket marcado como encerrado'],
    ['TICKET_ESCALATED',     'Ticket Escalado',                 'tickets',    'Ticket encaminhado para nível superior'],
    // Hospedagem
    ['HOSTING_CREATED',      'Hospedagem Criada',               'hosting',    'Conta de hospedagem criada'],
    ['HOSTING_EXPIRING',     'Hospedagem Expirando',            'hosting',    'Hospedagem expira em breve'],
    ['HOSTING_SUSPENDED',    'Hospedagem Suspensa',             'hosting',    'Conta suspensa por inadimplência'],
    ['HOSTING_REACTIVATED',  'Hospedagem Reativada',            'hosting',    'Conta reativada após regularização'],
    // Geral
    ['WELCOME_CLIENT',       'Boas-vindas ao Cliente',          'geral',      'Email de boas-vindas para novo cliente'],
    ['BULK_SEND',            'Envio em Massa',                  'geral',      'Disparado em campanhas manuais'],
    ['SINGLE_SEND',          'Envio Manual',                    'geral',      'Email enviado manualmente pelo admin'],
];

$insertEvt = $pdo->prepare("INSERT INTO email_events (code, name, category, description, is_active)
    VALUES (?, ?, ?, ?, 1)
    ON DUPLICATE KEY UPDATE name = VALUES(name), category = VALUES(category), description = VALUES(description)");

foreach ($events as [$code, $name, $category, $desc]) {
    try {
        $insertEvt->execute([$code, $name, $category, $desc]);
        echo "✅ Evento: $code\n";
    } catch (Exception $e) {
        echo "❌ Evento $code: " . $e->getMessage() . "\n";
    }
}

echo "\n<strong style='color:green'>✅ Migração concluída!</strong>\n";
echo '</pre>';

echo '<hr><p><a href="emails.php">→ Ir para Central de E-mails</a> | <a href="emails_automations.php">→ Ir para Automações</a></p>';
echo '<p style="color:orange;font-size:12px;">⚠️ Por segurança, DELETE ou renomeie este arquivo após usar.</p>';
?>

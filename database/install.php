<?php

require_once __DIR__ . '/../config/bootstrap.php';

echo "=== Instalando banco de dados ===\n\n";

try {
    $db = Database::getInstance()->getConnection();
    
    echo "1. Criando tabela users...\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'client') NOT NULL DEFAULT 'client',
            status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_role (role),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "   ✅ Tabela users criada\n\n";
    
    echo "2. Criando tabela clients...\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS clients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            asaas_id VARCHAR(255) UNIQUE,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255),
            cpf_cnpj VARCHAR(20),
            phone VARCHAR(20),
            mobile_phone VARCHAR(20),
            address TEXT,
            city VARCHAR(100),
            state VARCHAR(2),
            postal_code VARCHAR(10),
            status VARCHAR(50) DEFAULT 'active',
            origin VARCHAR(50) DEFAULT 'asaas',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_asaas_id (asaas_id),
            INDEX idx_email (email),
            INDEX idx_status (status),
            INDEX idx_origin (origin)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "   ✅ Tabela clients criada\n\n";
    
    echo "3. Inserindo usuário administrador...\n";
    $stmt = $db->prepare("
        INSERT INTO users (name, email, password, role, status) 
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE name=name
    ");
    
    $stmt->execute([
        'Administrador',
        'admin@3pixeldesign.com.br',
        password_hash('admin123', PASSWORD_BCRYPT),
        'admin',
        'active'
    ]);
    echo "   ✅ Usuário admin criado\n\n";
    
    echo "✅ Banco de dados instalado com sucesso!\n";
    echo "📧 Login admin: admin@3pixeldesign.com.br\n";
    echo "🔑 Senha: admin123\n";
    
} catch (PDOException $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

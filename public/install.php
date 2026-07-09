<?php

require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação CRM 3 Pixel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-blue-500 to-purple-600 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl p-8">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full mb-4">
                <i class="fas fa-database text-white text-2xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800">Instalação CRM 3 Pixel</h1>
            <p class="text-gray-600 mt-2">Configuração do banco de dados</p>
        </div>

        <div class="bg-gray-50 rounded-lg p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">
                <i class="fas fa-cog mr-2"></i>Status da Instalação
            </h2>
            
            <?php
            $errors = [];
            $success = false;
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                try {
                    $db = Database::getInstance()->getConnection();
                    
                    echo '<div class="mb-4">';
                    echo '<h3 class="font-semibold text-gray-700 mb-2">1. Criando tabela users...</h3>';
                    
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
                    echo '<span class="text-green-600"><i class="fas fa-check-circle mr-2"></i>Tabela users criada</span>';
                    echo '</div>';
                    
                    echo '<div class="mb-4">';
                    echo '<h3 class="font-semibold text-gray-700 mb-2">2. Criando tabela clients...</h3>';
                    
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
                    echo '<span class="text-green-600"><i class="fas fa-check-circle mr-2"></i>Tabela clients criada</span>';
                    echo '</div>';
                    
                    echo '<div class="mb-4">';
                    echo '<h3 class="font-semibold text-gray-700 mb-2">3. Inserindo usuário administrador...</h3>';
                    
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
                    echo '<span class="text-green-600"><i class="fas fa-check-circle mr-2"></i>Usuário admin criado</span>';
                    echo '</div>';
                    
                    $success = true;
                    
                } catch (Exception $e) {
                    $errors[] = $e->getMessage();
                }
            }
            
            if ($success):
            ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                    <i class="fas fa-check-circle mr-2"></i>
                    <strong>Instalação concluída com sucesso!</strong>
                </div>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                    <h3 class="font-semibold text-blue-800 mb-3">
                        <i class="fas fa-info-circle mr-2"></i>Dados de Acesso
                    </h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-600">E-mail:</span>
                            <span class="font-mono font-semibold">admin@3pixeldesign.com.br</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Senha:</span>
                            <span class="font-mono font-semibold">admin123</span>
                        </div>
                    </div>
                </div>
                
                <div class="flex space-x-4">
                    <a href="/login" class="flex-1 bg-gradient-to-r from-blue-500 to-purple-600 text-white font-semibold py-3 rounded-lg hover:from-blue-600 hover:to-purple-700 transition text-center">
                        <i class="fas fa-sign-in-alt mr-2"></i>Acessar Sistema
                    </a>
                    <a href="/" class="flex-1 bg-gray-200 text-gray-700 font-semibold py-3 rounded-lg hover:bg-gray-300 transition text-center">
                        <i class="fas fa-home mr-2"></i>Página Inicial
                    </a>
                </div>
                
            <?php elseif (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <strong>Erro na instalação:</strong><br>
                    <?php foreach ($errors as $error): ?>
                        <?= htmlspecialchars($error) ?><br>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$success): ?>
            <form method="POST" class="space-y-4">
                <button type="submit" class="w-full bg-gradient-to-r from-blue-500 to-purple-600 text-white font-semibold py-3 rounded-lg hover:from-blue-600 hover:to-purple-700 transition">
                    <i class="fas fa-database mr-2"></i>Executar Instalação
                </button>
            </form>
            
            <div class="mt-6 text-center text-sm text-gray-600">
                <p>Este script irá criar as tabelas necessárias no banco de dados MySQL.</p>
                <p class="mt-2">Certifique-se de que as configurações no arquivo .env estão corretas.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

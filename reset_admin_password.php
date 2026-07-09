<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
session_start();

echo "<h1>RESET SENHA ADMIN</h1>";

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();

    echo "<h2>1. Verificar Admin Atual</h2>";
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute(['admin@3pixeldesign.com.br']);
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "<pre>";
        echo "ID: {$admin['id']}\n";
        echo "Nome: {$admin['name']}\n";
        echo "Email: {$admin['email']}\n";
        echo "Role: {$admin['role']}\n";
        echo "Password Hash: {$admin['password']}\n";
        echo "</pre>";
    } else {
        echo "❌ Admin não encontrado\n";
    }
    
    echo "<h2>2. Resetar Senha</h2>";
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])) {
        $newPassword = $_POST['new_password'];
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->execute([$hashedPassword, 'admin@3pixeldesign.com.br']);
        
        echo "✅ Senha do admin atualizada com sucesso!\n";
        echo "Nova senha: <strong>$newPassword</strong>\n";
        echo "<br><br>";
        echo "<a href='debug_login'>Testar Login Agora</a>";
        
    } else {
        echo "<form method='post'>";
        echo "Nova Senha: <input type='password' name='new_password' value='admin123' required><br>";
        echo "<input type='submit' value='Resetar Senha para Admin'>";
        echo "</form>";
        echo "<p><small>Sugestão: use 'admin123' para facilitar</small></p>";
    }
    
    echo "<h2>3. Criar Admin Novo (se necessário)</h2>";
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
        $email = $_POST['email'];
        $name = $_POST['name'];
        $password = $_POST['password'];
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Verificar se já existe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $exists = $stmt->fetchColumn();
        
        if ($exists > 0) {
            echo "❌ Email já existe\n";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password, role, created_at) 
                VALUES (?, ?, ?, 'admin', NOW())
            ");
            $stmt->execute([$name, $email, $hashedPassword]);
            
            echo "✅ Novo admin criado com sucesso!\n";
            echo "Email: $email\n";
            echo "Senha: $password\n";
        }
        
    } else {
        echo "<form method='post'>";
        echo "Nome: <input type='text' name='name' value='Administrador'><br>";
        echo "Email: <input type='email' name='email' value='admin@3pixeldesign.com.br'><br>";
        echo "Senha: <input type='password' name='password' value='admin123'><br>";
        echo "<input type='submit' name='create_admin' value='Criar Novo Admin'>";
        echo "</form>";
    }
    
    echo "<h2>4. Links Úteis</h2>";
    echo "<ul>";
    echo "<li><a href='debug_login'>Debug Login</a></li>";
    echo "<li><a href='login'>Login Normal</a></li>";
    echo "<li><a href='dashboard'>Dashboard</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h1 { color: #333; }
h2 { color: #666; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
pre { background: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; }
form { margin: 20px 0; padding: 20px; background: #f9f9f9; border-radius: 5px; }
input { margin: 5px; padding: 5px; }
input[type='submit'] { background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer; }
ul { list-style: none; padding: 0; }
ul li { margin: 5px 0; }
ul li a { color: #007cba; text-decoration: none; }
ul li a:hover { text-decoration: underline; }
</style>

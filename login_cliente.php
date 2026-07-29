<?php
// Login Cliente - Enhanced for Stability
// Date: 2026-01-31
session_start();

require_once __DIR__ . '/config/database.php';

/**
 * Dispara client.login_new na primeira vez que um dispositivo (cookie de longa duração,
 * não IP) é visto para este usuário. Cria a tabela na primeira execução se necessário.
 */
function checkAndNotifyNewDevice(PDO $pdo, array $user) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_known_devices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        device_token CHAR(64) NOT NULL,
        first_seen_at DATETIME NOT NULL,
        last_seen_at DATETIME NOT NULL,
        UNIQUE KEY uniq_user_device (user_id, device_token),
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $cookieName = 'cdid';
    $token = $_COOKIE[$cookieName] ?? '';

    if ($token) {
        $stmt = $pdo->prepare("SELECT id FROM client_known_devices WHERE user_id = ? AND device_token = ?");
        $stmt->execute([$user['id'], $token]);
        if ($stmt->fetchColumn()) {
            $pdo->prepare("UPDATE client_known_devices SET last_seen_at = NOW() WHERE user_id = ? AND device_token = ?")
                ->execute([$user['id'], $token]);
            return;
        }
    }

    // Dispositivo novo (ou nunca visto para este usuário): registra e avisa o cliente
    $token = bin2hex(random_bytes(32));
    setcookie($cookieName, $token, [
        'expires' => time() + 60 * 60 * 24 * 365,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    $pdo->prepare("INSERT INTO client_known_devices (user_id, device_token, first_seen_at, last_seen_at) VALUES (?, ?, NOW(), NOW())")
        ->execute([$user['id'], $token]);

    if (!empty($user['email'])) {
        require_once __DIR__ . '/helpers/automation_helper.php';
        if (function_exists('triggerAutomation')) {
            triggerAutomation('client.login_new', [
                'client' => ['id' => $user['client_id'] ?? null, 'name' => $user['client_name'] ?? $user['name'], 'email' => $user['email']],
                'email' => $user['email'],
                'data_login' => date('d/m/Y H:i')
            ]);
        }
    }
}

// Load Settings
$appSettings = [];
try {
   $pdoSet = Database::getInstance()->getConnection();
   $stmtSet = $pdoSet->query("SELECT setting_key, setting_value FROM app_settings");
   while($row = $stmtSet->fetch(PDO::FETCH_ASSOC)){
       $appSettings[$row['setting_key']] = $row['setting_value'];
   }
} catch(Exception $e){}
$companyLogo = $appSettings['company_logo'] ?? '';
$companyName = $appSettings['company_name'] ?? '3 Pixel Design';

// Logout Logic
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login_cliente');
    exit;
}

// Redirect if already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'client') {
    header('Location: dashboard_cliente_enhanced');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Por favor, preencha todos os campos';
    } else {
        try {
            $pdo = Database::getInstance()->getConnection();
            
            // Explicit Connection Check
            if (!$pdo) {
                throw new Exception("Falha na conexão com banco de dados");
            }
            
            // Buscar usuário por email
            $stmt = $pdo->prepare("
                SELECT u.*, c.id as client_id, c.name as client_name 
                FROM users u
                LEFT JOIN clients c ON c.user_id = u.id
                WHERE u.email = ? AND u.role = 'client'
                LIMIT 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Login bem-sucedido
                session_regenerate_id(true); // Prevents session fixation
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = 'client';
                $_SESSION['client_id'] = $user['client_id'];
                $_SESSION['client_name'] = $user['client_name'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                
                // Atualizar último login
                try {
                    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $stmt->execute([$user['id']]);

                    // Log Login Event
                    require_once __DIR__ . '/classes/Logger.php';
                    $logger = new Logger($pdo);
                    $logger->log('success', 'LOGIN_CLIENT', 'Cliente realizou login com sucesso', ['email' => $email], $user['id'], $user['name']);

                } catch (Exception $e) { /* Ignore benign error */ }

                // Detecção de novo dispositivo (por cookie, não por IP — IP residencial muda o
                // tempo todo e dispararia o aviso em quase todo login).
                try {
                    checkAndNotifyNewDevice($pdo, $user);
                } catch (Exception $e) { /* Ignore benign error */ }

                header('Location: dashboard_cliente_enhanced');
                exit;
            } else {
                $error = 'Email ou senha incorretos';
                // Log Failed Login
                try {
                    require_once __DIR__ . '/classes/Logger.php';
                    $logger = new Logger($pdo);
                    $logger->log('warning', 'LOGIN_CLIENT', 'Tentativa de login falhou', ['email' => $email]);
                } catch(Exception $e){}
            }
        } catch (Exception $e) {
            $error = 'Erro ao processar login. Tente novamente.';
            error_log('Login Error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Portal do Cliente | <?= htmlspecialchars($companyName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gradient-bg { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); }
        .glass-effect { background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4 font-sans">
    
    <div class="w-full max-w-md animate-fade-in-down">
        <!-- Logo -->


        <!-- Card -->
        <div class="glass-effect rounded-3xl shadow-2xl p-8 border border-white/10">
            <!-- Logo Inside Card -->
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center mb-2 overflow-hidden" style="max-width: 15rem; height: 6rem;">
                     <?php if(!empty($companyLogo)): ?>
                        <img src="<?= htmlspecialchars($companyLogo) ?>" class="w-full h-full object-contain">
                    <?php else: ?>
                        <div class="w-16 h-16 bg-blue-600 rounded-2xl shadow-xl flex items-center justify-center transform rotate-3">
                            <span class="text-white font-bold text-2xl">3P</span>
                        </div>
                    <?php endif; ?>
                </div>
                <!-- <h1 class="text-2xl font-bold text-gray-800 tracking-tight">Portal do Cliente</h1> -->
                <p class="text-slate-500 text-sm">Bem-vindo de volta ao seu portal</p>
            </div>
            
            <!-- <h2 class="text-xl font-bold text-slate-800 mb-6 text-center">Acesse sua conta</h2> -->
            
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-6 flex items-center shadow-sm text-sm font-medium">
                    <i class="fas fa-exclamation-circle mr-2 text-lg"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login_cliente.php" class="space-y-5">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">Email</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-envelope text-slate-400"></i>
                        </div>
                        <input type="email" name="email" required 
                           class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition text-slate-800"
                           placeholder="seu@email.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">Senha</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-slate-400"></i>
                        </div>
                        <input type="password" id="password" name="password" required 
                           class="w-full pl-11 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition text-slate-800"
                           placeholder="••••••••">
                        <button type="button" onclick="togglePassword()" class="absolute right-4 top-3.5 text-slate-400 hover:text-blue-600 transition">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="ml-2 text-sm text-slate-500">Lembrar-me</span>
                    </label>
                    <a href="forgot_password_cliente" class="text-sm text-blue-600 hover:text-blue-700 font-bold">Esqueceu a senha?</a>
                </div>

                <button type="submit" class="w-full bg-blue-600 text-white py-4 rounded-xl font-bold hover:bg-blue-700 transition shadow-lg hover:shadow-blue-500/30 transform hover:-translate-y-0.5 duration-200 text-base">
                    Entrar na Plataforma
                </button>
                
                <p class="text-center mt-6 text-sm text-slate-600">
                    Ainda não tem conta? <a href="cadastro" class="text-blue-600 font-bold hover:underline">Registre-se agora</a>
                </p>
            </form>
            
            <!-- Rodapé dentro do card -->
            <p class="text-center mt-6 text-slate-400 text-xs">
                &copy; <?= date('Y') ?> 3 Pixel Design
            </p>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }
    </script>
</body>
</html>

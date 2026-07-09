<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Load Settings
$appSettings = [];
try {
   $pdoSet = Database::getInstance()->getConnection();
   $stmtSet = $pdoSet->query("SELECT `key`, `value` FROM app_settings");
   while($row = $stmtSet->fetch(PDO::FETCH_ASSOC)){
       $appSettings[$row['key']] = $row['value'];
   }
} catch(Exception $e){}
$companyLogo = $appSettings['company_logo'] ?? '';
$companyName = $appSettings['company_name'] ?? '3 Pixel Design';

$erro = '';
$sucesso = '';
$token = $_GET['token'] ?? '';
$validToken = false;

// Verificar token
if (!empty($token)) {
    try {
        $pdo = Database::getInstance()->getConnection();
        
        // Buscar apenas usuários clientes
        $stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_token_expires > NOW() AND role = 'client' LIMIT 1");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            $validToken = true;
        } else {
            $erro = 'Link de recuperação inválido ou expirado.';
        }
    } catch (Exception $e) {
        $erro = 'Erro ao verificar token: ' . $e->getMessage();
    }
}

// Processar redefinição de senha
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $newPassword = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($newPassword) || empty($confirmPassword)) {
        $erro = 'Por favor, preencha todos os campos';
    } elseif ($newPassword !== $confirmPassword) {
        $erro = 'As senhas não coincidem';
    } elseif (strlen($newPassword) < 6) {
        $erro = 'A senha deve ter no mínimo 6 caracteres';
    } else {
        try {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE reset_token = ?");
            $stmt->execute([$hashedPassword, $token]);
            
            $sucesso = 'Senha redefinida com sucesso! Você será redirecionado para o login...';
            header("refresh:3;url=login_cliente.php");
        } catch (Exception $e) {
            $erro = 'Erro ao redefinir senha: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Senha - Portal do Cliente | <?= htmlspecialchars($companyName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gradient-bg { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); }
        .glass-effect { background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4 font-sans">
    
    <div class="w-full max-w-md">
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
                <h1 class="text-2xl font-bold text-gray-800 tracking-tight mb-2">Redefinir Senha</h1>
                <p class="text-slate-500 text-sm">Digite sua nova senha</p>
            </div>

            <!-- Mensagem de Sucesso -->
            <?php if ($sucesso): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-6 shadow-sm">
                    <div class="flex items-start">
                        <i class="fas fa-check-circle mr-3 text-green-500 mt-0.5"></i>
                        <div class="text-sm"><?= $sucesso ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Mensagem de Erro -->
            <?php if ($erro): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-6 shadow-sm">
                    <div class="flex items-start">
                        <i class="fas fa-exclamation-circle mr-3 text-red-500 mt-0.5"></i>
                        <div class="text-sm"><?= htmlspecialchars($erro) ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Formulário -->
            <?php if ($validToken && !$sucesso): ?>
                <form method="POST" action="reset_password_cliente.php?token=<?= htmlspecialchars($token) ?>" class="space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">Nova Senha</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-slate-400"></i>
                            </div>
                            <input type="password" id="password" name="password" required 
                               class="w-full pl-11 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition text-slate-800"
                               placeholder="••••••••" minlength="6">
                            <button type="button" onclick="togglePassword('password', 'toggleIcon1')" class="absolute right-4 top-3.5 text-slate-400 hover:text-blue-600 transition">
                                <i class="fas fa-eye" id="toggleIcon1"></i>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">Confirmar Senha</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-slate-400"></i>
                            </div>
                            <input type="password" id="confirm_password" name="confirm_password" required 
                               class="w-full pl-11 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition text-slate-800"
                               placeholder="••••••••" minlength="6">
                            <button type="button" onclick="togglePassword('confirm_password', 'toggleIcon2')" class="absolute right-4 top-3.5 text-slate-400 hover:text-blue-600 transition">
                                <i class="fas fa-eye" id="toggleIcon2"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-blue-600 text-white py-4 rounded-xl font-bold hover:bg-blue-700 transition shadow-lg hover:shadow-blue-500/30 transform hover:-translate-y-0.5 duration-200 text-base">
                        <i class="fas fa-check mr-2"></i>Redefinir Senha
                    </button>
                </form>
            <?php endif; ?>

            <!-- Link Voltar -->
            <div class="text-center mt-6">
                <a href="login_cliente.php" class="text-sm text-blue-600 hover:text-blue-700 font-bold inline-flex items-center">
                    <i class="fas fa-arrow-left mr-2"></i>Voltar ao Login
                </a>
            </div>

            <!-- Rodapé dentro do card -->
            <p class="text-center mt-6 text-slate-400 text-xs">
                &copy; <?= date('Y') ?> 3 Pixel Design
            </p>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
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

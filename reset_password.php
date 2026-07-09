<?php
session_start();

require_once __DIR__ . '/config/recaptcha.php';

require_once __DIR__ . '/config/database.php';

$erro = '';
$sucesso = '';
$token = $_GET['token'] ?? '';
$validToken = false;

// Verificar token
if (!empty($token)) {
    try {
        $pdo = Database::getInstance()->getConnection();
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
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
            header("refresh:3;url=login.php");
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
    <title>Redefinir Senha - HostManager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md p-8">
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-blue-600 to-indigo-600 rounded-2xl mb-4 shadow-lg">
                <i class="fas fa-lock text-white text-2xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">Redefinir Senha</h1>
            <p class="text-gray-500 text-sm mt-2">Crie uma nova senha para sua conta</p>
        </div>

        <!-- Mensagem de Sucesso -->
        <?php if ($sucesso): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 px-4 py-3 rounded-lg mb-6" role="alert">
                <div class="flex items-start">
                    <i class="fas fa-check-circle mr-3 text-green-500 mt-0.5"></i>
                    <div><?= htmlspecialchars($sucesso) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Mensagem de Erro -->
        <?php if ($erro): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg mb-6" role="alert">
                <div class="flex items-start">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 mt-0.5"></i>
                    <div><?= htmlspecialchars($erro) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($validToken && !$sucesso): ?>
            <!-- Formulário -->
            <form method="POST" class="space-y-5">
            <input type="hidden" name="recaptcha_token" id="recaptcha_token">
                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock text-gray-400 mr-2"></i>Nova Senha
                    </label>
                    <div class="relative">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required
                            minlength="6"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition pr-12"
                            placeholder="Mínimo 6 caracteres"
                        >
            
            <?php if ($recaptchaEnabled && $recaptchaConfig['version'] !== 'v3'): ?>
                <div class="pt-2">
                    <div id="recaptcha-container" class="g-recaptcha" data-sitekey="<?= htmlspecialchars($recaptchaConfig['site_key']) ?>"<?= $recaptchaConfig['version'] === 'v2-invisible' ? ' data-size="invisible"' : '' ?>></div>
                </div>
            <?php endif; ?>

            <button 
                            type="button" 
                            onclick="togglePassword('password', 'toggleIcon1')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                        >
                            <i class="fas fa-eye" id="toggleIcon1"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock text-gray-400 mr-2"></i>Confirmar Senha
                    </label>
                    <div class="relative">
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            required
                            minlength="6"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition pr-12"
                            placeholder="Digite a senha novamente"
                        >
                        <button 
                            type="button" 
                            onclick="togglePassword('confirm_password', 'toggleIcon2')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                        >
                            <i class="fas fa-eye" id="toggleIcon2"></i>
                        </button>
                    </div>
                </div>

                <button 
                    type="submit"
                    class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-semibold py-3 rounded-lg hover:from-blue-700 hover:to-indigo-700 transition duration-200 shadow-lg hover:shadow-xl"
                >
                    <i class="fas fa-check mr-2"></i>Redefinir Senha
                </button>
            </form>
        <?php endif; ?>

        <!-- Voltar ao Login -->
        <div class="mt-6 text-center">
            <a href="login.php" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                <i class="fas fa-arrow-left mr-1"></i>Voltar ao Login
            </a>
        </div>

        <!-- Footer -->
        <div class="mt-6 text-center">
            <p class="text-xs text-gray-400">
                <i class="fas fa-shield-alt mr-1"></i>Protegido por criptografia SSL
            </p>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = document.getElementById(iconId);
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>

    <?php if ($recaptchaEnabled): ?>
        <?php if ($recaptchaConfig['version'] === 'v3'): ?>
            <script src="https://www.google.com/recaptcha/api.js?render=<?= htmlspecialchars($recaptchaConfig['site_key']) ?>"></script>
        <?php else: ?>
            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
        <?php endif; ?>
    <?php endif; ?>

    <script>
        const recaptchaEnabled = <?= $recaptchaEnabled ? 'true' : 'false' ?>;
        const recaptchaVersion = "<?= htmlspecialchars($recaptchaConfig['version']) ?>";
        const recaptchaSiteKey = "<?= htmlspecialchars($recaptchaConfig['site_key']) ?>";
        const formEl = document.querySelector('form');

        function handleRecaptchaSubmit(event) {
            if (!recaptchaEnabled) {
                return;
            }

            if (recaptchaVersion === 'v3' && window.grecaptcha) {
                event.preventDefault();
                grecaptcha.execute(recaptchaSiteKey, { action: 'reset' }).then(function(token) {
                    const input = document.getElementById('recaptcha_token');
                    if (input) input.value = token;
                    formEl.submit();
                });
            } else if (recaptchaVersion === 'v2-invisible' && window.grecaptcha) {
                event.preventDefault();
                grecaptcha.execute();
            }
        }

        if (formEl) {
            formEl.addEventListener('submit', handleRecaptchaSubmit);
        }
    </script>

</body>
</html>

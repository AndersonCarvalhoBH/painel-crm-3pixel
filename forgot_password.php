<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
session_start();

require_once __DIR__ . '/config/recaptcha.php';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/MailSender.php';
require_once __DIR__ . '/classes/EmailTemplateRenderer.php';

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $erro = 'Por favor, informe seu e-mail';
    }

    if ($erro === '' && $recaptchaEnabled) {
        $token = $_POST['recaptcha_token'] ?? ($_POST['g-recaptcha-response'] ?? '');
        $check = validateRecaptcha($recaptchaConfig, $token, 'forgot');
        if (!$check['ok']) {
            $erro = 'Falha na verificacao do reCAPTCHA.';
        }
    }

    if ($erro === '') {
        try {
            $pdo = Database::getInstance()->getConnection();

            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
                $stmt->execute([$token, $expires, $user['id']]);

                $config = require __DIR__ . '/config/config.php';
                $baseUrl = rtrim($config['app']['url'] ?? 'https://painel.3pixeldesign.com.br', '/');
                $resetLink = $baseUrl . "/reset_password.php?token=" . $token;

                // Enviar e-mail
                $stmtTpl = $pdo->prepare("SELECT * FROM email_templates WHERE template_key = 'auth_password_reset' AND is_current = 1 LIMIT 1");
                $stmtTpl->execute();
                $template = $stmtTpl->fetch();

                if ($template) {
                    $renderer = new EmailTemplateRenderer();
                    $mailSender = new MailSender();
                    
                    $rendered = $renderer->render($template, [
                        'cliente' => [
                            'nome' => $user['name'] ?? 'Usuário',
                            'email' => $user['email']
                        ],
                        'reset_link' => $resetLink
                    ]);

                    $res = $mailSender->send([
                        'to' => [$user['email']],
                        'subject' => $rendered['subject'],
                        'html' => $rendered['html'],
                        'text' => $rendered['text']
                    ]);
                    
                    if (!$res['success']) {
                        error_log("Erro ao enviar email reset senha admin: " . ($res['error'] ?? 'Desconhecido'));
                    }
                }
            }
            
            // Sempre mostrar mensagem genérica por segurança
            $sucesso = "Se o e-mail estiver cadastrado, você receberá um link de recuperação em instantes.";
        } catch (Exception $e) {
            $erro = 'Erro ao processar solicitacao: ' . $e->getMessage();
            error_log("Erro reset senha exceção: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - HostManager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md p-8">
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-blue-600 to-indigo-600 rounded-2xl mb-4 shadow-lg">
                <i class="fas fa-key text-white text-2xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">Recuperar Senha</h1>
            <p class="text-gray-500 text-sm mt-2">Informe seu e-mail para redefinir sua senha</p>
        </div>

        <!-- Mensagem de Sucesso -->
        <?php if ($sucesso): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 px-4 py-3 rounded-lg mb-6" role="alert">
                <div class="flex items-start">
                    <i class="fas fa-check-circle mr-3 text-green-500 mt-0.5"></i>
                    <div><?= $sucesso ?></div>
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

        <!-- Formulário -->
        <form method="POST" class="space-y-5">
            <input type="hidden" name="recaptcha_token" id="recaptcha_token">
            <div>
                <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">
                    <i class="fas fa-envelope text-gray-400 mr-2"></i>E-mail
                </label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                    placeholder="seu@email.com"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                >
            </div>


            <?php if ($recaptchaEnabled && $recaptchaConfig['version'] !== 'v3'): ?>
                <div class="pt-2">
                    <div id="recaptcha-container" class="g-recaptcha" data-sitekey="<?= htmlspecialchars($recaptchaConfig['site_key']) ?>"<?= $recaptchaConfig['version'] === 'v2-invisible' ? ' data-size="invisible"' : '' ?>></div>
                </div>
            <?php endif; ?>

            <button 
                type="submit"
                class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-semibold py-3 rounded-lg hover:from-blue-700 hover:to-indigo-700 transition duration-200 shadow-lg hover:shadow-xl"
            >
                <i class="fas fa-paper-plane mr-2"></i>Enviar Link de Recuperação
            </button>
        </form>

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
                grecaptcha.execute(recaptchaSiteKey, { action: 'forgot' }).then(function(token) {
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

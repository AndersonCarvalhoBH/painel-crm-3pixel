<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/MailSender.php';
require_once __DIR__ . '/classes/EmailTemplateRenderer.php';
require_once __DIR__ . '/helpers/automation_helper.php';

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

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $erro = 'Por favor, informe seu e-mail';
    } else {
        try {
            $pdo = Database::getInstance()->getConnection();

            // Buscar apenas usuários clientes
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'client' LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
                $stmt->execute([$token, $expires, $user['id']]);

                $config = require __DIR__ . '/config/config.php';
                $baseUrl = rtrim($config['app']['url'] ?? 'https://painel.3pixeldesign.com.br', '/');
                $resetLink = $baseUrl . "/reset_password_cliente.php?token=" . $token;

                // Enviar e-mail: tenta a automação configurada em Automações primeiro
                $resetTriggered = function_exists('triggerAutomation') ? triggerAutomation('client.password_reset', [
                    'client' => ['id' => $user['id'], 'name' => $user['name'] ?? 'Cliente', 'email' => $user['email']],
                    'reset_link' => $resetLink,
                    'email' => $user['email']
                ]) : false;

                // Fallback: template fixo 'auth_password_reset', enviado direto (sem fila), como sempre foi
                $stmtTpl = $pdo->prepare("SELECT * FROM email_templates WHERE template_key = 'auth_password_reset' AND is_current = 1 LIMIT 1");
                $stmtTpl->execute();
                $template = $stmtTpl->fetch();

                if (!$resetTriggered && $template) {
                    $renderer = new EmailTemplateRenderer();
                    $mailSender = new MailSender();
                    
                    $rendered = $renderer->render($template, [
                        'cliente' => [
                            'nome' => $user['name'] ?? 'Cliente',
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
                        error_log("Erro ao enviar email reset senha cliente: " . ($res['error'] ?? 'Desconhecido'));
                    }
                }
            }
            
            $sucesso = "Se o e-mail estiver cadastrado, você receberá um link de recuperação em instantes.";
        } catch (Exception $e) {
            $erro = 'Erro ao processar solicitação: ' . $e->getMessage();
            error_log("Erro reset senha cliente exceção: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - Portal do Cliente | <?= htmlspecialchars($companyName) ?></title>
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
                <h1 class="text-2xl font-bold text-gray-800 tracking-tight mb-2">Recuperar Senha</h1>
                <p class="text-slate-500 text-sm">Informe seu e-mail para redefinir sua senha</p>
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
            <?php if (!$sucesso): ?>
                <form method="POST" action="forgot_password_cliente.php" class="space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">E-mail</label>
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

                    <button type="submit" class="w-full bg-blue-600 text-white py-4 rounded-xl font-bold hover:bg-blue-700 transition shadow-lg hover:shadow-blue-500/30 transform hover:-translate-y-0.5 duration-200 text-base">
                        <i class="fas fa-paper-plane mr-2"></i>Enviar Link de Recuperação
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

</body>
</html>

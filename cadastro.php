<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// cadastro.php - Registration Form
session_start();
require_once __DIR__ . '/config/database.php';

// Load Settings for Logo/Name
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

// Load Env for ReCAPTCHA Site Key
$envFile = __DIR__ . '/.env';
$recaptchaSiteKey = '';
if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (preg_match('/RECAPTCHA_SITE_KEY=(.*)/', $envContent, $matches)) {
        $recaptchaSiteKey = trim($matches[1]);
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Portal do Cliente | <?= htmlspecialchars($companyName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/inputmask@5.0.8/dist/inputmask.min.js"></script>
    <?php if ($recaptchaSiteKey): ?>
    <script src="https://www.google.com/recaptcha/api.js?render=<?= $recaptchaSiteKey ?>"></script>
    <?php endif; ?>
    <style>
        .gradient-bg { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); }
        .glass-effect { background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4 font-sans">
    
    <div class="w-full max-w-2xl animate-fade-in-down">
        
        <div class="glass-effect rounded-3xl shadow-2xl p-8 border border-white/10">
            <!-- Header -->
            <div class="text-center mb-8">
               <div class="inline-flex items-center justify-center mb-4 overflow-hidden" style="max-width: 12rem; height: 5rem;">
                     <?php if(!empty($companyLogo)): ?>
                        <img src="<?= htmlspecialchars($companyLogo) ?>" class="w-full h-full object-contain">
                    <?php else: ?>
                        <div class="w-12 h-12 bg-blue-600 rounded-xl shadow-lg flex items-center justify-center transform rotate-3">
                            <span class="text-white font-bold text-xl">3P</span>
                        </div>
                    <?php endif; ?>
                </div>
                <h2 class="text-2xl font-bold text-slate-800">Crie sua conta</h2>
                <p class="text-slate-500 text-sm mt-1">Junte-se a nós e comece agora</p>
            </div>

            <!-- Error/Success Messages -->
            <div id="alertBox" class="hidden rounded-xl px-4 py-3 mb-6 flex items-center text-sm font-medium"></div>

            <form id="registerForm" class="space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Nome -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">Nome Completo</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-user text-slate-400"></i>
                            </div>
                            <input type="text" name="name" required 
                                class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition text-slate-800"
                                placeholder="Seu nome completo">
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">Email</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-envelope text-slate-400"></i>
                            </div>
                            <input type="email" name="email" required 
                                class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition text-slate-800"
                                placeholder="seu@email.com">
                        </div>
                    </div>

                    <!-- CPF/CNPJ -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">CPF ou CNPJ</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-id-card text-slate-400"></i>
                            </div>
                            <input type="text" name="cpfCnpj" required id="cpfCnpj"
                                class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition text-slate-800"
                                placeholder="000.000.000-00">
                        </div>
                    </div>

                    <!-- Celular -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">Celular (WhatsApp)</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-mobile-alt text-slate-400"></i>
                            </div>
                            <input type="text" name="mobilePhone" required id="mobilePhone"
                                class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition text-slate-800"
                                placeholder="(00) 00000-0000">
                        </div>
                    </div>

                    <!-- Senha -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">Senha</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-slate-400"></i>
                            </div>
                            <input type="password" name="password" required minlength="6"
                                class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition text-slate-800"
                                placeholder="••••••••">
                        </div>
                    </div>

                     <!-- Confirmação de Senha -->
                     <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2 ml-1">Confirmar Senha</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-slate-400"></i>
                            </div>
                            <input type="password" name="confirmPassword" required minlength="6"
                                class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition text-slate-800"
                                placeholder="••••••••">
                        </div>
                    </div>
                </div>

                <div class="pt-4">
                    <button type="submit" id="submitBtn" class="w-full bg-blue-600 text-white py-4 rounded-xl font-bold hover:bg-blue-700 transition shadow-lg hover:shadow-blue-500/30 transform hover:-translate-y-0.5 duration-200 text-base flex items-center justify-center">
                        <span id="btnText">Criar Conta</span>
                        <i id="btnIcon" class="fas fa-arrow-right ml-2 transition-transform group-hover:translate-x-1"></i>
                        <svg id="btnLoading" class="hidden animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>
                    
                    <p class="text-center mt-6 text-sm text-slate-600">
                        Já tem uma conta? <a href="login_cliente.php" class="text-blue-600 font-bold hover:underline">Faça login</a>
                    </p>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Masks
        document.addEventListener('DOMContentLoaded', function() {
            Inputmask({mask: ['999.999.999-99', '99.999.999/9999-99'], keepStatic: true}).mask(document.getElementById('cpfCnpj'));
            Inputmask({mask: ['(99) 9999-9999', '(99) 99999-9999'], keepStatic: true}).mask(document.getElementById('mobilePhone'));
        });

        const form = document.getElementById('registerForm');
        const alertBox = document.getElementById('alertBox');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const btnIcon = document.getElementById('btnIcon');
        const btnLoading = document.getElementById('btnLoading');
        const siteKey = '<?= $recaptchaSiteKey ?>';

        function showAlert(msg, type) {
            alertBox.className = `rounded-xl px-4 py-3 mb-6 flex items-center text-sm font-medium ${type === 'error' ? 'bg-red-50 text-red-600 border border-red-200' : 'bg-green-50 text-green-600 border border-green-200'}`;
            alertBox.innerHTML = `<i class="fas ${type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'} mr-2 text-lg"></i><span>${msg}</span>`;
            alertBox.classList.remove('hidden');
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            // Validations
            if (data.password !== data.confirmPassword) {
                showAlert('As senhas não coincidem.', 'error');
                return;
            }
            if (data.password.length < 6) {
                showAlert('A senha deve ter pelo menos 6 caracteres.', 'error');
                return;
            }

            // Loading State
            submitBtn.disabled = true;
            btnText.classList.add('hidden');
            btnIcon.classList.add('hidden');
            btnLoading.classList.remove('hidden');
            alertBox.classList.add('hidden');

            try {
                // Get ReCAPTCHA Token
                let token = '';
                if (siteKey) {
                    token = await new Promise(resolve => {
                        grecaptcha.ready(() => {
                            grecaptcha.execute(siteKey, {action: 'submit'}).then(resolve);
                        });
                    });
                }
                
                data.recaptcha_token = token;
                data.personType = data.cpfCnpj.replace(/\D/g, '').length > 11 ? 'JURIDICA' : 'FISICA';
                
                const response = await fetch('api_public_register.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    showAlert('Conta criada com sucesso! Redirecionando...', 'success');
                    setTimeout(() => {
                        window.location.href = 'login_cliente.php';
                    }, 2000);
                } else {
                    showAlert(result.message || 'Erro ao criar conta.', 'error');
                    submitBtn.disabled = false;
                    btnText.classList.remove('hidden');
                    btnIcon.classList.remove('hidden');
                    btnLoading.classList.add('hidden');
                }

            } catch (error) {
                console.error(error);
                showAlert('Erro de conexão. Tente novamente.', 'error');
                submitBtn.disabled = false;
                btnText.classList.remove('hidden');
                btnIcon.classList.remove('hidden');
                btnLoading.classList.add('hidden');
            }
        });
    </script>
</body>
</html>

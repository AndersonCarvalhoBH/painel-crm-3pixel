<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$activeMenu = 'config-integracoes';
require_once 'config/database.php';

// Valores padrão
$whmConnected = false;
$whmBaseUrl = ''; $whmApiUser = '';

try {
    $pdo = Database::getInstance()->getConnection();
    $configEnv = require 'config/config.php';
    
    // WHM - Tenta buscar 'whm_config'
    $stmt = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'whm_config'");
    $whmConfig = null;
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $whmConfig = json_decode($row['setting_value'], true);
    } else {
        // Se não achar, tenta buscar com outro nome caso tenha sido salvo diferente
        $stmt2 = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'whm_settings'");
        if ($row2 = $stmt2->fetch(PDO::FETCH_ASSOC)) {
             $whmConfig = json_decode($row2['setting_value'], true);
        }
    }

    if ($whmConfig) {
        $whmBaseUrl = $whmConfig['base_url'] ?? '';
        $whmApiUser = $whmConfig['api_user'] ?? '';
    }

    // Se o usuário WHM do banco for vazio ou for um e-mail (autofill incorreto), usamos os valores do .env
    if (empty($whmApiUser) || filter_var($whmApiUser, FILTER_VALIDATE_EMAIL) || empty($whmBaseUrl)) {
        $whmBaseUrl = $configEnv['whm']['base_url'] ?? '';
        $whmApiUser = $configEnv['whm']['api_user'] ?? '';
    }
    $whmConnected = !empty($whmBaseUrl);

    // Google Creds connect status
    $googleClientId = '';
    $googleClientSecret = '';
    $stmt = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'google_creds'");
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $gCreds = json_decode($row['setting_value'], true);
        if ($gCreds) {
            $googleClientId = $gCreds['client_id'] ?? '';
            $googleClientSecret = $gCreds['client_secret'] ?? '';
        }
    }

    // Se as credenciais do banco forem vazias ou se parecerem com um e-mail (autofill incorreto), usamos a do .env
    if (empty($googleClientId) || filter_var($googleClientId, FILTER_VALIDATE_EMAIL)) {
        $googleClientId = $configEnv['google']['client_id'] ?? '';
        $googleClientSecret = $configEnv['google']['client_secret'] ?? '';
    }

    // Google Meet Connect Status
    $googleConnected = false;
    $googleAuthUrl = '#';
    try {
        if (file_exists('classes/GoogleMeetService.php')) {
            require_once 'classes/GoogleMeetService.php';
            $meetService = new GoogleMeetService($pdo, $_SESSION['user_id']);
            $googleConnected = $meetService->isConnected();
            $googleAuthUrl = $meetService->getAuthUrl();
        }
    } catch (Throwable $e) { 
        // Silently fail but log if needed
    }
} catch (Throwable $e) { /* Log error */ }
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Integrações - Painel Administrativo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 h-screen flex overflow-hidden">

    <?php include 'partials/admin_sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="bg-white border-b border-gray-200 px-8 py-4 flex-shrink-0">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="lg:hidden text-gray-500 hover:text-gray-700 mr-4 focus:outline-none">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Integrações</h1>
                        <p class="text-sm text-gray-500 mt-1">Conecte serviços externos como Gateway de Pagamento e APIs de Revenda</p>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8 relative">
            <div class="max-w-4xl mx-auto space-y-6">

                <!-- Google Meet / Calendar -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center">
                                <i class="fab fa-google text-red-600 text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">NOVO: Google Meet & Calendar</h3>
                                <p class="text-sm text-gray-500">Agende reuniões automaticamente com leads e clientes</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-medium <?= $googleConnected ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' ?>">
                            <?= $googleConnected ? 'Conectado' : 'Desconectado' ?>
                        </span>
                    </div>
                    
                    <div class="space-y-4 mb-6 pt-4 border-t border-gray-100">
                        <h4 class="text-sm font-bold text-gray-700 uppercase">Configuração da API Google</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">Google Client ID</label>
                                <input type="text" id="googleClientId" value="<?= htmlspecialchars($googleClientId) ?>" placeholder="000000000000-xxxx.apps.googleusercontent.com" autocomplete="off" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">Google Client Secret</label>
                                <input type="password" id="googleClientSecret" placeholder="<?= !empty($googleClientSecret) ? '••••••••••••••••' : 'Insira o Client Secret' ?>" autocomplete="new-password" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button onclick="saveGoogleCreds()" class="bg-gray-800 hover:bg-black text-white px-4 py-2 rounded-lg text-sm font-medium transition flex items-center gap-2">
                                <i class="fas fa-save text-xs"></i> Salvar Credenciais
                            </button>
                        </div>
                    </div>
                    
                    <div class="p-4 bg-gray-50 rounded-lg border border-gray-100 mb-2">
                        <?php if(!$googleConnected): ?>
                            <p class="text-sm text-gray-600 mb-4">Conecte sua conta Google para permitir que o sistema crie links do Meet e agende eventos na sua agenda profissional.</p>
                            <a href="<?= $googleAuthUrl ?>" class="px-6 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm font-bold transition inline-flex items-center gap-2">
                                <i class="fab fa-google"></i> Conectar Minha Agenda
                            </a>
                        <?php else: ?>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 text-green-700 font-medium">
                                    <i class="fas fa-check-circle"></i>
                                    Sua conta Google está vinculada e pronta para uso.
                                </div>
                                <button onclick="disconnectGoogle()" class="text-xs text-red-600 hover:underline font-bold">Desconectar</button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Asaas -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-dollar-sign text-blue-600 text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Asaas Payment Gateway</h3>
                                <p class="text-sm text-gray-500">Cobranças automáticas, boletos e PIX</p>
                            </div>
                        </div>
                        <button onclick="testAsaasConfig()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition">
                            <i class="fas fa-plug mr-2"></i>Testar Conexão
                        </button>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg border border-gray-100 mb-4 text-sm text-gray-600">
                        Configure sua API Key obtida no painel do Asaas. Mantenha em segurança.
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <a href="config_asaas.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium inline-block text-center">
                            Acessar Configuração Completa
                        </a>
                    </div>
                </div>

                <!-- WHM -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-server text-indigo-600 text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">WHM Integrator</h3>
                                <p class="text-sm text-gray-500">Gerenciamento de hospedagem e suspensão</p>
                            </div>
                        </div>
                         <span id="whmStatus" class="px-3 py-1 rounded-full text-xs font-medium <?= $whmConnected ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' ?>">
                            <?= $whmConnected ? 'Conectado' : 'Desconectado' ?>
                        </span>
                    </div>
                    <form id="whmForm" onsubmit="saveWhmConfig(event); return false;" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <label class="text-xs font-bold text-gray-500 uppercase">WHM URL</label>
                                <input type="text" id="whmBaseUrl" value="<?= htmlspecialchars($whmBaseUrl) ?>" placeholder="https://server.com:2087" autocomplete="off" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">Username</label>
                                <input type="text" id="whmApiUser" value="<?= htmlspecialchars($whmApiUser) ?>" autocomplete="off" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">API Token</label>
                                <input type="password" id="whmApiToken" placeholder="Preencha para alterar" autocomplete="new-password" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            </div>
                        </div>
                        <div class="pt-4 flex justify-end gap-3">
                            <button type="button" onclick="testWhmConfig()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition">Testar Conexão</button>
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg text-sm font-medium transition">Salvar WHM</button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>
    
    <script>
        async function testAsaasConfig() {
            window.location.href = 'config_asaas.php';
        }

        async function saveWhmConfig(e) {
            e.preventDefault();
            const data = {
                base_url: document.getElementById('whmBaseUrl').value,
                api_user: document.getElementById('whmApiUser').value,
                api_token: document.getElementById('whmApiToken').value
            };
            
            try {
                const res = await fetch('api_settings.php?action=save_whm', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                const result = await res.json();
                
                if(result.success) {
                    Swal.fire({
                        icon: 'success', 
                        title: 'Salvo!', 
                        text: 'Configurações WHM atualizadas.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                     document.getElementById('whmStatus').className = 'px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700';
                     document.getElementById('whmStatus').innerText = 'Conectado (Salvo)';
                } else throw new Error(result.message);
            } catch(err) { Swal.fire('Erro', err.message, 'error'); }
        }

        async function testWhmConfig() {
            Swal.fire({title: 'Testando...', didOpen: () => Swal.showLoading()});
            try {
                const res = await fetch('api_settings.php?action=test_whm');
                const result = await res.json();
                if(result.success) Swal.fire('Sucesso', 'Conexão WHM estabelecida!', 'success');
                else throw new Error(result.message);
            } catch(e) { Swal.fire('Falha', e.message, 'error'); }
        }

        async function saveGoogleCreds() {
            const data = {
                client_id: document.getElementById('googleClientId').value,
                client_secret: document.getElementById('googleClientSecret').value
            };
            
            if(!data.client_id) {
                Swal.fire('Erro', 'O Client ID é obrigatório.', 'error');
                return;
            }

            try {
                Swal.fire({title: 'Salvando...', didOpen: () => Swal.showLoading()});
                const res = await fetch('api_settings.php?action=save_google_creds', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                const result = await res.json();
                
                if(result.success) {
                    Swal.fire({
                        icon: 'success', 
                        title: 'Salvo!', 
                        text: result.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => window.location.reload());
                } else throw new Error(result.message);
            } catch(err) { Swal.fire('Erro', err.message, 'error'); }
        }

        async function disconnectGoogle() {
            if(!confirm('Deseja realmente desconectar sua conta Google?')) return;
            try {
                const res = await fetch('api_settings.php?action=disconnect_google');
                const result = await res.json();
                if(result.success) {
                    Swal.fire('Sucesso', result.message, 'success').then(() => window.location.reload());
                } else throw new Error(result.message);
            } catch(e) { Swal.fire('Erro', e.message, 'error'); }
        }
    </script>
</body>
</html>

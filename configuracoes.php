<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$activeMenu = 'configuracoes';
require_once 'config/database.php';

// Valores padrão para variáveis
$smtpConnected = false;
$smtpHost = '';
$smtpPort = '';
$smtpUser = '';
$smtpPass = '';
$recaptchaConnected = false;
$recaptchaSiteKey = '';
$recaptchaSecretKey = '';
$whmConnected = false;
$whmBaseUrl = '';

// Carregar configurações existentes (lógica simplificada para exibir no form)
try {
    $pdo = Database::getInstance()->getConnection();
    
    // SMTP
    $stmt = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'smtp_config'");
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $smtpConfig = json_decode($row['setting_value'], true);
        if ($smtpConfig) {
            $smtpHost = $smtpConfig['host'] ?? '';
            $smtpPort = $smtpConfig['port'] ?? '';
            $smtpUser = $smtpConfig['username'] ?? '';
            $smtpPass = $smtpConfig['password'] ?? '';
            $smtpConnected = !empty($smtpHost);
        }
    }

    // Recaptcha
    $stmt = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'recaptcha_config'");
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $recaptchaConfig = json_decode($row['setting_value'], true);
        if ($recaptchaConfig) {
            $recaptchaSiteKey = $recaptchaConfig['site_key'] ?? '';
            $recaptchaSecretKey = $recaptchaConfig['secret_key'] ?? '';
            $recaptchaVersion = $recaptchaConfig['version'] ?? 'v2';
            $recaptchaConnected = !empty($recaptchaSiteKey);
        }
    }

    // WHM
    $stmt = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'whm_config'");
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $whmConfig = json_decode($row['setting_value'], true);
        if ($whmConfig) {
            $whmBaseUrl = $whmConfig['base_url'] ?? '';
            $whmApiUser = $whmConfig['api_user'] ?? '';
            $whmConnected = !empty($whmBaseUrl);
        }
    }

} catch (Exception $e) {
    // Silently fail or log error
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações - Painel Administrativo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f1f1f1; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="bg-gray-50 h-screen flex overflow-hidden">

    <!-- Sidebar -->
    <?php include 'partials/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <!-- Header -->
        <header class="bg-white border-b border-gray-200 px-8 py-4 flex-shrink-0">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Configurações do Sistema</h1>
                    <p class="text-sm text-gray-500 mt-1">Gerencie identidade, integrações e manutenção</p>
                </div>
            </div>
        </header>

        <!-- Content Area with Internal Tabs -->
        <div class="flex flex-1 overflow-hidden">
            <!-- Internal Sidebar Navigation -->
            <div class="w-64 bg-white border-r border-gray-200 flex-col hidden md:flex">
                <nav class="p-4 space-y-1">
                    <button onclick="openSettingsTab('geral')" id="tab-btn-geral" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg bg-blue-50 text-blue-700 transition-colors">
                        <i class="fas fa-building w-6 text-center mr-2"></i>
                        Empresa & Marca
                    </button>
                    <button onclick="openSettingsTab('integracoes')" id="tab-btn-integracoes" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        <i class="fas fa-plug w-6 text-center mr-2"></i>
                        Integrações
                    </button>
                    <button onclick="openSettingsTab('departamentos')" id="tab-btn-departamentos" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        <i class="fas fa-users-cog w-6 text-center mr-2"></i>
                        Departamentos
                    </button>
                    <button onclick="openSettingsTab('financeiro')" id="tab-btn-financeiro" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        <i class="fas fa-coins w-6 text-center mr-2"></i>
                        Financeiro
                    </button>
                    <button onclick="openSettingsTab('bancos')" id="tab-btn-bancos" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        <i class="fas fa-university w-6 text-center mr-2"></i>
                        Contas Bancarias
                    </button>
                    <button onclick="openSettingsTab('logs')" id="tab-btn-logs" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        <i class="fas fa-shield-alt w-6 text-center mr-2"></i>
                        Logs & Eventos
                    </button>
                </nav>
            </div>

            <!-- Tab Contents -->
            <div class="flex-1 overflow-y-auto p-8 relative custom-scrollbar">
                
                <!-- TAB: GERAL (EMPRESA) -->
                <div id="settings-tab-geral" class="max-w-4xl mx-auto space-y-6">
                    <form id="companySettingsForm" onsubmit="saveCompanySettings(event)" class="space-y-6">
                        <!-- Identidade Visual -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-6 pb-2 border-b border-gray-100">Identidade Visual</h3>
                            <div class="flex flex-col md:flex-row gap-8 items-start">
                                <div class="w-full md:w-auto flex flex-col items-center">
                                    <div class="w-32 h-32 rounded-lg border-2 border-dashed border-gray-300 flex items-center justify-center bg-gray-50 relative overflow-hidden group">
                                        <img id="companyLogoPreview" src="" class="w-full h-full object-contain hidden">
                                        <div id="logoPlaceholder" class="text-center p-4">
                                            <i class="fas fa-cloud-upload-alt text-2xl text-gray-400 mb-2"></i>
                                            <span class="text-xs text-gray-500 block">Upload Logo</span>
                                        </div>
                                        <input type="file" name="company_logo" id="companyLogoInput" accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer" onchange="previewLogo(this)">
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2 text-center">PNG, JPG ou SVG<br>Max 2MB</p>
                                </div>
                                <div class="flex-1 space-y-4 w-full">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome da Empresa / Fantasia</label>
                                        <input type="text" name="company_name" id="set_company_name" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">CNPJ</label>
                                            <input type="text" name="company_cnpj" id="set_company_cnpj" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Website</label>
                                            <input type="text" name="company_website" id="set_company_website" placeholder="https://..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contato & Endereço -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-6 pb-2 border-b border-gray-100">Contato & Endereço</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">E-mail Principal</label>
                                    <input type="email" name="company_email" id="set_company_email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Telefone / WhatsApp</label>
                                    <input type="text" name="company_phone" id="set_company_phone" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Endereço Completo</label>
                                    <input type="text" name="company_address" id="set_company_address" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div class="grid grid-cols-3 gap-4 md:col-span-2">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Cidade</label>
                                        <input type="text" name="company_city" id="set_company_city" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Estado (UF)</label>
                                        <input type="text" name="company_state" id="set_company_state" class="w-full px-3 py-2 border border-gray-300 rounded-lg" maxlength="2">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">CEP</label>
                                        <input type="text" name="company_zip" id="set_company_zip" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Rodapé -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4 pb-2 border-b border-gray-100">Rodapé de Documentos</h3>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Texto do Rodapé (HTML permitido)</label>
                                <textarea name="company_footer_text" id="set_company_footer_text" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                            </div>
                        </div>

                        <div class="flex justify-end pt-4">
                            <button type="submit" class="px-8 py-3 bg-blue-600 text-white rounded-xl shadow-lg hover:bg-blue-700 hover:shadow-xl transition-all font-medium flex items-center">
                                <i class="fas fa-save mr-2"></i>Salvar Configurações
                            </button>
                        </div>
                    </form>
                </div>

                <!-- TAB: INTEGRAÇÕES -->
                <div id="settings-tab-integracoes" class="hidden space-y-6 max-w-4xl mx-auto">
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

                    <!-- SMTP -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-gray-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-paper-plane text-gray-600 text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg font-bold text-gray-900">SMTP Email</h3>
                                    <p class="text-sm text-gray-500">Servidor de envio de e-mails transacionais</p>
                                </div>
                            </div>
                            <span id="smtpStatusBadge" class="px-3 py-1 rounded-full text-xs font-medium <?= $smtpConnected ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' ?>">
                                <?= $smtpConnected ? 'Conectado' : 'Desconectado' ?>
                            </span>
                        </div>
                        <form id="smtpForm" onsubmit="saveSmtpConfig(event); return false;" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Host</label>
                                    <input type="text" id="smtpHost" value="<?= htmlspecialchars($smtpHost) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Porta</label>
                                    <input type="number" id="smtpPort" value="<?= htmlspecialchars((string)$smtpPort) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Usuário</label>
                                    <input type="text" id="smtpUser" value="<?= htmlspecialchars($smtpUser) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Senha</label>
                                    <input type="password" id="smtpPass" placeholder="<?= !empty($smtpPass) ? '********' : 'Digite a senha' ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm" <?= !empty($smtpPass) ? 'disabled' : '' ?>>
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">From Email</label>
                                    <input type="email" id="smtpFromEmail" value="<?= htmlspecialchars($smtpFromEmail ?? '') ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">From Name</label>
                                    <input type="text" id="smtpFromName" value="<?= htmlspecialchars($smtpFromName ?? '') ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="checkbox" id="smtpKeepPass" checked onchange="toggleSmtpKeepPass()">
                                <label for="smtpKeepPass" class="text-sm text-gray-600">Manter senha atual</label>
                            </div>
                            <div class="pt-4 flex justify-between items-center border-t border-gray-100">
                                <div class="flex gap-2">
                                    <input type="email" id="smtpTestEmail" value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>" class="px-3 py-2 border border-gray-300 rounded-lg text-sm w-64" placeholder="Teste de envio para...">
                                    <button type="button" onclick="testSmtpConfig()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition">Testar</button>
                                </div>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg text-sm font-medium transition">Salvar SMTP</button>
                            </div>
                        </form>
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
                            <span class="px-3 py-1 rounded-full text-xs font-medium <?= $whmConnected ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' ?>">
                                <?= $whmConnected ? 'Conectado' : 'Desconectado' ?>
                            </span>
                        </div>
                        <form id="whmForm" onsubmit="saveWhmConfig(event); return false;" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <label class="text-xs font-bold text-gray-500 uppercase">WHM URL</label>
                                    <input type="text" id="whmBaseUrl" value="<?= htmlspecialchars($whmBaseUrl) ?>" placeholder="https://server.com:2087" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Username</label>
                                    <input type="text" id="whmApiUser" value="<?= htmlspecialchars($whmApiUser ?? '') ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">API Token</label>
                                    <input type="password" id="whmApiToken" placeholder="Preencha para alterar" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                            </div>
                            <div class="pt-4 flex justify-end gap-3">
                                <button type="button" onclick="testWhmConfig()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition">Testar Conexão</button>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg text-sm font-medium transition">Salvar WHM</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- TAB: DEPARTAMENTOS -->
                <div id="settings-tab-departamentos" class="hidden space-y-6 max-w-4xl mx-auto">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                             <div>
                                 <h3 class="text-lg font-bold text-gray-900">Departamentos</h3>
                                 <p class="text-sm text-gray-500">Áreas de atendimento para tickets e notificações</p>
                             </div>
                             <button onclick="openDepartmentModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium shadow-sm">
                                 <i class="fas fa-plus mr-2"></i>Novo
                             </button>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-gray-200">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Nome</th>
                                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Email</th>
                                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="departmentsTableBody" class="divide-y divide-gray-200 bg-white">
                                    <!-- Populated by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB: FINANCEIRO -->
                <div id="settings-tab-financeiro" class="hidden space-y-6 max-w-4xl mx-auto">
                     <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">Configurações Financeiras</h3>
                        <form id="billingSettingsForm" onsubmit="saveBillingSettings(event); return false;">
                            <div class="space-y-4 max-w-lg">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Dias de tolerância (Padrão)</label>
                                    <div class="flex items-center gap-2">
                                        <input type="number" min="0" id="billingGraceDays" value="5" class="w-24 px-3 py-2 border border-gray-300 rounded-lg text-center">
                                        <span class="text-sm text-gray-500">dias após o vencimento</span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2">Define quantos dias o serviço permanece ativo após o vencimento da fatura.</p>
                                </div>
                                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                                    Salvar Padrões
                                </button>
                            </div>
                        </form>
                     </div>
                </div>

                <!-- TAB: LOGS -->
                <div id="settings-tab-logs" class="hidden h-full max-w-5xl mx-auto">
                    <?php include __DIR__ . '/section_logs_new.php'; ?>
                </div>

                <!-- TAB: CONTAS BANCARIAS -->
                <div id="settings-tab-bancos" class="hidden max-w-4xl mx-auto space-y-6">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900">Contas Bancarias Externas</h3>
                                <p class="text-sm text-gray-500 mt-1">Cadastre bancos externos (Nubank, Bradesco, Asaas etc.) para vincular a receitas Pix e despesas.</p>
                            </div>
                            <button onclick="abrirFormBanco()" class="flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm font-medium shadow-sm">
                                <i class="fas fa-plus mr-2"></i>Nova Conta
                            </button>
                        </div>
                        <div id="listaBancos" class="space-y-3">
                            <div class="text-center py-8 text-gray-400">
                                <i class="fas fa-circle-notch fa-spin text-2xl"></i>
                                <p class="mt-2 text-sm">Carregando contas...</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    
    <script>
        // Tab function
        function openSettingsTab(tabName) {
            const tabs = ['geral', 'integracoes', 'departamentos', 'financeiro', 'bancos', 'logs'];
            
            tabs.forEach(t => {
                const content = document.getElementById('settings-tab-' + t);
                if(content) content.classList.add('hidden');
                
                const btn = document.getElementById('tab-btn-' + t);
                if(btn) {
                    btn.classList.remove('bg-blue-50', 'text-blue-700');
                    btn.classList.add('text-gray-700', 'hover:bg-gray-50');
                }
            });

            const activeContent = document.getElementById('settings-tab-' + tabName);
            if(activeContent) activeContent.classList.remove('hidden');

            const activeBtn = document.getElementById('tab-btn-' + tabName);
            if(activeBtn) {
                activeBtn.classList.remove('text-gray-700', 'hover:bg-gray-50');
                activeBtn.classList.add('bg-blue-50', 'text-blue-700');
            }

            // Init Loaders
            if(tabName === 'departamentos') loadDepartments();
            if(tabName === 'bancos') carregarContasBancarias();
            if(tabName === 'logs') {
                const logSection = document.getElementById('section-logs');
                if(logSection) {
                    logSection.classList.remove('hidden', 'section-content');
                }
            }
        }

        // --- Geral Functions ---
        function previewLogo(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('companyLogoPreview').src = e.target.result;
                    document.getElementById('companyLogoPreview').classList.remove('hidden');
                    document.getElementById('logoPlaceholder').classList.add('hidden');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        async function loadCompanySettings() {
            try {
                const res = await fetch('api_settings.php?action=get');
                const data = await res.json();
                
                if(data.success && data.settings) {
                    const s = data.settings;
                    const fields = ['company_name', 'company_cnpj', 'company_email', 'company_phone', 'company_address', 'company_city', 'company_state', 'company_zip', 'company_website', 'company_footer_text'];
                    
                    fields.forEach(f => {
                        const el = document.getElementById('set_' + f);
                        if(el) el.value = s[f] || '';
                    });

                    if(s.company_logo) {
                        const img = document.getElementById('companyLogoPreview');
                        img.src = s.company_logo;
                        img.classList.remove('hidden');
                        document.getElementById('logoPlaceholder').classList.add('hidden');
                    }
                }
            } catch(e) { console.error('Failed to load settings', e); }
        }

        async function saveCompanySettings(e) {
            e.preventDefault();
            const form = document.getElementById('companySettingsForm');
            const formData = new FormData(form);
            
            try {
                const res = await fetch('api_settings.php?action=save', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if(data.success) {
                    Swal.fire({ icon: 'success', title: 'Salvo!', timer: 1500, showConfirmButton: false });
                } else throw new Error(data.message);
            } catch(err) {
                Swal.fire('Erro', 'Falha ao salvar: ' + err.message, 'error');
            }
        }

        // --- SMTP Functions ---
        function toggleSmtpKeepPass() {
            const check = document.getElementById('smtpKeepPass');
            const pass = document.getElementById('smtpPass');
            pass.disabled = check.checked;
            if(!check.checked) pass.value = '';
        }

        async function saveSmtpConfig(e) {
            e.preventDefault();
            const data = {
                host: document.getElementById('smtpHost').value,
                port: document.getElementById('smtpPort').value,
                user: document.getElementById('smtpUser').value,
                pass: document.getElementById('smtpPass').value,
                keep_pass: document.getElementById('smtpKeepPass').checked,
                from_email: document.getElementById('smtpFromEmail').value,
                from_name: document.getElementById('smtpFromName').value
            };
            
            try {
                const res = await fetch('api_comms.php?action=save_smtp', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                const result = await res.json();
                if(result.success) Swal.fire('Sucesso', 'Configurações SMTP salvas', 'success');
                else throw new Error(result.message);
            } catch(err) { Swal.fire('Erro', err.message, 'error'); }
        }

        // --- Department Functions ---
        async function loadDepartments() {
            try {
                const res = await fetch('api_settings.php?action=list_departments');
                const data = await res.json();
                const tbody = document.getElementById('departmentsTableBody');
                tbody.innerHTML = '';
                
                if(data.success && data.departments) {
                    data.departments.forEach(d => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td class="py-3 px-4 text-sm text-gray-900 font-medium">${d.name}</td>
                            <td class="py-3 px-4 text-sm text-gray-500">${d.email || '-'}</td>
                            <td class="py-3 px-4 text-center">
                                <button onclick="deleteDepartment(${d.id})" class="text-red-600 hover:text-red-900"><i class="fas fa-trash"></i></button>
                            </td>
                        `;
                        tbody.appendChild(tr);
                    });
                }
            } catch(e) { console.error(e); }
        }

        async function openDepartmentModal() {
            const { value: formValues } = await Swal.fire({
                title: 'Novo Departamento',
                html: '<input id="swal-input1" class="swal2-input" placeholder="Nome">' +
                      '<input id="swal-input2" class="swal2-input" placeholder="Email (opcional)">',
                focusConfirm: false,
                preConfirm: () => {
                    return [
                        document.getElementById('swal-input1').value,
                        document.getElementById('swal-input2').value
                    ]
                }
            });

            if (formValues && formValues[0]) {
                const res = await fetch('api_settings.php?action=save_department', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ name: formValues[0], email: formValues[1] })
                });
                const result = await res.json();
                if(result.success) {
                    Swal.fire('Criado!', '', 'success');
                    loadDepartments();
                } else Swal.fire('Erro', result.message, 'error');
            }
        }

        async function deleteDepartment(id) {
            const prompt = await Swal.fire({
                title: 'Tem certeza?',
                text: "Não será possível reverter!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sim, excluir'
            });

            if(prompt.isConfirmed) {
                const res = await fetch(`api_settings.php?action=delete_department&id=${id}`);
                const result = await res.json();
                if(result.success) {
                    Swal.fire('Excluído!', '', 'success');
                    loadDepartments();
                } else Swal.fire('Erro', result.message, 'error');
            }
        }

        // Init
        document.addEventListener('DOMContentLoaded', () => {
            loadCompanySettings();
        });

        // ============================================================
        // CONTAS BANCARIAS
        // ============================================================
        function carregarContasBancarias() {
            const el = document.getElementById('listaBancos');
            if (!el) return;
            el.innerHTML = '<div class="text-center py-8 text-gray-400"><i class="fas fa-circle-notch fa-spin text-2xl"></i><p class="mt-2 text-sm">Carregando...</p></div>';
            fetch('api_financeiro.php?action=list_banks')
                .then(r => r.json())
                .then(data => renderizarBancos(data.banks || []))
                .catch(() => { el.innerHTML = '<p class="text-red-500 p-4">Erro ao carregar. Verifique se esta logado.</p>'; });
        }

        function renderizarBancos(banks) {
            const container = document.getElementById('listaBancos');
            if (!container) return;
            if (!banks.length) {
                container.innerHTML = '<div class="text-center py-12 text-gray-400"><i class="fas fa-university text-4xl mb-3"></i><p class="font-medium">Nenhuma conta cadastrada</p><p class="text-sm mt-1">Clique em "+ Nova Conta" para comecar.</p></div>';
                return;
            }
            const typeLabel = { pix:'PIX', corrente:'Conta Corrente', poupanca:'Poupanca', carteira:'Carteira Digital' };
            container.innerHTML = banks.map(b => {
                const safeb = encodeURIComponent(JSON.stringify(b));
                const activeClass = b.active == 1 ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500';
                const defaultBadge = b.is_default == 1 ? '<span class="text-xs px-2 py-0.5 rounded-full font-medium bg-indigo-50 text-indigo-700 ml-1"><i class="fas fa-star text-[10px] mr-0.5"></i>Padrao</span>' : '';
                let details = [];
                if (b.agency) details.push('Ag: ' + b.agency);
                if (b.account_number) details.push('CC: ' + b.account_number + (b.account_digit ? '-' + b.account_digit : ''));
                if (b.pix_key) details.push('<i class="fas fa-qrcode mr-1"></i>' + b.pix_key);
                if (b.holder_name) details.push('<i class="fas fa-user mr-1"></i>' + b.holder_name);
                return `
                <div class="bg-white border border-gray-200 rounded-xl p-4 flex items-start gap-4 shadow-sm hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-xl flex-shrink-0" style="background:${b.color||'#6366f1'}">
                        <i class="fas ${b.icon||'fa-university'}"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1 flex-wrap">
                            <h4 class="font-semibold text-gray-900">${escapeHtml(b.name)}</h4>
                            <span class="text-xs px-2 py-0.5 rounded-full font-medium ${activeClass}">${b.active==1?'Ativo':'Inativo'}</span>
                            ${defaultBadge}
                        </div>
                        <p class="text-sm text-gray-500 mt-0.5">${escapeHtml(b.bank_name)} &bull; ${typeLabel[b.account_type]||b.account_type}</p>
                        ${details.length ? '<p class="text-xs text-gray-400 mt-1">' + details.join(' &nbsp;|&nbsp; ') + '</p>' : ''}
                        ${b.description ? '<p class="text-xs text-gray-400 mt-0.5 italic">' + escapeHtml(b.description) + '</p>' : ''}
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <button onclick="editarBanco(this)" data-banco="${safeb}" class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Editar"><i class="fas fa-edit"></i></button>
                        <button onclick="toggleBanco(${b.id},${b.active==1?0:1})" class="p-2 hover:bg-gray-100 rounded-lg transition" title="${b.active==1?'Desativar':'Ativar'}"><i class="fas ${b.active==1?'fa-toggle-on text-green-500':'fa-toggle-off text-gray-400'} text-lg"></i></button>
                        ${b.is_default!=1 ? '<button onclick="excluirBanco('+b.id+')" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Excluir"><i class="fas fa-trash"></i></button>' : ''}
                    </div>
                </div>`;
            }).join('');
        }

        function escapeHtml(str) {
            return String(str||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        function abrirFormBanco(banco) {
            document.getElementById('formBancario').reset();
            document.getElementById('banco_color').value = '#6366f1';
            document.getElementById('banco_id').value = '';
            document.getElementById('tituloBanco').innerHTML = '<i class="fas fa-university text-indigo-500 mr-2"></i>Nova Conta Bancaria';
            if (banco) {
                document.getElementById('tituloBanco').innerHTML = '<i class="fas fa-edit text-indigo-500 mr-2"></i>Editar Conta';
                const fields = {
                    banco_id: banco.id, banco_name: banco.name, banco_bank_name: banco.bank_name,
                    banco_account_type: banco.account_type, banco_agency: banco.agency,
                    banco_account_number: banco.account_number, banco_account_digit: banco.account_digit,
                    banco_holder_name: banco.holder_name, banco_holder_doc: banco.holder_doc,
                    banco_pix_key_type: banco.pix_key_type, banco_pix_key: banco.pix_key,
                    banco_description: banco.description, banco_color: banco.color || '#6366f1'
                };
                Object.entries(fields).forEach(([id, val]) => {
                    const el = document.getElementById(id);
                    if (el) el.value = val || '';
                });
                const def = document.getElementById('banco_is_default');
                if (def) def.checked = banco.is_default == 1;
            }
            document.getElementById('modalBancario').classList.remove('hidden');
        }

        function fecharFormBanco() {
            document.getElementById('modalBancario').classList.add('hidden');
        }

        function editarBanco(el) {
            try {
                const banco = JSON.parse(decodeURIComponent(el.dataset.banco));
                abrirFormBanco(banco);
            } catch(e) { console.error(e); }
        }

        async function salvarBanco(e) {
            e.preventDefault();
            const g = id => document.getElementById(id);
            const payload = {
                id:             parseInt(g('banco_id').value) || 0,
                name:           g('banco_name').value.trim(),
                bank_name:      g('banco_bank_name').value.trim(),
                account_type:   g('banco_account_type').value,
                agency:         g('banco_agency').value.trim(),
                account_number: g('banco_account_number').value.trim(),
                account_digit:  g('banco_account_digit').value.trim(),
                holder_name:    g('banco_holder_name').value.trim(),
                holder_doc:     g('banco_holder_doc').value.trim(),
                pix_key_type:   g('banco_pix_key_type').value,
                pix_key:        g('banco_pix_key').value.trim(),
                description:    g('banco_description').value.trim(),
                color:          g('banco_color').value,
                is_default:     g('banco_is_default').checked ? 1 : 0,
                active:         1
            };
            const btn = document.getElementById('btnSalvarBanco');
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Salvando...'; }
            try {
                const res = await fetch('api_financeiro.php?action=save_bank', {
                    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    fecharFormBanco();
                    Swal.fire({ icon:'success', title:'Salvo!', timer:1200, showConfirmButton:false });
                    carregarContasBancarias();
                } else {
                    Swal.fire('Erro', data.message || 'Falha ao salvar', 'error');
                }
            } catch(err) {
                Swal.fire('Erro', 'Falha na conexao.', 'error');
            } finally {
                if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-save mr-1"></i>Salvar Conta'; }
            }
        }

        async function toggleBanco(id, newActive) {
            const res = await fetch('api_financeiro.php?action=save_bank', {
                method: 'POST', headers: {'Content-Type':'application/json'},
                body: JSON.stringify({ id, active: newActive })
            });
            const data = await res.json();
            if (data.success) carregarContasBancarias();
            else Swal.fire('Erro', data.message, 'error');
        }

        async function excluirBanco(id) {
            const conf = await Swal.fire({
                title: 'Excluir conta?', text: 'Esta acao nao pode ser desfeita.',
                icon: 'warning', showCancelButton: true,
                confirmButtonColor: '#ef4444', confirmButtonText: 'Excluir', cancelButtonText: 'Cancelar'
            });
            if (!conf.isConfirmed) return;
            const res = await fetch('api_financeiro.php?action=delete_bank', {
                method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (data.success) {
                Swal.fire({ icon:'success', title:'Excluido!', timer:1000, showConfirmButton:false });
                carregarContasBancarias();
            } else {
                Swal.fire('Erro', data.message, 'error');
            }
        }



    </script>
<!-- Modal Cadastro de Banco (fora do container de abas para evitar overflow clipping) -->
<div id="modalBancario" class="fixed inset-0 z-[9999] flex items-start justify-center bg-gray-900 bg-opacity-60 hidden overflow-y-auto py-8">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl mx-4 p-6 relative my-auto">
        <button onclick="fecharFormBanco()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 text-lg"><i class="fas fa-times"></i></button>
        <h3 id="tituloBanco" class="text-xl font-bold text-gray-800 mb-6 flex items-center">
            <i class="fas fa-university text-indigo-500 mr-2"></i>Nova Conta Bancaria
        </h3>
        <form id="formBancario" onsubmit="salvarBanco(event)" class="space-y-5">
            <input type="hidden" id="banco_id" value="">

            <div class="bg-gray-50 rounded-xl p-4 space-y-3">
                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Identificacao</h4>
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Apelido da Conta *</label>
                        <input type="text" id="banco_name" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder='Ex: "Nubank PJ", "Caixa Principal"'>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Banco / Instituicao *</label>
                        <input type="text" id="banco_bank_name" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Nubank, Bradesco, Asaas...">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Conta</label>
                        <select id="banco_account_type" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="pix">PIX</option>
                            <option value="corrente">Conta Corrente</option>
                            <option value="poupanca">Poupanca</option>
                            <option value="carteira">Carteira Digital</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="bg-gray-50 rounded-xl p-4 space-y-3">
                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Dados Bancarios</h4>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Agencia</label>
                        <input type="text" id="banco_agency" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="0001">
                    </div>
                    <div class="flex gap-2 items-end">
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Numero da Conta</label>
                            <input type="text" id="banco_account_number" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="000000">
                        </div>
                        <div class="w-16">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Digito</label>
                            <input type="text" id="banco_account_digit" maxlength="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="0">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Titular da Conta</label>
                        <input type="text" id="banco_holder_name" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Nome do titular">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">CPF / CNPJ do Titular</label>
                        <input type="text" id="banco_holder_doc" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="000.000.000-00">
                    </div>
                </div>
            </div>

            <div class="bg-blue-50 rounded-xl p-4 space-y-3">
                <h4 class="text-xs font-semibold text-blue-600 uppercase tracking-wider"><i class="fas fa-qrcode mr-1"></i>Chave PIX</h4>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tipo da Chave</label>
                        <select id="banco_pix_key_type" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">-- Nao usa PIX --</option>
                            <option value="cpf">CPF</option>
                            <option value="cnpj">CNPJ</option>
                            <option value="email">E-mail</option>
                            <option value="celular">Celular</option>
                            <option value="aleatoria">Chave Aleatoria</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Chave PIX</label>
                        <input type="text" id="banco_pix_key" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500" placeholder="CPF, email, celular ou chave aleatoria">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Descricao (opcional)</label>
                    <input type="text" id="banco_description" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Uso pessoal, conta PJ, etc.">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Cor de Identificacao</label>
                    <div class="flex items-center gap-3 mt-1">
                        <input type="color" id="banco_color" value="#6366f1" class="h-10 w-16 rounded-lg border border-gray-300 cursor-pointer">
                        <span class="text-xs text-gray-400">Cor no card</span>
                    </div>
                </div>
                <div class="col-span-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="banco_is_default" class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
                        <span class="text-sm text-gray-700">Definir como conta padrao (pre-selecionada nos lancamentos)</span>
                    </label>
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="fecharFormBanco()" class="flex-1 border border-gray-300 text-gray-700 py-2 rounded-lg font-medium hover:bg-gray-50 transition">Cancelar</button>
                <button type="submit" id="btnSalvarBanco" class="flex-1 bg-indigo-600 text-white py-2 rounded-lg font-medium hover:bg-indigo-700 transition shadow-sm"><i class="fas fa-save mr-1"></i>Salvar Conta</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!userHasPermission('emails')) {
    header('Location: admin.php');
    exit;
}

$pageTitle = 'Configurações - Central de E-mails';
$activeMenu = 'emails-settings';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Header -->
<header class="bg-white border-b border-gray-200 px-8 py-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Configuração de SMTP</h1>
            <p class="text-sm text-gray-500 mt-1">Configure o servidor de envio de e-mails</p>
        </div>
    </div>
</header>

<!-- Navegação -->
<div class="bg-white border-b border-gray-200 px-8 py-3">
    <div class="flex items-center gap-2 overflow-x-auto">
        <a href="emails.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-chart-pie mr-2"></i>Visão Geral
        </a>
        <a href="emails_notifications.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-bell mr-2"></i>Notificações
        </a>
        <a href="emails_templates.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-layer-group mr-2"></i>Templates
        </a>
        <a href="emails_automations.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-bolt mr-2"></i>Automações
        </a>
        <a href="emails_settings.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors bg-blue-600 text-white">
            <i class="fas fa-cog mr-2"></i>Configurações
        </a>
    </div>
</div>

<!-- Conteúdo -->
<div class="p-8">
    <div class="max-w-3xl mx-auto bg-white rounded-xl border border-gray-200 p-8 shadow-sm">
        <div class="bg-blue-50 border border-blue-100 rounded-lg p-4 mb-6">
            <div class="flex items-start">
                <i class="fas fa-info-circle text-blue-600 mt-0.5 mr-3"></i>
                <div>
                    <h4 class="text-sm font-semibold text-blue-900">Recomendação: Use Resend</h4>
                    <p class="text-sm text-blue-800 mt-1">Sugerimos usar o Resend.com para melhor entregabilidade.</p>
                    <button onclick="commsFillResendDefaults()" class="text-xs font-semibold text-blue-700 hover:text-blue-900 mt-2 underline">Preencher padrão Resend</button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="col-span-2">
                 <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Serviço</label>
                 <select id="commsSmtpType" onchange="commsToggleSmtpType()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                     <option value="custom">SMTP Personalizado</option>
                     <option value="resend">Resend (API Key)</option>
                 </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Host SMTP</label>
                <input type="text" id="commsSmtpHost" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="smtp.exemplo.com">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Porta</label>
                <input type="text" id="commsSmtpPort" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="587">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Usuário SMTP</label>
                <input type="text" id="commsSmtpUser" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Senha SMTP / API Key</label>
                <div class="relative">
                    <input type="password" id="commsSmtpPass" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <button onclick="commsTogglePassVisibility('commsSmtpPass')" class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-600">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <p class="text-xs text-gray-500 mt-1" id="commsSmtpPassHelp">Para Resend, cole a API Key aqui (re_...)</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Segurança</label>
                <select id="commsSmtpSecure" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <option value="tls">TLS</option>
                    <option value="ssl">SSL</option>
                    <option value="none">Nenhuma</option>
                </select>
            </div>
            
            <div class="col-span-2 border-t border-gray-200 pt-6 mt-2">
                <h4 class="text-sm font-semibold text-gray-900 mb-4">Remetente Padrão</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">E-mail de Envio</label>
                        <input type="email" id="commsSmtpFromEmail" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="contato@suaempresa.com">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome de Envio</label>
                        <input type="text" id="commsSmtpFromName" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Seu Nome ou Empresa">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Responder Para (Reply-To)</label>
                        <input type="email" id="commsSmtpReplyTo" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="suporte@suaempresa.com">
                    </div>
                </div>
            </div>
        </div>
        
        <div class="flex items-center justify-end gap-3">
             <button onclick="commsTestSmtpConnection()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-medium text-sm transition">
                <i class="fas fa-plug mr-2"></i>Testar Conexão
            </button>
            <button onclick="commsSaveSmtpConfig()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium text-sm transition shadow-sm">
                <i class="fas fa-save mr-2"></i>Salvar Configuração
            </button>
        </div>
    </div>
</div>

<script>
    function commsLoadSmtpConfig() {
        console.log('Carregando SMTP...');
        fetch('api_comms.php?action=get_smtp')
            .then(r => r.json())
            .then(data => {
                if (data.success && data.config) {
                    const cfg = data.config;
                    const isResend = (cfg.host || '').includes('resend.com');
                    document.getElementById('commsSmtpType').value = isResend ? 'resend' : 'custom';
                    document.getElementById('commsSmtpHost').value = cfg.host || '';
                    document.getElementById('commsSmtpPort').value = cfg.port || '';
                    document.getElementById('commsSmtpUser').value = cfg.user || '';
                    document.getElementById('commsSmtpPass').value = cfg.pass || '';
                    document.getElementById('commsSmtpSecure').value = cfg.secure || 'tls';
                    document.getElementById('commsSmtpFromEmail').value = cfg.from_email || '';
                    document.getElementById('commsSmtpFromName').value = cfg.from_name || '';
                    document.getElementById('commsSmtpReplyTo').value = cfg.reply_to || '';
                    commsToggleSmtpType();
                }
            });
    }

    function commsSaveSmtpConfig() {
        const payload = {
            type: document.getElementById('commsSmtpType').value,
            host: document.getElementById('commsSmtpHost').value,
            port: document.getElementById('commsSmtpPort').value,
            user: document.getElementById('commsSmtpUser').value,
            pass: document.getElementById('commsSmtpPass').value,
            secure: document.getElementById('commsSmtpSecure').value,
            from_email: document.getElementById('commsSmtpFromEmail').value,
            from_name: document.getElementById('commsSmtpFromName').value,
            reply_to: document.getElementById('commsSmtpReplyTo').value
        };

        if (!payload.host || !payload.user) {
            Swal.fire('Atenção', 'Preencha Host e Usuário.', 'warning');
            return;
        }

        fetch('api_comms.php?action=save_smtp', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(resp => {
            if(resp.success) Swal.fire('Sucesso', 'Configurações salvas!', 'success');
            else Swal.fire('Erro', resp.message, 'error');
        });
    }

    function commsToggleSmtpType() {
        const isResend = document.getElementById('commsSmtpType').value === 'resend';
        if (isResend) {
            document.getElementById('commsSmtpHost').value = 'smtp.resend.com';
            document.getElementById('commsSmtpPort').value = '465';
            document.getElementById('commsSmtpUser').value = 'resend';
            document.getElementById('commsSmtpSecure').value = 'ssl';
            document.getElementById('commsSmtpPassHelp').innerText = 'Cole sua API Key (re_...)';
        } else {
            document.getElementById('commsSmtpPassHelp').innerText = 'Senha do SMTP';
        }
    }
    
    function commsFillResendDefaults() {
        document.getElementById('commsSmtpType').value = 'resend';
        commsToggleSmtpType();
    }
    
    function commsTogglePassVisibility(id) {
        const el = document.getElementById(id);
        el.type = el.type === 'password' ? 'text' : 'password';
    }
    
    function commsTestSmtpConnection() {
        Swal.fire({
            title: 'Testar Conexão',
            input: 'email',
            inputLabel: 'E-mail para teste:',
            inputValue: document.getElementById('commsSmtpFromEmail').value,
            showCancelButton: true
        }).then((res) => {
            if (res.isConfirmed && res.value) {
                Swal.showLoading();
                fetch('api_comms.php?action=test_smtp', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({email: res.value})
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) Swal.fire('Sucesso', 'E-mail enviado!', 'success');
                    else Swal.fire('Falha', data.message || data.error, 'error');
                });
            }
        });
    }
    
    document.addEventListener('DOMContentLoaded', commsLoadSmtpConfig);
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

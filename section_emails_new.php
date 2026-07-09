<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// section_emails_new.php
// Professional Communication Hub (Emails & Notifications)

// Server-Side Injection of Templates
// This bypasses AJAX issues by pre-loading data
$injectedTemplates = [];
try {
    if(isset($pdo)) {
        $stmt = $pdo->query("SELECT id, name, subject, category, status, updated_at FROM email_templates ORDER BY category, name");
        $injectedTemplates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch(Exception $e) {
    // Silent fail, JS will handle or error
}
$injectedTemplatesJson = json_encode($injectedTemplates);
?>
<script>
    window.initialTemplates = <?php echo $injectedTemplatesJson ?: '[]'; ?>;
</script>
<div id="section-emails" class="section-content hidden bg-gray-50 min-h-screen">


    <!-- Header -->
    <header class="bg-white border-b border-gray-200 px-8 py-5 shadow-sm sticky top-0 z-10">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Central de Comunicação</h1>
                <p class="text-sm text-gray-500 mt-1">Gerencie e-mails, notificações e automações em um só lugar</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="openNotificationModal()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm font-medium shadow-sm">
                    <i class="fas fa-bell mr-2"></i>Nova Notificação
                </button>
                <button onclick="commsOpenEmailEditor()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium shadow-sm">
                    <i class="fas fa-envelope mr-2"></i>Novo E-mail
                </button>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex items-center gap-6 mt-6 border-b border-gray-200 overflow-x-auto">
            <button class="comms-tab pb-3 px-1 text-sm font-medium border-b-2 border-blue-600 text-blue-600 transition" data-tab="overview" onclick="switchCommsTab('overview')">
                Visão Geral
            </button>
            <button class="comms-tab pb-3 px-1 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition" data-tab="notifications" onclick="switchCommsTab('notifications')">
                Notificações
            </button>
            <button class="comms-tab pb-3 px-1 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition" data-tab="templates" onclick="switchCommsTab('templates')">
                Templates de E-mail
            </button>
            <button class="comms-tab pb-3 px-1 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition" data-tab="automations" onclick="switchCommsTab('automations')">
                Automações
            </button>
            <button class="comms-tab pb-3 px-1 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition" data-tab="layout" onclick="switchCommsTab('layout')">
                Config Layout
            </button>
            <button class="comms-tab pb-3 px-1 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition" data-tab="queue" onclick="switchCommsTab('queue')">
                Fila de Envio
            </button>
            <button class="comms-tab pb-3 px-1 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition" data-tab="smtp" onclick="switchCommsTab('smtp')">
                Config Servidor
            </button>
        </div>
    </header>

    <div class="p-8 w-full max-w-full mx-auto space-y-6">
        
        <!-- Tab: Overview -->
        <div id="comms-tab-overview" class="comms-content space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div class="bg-blue-50 p-2 rounded-lg text-blue-600"><i class="fas fa-envelope-open-text text-xl"></i></div>
                        <span class="text-xs font-semibold text-green-600 bg-green-50 px-2 py-1 rounded">Hoje</span>
                    </div>
                    <p class="text-xs uppercase text-gray-500 font-medium">E-mails Enviados</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1" id="statsEmailsSent">-</p>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div class="bg-indigo-50 p-2 rounded-lg text-indigo-600"><i class="fas fa-bell text-xl"></i></div>
                        <span class="text-xs font-semibold text-green-600 bg-green-50 px-2 py-1 rounded">Total</span>
                    </div>
                    <p class="text-xs uppercase text-gray-500 font-medium">Notificações</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1" id="statsNotifsSent">-</p>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div class="bg-amber-50 p-2 rounded-lg text-amber-600"><i class="fas fa-clock text-xl"></i></div>
                    </div>
                    <p class="text-xs uppercase text-gray-500 font-medium">Na Fila</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1" id="statsQueuePending">-</p>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div class="bg-red-50 p-2 rounded-lg text-red-600"><i class="fas fa-exclamation-triangle text-xl"></i></div>
                    </div>
                    <p class="text-xs uppercase text-gray-500 font-medium">Erros de Envio</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1" id="statsQueueFailed">-</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Logs -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Últimos Envios</h3>
                    <div class="overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-gray-500 uppercase bg-gray-50 bg-opacity-50">
                                <tr>
                                    <th class="px-3 py-2">Evento</th>
                                    <th class="px-3 py-2">Para</th>
                                    <th class="px-3 py-2">Status</th>
                                    <th class="px-3 py-2">Enviado em</th>
                                    <th class="px-3 py-2">Aberto?</th>
                                    <th class="px-3 py-2 text-right">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="overviewLogsBody" class="divide-y divide-gray-100">
                                <tr><td colspan="3" class="text-center py-4 text-gray-500">Carregando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Active Automations -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Automações Ativas</h3>
                    <div class="space-y-3" id="overviewAutomationsList">
                        <p class="text-gray-500 text-sm">Carregando...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Notifications -->
        <div id="comms-tab-notifications" class="comms-content hidden space-y-6">
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-bold text-gray-900">Histórico de Notificações</h3>
                    <button onclick="loadAdminNotifications()" class="text-gray-500 hover:text-gray-700"><i class="fas fa-sync-alt"></i></button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Título</th>
                                <th class="px-4 py-3">Mensagem</th>
                                <th class="px-4 py-3">Destinatário</th>
                                <th class="px-4 py-3">Tipo</th>
                                <th class="px-4 py-3">Data</th>
                            </tr>
                        </thead>
                        <tbody id="notificationsHistoryBody" class="divide-y divide-gray-200">
                            <tr><td colspan="5" class="text-center py-8 text-gray-500">Carregando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Templates Tab (Accordion Style) -->
        <div id="comms-tab-templates" class="comms-content hidden">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">Modelos de E-mail</h2>
                    <p class="text-sm text-gray-500">Gerencie e personalize os e-mails enviados pelo sistema.</p>
                </div>
                <!-- Search -->
                <div class="flex items-center gap-3">
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="emailTemplateSearch" onkeyup="filterEmailTemplates()" placeholder="Buscar template..." class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm w-64">
                    </div>
                </div>
            </div>

            <!-- Accordion List Container -->
            <div id="emailTemplatesList" class="space-y-4">
                <!-- Content will be loaded via JS -->
                <div class="text-center py-12 text-gray-500">
                    <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                    <p>Carregando templates...</p>
                </div>
            </div>
        </div>

        <!-- Tab: Automations -->
        <div id="comms-tab-automations" class="comms-content hidden space-y-6">
             <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-bold text-gray-900">Regras de Automação</h3>
                    <button onclick="openAutomationModal()" class="px-3 py-1.5 bg-blue-50 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-100">Nova Regra</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Evento Gatilho</th>
                                <th class="px-4 py-3">Template</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Delay</th>
                                <th class="px-4 py-3">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="automationsTableBody" class="divide-y divide-gray-200">
                             <tr><td colspan="5" class="text-center py-8 text-gray-500">Carregando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab: Queue -->
        <div id="comms-tab-queue" class="comms-content hidden space-y-6">
             <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-bold text-gray-900">Fila de Disparo</h3>
                    <button onclick="loadEmailQueue()" class="text-gray-500 hover:text-gray-700"><i class="fas fa-sync-alt"></i></button>
                </div>
                 <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">ID</th>
                                <th class="px-4 py-3">Evento</th>
                                <th class="px-4 py-3">Destinatário</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Tentativas</th>
                                <th class="px-4 py-3">Último Erro</th>
                                <th class="px-4 py-3">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="emailQueueTableBody" class="divide-y divide-gray-200">
                             <tr><td colspan="7" class="text-center py-8 text-gray-500">Carregando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab: Layout Config -->
        <div id="comms-tab-layout" class="comms-content hidden space-y-6">
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="flex justify-between items-center mb-6">
                    <div>
                         <h3 class="text-lg font-bold text-gray-900">Layout Padrão (Header/Footer)</h3>
                         <p class="text-sm text-gray-500">Configure o cabeçalho e rodapé que envolvem todos os e-mails.</p>
                    </div>
                    <button onclick="saveEmailLayout()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-medium text-sm">
                        <i class="fas fa-save mr-2"></i>Salvar Layout
                    </button>
                </div>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-gray-700">Cabeçalho (HTML)</label>
                        <p class="text-xs text-gray-500 mb-2">Use <code>{{logo_url}}</code> para o logo.</p>
                        <textarea id="layoutHeaderHtml" class="w-full h-80 p-4 border border-gray-300 rounded-lg font-mono text-xs bg-gray-50 focus:bg-white transition resize-none"></textarea>
                    </div>
                    
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-gray-700">Rodapé (HTML)</label>
                        <textarea id="layoutFooterHtml" class="w-full h-80 p-4 border border-gray-300 rounded-lg font-mono text-xs bg-gray-50 focus:bg-white transition resize-none"></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: SMTP Config -->
        <div id="comms-tab-smtp" class="comms-content hidden space-y-6">
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="flex justify-between items-center mb-6">
                     <div>
                          <h3 class="text-lg font-bold text-gray-900">Configuração de Disparo (SMTP)</h3>
                          <p class="text-sm text-gray-500">Configure o servidor responsável pelo envio dos e-mails.</p>
                     </div>
                </div>
                
                <div class="max-w-2xl">
                    <div class="bg-blue-50 border border-blue-100 rounded-lg p-4 mb-6">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 mt-0.5 mr-3"></i>
                            <div>
                                <h4 class="text-sm font-semibold text-blue-900">Recomendação: Use Resend</h4>
                                <p class="text-sm text-blue-800 mt-1">Sugerimos usar o Resend.com para melhor entregabilidade. Basta criar uma conta e gerar uma API Key.</p>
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
        </div>
    </div>
</div>

<!-- Modal Send Email (Updated Options) -->
<div id="commsModalSendEmail" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl mx-4 overflow-hidden transform transition-all flex flex-col max-h-[90vh]">
        <div class="border-b border-gray-100 px-6 py-4 flex items-center justify-between bg-gray-50">
            <h3 class="font-bold text-gray-900 text-lg">Novo E-mail</h3>
            <button onclick="commsCloseEmailEditor()" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-6 space-y-4 overflow-y-auto flex-1">
            
            <!-- Type Selector -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Destinatário(s)</label>
                <div class="flex gap-4 mb-3">
                    <label class="flex items-center cursor-pointer">
                        <input type="radio" name="emailTargetType" value="manual" checked onchange="commsToggleTargetType()" class="text-blue-600 focus:ring-blue-500">
                        <span class="ml-2 text-sm text-gray-700">Manual (E-mail avulso)</span>
                    </label>
                    <label class="flex items-center cursor-pointer">
                        <input type="radio" name="emailTargetType" value="users" onchange="commsToggleTargetType()" class="text-blue-600 focus:ring-blue-500">
                        <span class="ml-2 text-sm text-gray-700">Selecionar Usuários</span>
                    </label>
                    <label class="flex items-center cursor-pointer">
                        <input type="radio" name="emailTargetType" value="all" onchange="commsToggleTargetType()" class="text-blue-600 focus:ring-blue-500">
                        <span class="ml-2 text-sm text-gray-700">Todos os Usuários</span>
                    </label>
                </div>

                <!-- Manual Input -->
                <div id="commsTargetManual" class="block">
                    <input type="text" id="commsEmailTo" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" placeholder="cliente@email.com, outro@email.com">
                    <p class="text-xs text-gray-400 mt-1">Separe múltiplos e-mails com vírgula</p>
                </div>

                <!-- User Select -->
                <div id="commsTargetUsers" class="hidden">
                    <div class="relative">
                        <select id="commsUserSelect" multiple onchange="commsUpdateRecipientsFromSelect()" class="w-full px-3 py-2 border border-gray-300 rounded-lg h-32 text-sm font-medium focus:ring-2 focus:ring-blue-500">
                            <!-- Options loaded via JS -->
                        </select>
                        <div class="absolute right-2 top-2 text-gray-400 pointer-events-none text-xs">Cmd/Ctrl+Click</div>
                    </div>
                </div>

                <!-- All Users Info -->
                <div id="commsTargetAll" class="hidden">
                    <div class="bg-blue-50 text-blue-800 p-3 rounded-lg text-sm flex items-start">
                        <i class="fas fa-info-circle mr-2 mt-0.5"></i>
                        <div>
                            <p><strong>Atenção:</strong> O e-mail será enviado para <strong>todos os usuários ativos</strong> do sistema.</p>
                            <p class="text-xs mt-1 text-blue-600" id="commsAllUsersCount"></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                     <label class="block text-sm font-medium text-gray-700 mb-1">CC</label>
                     <input type="text" id="commsEmailCc" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                     <label class="block text-sm font-medium text-gray-700 mb-1">BCC</label>
                     <input type="text" id="commsEmailBcc" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Assunto</label>
                <input type="text" id="commsEmailSubject" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 font-medium" placeholder="Assunto do e-mail">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Mensagem (HTML)</label>
                <textarea id="commsEmailBody" class="w-full h-64 p-4 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 font-mono text-sm" placeholder="<p>Escreva seu e-mail aqui...</p>"></textarea>
            </div>
        </div>
        <div class="bg-gray-50 px-6 py-4 flex justify-end gap-3">
            <button onclick="commsCloseEmailEditor()" class="px-4 py-2 text-gray-700 hover:bg-gray-200 rounded-lg text-sm font-medium transition">Cancelar</button>
            <button onclick="commsSendEmailSingle()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium transition shadow-sm flex items-center">
                <i class="fas fa-paper-plane mr-2"></i> Enviar E-mail
            </button>
        </div>
    </div>
</div>

<!-- Modal Preview Template -->
<div id="commsModalPreviewTemplate" class="fixed inset-0 bg-black bg-opacity-75 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl mx-4 overflow-hidden h-[80vh] flex flex-col">
        <div class="border-b border-gray-100 px-6 py-4 flex items-center justify-between bg-gray-50">
            <h3 class="font-bold text-gray-900 text-lg">Visualizar Template</h3>
            <button onclick="document.getElementById('commsModalPreviewTemplate').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="flex-1 bg-gray-100 p-4 relative">
             <iframe id="commsPreviewFrame" class="w-full h-full bg-white rounded shadow border-none"></iframe>
             <div id="commsPreviewLoading" class="absolute inset-0 flex items-center justify-center bg-gray-100 bg-opacity-80">
                 <i class="fas fa-spinner fa-spin text-3xl text-blue-600"></i>
             </div>
        </div>
    </div>
</div>

<!-- Notification Modal -->
<div id="modalSendNotification" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg mx-4 overflow-hidden transform transition-all">
        <div class="border-b border-gray-100 px-6 py-4 flex items-center justify-between bg-gray-50">
            <h3 class="font-bold text-gray-900 text-lg">Nova Notificação</h3>
            <button onclick="closeNotificationModal()" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Título</label>
                <input type="text" id="notifTitle" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition shadow-sm" placeholder="Ex: Manutenção Programada">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Mensagem</label>
                <textarea id="notifMessage" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition shadow-sm" placeholder="Digite sua mensagem..."></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tipo</label>
                 <select id="notifType" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition shadow-sm">
                    <option value="info">Informação (Azul)</option>
                    <option value="success">Sucesso (Verde)</option>
                    <option value="warning">Aviso (Amarelo)</option>
                    <option value="error">Erro (Vermelho)</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Destinatário</label>
                <select id="notifTargetType" onchange="toggleNotifTarget()" class="w-full px-3 py-2 border border-gray-300 rounded-lg mb-2">
                    <option value="all_clients">Todos os Clientes</option>
                    <option value="client">Cliente Específico</option>
                    <option value="user">Usuário Interno</option>
                </select>
                <select id="notifTargetId" class="hidden w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
                    <option value="">Selecione...</option>
                </select>
            </div>
        </div>
        <div class="bg-gray-50 px-6 py-4 flex justify-end gap-3">
            <button onclick="closeNotificationModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-200 rounded-lg text-sm font-medium transition">Cancelar</button>
            <button onclick="sendNotificationFromModal()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-sm font-medium transition shadow-sm flex items-center">
                <i class="fas fa-paper-plane mr-2"></i> Enviar
            </button>
        </div>
    </div>
</div>

<script>
// Communication Hub Logic

    function switchCommsTab(tabName) {
        // UI Updates
        document.querySelectorAll('.comms-tab').forEach(t => {
            t.classList.remove('border-blue-600', 'text-blue-600');
            t.classList.add('border-transparent', 'text-gray-500');
        });
        const btn = document.querySelector(`.comms-tab[data-tab="${tabName}"]`);
        if(btn) {
            btn.classList.add('border-blue-600', 'text-blue-600');
            btn.classList.remove('border-transparent', 'text-gray-500');
        }

        document.querySelectorAll('.comms-content').forEach(c => c.classList.add('hidden'));
        const content = document.getElementById(`comms-tab-${tabName}`);
        if(content) content.classList.remove('hidden');

        // Load Data
        try {
            if (tabName === 'notifications') loadAdminNotifications();
            if (tabName === 'templates') loadEmailTemplates();
            if (tabName === 'automations') loadEmailAutomationsTable();
            if (tabName === 'queue') loadEmailQueueTable();
            if (tabName === 'overview') loadCommsOverview();
            if (tabName === 'layout') loadEmailLayout();
            if (tabName === 'smtp') commsLoadSmtpConfig();
        } catch(e) {
            console.error('Erro switchCommsTab:', e);
        }
    }

    function loadCommsOverview() {
        // Load Stats
        fetch('api_comms?action=stats')
            .then(r => r.json())
            .then(data => {
                if (data.success && data.stats) {
                    if (document.getElementById('statsEmailsSent')) document.getElementById('statsEmailsSent').innerText = data.stats.emails_today || 0;
                    if (document.getElementById('statsNotifsSent')) document.getElementById('statsNotifsSent').innerText = data.stats.notifications_total || 0;
                    if (document.getElementById('statsQueuePending')) document.getElementById('statsQueuePending').innerText = data.stats.queue_pending || 0;
                    if (document.getElementById('statsQueueFailed')) document.getElementById('statsQueueFailed').innerText = data.stats.queue_failed || 0;
                }
            })
            .catch(err => console.error('Erro stats:', err));

        // Load Logs
        fetch('api_comms?action=list_logs')
            .then(r => r.json())
            .then(data => {
                if(data.success) {
                    const tbody = document.getElementById('overviewLogsBody');
                    if(!tbody) return;

                    if (data.logs.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="3" class="text-center py-4 text-gray-500">Nenhum registro recente</td></tr>';
                        return;
                    }
                    tbody.innerHTML = data.logs.slice(0, 50).map(log => {
                        let statusBadge = '';
                        if (log.status === 'sent') {
                            statusBadge = `<span class="px-2 py-0.5 rounded text-xs font-semibold bg-green-100 text-green-800">Enviado</span>`;
                        } else {
                            statusBadge = `<span class="px-2 py-0.5 rounded text-xs font-semibold bg-red-100 text-red-800">Falha</span>`;
                        }
                        
                        const sentAt = log.sent_at ? new Date(log.sent_at).toLocaleString('pt-BR') : '-';
                        const openedAt = log.opened_at ? `<span class="text-green-600" title="${new Date(log.opened_at).toLocaleString('pt-BR')}"><i class="fas fa-check-double"></i> Lido</span>` : `<span class="text-gray-400"><i class="fas fa-check"></i> Pendente</span>`;

                        return `
                        <tr>
                            <td class="px-3 py-2 font-medium text-gray-900 text-xs">${log.event_code}</td>
                            <td class="px-3 py-2 text-gray-600 truncate max-w-xs text-xs" title="${log.to_emails}">${log.to_emails}</td>
                            <td class="px-3 py-2">${statusBadge}</td>
                            <td class="px-3 py-2 text-xs text-gray-500">${sentAt}</td>
                            <td class="px-3 py-2 text-xs">${openedAt}</td>
                            <td class="px-3 py-2 text-right">
                                <button onclick="viewEmailLog(${log.id})" class="text-blue-600 hover:text-blue-800 text-xs px-2 py-1 border border-blue-200 rounded hover:bg-blue-50"><i class="fas fa-eye"></i> Ver</button>
                            </td>
                        </tr>
                        `}).join('');
                }
            })
            .catch(console.error);

        // Automations Preview
        fetch('api_comms?action=list_automations')
            .then(r => r.json())
            .then(data => {
                if(data.success) {
                    const list = document.getElementById('overviewAutomationsList');
                    if(!list) return;

                    if(data.automations.length === 0) {
                        list.innerHTML = '<p class="text-gray-500 text-sm">Nenhuma automação ativa</p>';
                        return;
                    }
                    list.innerHTML = data.automations.filter(a => a.is_active == 1).slice(0, 3).map(a => `
                    <div class="flex items-center gap-3 p-2 bg-gray-50 rounded-lg">
                        <div class="bg-green-100 text-green-600 p-1.5 rounded"><i class="fas fa-bolt text-xs"></i></div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">${a.event_name || a.event_code}</p>
                            <p class="text-xs text-gray-500">${a.template_name || 'Sem template'}</p>
                        </div>
                    </div>
                    `).join('');
                }
            })
            .catch(console.error);
    }

    // SMTP Logic
    function commsLoadSmtpConfig() {
        fetch('api_comms?action=get_smtp')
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

    function commsSaveSmtpConfig(e) {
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

        // Validação básica
        if (!payload.host || !payload.user) {
            Swal.fire('Atenção', 'Preencha pelo menos Host e Usuário SMTP.', 'warning');
            return;
        }

        const btn = document.querySelector('#comms-tab-smtp button[onclick*="commsSaveSmtpConfig"]');
        let orgHtml = '';
        if (btn) {
             orgHtml = btn.innerHTML;
             btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Salvando...';
             btn.disabled = true;
        }

        console.log('Salvando SMTP:', payload);

        fetch('api_comms?action=save_smtp', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(resp => {
            console.log('SMTP save response:', resp);
            if(resp.success) {
                Swal.fire('Sucesso', 'Configurações SMTP salvas com sucesso!', 'success');
            } else {
                Swal.fire('Erro', resp.message || 'Falha ao salvar', 'error');
            }
        })
        .catch(err => {
            console.error('SMTP save error:', err);
            Swal.fire('Erro', 'Falha na requisição: ' + err.message, 'error');
        })
        .finally(() => {
             if(btn) {
                 btn.innerHTML = orgHtml;
                 btn.disabled = false;
             }
        });
    }

    function commsToggleSmtpType() {
        const elType = document.getElementById('commsSmtpType');
        if(!elType) return;
        const isResend = elType.value === 'resend';
        if (isResend) {
            document.getElementById('commsSmtpHost').value = 'smtp.resend.com';
            document.getElementById('commsSmtpPort').value = '465';
            document.getElementById('commsSmtpUser').value = 'resend';
            document.getElementById('commsSmtpSecure').value = 'ssl';
            document.getElementById('commsSmtpPassHelp').innerText = 'Cole sua API Key (re_...)';
            ['commsSmtpHost', 'commsSmtpPort', 'commsSmtpUser', 'commsSmtpSecure'].forEach(id => {
                const el = document.getElementById(id);
                if(el) { el.readOnly = true; el.classList.add('bg-gray-100'); }
            });
        } else {
            document.getElementById('commsSmtpPassHelp').innerText = 'Senha do servidor SMTP';
            ['commsSmtpHost', 'commsSmtpPort', 'commsSmtpUser', 'commsSmtpSecure'].forEach(id => {
                const el = document.getElementById(id);
                if(el) { el.readOnly = false; el.classList.remove('bg-gray-100'); }
            });
        }
    }
    function commsFillResendDefaults() {
        document.getElementById('commsSmtpType').value = 'resend';
        commsToggleSmtpType();
    }
    function commsTogglePassVisibility(id) {
        const el = document.getElementById(id);
        if(el) el.type = el.type === 'password' ? 'text' : 'password';
    }
    function commsTestSmtpConnection() {
        Swal.fire({
            title: 'Testar Conexão SMTP',
            input: 'email',
            inputLabel: 'E-mail para receber o teste:',
            inputPlaceholder: 'seu@email.com',
            inputValue: document.getElementById('commsSmtpFromEmail')?.value || '',
            showCancelButton: true,
            confirmButtonText: 'Enviar Teste',
            cancelButtonText: 'Cancelar',
            inputValidator: (value) => { if (!value) return 'Informe um e-mail!'; }
        }).then((res) => {
            if (res.isConfirmed && res.value) {
                Swal.fire({title: 'Enviando teste...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});
                fetch('api_comms?action=test_smtp', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({email: res.value})
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Sucesso!', 'E-mail de teste enviado para ' + res.value, 'success');
                    } else {
                        Swal.fire('Falha', data.error || data.message || 'Erro desconhecido', 'error');
                    }
                })
                .catch(err => Swal.fire('Erro', 'Falha na requisição: ' + err.message, 'error'));
            }
        });
    }

    // Layout Logic
    function loadEmailLayout() {
        fetch('api_comms?action=get_layout')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('layoutHeaderHtml').value = data.layouts.header || '';
                    document.getElementById('layoutFooterHtml').value = data.layouts.footer || '';
                }
            });
    }
    function saveEmailLayout() {
        const layout = {
            header: document.getElementById('layoutHeaderHtml').value,
            footer: document.getElementById('layoutFooterHtml').value
        };
        fetch('api_comms?action=save_layout', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(layout)})
        .then(r => r.json())
        .then(data => {
            if(data.success) Swal.fire('Sucesso', 'Layout salvo!', 'success');
            else Swal.fire('Erro', 'Falha ao salvar', 'error');
        });
    }

    function viewEmailLog(id) {
        const modal = document.getElementById('modalViewEmailLog');
        const frame = document.getElementById('viewLogFrame');
        const subj = document.getElementById('viewLogSubject');
        const date = document.getElementById('viewLogDate');
        
        modal.classList.remove('hidden');
        subj.innerText = 'Carregando...';
        frame.srcdoc = '<p style="font-family:sans-serif; text-align:center; margin-top:50px;">Carregando...</p>';
        
        fetch('api_comms?action=get_log_content&id=' + id)
        .then(r => r.json())
        .then(data => {
            if(data.success && data.log) {
                subj.innerText = data.log.subject;
                date.innerText = 'Enviado em: ' + (data.log.sent_at || '-') + ' | Aberto em: ' + (data.log.opened_at || '-');
                frame.srcdoc = data.log.body_html || '<p>Sem conteúdo HTML.</p>';
            } else {
                subj.innerText = 'Erro';
                frame.srcdoc = '<p>Erro ao carregar log.</p>';
            }
        })
        .catch(err => {
            console.error(err);
            subj.innerText = 'Erro';
        });
    }

    // Templates Logic
    function loadEmailTemplates() {
        const container = document.getElementById('emailTemplatesList');
        if(!container) return;
        container.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-2xl text-blue-600 mb-2"></i><p>Carregando templates...</p></div>';

        fetch('api_comms?action=list_templates')
            .then(r => {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if(data.success) renderTemplatesAccordion(data.templates || []);
                    else container.innerHTML = '<p class="text-red-500 text-center py-8">Erro: ' + (data.message || 'Desconhecido') + '</p>';
                } catch(parseErr) {
                    console.error('JSON parse error:', parseErr, 'Response:', text.substring(0, 500));
                    container.innerHTML = '<p class="text-red-500 text-center py-8">Erro ao processar resposta do servidor. Verifique o console.</p>';
                }
            })
            .catch(e => {
                console.error('loadEmailTemplates error:', e);
                container.innerHTML = '<p class="text-red-500 text-center py-8">Erro de conexão: ' + e.message + '</p>';
            });
    }

    function renderTemplatesAccordion(templates) {
        const container = document.getElementById('emailTemplatesList');
        if(!templates.length) {
            container.innerHTML = '<p class="text-center text-gray-500 py-8">Nenhum template encontrado.</p>';
            return;
        }
        let html = '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">';
        templates.forEach(tpl => {
                html += `
                <div class="bg-white border border-gray-200 p-4 rounded-lg shadow-sm hover:shadow-md transition">
                    <div class="flex justify-between mb-2">
                        <h4 class="font-bold text-gray-900 truncate" title="${tpl.name}">${tpl.name}</h4>
                        <span class="text-xs px-2 py-0.5 rounded bg-gray-100">${tpl.category || 'Geral'}</span>
                    </div>
                    <p class="text-xs text-gray-500 mb-3 truncate">Assunto: ${tpl.subject}</p>
                    <div class="flex justify-end gap-2 border-t pt-2 border-gray-100">
                         <button onclick="commsPreviewTemplate(${tpl.id})" class="text-gray-600 text-sm hover:text-gray-900 px-2 py-1 rounded hover:bg-gray-100"><i class="fas fa-eye mr-1"></i>Ver</button>
                         <button onclick="commsOpenEmailEditor(${tpl.id})" class="text-blue-600 text-sm hover:text-blue-800 px-2 py-1 rounded hover:bg-blue-50"><i class="fas fa-pen mr-1"></i>Editar</button>
                         <button onclick="deleteEmailTemplate(${tpl.id})" class="text-red-600 text-sm hover:text-red-800 px-2 py-1 rounded hover:bg-red-50"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    }

    function commsPreviewTemplate(id) {
        const modal = document.getElementById('commsModalPreviewTemplate');
        const frame = document.getElementById('commsPreviewFrame');
        const loading = document.getElementById('commsPreviewLoading');
        
        if(modal) modal.classList.remove('hidden');
        if(loading) loading.classList.remove('hidden');
        
        Promise.all([
            fetch('api_comms?action=get_template&id=' + id).then(r=>r.json()),
            fetch('api_comms?action=get_layout').then(r=>r.json())
        ]).then(([tplData, layoutData]) => {
             const tpl = tplData.template || {};
             const layouts = layoutData.layouts || {header:'', footer:''};
             
             const html = (layouts.header || '') + (tpl.content || '') + (layouts.footer || '');
             if(frame) frame.srcdoc = html;
             if(loading) loading.classList.add('hidden');
        }).catch(err => {
             console.error(err);
             if(loading) loading.classList.add('hidden');
             Swal.fire('Erro', 'Falha ao carregar preview', 'error');
        });
    }

    // Queue Logic
    function loadEmailQueueTable() {
        const tbody = document.getElementById('emailQueueTableBody');
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>';

        fetch('api_comms?action=list_queue')
            .then(r => r.json())
            .then(data => {
                if(data.success) {
                    if(!data.queue.length) {
                        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">Fila vazia</td></tr>';
                        return;
                    }
                    tbody.innerHTML = data.queue.map(q => `
                    <tr class="border-b border-gray-50 hover:bg-gray-50">
                        <td class="px-4 py-2">#${q.id}</td>
                        <td class="px-4 py-2">${q.event_code}</td>
                        <td class="px-4 py-2">${q.to_email || 'N/A'}</td>
                        <td class="px-4 py-2"><span class="badge badge-${q.status}">${q.status}</span></td>
                        <td class="px-4 py-2">${q.attempts}</td>
                        <td class="px-4 py-2 text-red-500 text-xs truncate max-w-xs">${q.last_error || '-'}</td>
                        <td class="px-4 py-2">
                            ${q.status === 'failed' || q.status === 'canceled' ?
                                `<button onclick="retryEmail(${q.id})" class="text-blue-600 hover:underline">Reenviar</button>` : ''}
                        </td>
                    </tr>
                    `).join('');
                }
            });
    }

    function retryEmail(id) {
        fetch('api_comms?action=retry_queue', { method: 'POST', body: JSON.stringify({ id }) })
            .then(r => r.json()).then(d => {
                if (d.success) {
                    Swal.fire('OK', 'Reenfileirado', 'success');
                    loadEmailQueueTable();
                }
            });
    }
    
    // NEW EMAIL EDITOR LOGIC
    let _cachedEmailUsers = null;

    function commsOpenEmailEditor(templateId = null) {
        const modal = document.getElementById('commsModalSendEmail');
        if(modal) modal.classList.remove('hidden');
        
        // Reset Inputs
        const manualRadio = document.querySelector('input[name="emailTargetType"][value="manual"]');
        if(manualRadio) {
             manualRadio.checked = true;
             commsToggleTargetType();
        }

        if(templateId) {
             // Load template content into body
             fetch('api_comms?action=get_template&id=' + templateId)
                .then(r=>r.json())
                .then(d => {
                    if(d.success && d.template) {
                        if(document.getElementById('commsEmailSubject')) document.getElementById('commsEmailSubject').value = d.template.subject;
                        if(document.getElementById('commsEmailBody')) document.getElementById('commsEmailBody').value = d.template.content;
                    }
                });
        } else {
             if(document.getElementById('commsEmailTo')) document.getElementById('commsEmailTo').value = '';
             if(document.getElementById('commsEmailCc')) document.getElementById('commsEmailCc').value = '';
             if(document.getElementById('commsEmailBcc')) document.getElementById('commsEmailBcc').value = '';
             if(document.getElementById('commsEmailSubject')) document.getElementById('commsEmailSubject').value = '';
             if(document.getElementById('commsEmailBody')) document.getElementById('commsEmailBody').value = '';
        }

        // Load users in background
        if(!_cachedEmailUsers) {
            fetch('api_comms?action=list_users').then(r=>r.json()).then(d=>{
                 if(d.success && d.users) {
                     _cachedEmailUsers = d.users;
                     const sel = document.getElementById('commsUserSelect');
                     if(sel) {
                         sel.innerHTML = d.users.map(u => `<option value="${u.email}">${u.name} (${u.email})</option>`).join('');
                     }
                     const countDiv = document.getElementById('commsAllUsersCount');
                     if(countDiv) countDiv.innerText = `Total: ${d.users.length} usuários com e-mail.`;
                 }
            });
        }
    }
    function commsCloseEmailEditor() { 
        const modal = document.getElementById('commsModalSendEmail');
        if(modal) modal.classList.add('hidden'); 
    }
    
    function commsToggleTargetType() {
        const radios = document.getElementsByName('emailTargetType');
        let type = 'manual';
        for(let r of radios) if(r.checked) type = r.value;

        const divManual = document.getElementById('commsTargetManual');
        const divUsers = document.getElementById('commsTargetUsers');
        const divAll = document.getElementById('commsTargetAll');
        const inputTo = document.getElementById('commsEmailTo');
        
        if(divManual) divManual.classList.add('hidden');
        if(divUsers) divUsers.classList.add('hidden');
        if(divAll) divAll.classList.add('hidden');
        
        if(type === 'manual') {
            if(divManual) divManual.classList.remove('hidden');
            if(inputTo) { inputTo.disabled = false; inputTo.readOnly = false; }
        } else if(type === 'users') {
             if(divUsers) divUsers.classList.remove('hidden');
             if(divManual) divManual.classList.remove('hidden');
             if(inputTo) inputTo.readOnly = true;
        } else if(type === 'all') {
             if(divAll) divAll.classList.remove('hidden');
             if(inputTo) inputTo.value = ''; 
        }
    }
    
    function commsUpdateRecipientsFromSelect() {
        const sel = document.getElementById('commsUserSelect');
        const selected = Array.from(sel.selectedOptions).map(o => o.value);
        if(document.getElementById('commsEmailTo')) document.getElementById('commsEmailTo').value = selected.join(', ');
    }

    function commsSendEmailSingle() {
        const radios = document.getElementsByName('emailTargetType');
        let type = 'manual';
        for(let r of radios) if(r.checked) type = r.value;
        
        let toEmails = '';
        
        if(type === 'all') {
             if(!_cachedEmailUsers) {
                 Swal.fire('Erro', 'Lista de usuários ainda não carregada...', 'warning');
                 return;
             }
             if(_cachedEmailUsers.length > 500) {
                  Swal.fire('Erro', 'Muitos usuários (>500). Use automação de fila.', 'warning');
                  return;
             }
             if(!confirm(`Confirma o envio para TODOS os ${_cachedEmailUsers.length} usuários?`)) return;
             
             toEmails = _cachedEmailUsers.map(u => u.email).join(',');
        } else {
             toEmails = document.getElementById('commsEmailTo').value;
        }
        
        const data = {
            to: toEmails,
            cc: document.getElementById('commsEmailCc').value,
            bcc: document.getElementById('commsEmailBcc').value,
            subject: document.getElementById('commsEmailSubject').value,
            html: document.getElementById('commsEmailBody').value
        };
        
        if(!data.to || !data.subject || !data.html) {
            Swal.fire('Erro', 'Preencha Para, Assunto e Mensagem.', 'warning');
            return;
        }

        const btn = document.querySelector('#commsModalSendEmail button i.fa-paper-plane').parentElement;
        const orgHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Enviando...';
        btn.disabled = true;

        fetch('api_comms?action=send_email_single', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        })
        .then(r => r.json())
        .then(res => {
            if(res.success) {
                Swal.fire('Sucesso', 'E-mail enviado!', 'success');
                commsCloseEmailEditor();
                loadCommsOverview(); 
            } else {
                Swal.fire('Erro', res.message || 'Falha ao enviar: ' + (res.error || '?'), 'error');
            }
        })
        .catch(err => Swal.fire('Erro', 'Erro de rede', 'error'))
        .finally(() => {
            btn.innerHTML = orgHtml;
            btn.disabled = false;
        });
    }

    function deleteEmailTemplate(id) { 
        if(confirm('Excluir?')) {
            fetch('api_comms?action=delete_template', { method: 'POST', body: JSON.stringify({ id }) })
                .then(r => r.json()).then(d => { if (d.success) loadEmailTemplates(); });
        }
    }
    function cancelEmail(id) {
        fetch('api_comms?action=cancel_queue', { method: 'POST', body: JSON.stringify({ id }) })
            .then(r => r.json()).then(d => { if (d.success) loadEmailQueueTable(); });
    }

    // Automations Logic
    function loadEmailAutomationsTable() {
        const tbody = document.getElementById('automationsTableBody');
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>';
        fetch('api_comms?action=list_automations')
        .then(r=>r.json())
        .then(data => {
            if(data.success) {
                if(!data.automations.length) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-gray-500">Nenhuma automação</td></tr>';
                    return;
                }
                tbody.innerHTML = data.automations.map(a => `
                <tr class="border-b border-gray-50 hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium">${a.event_name || a.event_code}</td>
                    <td class="px-4 py-3">${a.template_name || '-'}</td>
                    <td class="px-4 py-3">
                        <input type="checkbox" ${a.is_active == 1 ? 'checked' : ''} onchange="toggleAutomation(${a.id}, this.checked)">
                    </td>
                    <td class="px-4 py-3">${a.delay_minutes} min</td>
                    <td class="px-4 py-3">
                        <button onclick="openAutomationModal(${a.id})" class="text-blue-600"><i class="fas fa-edit"></i></button>
                    </td>
                </tr>
                `).join('');
            }
        });
    }
    function toggleAutomation(id, active) {
        fetch('api_comms?action=toggle_automation', { method: 'POST', body: JSON.stringify({ id, active }) });
    }
    function openAutomationModal() {Swal.fire('Info', 'Editar automação não implementado neste fix.', 'info'); }

    // Notifications
    function loadAdminNotifications() {
        const tbody = document.getElementById('notificationsHistoryBody');
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>';
        fetch('api_notifications?action=list_all')
        .then(r=>r.json())
        .then(data => {
            if(data.success && data.notifications) {
                if(!data.notifications.length) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-gray-500">Nenhuma notificação</td></tr>';
                    return;
                }
                tbody.innerHTML = data.notifications.map(n => `
                <tr class="hover:bg-gray-50 border-b border-gray-50">
                    <td class="px-4 py-2 font-medium">${n.title}</td>
                    <td class="px-4 py-2 text-gray-600 text-sm truncate max-w-xs">${n.message}</td>
                    <td class="px-4 py-2 text-xs">${n.user_name || '-'}</td>
                    <td class="px-4 py-2 text-xs">${n.type}</td>
                    <td class="px-4 py-2 text-xs text-gray-400">${n.created_at}</td>
                </tr>
                `).join('');
            }
        });
    }
    function openNotificationModal() {document.getElementById('modalSendNotification').classList.remove('hidden'); }
    function closeNotificationModal() {document.getElementById('modalSendNotification').classList.add('hidden'); }
    
    function toggleNotifTarget() {
        const type = document.getElementById('notifTargetType').value;
        const select = document.getElementById('notifTargetId');
        if (type === 'all_clients') {
            select.classList.add('hidden');
        } else {
            select.classList.remove('hidden');
            // Fetch users/clients
            fetch('api_notifications?action=search_recipients&type=' + type)
                .then(r=>r.json())
                .then(d => {
                    if(d.success) {
                        select.innerHTML = '<option value="">Selecione...</option>' + d.data.map(i => `<option value="${i.id}">${i.name}</option>`).join('');
                    }
                });
        }
    }
    function sendNotificationFromModal() {
        const title = document.getElementById('notifTitle').value;
        const message = document.getElementById('notifMessage').value;
        const type = document.getElementById('notifType').value;
        const targetType = document.getElementById('notifTargetType').value;
        const targetId = document.getElementById('notifTargetId').value;
        
        if (!title || !message) {Swal.fire('Erro', 'Preencha título e mensagem', 'warning'); return;}
        
        const formData = new FormData();
        formData.append('title', title);
        formData.append('message', message);
        formData.append('type', type);
        formData.append('target_type', targetType);
        formData.append('target_id', targetId);
        
        fetch('api_notifications?action=send', {method:'POST', body:formData})
        .then(r=>r.json())
        .then(d => {
             if(d.success) {
                 Swal.fire('Sucesso', 'Notificação enviada', 'success');
                 closeNotificationModal();
                 loadCommsOverview(); // Refresh
             } else {
                 Swal.fire('Erro', d.message, 'error');
             }
        });
    }
</script>

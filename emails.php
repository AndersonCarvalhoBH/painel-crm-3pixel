<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!userHasPermission('emails')) { // Assumindo permissão 'emails' baseada no sidebar antigo
    header('Location: admin.php');
    exit;
}

$pageTitle = 'Central de E-mails';
$activeMenu = 'emails';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Header -->
<header class="bg-white border-b border-gray-200 px-8 py-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Central de Comunicação <span class="text-sm font-normal text-gray-500">(v2.0)</span></h1>
            <p class="text-sm text-gray-500 mt-1">Visão geral de e-mails e envios</p>
        </div>
        <button onclick="commsOpenEmailEditor()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium shadow-sm">
            <i class="fas fa-envelope mr-2"></i>Novo E-mail
        </button>
    </div>
</header>

<!-- Navegação -->
<div class="bg-white border-b border-gray-200 px-8 py-3">
    <div class="flex items-center gap-2 overflow-x-auto">
        <a href="emails.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors bg-blue-600 text-white">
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
        <a href="emails_settings.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-cog mr-2"></i>Configurações
        </a>
    </div>
</div>

<!-- Conteúdo Principal -->
<div class="p-8 space-y-6">
    
    <!-- Stats -->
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
        <!-- Logs Recentes -->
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

        <!-- Fila de Envio (Queue) -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-900">Fila de Disparo</h3>
                <button onclick="loadEmailQueueTable()" class="text-gray-500 hover:text-gray-700"><i class="fas fa-sync-alt"></i></button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-3 py-2">ID</th>
                            <th class="px-3 py-2">Para</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2">Última Atualização</th>
                            <th class="px-3 py-2">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="emailQueueTableBody" class="divide-y divide-gray-100">
                         <tr><td colspan="4" class="text-center py-4 text-gray-500">Carregando...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Send Email -->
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
                        <span class="ml-2 text-sm text-gray-700">Manual</span>
                    </label>
                    <label class="flex items-center cursor-pointer">
                        <input type="radio" name="emailTargetType" value="users" onchange="commsToggleTargetType()" class="text-blue-600 focus:ring-blue-500">
                        <span class="ml-2 text-sm text-gray-700">Usuários</span>
                    </label>
                    <label class="flex items-center cursor-pointer">
                        <input type="radio" name="emailTargetType" value="all" onchange="commsToggleTargetType()" class="text-blue-600 focus:ring-blue-500">
                        <span class="ml-2 text-sm text-gray-700">Todos</span>
                    </label>
                </div>
                <!-- Inputs -->
                <div id="commsTargetManual" class="block">
                    <input type="text" id="commsEmailTo" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" placeholder="email@exemplo.com">
                </div>
                <div id="commsTargetUsers" class="hidden">
                    <select id="commsUserSelect" multiple onchange="commsUpdateRecipientsFromSelect()" class="w-full px-3 py-2 border border-gray-300 rounded-lg h-32 text-sm"></select>
                </div>
                <div id="commsTargetAll" class="hidden">
                    <p class="text-sm text-blue-600 bg-blue-50 p-2 rounded">Enviar para todos os usuários ativos.</p>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm">CC</label><input type="text" id="commsEmailCc" class="w-full px-3 py-2 border rounded-lg"></div>
                <div><label class="block text-sm">BCC</label><input type="text" id="commsEmailBcc" class="w-full px-3 py-2 border rounded-lg"></div>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-1">Assunto</label>
                <input type="text" id="commsEmailSubject" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Mensagem (HTML)</label>
                <textarea id="commsEmailBody" class="w-full h-64 p-4 border border-gray-300 rounded-lg font-mono text-sm"></textarea>
            </div>
        </div>
        <div class="bg-gray-50 px-6 py-4 flex justify-end gap-3">
            <button onclick="commsCloseEmailEditor()" class="px-4 py-2 text-gray-700 hover:bg-gray-200 rounded-lg text-sm font-medium">Cancelar</button>
            <button onclick="commsSendEmailSingle()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium"><i class="fas fa-paper-plane mr-2"></i>Enviar</button>
        </div>
    </div>
</div>

<!-- Modal View Email Log -->
<div id="modalViewEmailLog" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl mx-4 overflow-hidden h-[80vh] flex flex-col">
        <div class="border-b border-gray-100 px-6 py-4 flex items-center justify-between bg-gray-50">
            <div>
                <h3 class="font-bold text-gray-900 text-lg" id="viewLogSubject">Carregando...</h3>
                <p class="text-xs text-gray-500" id="viewLogDate">-</p>
            </div>
            <button onclick="document.getElementById('modalViewEmailLog').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="flex-1 bg-gray-100 p-4 relative">
             <iframe id="viewLogFrame" class="w-full h-full bg-white rounded shadow border-none"></iframe>
        </div>
    </div>
</div>

<script>
    // Overview Logic
    function loadCommsOverview_v2() {
        // Stats
        fetch('api_comms.php?action=stats')
            .then(r => r.json())
            .then(data => {
                if (data.success && data.stats) {
                    if (document.getElementById('statsEmailsSent')) document.getElementById('statsEmailsSent').innerText = data.stats.emails_today || 0;
                    if (document.getElementById('statsNotifsSent')) document.getElementById('statsNotifsSent').innerText = data.stats.notifications_total || 0;
                    if (document.getElementById('statsQueuePending')) document.getElementById('statsQueuePending').innerText = data.stats.queue_pending || 0;
                    if (document.getElementById('statsQueueFailed')) document.getElementById('statsQueueFailed').innerText = data.stats.queue_failed || 0;
                }
            })
            .catch(err => console.error(err));

        // Logs
        fetch('api_comms.php?action=list_logs')
            .then(r => r.json())
            .then(data => {
                const tbody = document.getElementById('overviewLogsBody');
                if(data.success && data.logs.length > 0) {
                    tbody.innerHTML = data.logs.slice(0, 50).map(log => {
                         const sentAt = log.sent_at ? new Date(log.sent_at).toLocaleString('pt-BR') : '-';
                         const openedAt = log.opened_at ? `<span class="text-green-600" title="${new Date(log.opened_at).toLocaleString('pt-BR')}"><i class="fas fa-check-double"></i> Lido</span>` : `<span class="text-gray-400"><i class="fas fa-check"></i> Pendente</span>`;
                         
                         return `
                        <tr>
                            <td class="px-3 py-2 font-medium text-gray-900 text-xs">${log.event_code}</td>
                            <td class="px-3 py-2 text-gray-600 truncate max-w-xs text-xs" title="${log.to_emails}">${log.to_emails}</td>
                            <td class="px-3 py-2">
                                <span class="px-2 py-0.5 rounded text-xs font-semibold ${log.status === 'sent' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">${log.status}</span>
                            </td>
                            <td class="px-3 py-2 text-xs text-gray-500">${sentAt}</td>
                            <td class="px-3 py-2 text-xs">${openedAt}</td>
                            <td class="px-3 py-2 text-right">
                                <button onclick="viewEmailLog(${log.id})" class="text-blue-600 hover:text-blue-800 text-xs px-2 py-1 border border-blue-200 rounded hover:bg-blue-50"><i class="fas fa-eye"></i> Ver</button>
                            </td>
                        </tr>
                    `}).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-gray-500">Nenhum registro</td></tr>';
                }
            });
            
        loadEmailQueueTable();
    }
    
    // ... [existing code] ...

    document.addEventListener('DOMContentLoaded', loadCommsOverview_v2);

    function loadEmailQueueTable() {
        const tbody = document.getElementById('emailQueueTableBody');
        tbody.innerHTML = '<tr><td colspan="4" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>';
        
        fetch('api_comms.php?action=list_queue')
            .then(r => r.json())
            .then(data => {
                if(data.success) {
                    if(!data.queue.length) {
                        tbody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-gray-500">Fila vazia</td></tr>';
                        return;
                    }
                    tbody.innerHTML = data.queue.slice(0, 50).map(q => `
                    <tr class="border-b border-gray-50 hover:bg-gray-50">
                        <td class="px-4 py-2">#${q.id}</td>
                        <td class="px-4 py-2 truncate max-w-xs" title="${q.to_emails}">${q.to_emails || 'N/A'}</td>
                        <td class="px-4 py-2"><span class="text-xs px-2 py-1 rounded ${q.status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'}">${q.status}</span></td>
                        <td class="px-4 py-2 text-xs text-gray-500">${q.updated_at ? new Date(q.updated_at).toLocaleString('pt-BR') : '-'}</td>
                        <td class="px-4 py-2">
                            ${q.status === 'failed' || q.status === 'canceled' ?
                                `<button onclick="retryEmail(${q.id})" class="text-blue-600 hover:underline text-xs">Reenviar</button>` : '-'}
                        </td>
                    </tr>
                    `).join('');
                }
            });
    }

    function retryEmail(id) {
        fetch('api_comms.php?action=retry_queue', { method: 'POST', body: JSON.stringify({ id }) })
            .then(r => r.json()).then(d => {
                if (d.success) {
                    Swal.fire('OK', 'Reenfileirado', 'success');
                    loadEmailQueueTable();
                }
            });
    }

    // Modal Logic
    let _cachedEmailUsers = null;

    function commsOpenEmailEditor() {
        document.getElementById('commsModalSendEmail').classList.remove('hidden');
        if(!_cachedEmailUsers) {
            fetch('api_comms.php?action=list_users').then(r=>r.json()).then(d=>{
                 if(d.success && d.users) {
                     _cachedEmailUsers = d.users;
                     document.getElementById('commsUserSelect').innerHTML = d.users.map(u => `<option value="${u.email}">${u.name} (${u.email})</option>`).join('');
                 }
            });
        }
    }
    
    function commsCloseEmailEditor() {
         document.getElementById('commsModalSendEmail').classList.add('hidden');
    }

    function commsToggleTargetType() {
        const type = document.querySelector('input[name="emailTargetType"]:checked').value;
        const divManual = document.getElementById('commsTargetManual');
        const divUsers = document.getElementById('commsTargetUsers');
        const divAll = document.getElementById('commsTargetAll');
        
        divManual.classList.add('hidden');
        divUsers.classList.add('hidden');
        divAll.classList.add('hidden');
        
        if(type === 'manual') divManual.classList.remove('hidden');
        else if(type === 'users') { divUsers.classList.remove('hidden'); divManual.classList.remove('hidden'); }
        else if(type === 'all') divAll.classList.remove('hidden');
    }

    function commsUpdateRecipientsFromSelect() {
        const selected = Array.from(document.getElementById('commsUserSelect').selectedOptions).map(o => o.value);
        document.getElementById('commsEmailTo').value = selected.join(', ');
    }

    function commsSendEmailSingle() {
        const type = document.querySelector('input[name="emailTargetType"]:checked').value;
        let toEmails = document.getElementById('commsEmailTo').value;
        
        if(type === 'all') {
             if(!_cachedEmailUsers) { alert('Aguarde carregar usuários'); return; }
             if(!confirm('Enviar para TODOS?')) return;
             toEmails = _cachedEmailUsers.map(u => u.email).join(',');
        }
        
        const data = {
            to: toEmails,
            cc: document.getElementById('commsEmailCc').value,
            bcc: document.getElementById('commsEmailBcc').value,
            subject: document.getElementById('commsEmailSubject').value,
            html: document.getElementById('commsEmailBody').value
        };
        
        // Show loading state
        const btn = document.querySelector('button[onclick="commsSendEmailSingle()"]');
        const orgText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Enviando...';
        btn.disabled = true;
        
        fetch('api_comms.php?action=send_email_single', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        }).then(r=>r.json()).then(res => {
            btn.innerHTML = orgText;
            btn.disabled = false;
            
            if(res.success) {
                Swal.fire('Sucesso', 'E-mail enviado!', 'success');
                commsCloseEmailEditor();
                loadCommsOverview_v2();
            } else {
                Swal.fire('Erro', res.message || res.error || 'Erro desconhecido', 'error');
            }
        }).catch(err => {
            btn.innerHTML = orgText;
            btn.disabled = false;
            Swal.fire('Erro', 'Falha na requisição', 'error');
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
        
        fetch('api_comms.php?action=get_log_content&id=' + id)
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

    // Listener removed (already added in loadCommsOverview_v2)
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

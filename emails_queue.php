<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!userHasPermission('emails')) {
    header('Location: admin.php');
    exit;
}
if (userMustHideSubmenuItem('emails_ocultar_fila_envio')) {
    header('Location: admin.php?section=emails');
    exit;
}

$pageTitle = 'Fila de E-mails - Central de E-mails';
$activeMenu = 'emails-queue';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Header -->
<header class="bg-white border-b border-gray-200 px-4 md:px-8 py-3.5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-lg md:text-2xl font-bold text-gray-900">Fila de Disparo</h1>
            <p class="text-xs md:text-sm text-gray-500">Gerencie os e-mails que estão sendo enviados ou aguardando envio</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button onclick="loadEmailQueueTable()" class="px-3 py-1.5 bg-gray-100 text-gray-700 hover:bg-gray-200 rounded-xl text-xs font-semibold whitespace-nowrap flex items-center gap-1.5">
                <i class="fas fa-sync-alt"></i>
                <span>Atualizar</span>
            </button>
        </div>
    </div>
</header>

<!-- Navegação -->
<div class="bg-white border-b border-gray-200 px-4 md:px-8 py-2.5 overflow-x-auto whitespace-nowrap tabs-scrollable">
    <div class="flex items-center gap-2">
        <a href="emails.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-chart-pie"></i>
            <span>Visão Geral</span>
        </a>
        <a href="emails_queue.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-semibold bg-blue-600 text-white shadow-sm shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-list-ol"></i>
            <span>Fila de Envio</span>
        </a>
        <a href="emails_notifications.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-bell"></i>
            <span>Notificações</span>
        </a>
        <a href="emails_templates.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-layer-group"></i>
            <span>Templates</span>
        </a>
        <a href="emails_automations.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-bolt"></i>
            <span>Automações</span>
        </a>
        <a href="emails_settings.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-cog"></i>
            <span>Configurações</span>
        </a>
    </div>
</div>

<!-- Conteúdo -->
<div class="p-4 md:p-8">
    
    <!-- Filtros -->
    <div class="mb-6 flex gap-4">
        <button onclick="filterQueue('all')" class="filter-btn active px-4 py-2 rounded-full text-sm font-medium bg-blue-100 text-blue-700 hover:bg-blue-200" data-filter="all">Todas</button>
        <button onclick="filterQueue('pending')" class="filter-btn px-4 py-2 rounded-full text-sm font-medium text-gray-600 hover:bg-gray-100" data-filter="pending">Pendentes</button>
        <button onclick="filterQueue('failed')" class="filter-btn px-4 py-2 rounded-full text-sm font-medium text-gray-600 hover:bg-gray-100" data-filter="failed">Falhas</button>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Data Criação</th>
                        <th class="px-4 py-3">Evento</th>
                        <th class="px-4 py-3">Destinatário</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Tentativas</th>
                        <th class="px-4 py-3">Último Erro</th>
                        <th class="px-4 py-3">Ações</th>
                    </tr>
                </thead>
                <tbody id="emailQueueTableBody" class="divide-y divide-gray-200">
                     <tr><td colspan="8" class="text-center py-8 text-gray-500">Carregando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    let currentFilter = 'all';

    function loadEmailQueueTable() {
        const tbody = document.getElementById('emailQueueTableBody');
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>';
        
        let url = 'api_comms.php?action=list_queue';
        if(currentFilter !== 'all') url += '&status=' + currentFilter;

        fetch(url)
            .then(r => r.json())
            .then(data => {
                if(data.success) {
                    if(!data.queue.length) {
                        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-8 text-gray-500">Nenhum item na fila com este filtro.</td></tr>';
                        return;
                    }
                    tbody.innerHTML = data.queue.map(q => `
                    <tr class="border-b border-gray-50 hover:bg-gray-50">
                        <td class="px-4 py-3 font-mono text-xs text-gray-500">#${q.id}</td>
                        <td class="px-4 py-3 text-xs text-gray-500">${q.created_at}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">${q.event_code}</td>
                        <td class="px-4 py-3 text-gray-600 truncate max-w-xs" title="${q.to_email}">${q.to_email || 'N/A'}</td>
                        <td class="px-4 py-3">
                             <span class="px-2 py-1 rounded-full text-xs font-semibold 
                                ${q.status === 'sent' ? 'bg-green-100 text-green-800' : 
                                  (q.status === 'failed' ? 'bg-red-100 text-red-800' : 
                                  (q.status === 'canceled' ? 'bg-gray-100 text-gray-800' : 'bg-yellow-100 text-yellow-800'))}">
                                ${q.status}
                             </span>
                        </td>
                        <td class="px-4 py-3 text-center">${q.attempts}</td>
                        <td class="px-4 py-3 text-red-500 text-xs truncate max-w-xs" title="${q.last_error}">${q.last_error || '-'}</td>
                        <td class="px-4 py-3">
                            <div class="flex gap-2">
                                ${ (q.status === 'failed' || q.status === 'canceled') ?
                                    `<button onclick="retryEmail(${q.id})" class="text-blue-600 hover:text-blue-800 text-xs font-medium hover:underline">Reenviar</button>` : ''}
                                ${ (q.status === 'pending' || q.status === 'proccessing') ?
                                    `<button onclick="cancelEmail(${q.id})" class="text-red-600 hover:text-red-800 text-xs font-medium hover:underline">Cancelar</button>` : ''}
                            </div>
                        </td>
                    </tr>
                    `).join('');
                }
            });
    }

    function retryEmail(id) {
        if(!confirm('Deseja tentar enviar novamente este e-mail?')) return;
        fetch('api_comms.php?action=retry_queue', { method: 'POST', body: JSON.stringify({ id }) })
            .then(r => r.json()).then(d => {
                if (d.success) {
                    Swal.fire('OK', 'Reenfileirado', 'success');
                    loadEmailQueueTable();
                }
            });
    }

    function cancelEmail(id) {
        if(!confirm('Deseja cancelar o envio?')) return;
        fetch('api_comms.php?action=cancel_queue', { method: 'POST', body: JSON.stringify({ id }) })
            .then(r => r.json()).then(d => {
                if (d.success) {
                    Swal.fire('OK', 'Cancelado', 'success');
                    loadEmailQueueTable();
                }
            });
    }

    function filterQueue(status) {
        currentFilter = status;
        document.querySelectorAll('.filter-btn').forEach(b => {
            b.classList.remove('bg-blue-100', 'text-blue-700');
            b.classList.add('text-gray-600', 'hover:bg-gray-100');
            if(b.dataset.filter === status) {
                 b.classList.remove('text-gray-600', 'hover:bg-gray-100');
                 b.classList.add('bg-blue-100', 'text-blue-700');
            }
        });
        loadEmailQueueTable();
    }

    document.addEventListener('DOMContentLoaded', loadEmailQueueTable);
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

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

$pageTitle = 'Notificações - Central de E-mails';
$activeMenu = 'emails-notifications';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Header -->
<header class="bg-white border-b border-gray-200 px-8 py-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Notificações</h1>
            <p class="text-sm text-gray-500 mt-1">Gerencie e envie notificações para clientes e usuários</p>
        </div>
        <button onclick="openNotificationModal()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm font-medium shadow-sm">
            <i class="fas fa-bell mr-2"></i>Nova Notificação
        </button>
    </div>
</header>

<!-- Navegação -->
<div class="bg-white border-b border-gray-200 px-8 py-3">
    <div class="flex items-center gap-2 overflow-x-auto">
        <a href="emails.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-chart-pie mr-2"></i>Visão Geral
        </a>
        <a href="emails_notifications.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors bg-blue-600 text-white">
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

<!-- Conteúdo -->
<div class="p-8">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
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

<!-- Modal Nova Notificação -->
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
    function loadAdminNotifications() {
        const tbody = document.getElementById('notificationsHistoryBody');
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>';
        
        // Assumindo endpoint api_notifications.php
        fetch('api_notifications.php?action=list_all')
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
                    <td class="px-4 py-2 text-xs">
                        <span class="px-2 py-0.5 rounded text-white text-xs ${n.type === 'success' ? 'bg-green-500' : (n.type === 'warning' ? 'bg-yellow-500' : (n.type === 'error' ? 'bg-red-500' : 'bg-blue-500'))}">${n.type}</span>
                    </td>
                    <td class="px-4 py-2 text-xs text-gray-400">${n.created_at}</td>
                </tr>
                `).join('');
            }
        });
    }

    function openNotificationModal() {
        document.getElementById('modalSendNotification').classList.remove('hidden');
    }
    
    function closeNotificationModal() {
        document.getElementById('modalSendNotification').classList.add('hidden');
    }
    
    function toggleNotifTarget() {
        const type = document.getElementById('notifTargetType').value;
        const select = document.getElementById('notifTargetId');
        
        if (type === 'all_clients') {
            select.classList.add('hidden');
        } else {
            select.classList.remove('hidden');
            fetch('api_notifications.php?action=search_recipients&type=' + type)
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
        
        if (!title || !message) {
            Swal.fire('Erro', 'Preencha título e mensagem', 'warning');
            return;
        }
        
        const formData = new FormData();
        formData.append('title', title);
        formData.append('message', message);
        formData.append('type', type);
        formData.append('target_type', targetType);
        formData.append('target_id', targetId);
        
        fetch('api_notifications.php?action=send', {
            method: 'POST',
            body: formData
        })
        .then(r=>r.json())
        .then(d => {
             if(d.success) {
                 Swal.fire('Sucesso', 'Notificação enviada', 'success');
                 closeNotificationModal();
                 loadAdminNotifications();
             } else {
                 Swal.fire('Erro', d.message, 'error');
             }
        });
    }

    document.addEventListener('DOMContentLoaded', loadAdminNotifications);
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

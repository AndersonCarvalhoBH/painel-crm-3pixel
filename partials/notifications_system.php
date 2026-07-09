<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// partials/notifications_system.php
$isClient = ($_SESSION['role'] ?? '') === 'client';
?>
<!-- NOTIFICATION SYSTEM - SIDEBAR VERSION -->
<div class="flex items-center gap-4 notification-component">
    <!-- Bell Icon -->
    <button id="notif-bell-btn" class="p-2 mr-2 text-white/90 hover:text-white hover:bg-white/10 rounded-full transition relative flex items-center justify-center">
        <i class="fas fa-bell text-xl"></i>
        <span id="notif-badge" class="hidden absolute top-0 right-0 w-3 h-3 bg-red-500 border-2 border-white rounded-full"></span>
        <span id="notif-badge-count" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-bold px-1.5 rounded-full border-2 border-white">0</span>
    </button>
</div>

<!-- Notification Sidebar Overlay -->
<div id="notif-sidebar-overlay" class="hidden fixed inset-0 bg-black/30 backdrop-blur-sm z-[100] transition-opacity" onclick="closeNotifSidebar()"></div>

<!-- Notification Sidebar Panel -->
<div id="notif-sidebar" class="fixed top-0 right-0 h-full w-96 max-w-[90vw] bg-white shadow-2xl z-[101] transform translate-x-full transition-transform duration-300 ease-out flex flex-col">
    <!-- Header -->
    <div class="bg-gradient-to-r from-blue-600 to-indigo-700 px-6 py-5 flex justify-between items-center">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                <i class="fas fa-bell text-white text-lg"></i>
            </div>
            <div>
                <h3 class="font-bold text-white text-lg">Notificações</h3>
                <p class="text-blue-200 text-xs" id="notif-count-label">0 novas</p>
            </div>
        </div>
        <button onclick="closeNotifSidebar()" class="p-2 hover:bg-white/20 rounded-lg text-white transition">
            <i class="fas fa-times text-lg"></i>
        </button>
    </div>
    
    <!-- Actions Bar -->
    <div class="px-4 py-3 border-b border-gray-100 flex justify-between items-center bg-gray-50">
        <?php if(!$isClient): ?>
        <button onclick="openSendNotifModal()" class="text-sm bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 font-medium transition shadow-sm">
            <i class="fas fa-paper-plane mr-2"></i>Nova Notificação
        </button>
        <?php else: ?>
        <span class="text-sm text-gray-500">Suas notificações</span>
        <?php endif; ?>
        <button onclick="markAllRead()" class="text-sm text-gray-500 hover:text-blue-600 font-medium transition">
            <i class="fas fa-check-double mr-1"></i>Marcar lidas
        </button>
    </div>
    
    <!-- Notification List -->
    <div id="notif-list" class="flex-1 overflow-y-auto">
        <!-- Loading -->
        <div class="p-8 text-center text-gray-400">
            <i class="fas fa-spinner fa-spin text-2xl mb-3"></i>
            <p class="text-sm">Carregando notificações...</p>
        </div>
    </div>
    
    <!-- Footer -->
    <div class="p-4 border-t border-gray-100 bg-gray-50">
        <p class="text-xs text-gray-400 text-center">Atualizado automaticamente a cada minuto</p>
    </div>
</div>

<!-- Send Notification Modal (Admin Only) -->
<?php if(!$isClient): ?>
<div id="send-notif-modal" class="hidden fixed inset-0 z-[110] flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity" onclick="closeSendNotifModal()"></div>
    <div class="bg-white rounded-2xl w-full max-w-md relative z-10 shadow-2xl transform transition-all scale-100">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gradient-to-r from-blue-600 to-indigo-700 rounded-t-2xl">
            <h3 class="font-bold text-white"><i class="fas fa-paper-plane mr-2"></i>Enviar Notificação</h3>
            <button onclick="closeSendNotifModal()" class="text-white/80 hover:text-white transition"><i class="fas fa-times"></i></button>
        </div>
        <form id="form-send-notif" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Destinatário</label>
                <select id="notif-target-type" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" onchange="toggleNotifTarget()">
                    <option value="user">Usuário Específico</option>
                    <option value="client">Cliente Específico</option>
                    <option value="all_clients">Todos os Clientes</option>
                </select>
            </div>
            
            <div id="notif-target-id-wrapper">
                <label class="block text-sm font-bold text-gray-700 mb-1">Selecione o Destinatário</label>
                <select id="notif-target-select" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white text-gray-900">
                    <option value="">Selecione...</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Título</label>
                <input type="text" id="notif-title" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required placeholder="Ex: Manutenção Programada">
            </div>
            
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Mensagem</label>
                <textarea id="notif-message" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required placeholder="Digite a mensagem..."></textarea>
            </div>
            
            <div>
                 <label class="block text-sm font-bold text-gray-700 mb-1">Tipo</label>
                 <div class="flex flex-wrap gap-2">
                     <label class="flex items-center gap-2 cursor-pointer bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-100 hover:bg-blue-100 transition">
                         <input type="radio" name="notif-type" value="info" checked> <span class="text-blue-600 text-sm font-medium">Info</span>
                     </label>
                     <label class="flex items-center gap-2 cursor-pointer bg-green-50 px-3 py-1.5 rounded-lg border border-green-100 hover:bg-green-100 transition">
                         <input type="radio" name="notif-type" value="success"> <span class="text-green-600 text-sm font-medium">Sucesso</span>
                     </label>
                     <label class="flex items-center gap-2 cursor-pointer bg-yellow-50 px-3 py-1.5 rounded-lg border border-yellow-100 hover:bg-yellow-100 transition">
                         <input type="radio" name="notif-type" value="warning"> <span class="text-yellow-600 text-sm font-medium">Aviso</span>
                     </label>
                     <label class="flex items-center gap-2 cursor-pointer bg-red-50 px-3 py-1.5 rounded-lg border border-red-100 hover:bg-red-100 transition">
                         <input type="radio" name="notif-type" value="critical"> <span class="text-red-600 text-sm font-medium">Urgente</span>
                     </label>
                 </div>
            </div>

            <button type="submit" class="w-full py-3 bg-gradient-to-r from-blue-600 to-indigo-700 text-white font-bold rounded-lg hover:from-blue-700 hover:to-indigo-800 shadow-lg transition">
                <i class="fas fa-paper-plane mr-2"></i> Enviar Notificação
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
    // --- NOTIFICATION SIDEBAR LOGIC ---
    let notifSidebarOpen = false;

    // Open Sidebar
    document.getElementById('notif-bell-btn').addEventListener('click', (e) => {
        e.stopPropagation();
        openNotifSidebar();
    });

    function openNotifSidebar() {
        notifSidebarOpen = true;
        document.getElementById('notif-sidebar-overlay').classList.remove('hidden');
        document.getElementById('notif-sidebar').classList.remove('translate-x-full');
        document.body.style.overflow = 'hidden'; // Prevent scroll
        loadNotifications();
    }

    function closeNotifSidebar() {
        notifSidebarOpen = false;
        document.getElementById('notif-sidebar-overlay').classList.add('hidden');
        document.getElementById('notif-sidebar').classList.add('translate-x-full');
        document.body.style.overflow = ''; // Restore scroll
    }

    // Close on ESC key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && notifSidebarOpen) {
            closeNotifSidebar();
        }
    });

    async function loadNotifications() {
        try {
            const res = await fetch('api_notifications.php?action=list');
            const data = await res.json();
            
            const listEl = document.getElementById('notif-list');
            const badge = document.getElementById('notif-badge-count');
            const countLabel = document.getElementById('notif-count-label');
            
            // Update Badge
            if(data.unread_count > 0) {
                 badge.innerText = data.unread_count > 99 ? '99+' : data.unread_count;
                 badge.classList.remove('hidden');
                 countLabel.textContent = `${data.unread_count} nova${data.unread_count > 1 ? 's' : ''}`;
            } else {
                 badge.classList.add('hidden');
                 countLabel.textContent = 'Nenhuma nova';
            }

            // Render List
            if(data.notifications.length === 0) {
                listEl.innerHTML = `
                    <div class="p-12 text-center text-gray-400 flex flex-col items-center gap-3">
                        <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-bell-slash text-3xl text-gray-300"></i>
                        </div>
                        <p class="text-sm font-medium">Sem notificações</p>
                        <p class="text-xs">Você está em dia!</p>
                    </div>
                `;
                return;
            }

            listEl.innerHTML = data.notifications.map(n => {
                const iconMap = {
                    'info': 'fa-info-circle',
                    'success': 'fa-check-circle',
                    'warning': 'fa-exclamation-triangle',
                    'error': 'fa-times-circle',
                    'critical': 'fa-radiation'
                };
                const colorMap = {
                    'info': 'blue',
                    'success': 'green',
                    'warning': 'yellow',
                    'error': 'red',
                    'critical': 'red'
                };
                const color = colorMap[n.type] || 'blue';
                const icon = iconMap[n.type] || 'fa-info-circle';
                const isUnread = n.is_read == 0;
                const bgClass = isUnread ? 'bg-blue-50/60' : 'hover:bg-gray-50';
                const borderClass = isUnread ? 'border-l-4 border-blue-500' : 'border-l-4 border-transparent';
                
                return `
                <div class="p-4 ${bgClass} ${borderClass} cursor-pointer transition border-b border-gray-100 group" onclick="readNotif(${n.id})">
                    <div class="flex gap-3">
                        <div class="w-10 h-10 bg-${color}-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i class="fas ${icon} text-${color}-500"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-start mb-1">
                                <h4 class="font-semibold text-gray-800 text-sm ${isUnread ? '' : 'text-gray-500'}">${escapeHtml(n.title)}</h4>
                                ${isUnread ? '<span class="w-2 h-2 bg-blue-500 rounded-full flex-shrink-0"></span>' : ''}
                            </div>
                            <p class="text-sm text-gray-600 ${isUnread ? '' : 'text-gray-400'} line-clamp-2">${escapeHtml(n.message)}</p>
                            <div class="flex items-center gap-2 mt-2">
                                <span class="text-xs text-gray-400">
                                    <i class="far fa-clock mr-1"></i>${formatNotifTime(n.created_at)}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                `;
            }).join('');

        } catch(e) { 
            console.error('Notif Error', e); 
            document.getElementById('notif-list').innerHTML = `
                <div class="p-8 text-center text-red-400">
                    <i class="fas fa-exclamation-circle text-2xl mb-2"></i>
                    <p class="text-sm">Erro ao carregar notificações</p>
                </div>
            `;
        }
    }

    function formatNotifTime(timestamp) {
        const d = new Date(timestamp);
        const now = new Date();
        const diff = Math.floor((now - d) / 1000);
        
        if (diff < 60) return 'Agora';
        if (diff < 3600) return Math.floor(diff / 60) + ' min';
        if (diff < 86400) return Math.floor(diff / 3600) + 'h atrás';
        if (diff < 604800) return Math.floor(diff / 86400) + 'd atrás';
        return d.toLocaleDateString('pt-BR');
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    async function readNotif(id) {
        await fetch('api_notifications.php?action=mark_read', {
             method: 'POST', 
             headers:{'Content-Type':'application/x-www-form-urlencoded'},
             body: 'id='+id
        });
        loadNotifications(); // Refresh
    }

    async function markAllRead() {
        await fetch('api_notifications.php?action=mark_read', {
             method: 'POST', 
             headers:{'Content-Type':'application/x-www-form-urlencoded'},
             body: 'id=all'
        });
        loadNotifications();
    }
    
    // Polling Badge Only
    async function checkUnreadCount() {
        try {
            const res = await fetch('api_notifications.php?action=list');
             const data = await res.json();
             const badge = document.getElementById('notif-badge-count');
             if(data.unread_count > 0) {
                 badge.innerText = data.unread_count > 99 ? '99+' : data.unread_count;
                 badge.classList.remove('hidden');
                 // Also animate bell if new
                 const bell = document.querySelector('#notif-bell-btn i');
                 if (bell) {
                     bell.classList.add('fa-shake');
                     setTimeout(() => bell.classList.remove('fa-shake'), 1000);
                 }
            } else {
                 badge.classList.add('hidden');
            }
        } catch(e) {}
    }
    
    // Auto Poll every 60s
    setInterval(checkUnreadCount, 60000);
    checkUnreadCount(); // Init

    // --- SEND MODAL LOGIC (Admin) ---
    <?php if(!$isClient): ?>
    function openSendNotifModal() {
        document.getElementById('send-notif-modal').classList.remove('hidden');
        closeNotifSidebar(); // Close sidebar when opening modal
        toggleNotifTarget(); // Init state
    }
    function closeSendNotifModal() {
        document.getElementById('send-notif-modal').classList.add('hidden');
    }
    
    async function toggleNotifTarget() {
        const type = document.getElementById('notif-target-type').value;
        const wrapper = document.getElementById('notif-target-id-wrapper');
        const select = document.getElementById('notif-target-select');
        
        if(type === 'all_clients') {
            wrapper.classList.add('hidden');
        } else {
            wrapper.classList.remove('hidden');
            // Load content
            select.innerHTML = '<option>Carregando...</option>';
            select.disabled = true;
            
            try {
                const res = await fetch('api_notifications.php?action=search_recipients&type=' + type);
                const json = await res.json();
                
                if(json.success && json.data.length > 0) {
                    select.innerHTML = '<option value="">Selecione...</option>' + 
                        json.data.map(item => `<option value="${item.id}">${item.name}</option>`).join('');
                } else {
                    select.innerHTML = '<option value="">Nenhum encontrado</option>';
                }
            } catch(e) {
                select.innerHTML = '<option value="">Erro ao carregar</option>';
            } finally {
                select.disabled = false;
            }
        }
    }

    document.getElementById('form-send-notif').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = e.target.querySelector('button[type="submit"]');
        const original = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Enviando...';
        
        const targetType = document.getElementById('notif-target-type').value;
        const targetId = document.getElementById('notif-target-select').value;
        
        if (targetType !== 'all_clients' && !targetId) {
            alert('Por favor, selecione um destinatário.');
            btn.disabled = false; btn.innerHTML = original;
            return;
        }

        try {
            const fd = new FormData();
            fd.append('action', 'send');
            fd.append('title', document.getElementById('notif-title').value);
            fd.append('message', document.getElementById('notif-message').value);
            fd.append('type', document.querySelector('input[name="notif-type"]:checked').value);
            fd.append('target_type', targetType);
            fd.append('target_id', targetId);

            const res = await fetch('api_notifications.php', { method:'POST', body: fd });
            const data = await res.json();

            if(data.success) {
                alert(`Sucesso! ${data.sent_count} notificações enviadas.`);
                closeSendNotifModal();
                e.target.reset();
                toggleNotifTarget(); // reset UI state
            } else {
                alert('Erro: ' + data.message);
            }
        } catch(err) {
            alert('Erro de conexão');
        } finally {
            btn.disabled = false; btn.innerHTML = original;
        }
    });
    <?php endif; ?>
</script>

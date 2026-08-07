<?php
// Admin - Gestão de Tickets (Redesign Premium - KPI Dashboard)
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

// Faltava esta checagem: o menu escondia "Chamados" pra quem não tinha a
// permissão, mas a página em si era acessível direto pela URL.
if (!userHasPermission('chamados')) {
    header('Location: admin.php');
    exit;
}

$pageTitle = 'Gestão de Tickets';
$activeMenu = 'tickets';

include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Custom CSS for Chat Interface -->
<style>
    .chat-bubble { position: relative; max-width: 80%; padding: 1rem; border-radius: 1rem; }
    .chat-bubble.client { background-color: #f3f4f6; color: #1f2937; border-bottom-left-radius: 0; }
    .chat-bubble.staff { background-color: #eff6ff; color: #1e3a8a; border-bottom-right-radius: 0; margin-left: auto; }
    .chat-bubble.internal { background-color: #fefce8; border: 1px dashed #eab308; color: #854d0e; margin-left: auto; }
    .chat-avatar { width: 2.5rem; height: 2.5rem; border-radius: 9999px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.875rem; }
    .chat-avatar.client { background-color: #e5e7eb; color: #4b5563; }
    .chat-avatar.staff { background-color: #dbeafe; color: #2563eb; }
    
    /* Scrollbar minimalista */
    .chat-scroll::-webkit-scrollbar { width: 6px; }
    .chat-scroll::-webkit-scrollbar-track { background: transparent; }
    .chat-scroll::-webkit-scrollbar-thumb { background-color: #e5e7eb; border-radius: 10px; }
    .slide-over { transition: transform 0.3s ease-in-out; transform: translateX(100%); }
    .slide-over.open { transform: translateX(0); }
</style>

<div class="flex flex-col h-[calc(100vh-64px)] bg-gray-50 overflow-hidden">
    
    <!-- 1. Header Global -->
    <header class="bg-white border-b border-gray-200 px-8 py-4 shrink-0 z-40 relative shadow-sm">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Gestão de Chamados</h1>
                <p class="text-sm text-gray-500 mt-1">Monitore, responda e gerencie tickets de suporte</p>
            </div>
            <div class="flex gap-2">
                 <button onclick="openCreateModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium text-sm shadow-sm transition flex items-center">
                    <i class="fas fa-plus mr-2"></i>Novo Chamado
                </button>
            </div>
        </div>
    </header>

    <!-- 2. KPIs Dashboard -->
    <div class="px-8 py-6 grid grid-cols-2 lg:grid-cols-4 gap-6 shrink-0 bg-gray-50 z-30">
        <!-- Card 1 -->
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between cursor-pointer hover:shadow-md transition group" onclick="filterByKpi('open')">
             <div>
                <p class="text-xs uppercase text-gray-500 font-bold tracking-wider mb-1">Abertos</p>
                <h3 class="text-3xl font-bold text-gray-900" id="kpiOpen">-</h3>
             </div>
             <div class="w-12 h-12 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xl group-hover:scale-110 transition">
                 <i class="fas fa-envelope-open-text"></i>
             </div>
        </div>
        <!-- Card 2 -->
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between cursor-pointer hover:shadow-md transition group" onclick="filterByKpi('in_progress')">
             <div>
                <p class="text-xs uppercase text-gray-500 font-bold tracking-wider mb-1">Em Andamento</p>
                <h3 class="text-3xl font-bold text-gray-900" id="kpiProgress">-</h3>
             </div>
             <div class="w-12 h-12 rounded-lg bg-yellow-50 text-yellow-600 flex items-center justify-center text-xl group-hover:scale-110 transition">
                 <i class="fas fa-spinner"></i>
             </div>
        </div>
        <!-- Card 3 -->
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between cursor-pointer hover:shadow-md transition group" onclick="filterByKpi('overdue')">
             <div>
                <p class="text-xs uppercase text-red-500 font-bold tracking-wider mb-1">Atrasados (>48h)</p>
                <h3 class="text-3xl font-bold text-red-600" id="kpiOverdue">-</h3>
             </div>
             <div class="w-12 h-12 rounded-lg bg-red-50 text-red-600 flex items-center justify-center text-xl group-hover:scale-110 transition">
                 <i class="fas fa-exclamation-triangle"></i>
             </div>
        </div>
        <!-- Card 4 -->
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between group">
             <div>
                <p class="text-xs uppercase text-gray-500 font-bold tracking-wider mb-1">Resolvidos (Mês)</p>
                <h3 class="text-3xl font-bold text-green-600" id="kpiSolved">-</h3>
             </div>
             <div class="w-12 h-12 rounded-lg bg-green-50 text-green-600 flex items-center justify-center text-xl group-hover:scale-110 transition">
                 <i class="fas fa-check-circle"></i>
             </div>
        </div>
    </div>

    <!-- 3. Split View Container -->
    <div class="flex-1 flex flex-col md:flex-row overflow-hidden border-t border-gray-200 relative bg-white">
        
        <!-- Left Sidebar: List & Filters -->
        <div class="w-full md:w-96 bg-white border-r border-gray-200 flex flex-col z-10 shrink-0">
            <!-- Filters (Simple) -->
            <div class="p-3 border-b border-gray-100 grid grid-cols-2 gap-2 bg-gray-50">
                <select id="filterStatus" onchange="loadTickets()" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-lg p-2 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <option value="">Status: Todos</option>
                    <option value="open">Abertos</option>
                    <option value="in_progress">Em Andamento</option>
                    <option value="waiting_client">Aguardando</option>
                    <option value="resolved">Resolvidos</option>
                </select>
                <select id="filterPriority" onchange="loadTickets()" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-lg p-2 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <option value="">Prioridade: Todas</option>
                    <option value="urgent">Urgente</option>
                    <option value="high">Alta</option>
                    <option value="medium">Média</option>
                </select>
            </div>
            
            <!-- Ticket List -->
            <div class="flex-1 overflow-y-auto" id="ticketsList">
                <!-- Loader -->
                <div class="p-8 text-center text-gray-400">
                    <i class="fas fa-spinner fa-spin mb-2"></i><br>Carregando...
                </div>
            </div>
        </div>
    
        <!-- Main Content: Ticket View (Placeholder or Chat) -->
        <div class="flex-1 flex flex-col bg-gray-50 relative">
            
            <!-- Empty State -->
            <div id="emptyState" class="absolute inset-0 flex flex-col items-center justify-center text-gray-400 z-0 h-full">
                <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-ticket-alt text-4xl opacity-20 text-gray-500"></i>
                </div>
                <p class="font-medium">Selecione um chamado para ver os detalhes</p>
            </div>
    
            <!-- Ticket Detail View (Hidden by default) -->
            <div id="ticketDetail" class="absolute inset-0 flex flex-col bg-white hidden z-20 h-full">
                <!-- Top Bar -->
                <div class="h-16 border-b border-gray-100 flex items-center justify-between px-6 bg-white shrink-0">
                    <div class="flex items-center gap-4">
                        <button onclick="closeTicketMobile()" class="md:hidden text-gray-500"><i class="fas fa-arrow-left"></i></button>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="font-bold text-gray-800 text-lg line-clamp-1" id="viewSubject">Assunto do Ticket</h2>
                                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold uppercase" id="viewStatusBadge">STATUS</span>
                            </div>
                            <p class="text-xs text-gray-500 flex items-center gap-2">
                                <span id="viewClientName">Cliente</span>
                                <span>&bull;</span>
                                <span id="viewId">#000</span>
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <!-- Actions Dropdown -->
                        <div class="relative group">
                            <button class="w-8 h-8 rounded-lg hover:bg-gray-100 flex items-center justify-center text-gray-500 transition">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <div class="absolute right-0 top-full mt-2 w-48 bg-white border border-gray-100 shadow-xl rounded-xl hidden group-hover:block z-50 py-1">
                                 <a href="#" onclick="updateStatus('resolved')" class="block px-4 py-2 text-sm text-green-600 hover:bg-green-50"><i class="fas fa-check mr-2"></i>Resolver</a>
                                 <a href="#" onclick="convertToTask()" class="block px-4 py-2 text-sm text-blue-600 hover:bg-blue-50"><i class="fas fa-tasks mr-2"></i>Criar Tarefa</a>
                                 <div class="border-t border-gray-100 my-1"></div>
                                 <a href="#" onclick="updateStatus('closed')" class="block px-4 py-2 text-sm text-gray-600 hover:bg-gray-50"><i class="fas fa-lock mr-2"></i>Fechar</a>
                                 <div class="border-t border-gray-100 my-1"></div>
                                 <a href="#" onclick="deleteTicketAdmin()" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50"><i class="fas fa-trash-alt mr-2"></i>Deletar</a>
                            </div>
                        </div>
                    </div>
                </div>
    
                <!-- Content Area: Split 70/30 (Chat / Info) -->
                <div class="flex-1 flex overflow-hidden">
                    
                    <!-- Chat Area -->
                    <div class="flex-1 flex flex-col bg-gray-50/50">
                        <div class="flex-1 overflow-y-auto p-6 space-y-6 chat-scroll" id="viewChat">
                            <!-- Messages go here -->
                        </div>
                        
                        <!-- Input Area -->
                        <div class="p-4 bg-white border-t border-gray-200">
                            <form onsubmit="event.preventDefault(); sendReply();" id="replyForm" class="relative">
                                <div class="flex items-center gap-2 mb-2">
                                    <label class="flex items-center gap-2 text-xs font-bold text-gray-500 cursor-pointer select-none">
                                        <input type="checkbox" id="replyInternal" class="rounded text-yellow-500 focus:ring-yellow-500">
                                        <span class="bg-yellow-100 text-yellow-700 px-2 py-0.5 rounded">NOTA INTERNA</span>
                                    </label>
                                    <button type="button" class="ml-auto text-xs text-blue-600 hover:underline" onclick="toggleTemplates()">Respostas Prontas</button>
                                </div>
                                <div class="relative">
                                    <textarea id="replyMessage" rows="3" class="w-full bg-gray-50 border border-gray-200 rounded-xl p-4 pr-12 focus:ring-2 focus:ring-blue-500 focus:bg-white transition outline-none resize-none text-sm" placeholder="Digite sua resposta..."></textarea>
                                    <div class="absolute right-3 bottom-3 flex items-center gap-2">
                                        <label class="cursor-pointer text-gray-400 hover:text-blue-500 transition p-2" title="Anexar arquivo">
                                            <input type="file" multiple class="hidden" id="replyFiles" onchange="updateFileCount()">
                                            <i class="fas fa-paperclip"></i>
                                        </label>
                                        <button type="submit" class="bg-blue-600 text-white w-8 h-8 rounded-lg flex items-center justify-center hover:bg-blue-700 transition shadow-md">
                                            <i class="fas fa-paper-plane"></i>
                                        </button>
                                    </div>
                                </div>
                                <div id="fileCounter" class="text-xs text-blue-600 mt-1 hidden">0 arquivos selecionados</div>
                            </form>
                        </div>
                    </div>
    
                    <!-- Info Sidebar (Hidden on mobile) -->
                    <div class="w-80 bg-white border-l border-gray-100 overflow-y-auto hidden lg:block p-6 shadow-sm z-10">
                        <h4 class="font-bold text-gray-900 mb-4 text-xs uppercase tracking-wide border-b border-gray-100 pb-2">Detalhes do Ticket</h4>
                        
                        <div class="space-y-6">
                            <div>
                                <p class="text-[10px] text-gray-500 font-bold uppercase mb-2">Cliente</p>
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xs" id="infoClientInitials">CL</div>
                                    <div class="overflow-hidden">
                                        <p class="font-bold text-gray-800 text-sm truncate" id="infoClientName">Nome Cliente</p>
                                        <p class="text-xs text-gray-400 truncate" id="infoClientEmail">email@cliente.com</p>
                                    </div>
                                </div>
                            </div>
    
                            <div>
                                <p class="text-[10px] text-gray-500 font-bold uppercase mb-1">Status</p>
                                <select id="infoStatus" onchange="updateStatus(this.value)" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2 outline-none focus:ring-1 focus:ring-blue-500">
                                    <option value="open">Aberto</option>
                                    <option value="in_progress">Em Andamento</option>
                                    <option value="waiting_client">Aguardando</option>
                                    <option value="resolved">Resolvido</option>
                                </select>
                            </div>
                            
                            <div>
                                <p class="text-[10px] text-gray-500 font-bold uppercase mb-1">Prioridade</p>
                                <select id="infoPriority" onchange="updatePriority(this.value)" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2 outline-none focus:ring-1 focus:ring-blue-500">
                                    <option value="low">Baixa</option>
                                    <option value="medium">Média</option>
                                    <option value="high">Alta</option>
                                    <option value="urgent">Urgente</option>
                                </select>
                            </div>
    
                            <div>
                                <p class="text-[10px] text-gray-500 font-bold uppercase mb-1">Responsável</p>
                                <select id="infoAssigned" onchange="updateAssigned(this.value)" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2 outline-none focus:ring-1 focus:ring-blue-500">
                                    <option value="">Ninguém</option>
                                    <!-- JS fills -->
                                </select>
                            </div>
                            
                            <div class="pt-4 border-t border-gray-100">
                                <p class="text-[10px] text-gray-500 font-bold uppercase mb-2">Anexos do Ticket</p>
                                <div id="infoAttachments" class="space-y-2">
                                    <!-- JS fills -->
                                    <p class="text-xs text-gray-300 italic">Sem anexos</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentTicketId = null;
let currentTicketData = null;
let currentKpiFilter = null;

// Init
document.addEventListener('DOMContentLoaded', () => {
    loadTickets();
    loadUsers();
    loadStats();

    // Auto-open ticket if ID present in URL
    const urlParams = new URLSearchParams(window.location.search);
    const ticketId = urlParams.get('id');
    if (ticketId) {
        setTimeout(() => openTicket(ticketId), 500); // Small delay to ensure UI ready
    }
});

async function loadStats() {
    try {
        const res = await fetch('api_tickets.php?action=stats');
        const data = await res.json();
        if(data.success && data.stats) {
            const s = data.stats;
            document.getElementById('kpiOpen').innerText = s.open ?? 0;
            document.getElementById('kpiProgress').innerText = s.in_progress ?? 0;
            document.getElementById('kpiOverdue').innerText = s.overdue ?? 0;
            document.getElementById('kpiSolved').innerText = s.solved_month ?? 0;
        }
    } catch(e) { console.error('Stats error', e); }
}

function filterByKpi(type) {
    const statusSel = document.getElementById('filterStatus');
    currentKpiFilter = null;
    
    // Visual feedback could be added here
    
    if(type === 'open') {
        statusSel.value = 'open';
    } else if(type === 'in_progress') {
        statusSel.value = 'in_progress';
    } else if(type === 'overdue') {
        statusSel.value = ''; 
        currentKpiFilter = 'overdue';
    } else {
        statusSel.value = '';
    }
    loadTickets();
}

// Basic Loaders
async function loadTickets() {
    const filters = {
        status: document.getElementById('filterStatus').value,
        priority: document.getElementById('filterPriority').value
    };
    
    if(currentKpiFilter === 'overdue') {
        filters.filter_overdue = 'true';
        filters.status = '';
    }

    const query = new URLSearchParams(filters).toString();
    const listEl = document.getElementById('ticketsList');
    
    listEl.innerHTML = '<div class="p-8 text-center text-gray-400"><i class="fas fa-spinner fa-spin mb-2"></i><br>Atualizando...</div>';
    
    try {
        const res = await fetch(`api_tickets.php?action=list&${query}`);
        const data = await res.json();
        const tickets = data.tickets || [];
        
        if(tickets.length === 0) {
            listEl.innerHTML = '<div class="p-8 text-center text-gray-400 text-sm">Nenhum chamado encontrado.</div>';
            return;
        }

        const html = tickets.map(t => {
            const isActive = currentTicketId == t.id ? 'bg-blue-50 border-l-4 border-l-blue-500' : 'hover:bg-gray-50 border-l-4 border-l-transparent';
            const statusColor = {
                'open': 'bg-blue-100 text-blue-600',
                'in_progress': 'bg-yellow-100 text-yellow-600',
                'waiting_client': 'bg-purple-100 text-purple-600',
                'resolved': 'bg-green-100 text-green-600',
                'closed': 'bg-gray-100 text-gray-600'
            }[t.status] || 'bg-gray-100 text-gray-600';

            return `
            <div onclick="openTicket(${t.id})" class="p-4 border-b border-gray-100 cursor-pointer transition ${isActive} group">
                <div class="flex justify-between items-start mb-1">
                    <span class="font-bold text-gray-800 text-sm line-clamp-1 group-hover:text-blue-600">${t.subject}</span>
                    <span class="text-[10px] text-gray-400 whitespace-nowrap ml-2">${new Date(t.last_reply_at || t.created_at).toLocaleDateString('pt-BR', {day:'2-digit', month:'2-digit'})}</span>
                </div>
                <div class="flex justify-between items-center mt-2">
                     <div class="flex items-center gap-2">
                         <div class="w-5 h-5 rounded-full bg-gray-200 text-[10px] flex items-center justify-center text-gray-500 font-bold" title="${t.client_name}">
                             ${t.client_name ? t.client_name.charAt(0) : '?'}
                         </div>
                         <span class="text-xs text-gray-500 line-clamp-1">${t.client_name}</span>
                     </div>
                     <span class="text-[10px] px-2 py-0.5 rounded-full font-bold uppercase ${statusColor}">${t.status}</span>
                </div>
            </div>`;
        }).join('');
        
        listEl.innerHTML = html;
        
    } catch(e) {
        console.error(e);
        listEl.innerHTML = '<div class="p-4 text-red-400 text-xs">Erro ao carregar.</div>';
    }
}

async function loadUsers() {
    // Fill dropdown for assigned
    const res = await fetch('api_tickets.php?action=list_users');
    const data = await res.json();
    const sel = document.getElementById('infoAssigned');
    if(data.success && data.users) {
        let h = '<option value="">Ninguém</option>';
        data.users.forEach(u => {
            h += `<option value="${u.id}">${u.name}</option>`;
        });
        sel.innerHTML = h;
    }
}

// Logic: Open Ticket
async function openTicket(id) {
    currentTicketId = id;
    
    // UI Update
    document.getElementById('emptyState').classList.add('hidden');
    document.getElementById('ticketDetail').classList.remove('hidden');
    
    // Refresh List Highlight
    loadTickets(); // Optional: to highlight active item
    
    // Loader
    const chatEl = document.getElementById('viewChat');
    chatEl.innerHTML = '<div class="flex justify-center p-10"><i class="fas fa-spinner fa-spin text-2xl text-blue-200"></i></div>';
    
    try {
        const res = await fetch(`api_tickets.php?action=get&id=${id}`);
        const data = await res.json();
        
        if(!data.success) throw new Error(data.message);
        
        const t = data.ticket;
        const replies = data.replies || [];
        const attachments = data.attachments || [];
        
        currentTicketData = data; // Store for later use
        
        // Populate Header
        document.getElementById('viewSubject').innerText = t.subject;
        document.getElementById('viewId').innerText = '#' + t.id;
        document.getElementById('viewClientName').innerText = t.client_name;
        document.getElementById('viewStatusBadge').innerText = t.status.replace('_', ' ');
        // Info Sidebar
        document.getElementById('infoClientName').innerText = t.client_name;
        document.getElementById('infoClientEmail').innerText = t.client_email || '---';
        document.getElementById('infoClientInitials').innerText = t.client_name.charAt(0);
        
        document.getElementById('infoStatus').value = t.status;
        document.getElementById('infoPriority').value = t.priority;
        document.getElementById('infoAssigned').value = t.assigned_to || '';
        
        // Render Chat
        let html = '';
        
        // Original Message
        html += renderMessageBubble({
            user_name: t.client_name,
            message: t.message,
            file_type: 'original', // custom type
            created_at: t.created_at,
            is_internal: 0,
            is_me: false // clients are "them"
        }, attachments.filter(a => !a.reply_id));
        
        // Replies
        replies.forEach(r => {
            const isMe = r.user_role !== 'client'; // Staff is "Me" (Right side)
            html += renderMessageBubble({
                user_name: r.user_name,
                message: r.message,
                created_at: r.created_at,
                is_internal: r.is_internal == 1,
                is_me: isMe
            }, attachments.filter(a => a.reply_id == r.id));
        });
        
        chatEl.innerHTML = html;
        chatEl.scrollTop = chatEl.scrollHeight; // Scroll to bottom
        
        // Info Attachments List
        const attList = document.getElementById('infoAttachments');
        if(attachments.length > 0) {
            attList.innerHTML = attachments.map(a => `
                <a href="${a.file_path}" target="_blank" class="flex items-center gap-2 p-2 rounded hover:bg-gray-50 text-xs text-gray-600 transition truncate">
                    <i class="fas fa-paperclip text-gray-400"></i> ${a.file_name}
                </a>
            `).join('');
        } else {
            attList.innerHTML = '<p class="text-xs text-gray-300 italic">Sem anexos</p>';
        }

    } catch(e) {
        console.error(e);
        alert('Erro ao carregar dados do ticket.');
    }
}

function renderMessageBubble(data, files=[]) {
    const sideClass = data.is_me ? 'staff' : 'client';
    const internalClass = data.is_internal ? 'internal' : sideClass;
    const align = data.is_me ? 'justify-end' : 'justify-start';
    const initials = data.user_name ? data.user_name.charAt(0) : '?';
    
    // File HTML
    let filesHtml = '';
    if(files.length > 0) {
        filesHtml = '<div class="mt-2 space-y-1 border-t border-black/5 pt-2">';
        files.forEach(f => {
            filesHtml += `
                <a href="${f.file_path}" target="_blank" class="flex items-center gap-2 bg-white/50 p-2 rounded hover:bg-white text-xs font-bold transition">
                    <i class="fas fa-file"></i> ${f.file_name} <span class="opacity-50 font-normal">(${(f.file_size/1024).toFixed(0)}KB)</span>
                </a>
            `;
        });
        filesHtml += '</div>';
    }

    return `
    <div class="flex gap-3 mb-6 ${align}">
        ${!data.is_me ? `<div class="chat-avatar client shrink-0">${initials}</div>` : ''}
        
        <div class="chat-bubble ${internalClass} shadow-sm group">
            <div class="flex justify-between items-center text-[10px] opacity-50 mb-1 font-bold">
                <span>${data.user_name} ${data.is_internal ? '(INTERNO)' : ''}</span>
                <span>${new Date(data.created_at).toLocaleString('pt-BR')}</span>
            </div>
            <div class="whitespace-pre-wrap text-sm leading-relaxed">${data.message}</div>
            ${filesHtml}
        </div>
        
        ${data.is_me ? `<div class="chat-avatar staff shrink-0">${initials}</div>` : ''}
    </div>
    `;
}

// Logic: Send Reply
async function sendReply() {
    if(!currentTicketId) return;
    
    const msg = document.getElementById('replyMessage').value;
    const internal = document.getElementById('replyInternal').checked;
    const files = document.getElementById('replyFiles').files;
    
    if(!msg.trim() && files.length === 0) return;
    
    const btn = document.querySelector('#replyForm button[type="submit"]');
    const oldIcon = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    
    try {
        const fd = new FormData();
        fd.append('ticket_id', currentTicketId);
        fd.append('message', msg);
        fd.append('is_internal', internal ? 'true' : 'false');
        for(let i=0; i<files.length; i++) {
            fd.append('attachments[]', files[i]);
        }
        
        const res = await fetch('api_tickets.php?action=reply', {method:'POST', body:fd});
        const data = await res.json();
        
        if(data.success) {
            document.getElementById('replyForm').reset();
            document.getElementById('fileCounter').classList.add('hidden');
            openTicket(currentTicketId); // Reload chat
        } else {
            alert('Erro: ' + data.message);
        }
        
    } catch(e) {
        console.error(e);
        alert('Erro ao enviar.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = oldIcon;
    }
}

function updateFileCount() {
    const n = document.getElementById('replyFiles').files.length;
    const el = document.getElementById('fileCounter');
    if(n > 0) {
        el.innerText = `${n} arquivo(s) selecionado(s)`;
        el.classList.remove('hidden');
    } else {
        el.classList.add('hidden');
    }
}

// Actions
async function updateStatus(newStatus) {
    if(!currentTicketId) return;
    await fetch('api_tickets.php?action=update_status', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `ticket_id=${currentTicketId}&status=${newStatus}`
    });
    loadTickets(); // Refresh list
    // Update badge visually immediately
    document.getElementById('viewStatusBadge').innerText = newStatus;
}
async function updatePriority(val) {
    if(!currentTicketId) return;
    await fetch('api_tickets.php?action=update_priority', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `ticket_id=${currentTicketId}&priority=${val}`
    });
}
async function updateAssigned(val) {
    if(!currentTicketId) return;
    await fetch('api_tickets.php?action=assign', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `ticket_id=${currentTicketId}&assigned_to=${val}`
    });
}

function closeTicketMobile() {
    document.getElementById('ticketDetail').classList.add('hidden');
    document.getElementById('emptyState').classList.remove('hidden');
}

async function convertToTask() {
    if(!currentTicketId) return;
    if(!confirm('Deseja converter este chamado em uma tarefa e fechá-lo?')) return;
    
    try {
        const res = await fetch('api_tickets.php?action=convert_to_task', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: `ticket_id=${currentTicketId}`
        });
        const data = await res.json();
        if(data.success) {
            alert('Tarefa criada com sucesso!');
            openTicket(currentTicketId); // Refresh to see closed status
        } else {
            alert('Erro: ' + data.message);
        }
    } catch(e) {
        alert('Erro de conexão');
    }
}
async function deleteTicketAdmin() {
    if(!currentTicketId) return;
    
    if(!confirm('ATENÇÃO: Deseja realmente DELETAR este chamado? Esta ação é irreversível e apagará todas as mensagens e anexos.')) return;
    
    try {
        const res = await fetch(`api_tickets.php?action=delete&id=${currentTicketId}`, {
            method: 'POST'
        });
        
        const text = await res.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch(e) {
            console.error('Falha ao parsear JSON:', text);
            alert('Erro no servidor (Resposta não é JSON). Verifique o console ou contate o suporte.');
            return;
        }

        if(data.success) {
            alert('Chamado deletado com sucesso!');
            currentTicketId = null;
            document.getElementById('ticketDetail').classList.add('hidden');
            document.getElementById('emptyState').classList.remove('hidden');
            loadTickets();
            loadStats();
        } else {
            alert('Erro: ' + (data.message || 'Erro desconhecido ao deletar'));
        }
    } catch(e) {
        console.error('Erro na requisição:', e);
        alert('Erro de conexão ao deletar chamado: ' + e.message);
    }
}
</script>

<?php include __DIR__ . '/partials/modal_create_ticket.php'; ?>
<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

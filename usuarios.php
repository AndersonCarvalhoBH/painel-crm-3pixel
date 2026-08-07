<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!userHasPermission('usuarios')) {
    header('Location: admin.php');
    exit;
}
$pageTitle = 'Usuarios e Permissoes';
$activeMenu = 'usuarios';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<div id="section-usuarios" class="section-content">
    <header class="bg-white border-b border-slate-100 px-8 py-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight font-outfit">Usuários</h1>
                <p class="text-sm text-slate-500 mt-1">Gerencie a equipe, perfis de acesso e permissões do sistema</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="openUserModal()" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl shadow-sm transition-all duration-200 text-sm font-semibold flex items-center gap-2">
                    <i class="fas fa-user-plus text-xs"></i>Novo Usuário
                </button>
                <button onclick="openUserTypeModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition-all duration-200 text-sm font-semibold flex items-center gap-2">
                    <i class="fas fa-layer-group text-xs"></i>Novo Tipo
                </button>
            </div>
        </div>
    </header>

    <div class="p-8 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-100 p-4 shadow-card">
            <div class="flex items-center gap-2">
                <button class="user-tab px-5 py-2.5 rounded-xl text-sm font-semibold bg-brand-500 text-white shadow-sm transition-all" data-tab="usuarios" onclick="showUserTab('usuarios')">Usuários</button>
                <button class="user-tab px-5 py-2.5 rounded-xl text-sm font-semibold bg-slate-50 text-slate-600 hover:bg-slate-100 transition-all" data-tab="tipos" onclick="showUserTab('tipos')">Tipos de Usuário</button>
            </div>
        </div>

        <div id="userTab-usuarios" class="bg-white rounded-2xl border border-slate-100 p-6 shadow-card">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Equipe</h3>
                    <p class="text-sm text-slate-500">Perfis internos com acesso ao painel administrativo</p>
                </div>
                <button onclick="loadUsers()" class="px-4 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200/60 text-slate-700 rounded-xl text-sm font-semibold flex items-center gap-2 transition-all">
                    <i class="fas fa-sync-alt text-xs"></i>Atualizar
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/50">
                            <th class="py-3.5 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Nome</th>
                            <th class="py-3.5 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">E-mail</th>
                            <th class="py-3.5 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Tipo</th>
                            <th class="py-3.5 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="py-3.5 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Atualizado</th>
                            <th class="py-3.5 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="usersTableBody">
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                <i class="fas fa-spinner fa-spin text-lg mb-2 text-brand-500"></i>
                                <p class="text-sm">Carregando usuários...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="userTab-tipos" class="bg-white rounded-2xl border border-slate-100 p-6 shadow-card hidden">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Tipos de Usuário</h3>
                    <p class="text-sm text-slate-500">Perfis de acesso com permissões pré-definidas</p>
                </div>
                <button onclick="loadUserTypes()" class="px-4 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200/60 text-slate-700 rounded-xl text-sm font-semibold flex items-center gap-2 transition-all">
                    <i class="fas fa-sync-alt text-xs"></i>Atualizar
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/50">
                            <th class="py-3.5 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Nome</th>
                            <th class="py-3.5 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Slug</th>
                            <th class="py-3.5 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Ativo</th>
                            <th class="py-3.5 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="userTypesTableBody">
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-400">
                                <i class="fas fa-spinner fa-spin text-lg mb-2 text-brand-500"></i>
                                <p class="text-sm">Carregando tipos...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
     <div id="userModal" class="fixed inset-0 bg-slate-900/60 hidden items-start justify-center z-50 overflow-y-auto backdrop-blur-sm">
        <div class="bg-white w-full max-w-2xl mx-4 my-8 rounded-2xl shadow-floating border border-slate-100 overflow-hidden">
            <div class="border-b border-slate-100 px-6 py-5 flex items-center justify-between bg-slate-50">
                <h2 class="text-lg font-bold text-slate-900 font-outfit">Usuário</h2>
                <button onclick="closeUserModal()" class="text-slate-400 hover:text-slate-600 transition-all">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <input type="hidden" id="userId">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nome</label>
                        <input type="text" id="userName" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">E-mail</label>
                        <input type="email" id="userEmail" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Tipo</label>
                        <select id="userType" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800 bg-white"></select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Status</label>
                        <select id="userStatus" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800 bg-white">
                            <option value="active">Ativo</option>
                            <option value="inactive">Inativo</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Telefone</label>
                        <input type="text" id="userPhone" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800" placeholder="(00) 0000-0000">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">WhatsApp</label>
                        <input type="text" id="userWhatsapp" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800" placeholder="5500999999999">
                    </div>
                    <div class="md:col-span-2" id="userPasswordWrapper">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Senha (opcional)</label>
                        <input type="text" id="userPassword" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800" placeholder="Gerada automaticamente se vazio">
                    </div>
 
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Avatar</label>
                        <input type="file" id="userAvatar" accept="image/*" class="w-full px-4 py-2 border border-slate-200 rounded-xl text-sm file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-750 hover:file:bg-brand-100 transition-all cursor-pointer" onchange="previewUserAvatar(this)">
                        <div class="flex items-center gap-3 mt-3">
                            <img id="userAvatarPreview" src="" alt="Avatar" class="w-14 h-14 rounded-2xl object-cover hidden shadow-sm border border-slate-100">
                            <span class="text-xs text-slate-400 font-medium">JPG, PNG ou WEBP até 2MB</span>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Assinatura (HTML)</label>
                        <textarea id="userSignature" rows="4" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800" placeholder="<strong>Equipe 3 Pixel</strong><br>suporte@..."></textarea>
                        <p class="text-xs text-slate-400 mt-2 font-medium">Usada em respostas e e-mails internos quando configurado.</p>
                    </div>
                </div>
            </div>
            <div class="border-t border-slate-100 px-6 py-4 flex items-center justify-end gap-2 bg-slate-50">
                <button onclick="closeUserModal()" class="px-5 py-2.5 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl transition-all text-sm font-semibold">Cancelar</button>
                <button onclick="saveUser()" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl shadow-sm transition-all text-sm font-semibold">Salvar Usuário</button>
            </div>
        </div>
    </div>

    <div id="userTypeModal" class="fixed inset-0 bg-slate-900/60 hidden items-start justify-center z-50 overflow-y-auto backdrop-blur-sm">
        <div class="bg-white w-full max-w-2xl mx-4 my-8 rounded-2xl shadow-floating border border-slate-100 overflow-hidden">
            <div class="border-b border-slate-100 px-6 py-5 flex items-center justify-between bg-slate-50">
                <h2 class="text-lg font-bold text-slate-900 font-outfit">Tipo de Usuário</h2>
                <button onclick="closeUserTypeModal()" class="text-slate-400 hover:text-slate-600 transition-all">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <input type="hidden" id="userTypeId">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nome</label>
                    <input type="text" id="userTypeName" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Slug</label>
                    <input type="text" id="userTypeSlug" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800" placeholder="ex: financeiro">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Descrição</label>
                    <input type="text" id="userTypeDescription" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all text-sm text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Permissões</label>
                    <div id="userTypePermissions" class="grid grid-cols-2 gap-3 text-sm text-slate-600 bg-slate-50 p-4 rounded-xl border border-slate-100 max-h-60 overflow-y-auto"></div>
                </div>
                <div class="flex items-center gap-2.5 mt-2">
                    <input type="checkbox" id="userTypeActive" checked class="w-4 h-4 text-brand-500 border-slate-300 rounded focus:ring-brand-500/20">
                    <label for="userTypeActive" class="text-sm font-semibold text-slate-700 select-none">Ativo</label>
                </div>
            </div>
            <div class="border-t border-slate-100 px-6 py-4 flex items-center justify-end gap-2 bg-slate-50">
                <button onclick="closeUserTypeModal()" class="px-5 py-2.5 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl transition-all text-sm font-semibold">Cancelar</button>
                <button onclick="saveUserType()" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl shadow-sm transition-all text-sm font-semibold">Salvar Tipo</button>
            </div>
        </div>
    </div>
</div>

<script>
const userPermissionsList = [
    { key: 'dashboard', label: 'Dashboard' },
    { key: 'leads', label: 'Leads e Propostas' },
    { key: 'clientes', label: 'Clientes' },
    { key: 'tarefas', label: 'Tarefas' },
    { key: 'meetings', label: 'Reunioes' },
    { key: 'minha_agenda', label: 'Minha Agenda' },
    { key: 'planos', label: 'Planos' },
    { key: 'assinaturas', label: 'Assinaturas' },
    { key: 'hospedagem', label: 'Hospedagem' },
    { key: 'financeiro', label: 'Financeiro' },
    { key: 'integracoes', label: 'Integracoes' },
    { key: 'backup', label: 'Backup' },
    { key: 'logs', label: 'Logs' },
    { key: 'emails', label: 'E-mails' },
    { key: 'chamados', label: 'Chamados' },
    { key: 'relatorios', label: 'Relatorios' },
    { key: 'configuracoes', label: 'Configuracoes' },
    { key: 'usuarios', label: 'Usuarios' },
    // Restricoes dentro do modulo Clientes (so fazem sentido com 'Clientes' marcado
    // acima; ao contrario dos demais, aqui MARCAR deixa o acesso mais restrito,
    // nao mais liberado).
    { key: 'clientes_ocultar_valores', label: '⚠ Ocultar valores financeiros (dentro de Clientes)' },
    { key: 'clientes_apenas_alocados', label: '⚠ Ver so clientes/projetos alocados (dentro de Clientes)' },
    { key: 'clientes_ocultar_briefing_documentos', label: '⚠ Ocultar Briefing Templates e Documentos (dentro de Clientes)' },
    { key: 'clientes_ocultar_projetos_standalone', label: '⚠ Ocultar pagina "Projetos" avulsa (dentro de Clientes)' },
    // Restricao dentro do modulo Chamados (so faz sentido com 'Chamados' marcado acima).
    { key: 'chamados_apenas_alocados', label: '⚠ Ver so chamados dos projetos alocados (dentro de Chamados)' },
    // Restricoes dentro do modulo Financeiro (so fazem sentido com 'Financeiro' marcado acima).
    { key: 'financeiro_ocultar_nova_cobranca', label: '⚠ Ocultar "Nova Cobranca" (dentro de Financeiro)' },
    { key: 'financeiro_ocultar_historico', label: '⚠ Ocultar "Historico" (dentro de Financeiro)' },
    // Restricao dentro do modulo E-mails (so faz sentido com 'E-mails' marcado acima).
    { key: 'emails_ocultar_fila_envio', label: '⚠ Ocultar "Fila de Envio" (dentro de E-mail Mkt)' }
];

function showUserTab(tab) {
    const tabs = ['usuarios','tipos'];
    tabs.forEach((key) => {
        const panel = document.getElementById('userTab-' + key);
        const btn = document.querySelector(`.user-tab[data-tab="${key}"]`);
        if (panel) panel.classList.toggle('hidden', key !== tab);
        if (btn) {
            if (key === tab) {
                btn.className = "user-tab px-5 py-2.5 rounded-xl text-sm font-semibold bg-brand-500 text-white shadow-sm transition-all";
            } else {
                btn.className = "user-tab px-5 py-2.5 rounded-xl text-sm font-semibold bg-slate-50 text-slate-600 hover:bg-slate-100 transition-all";
            }
        }
    });
    if (tab === 'usuarios') loadUsers();
    if (tab === 'tipos') loadUserTypes();
}

function loadUsers() {
    const body = document.getElementById('usersTableBody');
    if (body) {
        body.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-400"><i class="fas fa-spinner fa-spin mr-2 text-brand-500 text-lg"></i>Carregando...</td></tr>';
    }
    
    fetch('api_users.php?action=list')
        .then((res) => res.text()) // Use text() then parse for safety
        .then((text) => {
            try {
                const data = JSON.parse(text);
                if (!data.success) throw new Error(data.message || 'Erro ao carregar usuarios');
                
                const rows = data.users || [];
                
                // Armazenar para uso em outras funcoes
                if (typeof allUsers !== 'undefined') {
                    allUsers = rows;
                }
                
                if (!body) return;
                
                if (!rows.length) {
                    body.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-400">Nenhum usuário cadastrado</td></tr>';
                    return;
                }
                
                body.innerHTML = rows.map((user) => {
                    const statusLabel = user.status === 'active' ? 'Ativo' : 'Inativo';
                    const roleBadge = user.role === 'client' 
                        ? '<span class="px-2 py-0.5 bg-indigo-50 text-indigo-700 border border-indigo-100 rounded-full text-[10px] font-bold ml-2">Cliente</span>'
                        : '<span class="px-2 py-0.5 bg-brand-50 text-brand-700 border border-brand-100 rounded-full text-[10px] font-bold ml-2">Admin</span>';
                    const clientInfo = user.client_name ? `<div class="text-xs text-slate-400 mt-1 font-medium">Cliente: ${user.client_name}</div>` : '';
                    
                    return `
                        <tr class="hover:bg-slate-50/50 transition-all">
                            <td class="py-4 px-4">
                                <div class="flex items-center">
                                    <div class="w-9 h-9 ${user.role === 'client' ? 'bg-indigo-50' : 'bg-brand-50'} rounded-xl flex items-center justify-center mr-3 border border-slate-100 shadow-sm shrink-0">
                                        <i class="fas fa-user ${user.role === 'client' ? 'text-indigo-500' : 'text-brand-500'} text-sm"></i>
                                    </div>
                                    <div>
                                        <div class="flex items-center">
                                            <span class="font-bold text-slate-800 text-sm">${user.name || '-'}</span>
                                            ${roleBadge}
                                        </div>
                                        ${clientInfo}
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4 text-slate-600 text-sm font-semibold">${user.email || '-'}</td>
                            <td class="py-4 px-4">
                                <span class="px-2.5 py-0.5 bg-purple-50 text-purple-700 border border-purple-100 rounded-full text-[10px] font-bold">
                                    ${user.type_name || 'Sem tipo'}
                                </span>
                            </td>
                            <td class="py-4 px-4">
                                <span class="px-2.5 py-0.5 ${user.status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : 'bg-slate-100 text-slate-600 border border-slate-200'} rounded-full text-[10px] font-bold">
                                    ${statusLabel}
                                </span>
                            </td>
                            <td class="py-4 px-4 text-xs font-semibold text-slate-400">${user.updated_at || '-'}</td>
                            <td class="py-4 px-4 text-right">
                                <div class="flex flex-wrap gap-1.5 justify-end">
                                    <button class="px-3 py-1.5 bg-brand-50 text-brand-700 border border-brand-100 hover:bg-brand-100/60 rounded-xl text-xs font-bold transition-all" onclick="editUser(${user.id})">
                                        <i class="fas fa-edit mr-1"></i>Editar
                                    </button>
                                    ${user.role === 'client' ? `
                                    <button class="px-3 py-1.5 bg-indigo-50 text-indigo-700 border border-indigo-100 hover:bg-indigo-100/60 rounded-xl text-xs font-bold transition-all" onclick="editClientPermissions(${user.id})">
                                        <i class="fas fa-shield-alt mr-1"></i>Permissões
                                    </button>
                                    ` : ''}
                                    <button class="px-3 py-1.5 bg-purple-50 text-purple-700 border border-purple-100 hover:bg-purple-100/60 rounded-xl text-xs font-bold transition-all" onclick="resetUserPassword(${user.id})">
                                        <i class="fas fa-key mr-1"></i>Resetar
                                    </button>
                                    <button class="px-3 py-1.5 ${user.status === 'active' ? 'bg-amber-50 text-amber-700 border border-amber-100 hover:bg-amber-100/60' : 'bg-emerald-50 text-emerald-700 border border-emerald-100 hover:bg-emerald-100/60'} rounded-xl text-xs font-bold transition-all" onclick="toggleUserStatus(${user.id}, '${user.status === 'active' ? 'inactive' : 'active'}')">
                                        <i class="fas fa-${user.status === 'active' ? 'pause' : 'play'} mr-1"></i>${user.status === 'active' ? 'Desativar' : 'Ativar'}
                                    </button>
                                    <button class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-100 hover:bg-rose-100/60 rounded-xl text-xs font-bold transition-all" onclick="deleteUser(${user.id})">
                                        <i class="fas fa-trash mr-1"></i>Excluir
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
                
            } catch (e) {
                console.error('Erro ao parsear JSON:', e);
                if (body) {
                    body.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-rose-500"><i class="fas fa-exclamation-triangle mr-2"></i>Erro: ' + e.message + '</td></tr>';
                }
            }
        })
        .catch((err) => {
            console.error('Erro ao carregar usuarios:', err);
            showNotification('Erro ao carregar usuarios: ' + err.message, 'error');
        });
}

function loadUserTypes() {
    fetch('api_users.php?action=list_types')
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            const body = document.getElementById('userTypesTableBody');
            const rows = data.types || [];
            if (!rows.length) {
                body.innerHTML = '<tr><td colspan="4" class="py-8 text-center text-slate-400">Nenhum tipo cadastrado</td></tr>';
                return;
            }
            body.innerHTML = rows.map((row) => `
                <tr class="hover:bg-slate-50/50 transition-all">
                    <td class="py-4 px-4 text-slate-800 text-sm font-bold">${row.name}</td>
                    <td class="py-4 px-4 text-slate-500 text-sm font-semibold">${row.slug}</td>
                    <td class="py-4 px-4">
                        <span class="px-2.5 py-0.5 ${row.is_active == 1 ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : 'bg-slate-100 text-slate-650 border border-slate-200'} rounded-full text-[10px] font-bold">
                            ${row.is_active == 1 ? 'Ativo' : 'Inativo'}
                        </span>
                    </td>
                    <td class="py-4 px-4 text-right">
                        <div class="flex gap-1.5 justify-end">
                            <button class="px-3 py-1.5 bg-brand-50 text-brand-700 border border-brand-100 hover:bg-brand-100/60 rounded-xl text-xs font-bold transition-all" onclick="editUserType(${row.id})">Editar</button>
                            <button class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-100 hover:bg-rose-100/60 rounded-xl text-xs font-bold transition-all" onclick="deleteUserType(${row.id})">Excluir</button>
                        </div>
                    </td>
                </tr>
            `).join('');
        })
        .catch((err) => showNotification('Erro ao carregar tipos: ' + err.message, 'error'));
}

function openUserModal() {
    document.getElementById('userId').value = '';
    document.getElementById('userName').value = '';
    document.getElementById('userEmail').value = '';
    document.getElementById('userPassword').value = '';
    document.getElementById('userStatus').value = 'active';
    document.getElementById('userPhone').value = '';
    document.getElementById('userWhatsapp').value = '';
    document.getElementById('userSignature').value = '';
    const avatarInput = document.getElementById('userAvatar');
    if (avatarInput) avatarInput.value = '';
    const avatarPreview = document.getElementById('userAvatarPreview');
    if (avatarPreview) { avatarPreview.src = ''; avatarPreview.classList.add('hidden'); }
    loadUserTypes();
    populateUserTypesSelect();
    document.getElementById('userModal').classList.remove('hidden');
    document.getElementById('userModal').classList.add('flex');
}

function closeUserModal() {
    document.getElementById('userModal').classList.add('hidden');
    document.getElementById('userModal').classList.remove('flex');
}

function populateUserTypesSelect(selectedId = '') {
    fetch('api_users.php?action=list_types')
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            const select = document.getElementById('userType');
            select.innerHTML = '<option value="">Sem tipo</option>' + (data.types || []).map((type) => `<option value="${type.id}">${type.name}</option>`).join('');
            select.value = selectedId;
        })
        .catch(() => {});
}

function uploadUserAvatar(userId, file) {
    const formData = new FormData();
    formData.append('user_id', userId);
    formData.append('avatar', file);
    return fetch('api_users.php?action=upload_avatar', {
        method: 'POST',
        body: formData
    })
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            return data;
        });
}

function previewUserAvatar(input) {
    const preview = document.getElementById('userAvatarPreview');
    if (!preview) return;
    const file = input && input.files && input.files[0];
    if (!file) {
        preview.src = '';
        preview.classList.add('hidden');
        return;
    }
    const reader = new FileReader();
    reader.onload = function (e) {
        preview.src = e.target.result;
        preview.classList.remove('hidden');
    };
    reader.readAsDataURL(file);
}

function saveUser() {
    const id = document.getElementById('userId').value;
    const payload = {
        id: id || undefined,
        name: document.getElementById('userName').value.trim(),
        email: document.getElementById('userEmail').value.trim(),
        user_type_id: document.getElementById('userType').value || null,
        status: document.getElementById('userStatus').value,
        password: document.getElementById('userPassword').value.trim(),
        phone: document.getElementById('userPhone').value.trim(),
        whatsapp: document.getElementById('userWhatsapp').value.trim(),
        signature_html: document.getElementById('userSignature').value.trim()
    };

    if (!payload.name || !payload.email) {
        showNotification('Nome e email sao obrigatorios', 'error');
        return;
    }

    const action = id ? 'update' : 'create';
    fetch(`api_users.php?action=${action}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            if (data.temp_password) {
                Swal.fire({
                    title: 'Senha Temporária Gerada!',
                    html: `A senha de acesso do usuário é: <br><br><strong class="text-brand-500 font-mono text-xl select-all px-4 py-2 bg-slate-50 border border-slate-100 rounded-lg inline-block">${data.temp_password}</strong>`,
                    icon: 'success',
                    confirmButtonText: '<i class="fas fa-copy mr-2"></i>Copiar e Fechar',
                    confirmButtonColor: '#2563eb',
                }).then(() => {
                    navigator.clipboard.writeText(data.temp_password);
                    showNotification('Senha copiada!', 'success');
                });
            }
            const avatarFile = document.getElementById('userAvatar').files[0];
            const savedUserId = data.user_id || id;
            const finalizeSave = () => {
                showNotification('Usuario salvo', 'success');
                closeUserModal();
                loadUsers();
            };
            if (avatarFile && savedUserId) {
                uploadUserAvatar(savedUserId, avatarFile)
                    .then(() => finalizeSave())
                    .catch((err) => showNotification('Erro ao enviar avatar: ' + err.message, 'error'));
            } else {
                finalizeSave();
            }
        })
        .catch((err) => showNotification('Erro ao salvar usuario: ' + err.message, 'error'));
}

function editUser(id) {
    fetch('api_users.php?action=list')
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            const user = (data.users || []).find((row) => row.id == id);
            if (!user) return;
            document.getElementById('userId').value = user.id;
            document.getElementById('userName').value = user.name;
            document.getElementById('userEmail').value = user.email;
            document.getElementById('userStatus').value = user.status;
            document.getElementById('userPhone').value = user.phone || '';
            document.getElementById('userWhatsapp').value = user.whatsapp || '';
            document.getElementById('userPassword').value = '';
            document.getElementById('userSignature').value = user.signature_html || '';
            const avatarPreview = document.getElementById('userAvatarPreview');
            const avatarInput = document.getElementById('userAvatar');
            if (avatarInput) avatarInput.value = '';
            if (avatarPreview) {
                if (user.avatar_url) {
                    avatarPreview.src = user.avatar_url;
                    avatarPreview.classList.remove('hidden');
                } else {
                    avatarPreview.src = '';
                    avatarPreview.classList.add('hidden');
                }
            }
            populateUserTypesSelect(user.user_type_id || '');
            document.getElementById('userModal').classList.remove('hidden');
            document.getElementById('userModal').classList.add('flex');
        })
        .catch((err) => showNotification('Erro ao editar usuario: ' + err.message, 'error'));
}

function toggleUserStatus(id, status) {
    fetch('api_users.php?action=toggle_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, status })
    })
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            showNotification('Status atualizado', 'success');
            loadUsers();
        })
        .catch((err) => showNotification('Erro: ' + err.message, 'error'));
}

function resetUserPassword(id) {
    Swal.fire({
        title: 'Resetar Senha?',
        text: 'Uma nova senha temporária será gerada para este usuário.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sim, resetar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#64748b',
        customClass: {
            confirmButton: 'rounded-xl font-semibold text-sm px-4 py-2',
            cancelButton: 'rounded-xl font-semibold text-sm px-4 py-2'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('api_users.php?action=reset_password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            })
                .then((res) => res.json())
                .then((data) => {
                    if (!data.success) throw new Error(data.message || 'Erro');
                    Swal.fire({
                        title: 'Nova Senha Temporária!',
                        html: `A nova senha gerada é: <br><br><strong class="text-brand-500 font-mono text-xl select-all px-4 py-2 bg-slate-50 border border-slate-100 rounded-lg inline-block">${data.temp_password}</strong>`,
                        icon: 'success',
                        confirmButtonText: '<i class="fas fa-copy mr-2"></i>Copiar e Fechar',
                        confirmButtonColor: '#2563eb'
                    }).then(() => {
                        navigator.clipboard.writeText(data.temp_password);
                        showNotification('Senha copiada!', 'success');
                    });
                })
                .catch((err) => showNotification('Erro: ' + err.message, 'error'));
        }
    });
}

function deleteUser(id) {
    Swal.fire({
        title: 'Excluir Usuário?',
        text: 'Esta ação não poderá ser desfeita!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sim, excluir',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('api_users.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            })
                .then((res) => res.json())
                .then((data) => {
                    if (!data.success) throw new Error(data.message || 'Erro');
                    showNotification('Usuário removido', 'success');
                    loadUsers();
                })
                .catch((err) => showNotification('Erro: ' + err.message, 'error'));
        }
    });
}

function editClientPermissions(userId) {
    Swal.fire({
        title: 'Permissões de Clientes',
        html: `
            <div class="text-left space-y-3 text-sm text-slate-600">
                <p>A edição personalizada de permissões de clientes estará disponível em breve.</p>
                <p class="font-bold text-slate-800">Por padrão, os clientes podem:</p>
                <ul class="list-disc pl-5 space-y-1 font-semibold text-slate-500">
                    <li>Visualizar seus próprios projetos</li>
                    <li>Ver faturas e pagamentos</li>
                    <li>Abrir tickets de suporte</li>
                    <li>Baixar documentos</li>
                    <li>Atualizar perfil</li>
                </ul>
            </div>
        `,
        icon: 'info',
        confirmButtonText: 'Entendido',
        confirmButtonColor: '#2563eb'
    });
}

function openUserTypeModal() {
    document.getElementById('userTypeId').value = '';
    document.getElementById('userTypeName').value = '';
    document.getElementById('userTypeSlug').value = '';
    document.getElementById('userTypeDescription').value = '';
    document.getElementById('userTypeActive').checked = true;
    renderPermissionsGrid([]);
    document.getElementById('userTypeModal').classList.remove('hidden');
    document.getElementById('userTypeModal').classList.add('flex');
}

function closeUserTypeModal() {
    document.getElementById('userTypeModal').classList.add('hidden');
    document.getElementById('userTypeModal').classList.remove('flex');
}

function renderPermissionsGrid(selected) {
    const container = document.getElementById('userTypePermissions');
    let selectedArray = [];
    if (Array.isArray(selected)) {
        selectedArray = selected;
    } else if (selected && typeof selected === 'object') {
        selectedArray = Object.keys(selected).filter(key => selected[key] === true);
    }
    
    container.innerHTML = userPermissionsList.map((perm) => {
        const checked = selectedArray.includes(perm.key) ? 'checked' : '';
        return `<label class="flex items-center gap-2"><input type="checkbox" value="${perm.key}" ${checked}> ${perm.label}</label>`;
    }).join('');
}

function editUserType(id) {
    fetch('api_users.php?action=list_types')
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            const type = (data.types || []).find((row) => row.id == id);
            if (!type) return;
            document.getElementById('userTypeId').value = type.id;
            document.getElementById('userTypeName').value = type.name;
            document.getElementById('userTypeSlug').value = type.slug;
            document.getElementById('userTypeDescription').value = type.description || '';
            document.getElementById('userTypeActive').checked = type.is_active == 1;
            const perms = type.permissions_json ? JSON.parse(type.permissions_json) : [];
            renderPermissionsGrid(perms);
            document.getElementById('userTypeModal').classList.remove('hidden');
            document.getElementById('userTypeModal').classList.add('flex');
        })
        .catch((err) => showNotification('Erro ao editar tipo: ' + err.message, 'error'));
}

function saveUserType() {
    const id = document.getElementById('userTypeId').value || null;
    const name = document.getElementById('userTypeName').value.trim();
    const slug = document.getElementById('userTypeSlug').value.trim();
    const description = document.getElementById('userTypeDescription').value.trim();
    const isActive = document.getElementById('userTypeActive').checked;
    const selected = Array.from(document.querySelectorAll('#userTypePermissions input:checked')).map((el) => el.value);

    if (!name) {
        showNotification('Nome obrigatorio', 'error');
        return;
    }

    fetch('api_users.php?action=save_type', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            id, name, slug, description, 
            permissions: selected, 
            permissions_json: JSON.stringify(selected),
            is_active: isActive 
        })
    })
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            showNotification('Tipo salvo', 'success');
            closeUserTypeModal();
            loadUserTypes();
        })
        .catch((err) => showNotification('Erro: ' + err.message, 'error'));
}

function deleteUserType(id) {
    Swal.fire({
        title: 'Excluir Tipo?',
        text: 'Esta ação não poderá ser desfeita e pode afetar usuários vinculados!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sim, excluir',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('api_users.php?action=delete_type', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            })
                .then((res) => res.json())
                .then((data) => {
                    if (!data.success) throw new Error(data.message || 'Erro');
                    showNotification('Tipo de usuário removido', 'success');
                    loadUserTypes();
                })
                .catch((err) => showNotification('Erro: ' + err.message, 'error'));
        }
    });
}

function showNotification(message, type) {
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });
    Toast.fire({
        icon: type === 'success' ? 'success' : 'error',
        title: message
    });
}

document.addEventListener('DOMContentLoaded', () => {
    showUserTab('usuarios');
});
</script>
<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

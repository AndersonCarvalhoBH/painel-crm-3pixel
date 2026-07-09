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
    <header class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Usuarios</h1>
                <p class="text-sm text-gray-500 mt-1">Gerencie equipe, perfis e permissoes</p>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="openUserModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                    <i class="fas fa-user-plus mr-2"></i>Novo Usuario
                </button>
                <button onclick="openUserTypeModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm font-medium">
                    <i class="fas fa-layer-group mr-2"></i>Novo Tipo
                </button>
            </div>
        </div>
    </header>

    <div class="p-8 space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-4">
            <div class="flex items-center gap-2">
                <button class="user-tab px-4 py-2 rounded-lg text-sm font-medium bg-blue-600 text-white" data-tab="usuarios" onclick="showUserTab('usuarios')">Usuarios</button>
                <button class="user-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700" data-tab="tipos" onclick="showUserTab('tipos')">Tipos de usuario</button>
            </div>
        </div>

        <div id="userTab-usuarios" class="bg-white rounded-xl border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Equipe</h3>
                    <p class="text-sm text-gray-500">Perfis internos com acesso ao painel</p>
                </div>
                <button onclick="loadUsers()" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm">
                    <i class="fas fa-sync-alt mr-2"></i>Atualizar
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Nome</th>
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Email</th>
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Tipo</th>
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Atualizado</th>
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Acoes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200" id="usersTableBody">
                        <tr>
                            <td colspan="7" class="py-6 text-center text-gray-500">Carregando...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="userTab-tipos" class="bg-white rounded-xl border border-gray-200 p-6 hidden">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Tipos de usuario</h3>
                    <p class="text-sm text-gray-500">Perfis com permissoes pre-definidas</p>
                </div>
                <button onclick="loadUserTypes()" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm">
                    <i class="fas fa-sync-alt mr-2"></i>Atualizar
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Nome</th>
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Slug</th>
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Ativo</th>
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Acoes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200" id="userTypesTableBody">
                        <tr>
                            <td colspan="4" class="py-6 text-center text-gray-500">Carregando...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="userModal" class="fixed inset-0 bg-black bg-opacity-40 hidden items-start justify-center z-50 overflow-y-auto">
        <div class="bg-white w-full max-w-2xl mx-4 my-8 rounded-xl shadow-2xl">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-900">Usuario</h2>
                <button onclick="closeUserModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <input type="hidden" id="userId">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nome</label>
                        <input type="text" id="userName" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" id="userEmail" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tipo</label>
                        <select id="userType" class="w-full px-4 py-2 border border-gray-300 rounded-lg"></select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select id="userStatus" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="active">Ativo</option>
                            <option value="inactive">Inativo</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Telefone</label>
                        <input type="text" id="userPhone" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="(00) 0000-0000">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">WhatsApp</label>
                        <input type="text" id="userWhatsapp" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="5500999999999">
                    </div>
                    <div class="md:col-span-2" id="userPasswordWrapper">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Senha (opcional)</label>
                        <input type="text" id="userPassword" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Gerada automaticamente se vazio">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Avatar</label>
                        <input type="file" id="userAvatar" accept="image/*" class="w-full px-4 py-2 border border-gray-300 rounded-lg" onchange="previewUserAvatar(this)">
                        <div class="flex items-center gap-3 mt-3">
                            <img id="userAvatarPreview" src="" alt="Avatar" class="w-14 h-14 rounded-full object-cover hidden">
                            <span class="text-xs text-gray-500">JPG, PNG ou WEBP ate 2MB</span>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Assinatura (HTML)</label>
                        <textarea id="userSignature" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="<strong>Equipe 3 Pixel</strong><br>suporte@..."></textarea>
                        <p class="text-xs text-gray-500 mt-2">Usada em respostas e emails internos quando configurado.</p>
                    </div>

                </div>
            </div>
            <div class="border-t border-gray-200 px-6 py-4 flex items-center justify-end gap-2">
                <button onclick="saveUser()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">Salvar</button>
            </div>
        </div>
    </div>

    <div id="userTypeModal" class="fixed inset-0 bg-black bg-opacity-40 hidden items-start justify-center z-50 overflow-y-auto">
        <div class="bg-white w-full max-w-2xl mx-4 my-8 rounded-xl shadow-2xl">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-900">Tipo de usuario</h2>
                <button onclick="closeUserTypeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <input type="hidden" id="userTypeId">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Nome</label>
                    <input type="text" id="userTypeName" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Slug</label>
                    <input type="text" id="userTypeSlug" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="ex: financeiro">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Descricao</label>
                    <input type="text" id="userTypeDescription" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Permissoes</label>
                    <div id="userTypePermissions" class="grid grid-cols-2 gap-2 text-sm"></div>
                </div>
                <div class="flex items-center gap-2">
                    <input type="checkbox" id="userTypeActive" checked>
                    <label for="userTypeActive" class="text-sm text-gray-700">Ativo</label>
                </div>
            </div>
            <div class="border-t border-gray-200 px-6 py-4 flex items-center justify-end gap-2">
                <button onclick="saveUserType()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">Salvar</button>
            </div>
        </div>
    </div>
</div>

<script>
const userPermissionsList = [
    { key: 'dashboard', label: 'Dashboard' },
    { key: 'clientes', label: 'Clientes' },
    { key: 'planos', label: 'Planos' },
    { key: 'assinaturas', label: 'Assinaturas' },
    { key: 'hospedagem', label: 'Hospedagem' },
    { key: 'financeiro', label: 'Financeiro' },
    { key: 'integracoes', label: 'Integracoes' },
    { key: 'backup', label: 'Backup' },
    { key: 'logs', label: 'Logs' },
    { key: 'emails', label: 'E-mails' },
    { key: 'chamados', label: 'Chamados' },
    { key: 'configuracoes', label: 'Configuracoes' },
    { key: 'usuarios', label: 'Usuarios' }
];

function showUserTab(tab) {
    const tabs = ['usuarios','tipos'];
    tabs.forEach((key) => {
        const panel = document.getElementById('userTab-' + key);
        const btn = document.querySelector(`.user-tab[data-tab="${key}"]`);
        if (panel) panel.classList.toggle('hidden', key !== tab);
        if (btn) {
            if (key === tab) {
                btn.classList.remove('bg-gray-100', 'text-gray-700');
                btn.classList.add('bg-blue-600', 'text-white');
            } else {
                btn.classList.add('bg-gray-100', 'text-gray-700');
                btn.classList.remove('bg-blue-600', 'text-white');
            }
        }
    });
    if (tab === 'usuarios') loadUsers();
    if (tab === 'tipos') loadUserTypes();
}

function loadUsers() {
    const body = document.getElementById('usersTableBody');
    if (body) {
        body.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Carregando...</td></tr>';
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
                    body.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-gray-500">Nenhum usuario cadastrado</td></tr>';
                    return;
                }
                
                body.innerHTML = rows.map((user) => {
                    const statusLabel = user.status === 'active' ? 'Ativo' : 'Inativo';
                    const roleLabel = user.role === 'client' ? 'Cliente' : 'Admin';
                    const roleBadge = user.role === 'client' 
                        ? '<span class="px-2 py-1 bg-indigo-100 text-indigo-700 rounded-full text-xs font-medium ml-2">Cliente</span>'
                        : '<span class="px-2 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-medium ml-2">Admin</span>';
                    const clientInfo = user.client_name ? `<div class="text-xs text-gray-500 mt-1">Cliente: ${user.client_name}</div>` : '';
                    
                    return `
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 ${user.role === 'client' ? 'bg-indigo-100' : 'bg-blue-100'} rounded-full flex items-center justify-center mr-3">
                                        <i class="fas fa-user ${user.role === 'client' ? 'text-indigo-600' : 'text-blue-600'} text-sm"></i>
                                    </div>
                                    <div>
                                        <div class="flex items-center">
                                            <span class="font-medium text-gray-900">${user.name || '-'}</span>
                                            ${roleBadge}
                                        </div>
                                        ${clientInfo}
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-gray-700">${user.email || '-'}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-medium">
                                    ${user.type_name || 'Sem tipo'}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 ${user.status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'} rounded-full text-xs font-medium">
                                    ${statusLabel}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-sm text-gray-500">${user.updated_at || '-'}</td>
                            <td class="py-3 px-4">
                                <div class="flex flex-wrap gap-2">
                                    <button class="px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 text-xs font-medium" onclick="editUser(${user.id})">
                                        <i class="fas fa-edit mr-1"></i>Editar
                                    </button>
                                    ${user.role === 'client' ? `
                                    <button class="px-3 py-1.5 bg-indigo-100 text-indigo-700 rounded-lg hover:bg-indigo-200 text-xs font-medium" onclick="editClientPermissions(${user.id})">
                                        <i class="fas fa-shield-alt mr-1"></i>Permissoes
                                    </button>
                                    ` : ''}
                                    <button class="px-3 py-1.5 bg-purple-100 text-purple-700 rounded-lg hover:bg-purple-200 text-xs font-medium" onclick="resetUserPassword(${user.id})">
                                        <i class="fas fa-key mr-1"></i>Resetar
                                    </button>
                                    <button class="px-3 py-1.5 ${user.status === 'active' ? 'bg-yellow-100 text-yellow-700 hover:bg-yellow-200' : 'bg-green-100 text-green-700 hover:bg-green-200'} rounded-lg text-xs font-medium" onclick="toggleUserStatus(${user.id}, '${user.status === 'active' ? 'inactive' : 'active'}')">
                                        <i class="fas fa-${user.status === 'active' ? 'pause' : 'play'} mr-1"></i>${user.status === 'active' ? 'Desativar' : 'Ativar'}
                                    </button>
                                    <button class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 text-xs font-medium" onclick="deleteUser(${user.id})">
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
                    body.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-red-500"><i class="fas fa-exclamation-triangle mr-2"></i>Erro JSON: ' + e.message + '</td></tr>';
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
                body.innerHTML = '<tr><td colspan="4" class="py-6 text-center text-gray-500">Nenhum tipo</td></tr>';
                return;
            }
            body.innerHTML = rows.map((row) => `\n<tr>\n<td class="py-3 px-4">${row.name}</td>\n<td class="py-3 px-4">${row.slug}</td>\n<td class="py-3 px-4">${row.is_active == 1 ? 'Sim' : 'Nao'}</td>\n<td class="py-3 px-4 flex gap-2">\n<button class="px-3 py-1 bg-gray-100 rounded" onclick="editUserType(${row.id})">Editar</button>\n<button class="px-3 py-1 bg-gray-200 rounded" onclick="deleteUserType(${row.id})">Excluir</button>\n</td>\n</tr>`).join('');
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
                alert('Senha temporaria: ' + data.temp_password);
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
    if (!confirm('Deseja resetar a senha deste usuario?')) return;
    fetch('api_users.php?action=reset_password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
    })
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            alert('Nova senha temporaria: ' + data.temp_password);
        })
        .catch((err) => showNotification('Erro: ' + err.message, 'error'));
}

function deleteUser(id) {
    if (!confirm('Deseja excluir este usuario?')) return;
    fetch('api_users.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
    })
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            showNotification('Usuario removido', 'success');
            loadUsers();
        })
        .catch((err) => showNotification('Erro: ' + err.message, 'error'));
}

function editClientPermissions(userId) {
    alert('Funcionalidade de edicao de permissoes de clientes sera implementada em breve.\n\nPor enquanto, as permissoes dos clientes sao:\n- Visualizar seus proprios projetos\n- Ver faturas e pagamentos\n- Abrir tickets de suporte\n- Baixar documentos\n- Atualizar perfil');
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
    if (!confirm('Deseja excluir este tipo?')) return;
    fetch('api_users.php?action=delete_type', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
    })
        .then((res) => res.json())
        .then((data) => {
            if (!data.success) throw new Error(data.message || 'Erro');
            showNotification('Tipo removido', 'success');
            loadUserTypes();
        })
        .catch((err) => showNotification('Erro: ' + err.message, 'error'));
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-4 rounded-lg shadow-lg z-50 ${
        type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
    }`;
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
            <span>${message}</span>
        </div>
    `;
    document.body.appendChild(notification);
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

document.addEventListener('DOMContentLoaded', () => {
    showUserTab('usuarios');
});
</script>
<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

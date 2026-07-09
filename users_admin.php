<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

// Check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check permissions
if (!userHasPermission('usuarios')) {
    header('Location: admin.php');
    exit;
}

// Page settings
$pageTitle = 'Usuários e Permissões';
$activeMenu = 'usuarios';

include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Usuários Section -->
<div id="section-usuarios" class="section-content">
    <header class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Usuários</h1>
                <p class="text-sm text-gray-500 mt-1">Gerencie equipe, perfis e permissões</p>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="openUserModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                    <i class="fas fa-user-plus mr-2"></i>Novo Usuário
                </button>
                <button onclick="openUserTypeModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm font-medium">
                    <i class="fas fa-layer-group mr-2"></i>Novo Tipo
                </button>
            </div>
        </div>
    </header>

    <div class="p-8 space-y-6">
        <!-- Tabs -->
        <div class="bg-white rounded-xl border border-gray-200 p-4">
            <div class="flex items-center gap-2">
                <button class="user-tab px-4 py-2 rounded-lg text-sm font-medium bg-blue-600 text-white" data-tab="usuarios" onclick="showUserTab('usuarios')">Usuários</button>
                <button class="user-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700" data-tab="tipos" onclick="showUserTab('tipos')">Tipos de usuário</button>
            </div>
        </div>

        <!-- Tab: Usuários -->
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
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200" id="usersTableBody">
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-500">Carregando...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab: Tipos de Usuário -->
        <div id="userTab-tipos" class="bg-white rounded-xl border border-gray-200 p-6 hidden">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Tipos de usuário</h3>
                    <p class="text-sm text-gray-500">Perfis com permissões pré-definidas</p>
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
                            <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Ações</th>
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

    <!-- Modal: Novo/Editar Usuário -->
    <div id="userModal" class="fixed inset-0 bg-black bg-opacity-40 hidden items-start justify-center z-50 overflow-y-auto">
        <div class="bg-white w-full max-w-2xl mx-4 my-8 rounded-xl shadow-2xl">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-900">Usuário</h2>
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
                    <div class="md:col-span-2" id="userPasswordWrapper">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Senha (opcional)</label>
                        <input type="text" id="userPassword" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Gerada automaticamente se vazio">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Avatar</label>
                        <input type="file" id="userAvatar" accept="image/*" class="w-full px-4 py-2 border border-gray-300 rounded-lg" onchange="previewUserAvatar(this)">
                        <div class="flex items-center gap-3 mt-3">
                            <img id="userAvatarPreview" src="" alt="Avatar" class="w-14 h-14 rounded-full object-cover hidden">
                            <span class="text-xs text-gray-500">JPG, PNG ou WEBP até 2MB</span>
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

    <!-- Modal: Novo/Editar Tipo de Usuário -->
    <div id="userTypeModal" class="fixed inset-0 bg-black bg-opacity-40 hidden items-start justify-center z-50 overflow-y-auto">
        <div class="bg-white w-full max-w-2xl mx-4 my-8 rounded-xl shadow-2xl">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-900">Tipo de usuário</h2>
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
                    <label class="block text-sm font-medium text-gray-700 mb-2">Descrição</label>
                    <input type="text" id="userTypeDescription" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Permissões</label>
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
    // Navegação entre tabs
function showUserTab(tab) {
        const tabs = ['usuarios','tipos'];
        tabs.forEach((key) => {
            const panel = document.getElementById('userTab-' + key);
            const button = document.querySelector('.user-tab[data-tab="' + key + '"]');
            if (key === tab) {
                panel?.classList.remove('hidden');
                button?.classList.remove('bg-gray-100', 'text-gray-700');
                button?.classList.add('bg-blue-600', 'text-white');
            } else {
                panel?.classList.add('hidden');
                button?.classList.remove('bg-blue-600', 'text-white');
                button?.classList.add('bg-gray-100', 'text-gray-700');
            }
        });
        
        // Carregar dados
        if (tab === 'usuarios' && typeof loadUsers === 'function') {
            loadUsers();
        }
        if (tab === 'tipos' && typeof loadUserTypes === 'function') {
            loadUserTypes();
        }
    }

    // Carregar ao iniciar
    window.addEventListener('DOMContentLoaded', function() {
        showUserTab('usuarios');
    });
</script>

<!-- Incluir scripts da API se ainda não estiverem incluídos -->
<script src="api_users.php?get_js=1"></script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

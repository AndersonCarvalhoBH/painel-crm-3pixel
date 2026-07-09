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
if (!userHasPermission('hospedagem')) {
    header('Location: admin.php');
    exit;
}

// Page settings
$pageTitle = 'Hospedagem';
$activeMenu = 'hospedagem';

include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Hospedagem Section -->
<div id="section-hospedagem" class="section-content">
    <header class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Hospedagem</h1>
                <p class="text-sm text-gray-500 mt-1">Contas importadas do WHM e vínculos com projetos</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="openCreateHostingModal()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm font-medium">
                    <i class="fas fa-plus mr-2"></i>Criar Hospedagem
                </button>
                <button onclick="importHospedagem()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                    <i class="fas fa-cloud-download-alt mr-2"></i>Importar do WHM
                </button>
                <button onclick="loadHospedagem()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium">
                    <i class="fas fa-sync-alt mr-2"></i>Atualizar
                </button>
            </div>
        </div>
    </header>

    <div class="p-8">
        <!-- Métricas -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs text-gray-500 uppercase font-medium">Total</p>
                <p class="text-2xl font-bold text-gray-900 mt-2" id="hostingTotal">0</p>
                <p class="text-xs text-gray-400 mt-1">contas no WHM</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs text-gray-500 uppercase font-medium">Ativas</p>
                <p class="text-2xl font-bold text-green-600 mt-2" id="hostingActive">0</p>
                <p class="text-xs text-gray-400 mt-1">não suspensas</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs text-gray-500 uppercase font-medium">Suspensas</p>
                <p class="text-2xl font-bold text-red-600 mt-2" id="hostingSuspended">0</p>
                <p class="text-xs text-gray-400 mt-1">com bloqueio</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs text-gray-500 uppercase font-medium">Vinculadas</p>
                <p class="text-2xl font-bold text-indigo-600 mt-2" id="hostingLinked">0</p>
                <p class="text-xs text-gray-400 mt-1">com projeto</p>
            </div>
            <div class="bg-gradient-to-br from-blue-600 to-blue-700 rounded-xl border border-blue-700 p-5 text-white">
                <p class="text-xs uppercase font-medium opacity-90">Limites cPanel</p>
                <p class="text-2xl font-bold mt-2" id="cpanelLimitsDisplay">-</p>
                <p class="text-xs opacity-75 mt-1" id="cpanelLimitsText">Carregando...</p>
            </div>
        </div>

        <!-- Tabela de Contas -->
        <div class="bg-white rounded-xl border border-gray-200 p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Lista de Contas</h3>
                    <p class="text-sm text-gray-500">Importadas do WHM e associadas aos projetos</p>
                </div>
                <div class="flex flex-col md:flex-row gap-3">
                    <input id="hostingSearch" type="text" placeholder="Buscar por usuário, domínio ou email" class="px-3 py-2 border border-gray-300 rounded-lg text-sm w-full md:w-64">
                    <select id="hostingStatus" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="">Todos</option>
                        <option value="active">Ativos</option>
                        <option value="suspended">Suspensos</option>
                    </select>
                    <button onclick="loadHospedagem()" class="px-4 py-2 bg-gray-900 text-white rounded-lg hover:bg-black transition text-sm font-medium">Filtrar</button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                            <th class="py-3">Usuário</th>
                            <th class="py-3">Domínio</th>
                            <th class="py-3">Plano</th>
                            <th class="py-3">Disco</th>
                            <th class="py-3">Status</th>
                            <th class="py-3">Projeto</th>
                            <th class="py-3">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="hostingTableBody" class="divide-y divide-gray-200">
                        <tr>
                            <td colspan="7" class="py-6 text-center text-gray-500">Carregando...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Criar Hospedagem -->
    <div id="createHostingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 overflow-y-auto">
        <div class="bg-white w-full max-w-2xl mx-4 my-8 rounded-xl shadow-2xl">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-900">Criar Conta cPanel</h2>
                <button onclick="closeCreateHostingModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form id="createHostingForm" class="p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cliente *</label>
                        <select id="hostingClientId" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="">Selecione um cliente</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Usuário cPanel *</label>
                        <input type="text" id="hostingUsername" required maxlength="16" pattern="[a-z0-9]+" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="usuario123">
                        <p class="text-xs text-gray-500 mt-1">Apenas letras minúsculas e números, máx 16 caracteres</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Domínio *</label>
                        <input type="text" id="hostingDomain" required class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="exemplo.com.br">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Senha</label>
                        <input type="text" id="hostingPassword" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Gerada automaticamente se vazio">
                        <p class="text-xs text-gray-500 mt-1">Deixe vazio para gerar automaticamente</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Plano/Pacote *</label>
                        <select id="hostingPlan" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="">Carregando...</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email de Contato</label>
                        <input type="email" id="hostingEmail" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="contato@exemplo.com.br">
                        <p class="text-xs text-gray-500 mt-1">Email do cliente será usado se vazio</p>
                    </div>
                </div>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex items-start gap-3">
                        <i class="fas fa-info-circle text-blue-600 mt-0.5"></i>
                        <div class="text-sm text-blue-800">
                            <p class="font-semibold mb-1">Informações importantes:</p>
                            <ul class="list-disc list-inside space-y-1 text-xs">
                                <li>A conta será criada no servidor WHM configurado</li>
                                <li>O cliente será automaticamente vinculado à conta</li>
                                <li>As credenciais serão exibidas após a criação</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </form>
            <div class="border-t border-gray-200 px-6 py-4 flex items-center justify-between">
                <button type="button" onclick="closeCreateHostingModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm font-medium">
                    Cancelar
                </button>
                <button type="button" onclick="submitCreateHosting()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium">
                    <i class="fas fa-check mr-2"></i>Criar Conta
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Carregar dados ao iniciar a página
    window.addEventListener('DOMContentLoaded', function() {
        if (typeof loadHospedagem === 'function') {
            loadHospedagem();
        }
    });
</script>

<!-- Incluir scripts da API se ainda não estiverem incluídos -->
<script src="api_hosting.php?get_js=1"></script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

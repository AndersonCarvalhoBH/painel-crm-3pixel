<?php
// todos_clientes.php - Página independente de Gestão de Clientes
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

if (!userHasPermission('clientes')) {
    header('Location: admin.php');
    exit;
}

$activeMenu = 'clientes'; // Para destacar no menu (mesmo que o link aponte para admin.php, vamos tentar enganar o layout)
$pageTitle = 'Todos os Clientes';

// Include Layout Start
include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Conteúdo da Página -->
<div class="w-full">
    <header class="bg-white border-b border-gray-200 px-4 md:px-8 py-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h1 class="text-xl md:text-2xl font-bold text-gray-900">Clientes</h1>
                <p class="text-xs md:text-sm text-gray-500 mt-0.5">Gerencie sua base de clientes e leads</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button onclick="window.showModalNovoCliente()" class="px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-xs md:text-sm font-medium flex items-center shadow-lg shadow-blue-500/30">
                    <i class="fas fa-plus mr-1.5"></i>Novo Cliente
                </button>
            </div>
        </div>
    </header>

    <div class="p-4 md:p-8 space-y-6">
        <!-- Cards de Métricas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm font-medium text-gray-500">Total de Clientes</p>
                    <span class="p-2 bg-blue-50 text-blue-600 rounded-lg"><i class="fas fa-users"></i></span>
                </div>
                <p class="text-2xl font-bold text-gray-900" id="statTotal">--</p>
            </div>
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm font-medium text-gray-500">Assinatura Ativa</p>
                    <span class="p-2 bg-emerald-50 text-emerald-600 rounded-lg"><i class="fas fa-check-circle"></i></span>
                </div>
                <p class="text-2xl font-bold text-emerald-600" id="statActive">--</p>
            </div>
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm font-medium text-gray-500">Inadimplentes</p>
                    <span class="p-2 bg-red-50 text-red-600 rounded-lg"><i class="fas fa-exclamation-circle"></i></span>
                </div>
                <p class="text-2xl font-bold text-red-600" id="statOverdue">--</p>
            </div>
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm font-medium text-gray-500">Novos (Mês)</p>
                    <span class="p-2 bg-purple-50 text-purple-600 rounded-lg"><i class="fas fa-star"></i></span>
                </div>
                <p class="text-2xl font-bold text-purple-600" id="statNew">--</p>
            </div>
        </div>

        <!-- Filtros e Busca -->
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Buscar</label>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="filterSearch" placeholder="Nome, E-mail, CPF/CNPJ..." 
                               class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Status</label>
                    <select id="filterStatus" class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:border-blue-500 outline-none bg-white">
                        <option value="">Todos</option>
                        <option value="subscription_active">Assinatura Ativa</option>
                        <option value="subscription_cancelled">Assinatura Cancelada</option>
                        <option value="avulso">Avulso</option>
                        <option value="suspended">Suspenso</option>
                        <option value="overdue">Inadimplente</option>
                    </select>
                </div>
                <div>
                     <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Origem</label>
                     <select id="filterOrigin" class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:border-blue-500 outline-none bg-white">
                        <option value="">Todas</option>
                        <option value="asaas">Asaas</option>
                        <option value="manual">Manual</option>
                        <option value="whm">WHM</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Tabela de Clientes -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Cliente</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Contato</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Origem</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="clientsTableBody" class="divide-y divide-gray-100">
                        <tr>
                            <td colspan="5" class="py-12 text-center text-gray-500">
                                <i class="fas fa-circle-notch fa-spin text-3xl mb-3 text-blue-500"></i>
                                <p>Carregando clientes...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <!-- Paginação simples -->
            <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between text-sm text-gray-500 bg-gray-50">
                <span id="showingText">Mostrando 0 clientes</span>
            </div>
        </div>
    </div>
</div>

<!-- Scripts e Footer -->
<?php 
include __DIR__ . '/modal_novo_cliente.php';
// Include Layout End (contém scripts globais e fechamento do body)
include __DIR__ . '/partials/admin_layout_end.php'; 
?>

<!-- Script Específico da Página -->
<script>
    (function() {
        // Estado Global local
        let allClients = [];

        // Inicializar
        loadClients();

        // Listeners de filtro
        const filterSearch = document.getElementById('filterSearch');
        const filterStatus = document.getElementById('filterStatus');
        const filterOrigin = document.getElementById('filterOrigin');

        if(filterSearch) filterSearch.addEventListener('input', applyFilters);
        if(filterStatus) filterStatus.addEventListener('change', applyFilters);
        if(filterOrigin) filterOrigin.addEventListener('change', applyFilters);

        async function loadClients() {
            try {
                // Usando a API existente (certifique-se que o caminho está correto)
                const response = await fetch('api_clients.php?action=list');
                const data = await response.json();

                if (data.success) {
                    allClients = data.clients;
                    updateStats(allClients);
                    applyFilters();
                } else {
                    Swal.fire('Erro', 'Falha ao carregar clientes: ' + (data.message || 'Erro desconhecido'), 'error');
                }
            } catch (error) {
                console.error(error);
                Swal.fire('Erro', 'Erro de conexão ao carregar clientes.', 'error');
            }
        }

        function updateStats(clients) {
            const statTotal = document.getElementById('statTotal');
            if(statTotal) {
                statTotal.innerText = clients.length;
                document.getElementById('statActive').innerText = clients.filter(c => c.situacao_key === 'subscription_active').length;
                document.getElementById('statOverdue').innerText = clients.filter(c => c.situacao_key === 'overdue').length;
                
                const now = new Date();
                const thirtyDaysAgo = new Date();
                thirtyDaysAgo.setDate(now.getDate() - 30);
                
                const newClients = clients.filter(c => {
                    if(!c.created_at) return false;
                    return new Date(c.created_at) >= thirtyDaysAgo;
                });
                document.getElementById('statNew').innerText = newClients.length;
            }
        }

        function applyFilters() {
            const search = document.getElementById('filterSearch').value.toLowerCase();
            const status = document.getElementById('filterStatus').value;
            const origin = document.getElementById('filterOrigin').value;

            const filtered = allClients.filter(client => {
                const matchesSearch = (client.name || '').toLowerCase().includes(search) || 
                                      (client.email || '').toLowerCase().includes(search) ||
                                      (client.cpf_cnpj || '').includes(search);
                const matchesStatus = status ? client.situacao_key === status : true;
                const matchesOrigin = origin ? (client.origin || 'manual') === origin : true;

                return matchesSearch && matchesStatus && matchesOrigin;
            });

            renderTable(filtered);
        }

        function renderTable(clients) {
            const tbody = document.getElementById('clientsTableBody');
            if(!tbody) return;

            document.getElementById('showingText').innerText = `Mostrando ${clients.length} clientes`;

            if (clients.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="py-12 text-center text-gray-500">
                            <i class="fas fa-inbox text-4xl mb-3 text-gray-300"></i>
                            <p>Nenhum cliente encontrado.</p>
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = clients.map(client => `
                <tr onclick="window.location.href='ficha_cliente?id=${client.id}'" class="cursor-pointer hover:bg-blue-50 transition duration-150 group border-b border-gray-100 last:border-0 relative">
                    <td class="px-6 py-4">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-sm mr-3">
                                ${client.name.substring(0,2).toUpperCase()}
                            </div>
                            <div>
                                <div class="font-medium text-gray-900">${client.name}</div>
                                <div class="text-xs text-gray-500">${client.cpf_cnpj || 'Sem CPF/CNPJ'}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm text-gray-600">
                            <div class="flex items-center gap-2 mb-1">
                                <i class="fas fa-envelope w-4 text-center text-gray-400"></i>
                                ${client.email}
                            </div>
                            <div class="flex items-center gap-2">
                                 <i class="fas fa-phone w-4 text-center text-gray-400"></i>
                                 ${client.phone || '-'}
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        ${renderStatusBadge(client.situacao_key, client.situacao_label)}
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                            ${client.origin || 'Manual'}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right relative z-10" onclick="event.stopPropagation()">
                        <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition duration-200">
                            <a href="ficha_cliente?id=${client.id}" class="p-2 text-blue-600 hover:bg-blue-100 rounded-lg" title="Ver Detalhes">
                                <i class="fas fa-eye"></i>
                            </a>
                            ${!client.user_id ? `
                                <button onclick="window.criarUsuarioCliente(${client.id}, '${client.name}')" class="p-2 text-green-600 hover:bg-green-100 rounded-lg" title="Criar Usuário">
                                    <i class="fas fa-user-plus"></i>
                                </button>
                            ` : `
                                <button class="p-2 text-gray-300 cursor-not-allowed" title="Usuário já existe">
                                    <i class="fas fa-user-check"></i>
                                </button>
                            `}
                            <button onclick="window.excluirCliente(${client.id}, '${client.name}')" class="p-2 text-red-600 hover:bg-red-100 rounded-lg" title="Excluir">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function renderStatusBadge(situacaoKey, situacaoLabel) {
            const styles = {
                'subscription_active': 'bg-emerald-100 text-emerald-700 border-emerald-200',
                'subscription_cancelled': 'bg-gray-100 text-gray-700 border-gray-200',
                'avulso': 'bg-blue-100 text-blue-700 border-blue-200',
                'suspended': 'bg-orange-100 text-orange-700 border-orange-200',
                'overdue': 'bg-red-100 text-red-700 border-red-200'
            };
            const s = situacaoKey || 'avulso';
            return `<span class="px-2 py-1 rounded-full text-xs font-medium border ${styles[s] || styles['avulso']}">
                ${situacaoLabel || s}
            </span>`;
        }

        // Funções Globais para os botões do HTML
        window.criarUsuarioCliente = async function(id, nome) {
            const result = await Swal.fire({
                title: 'Criar Usuário?',
                text: `Deseja gerar acesso ao painel para ${nome}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sim, criar',
                cancelButtonText: 'Cancelar'
            });

            if (result.isConfirmed) {
                try {
                    const formData = new FormData();
                    formData.append('client_id', id);
                    
                    const res = await fetch('api_clients.php?action=create_user', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();
                    
                    if (data.success) {
                        Swal.fire('Sucesso', 'Usuário criado! As credenciais foram enviadas por e-mail.', 'success');
                        loadClients(); 
                    } else {
                        Swal.fire('Erro', data.message || 'Falha ao criar usuário', 'error');
                    }
                } catch (e) {
                    Swal.fire('Erro', 'Erro de conexão.', 'error');
                }
            }
        };

        window.excluirCliente = async function(id, nome) {
            const result = await Swal.fire({
                title: 'Tem certeza?',
                text: `Isso apagará ${nome} e todos os dados vinculados permanentemente!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Cancelar'
            });

            if (result.isConfirmed) {
                try {
                    const formData = new FormData();
                    formData.append('id', id);
                    
                    const res = await fetch('api_clients.php?action=delete', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();
                    
                    if (data.success) {
                        Swal.fire('Deletado', 'Cliente removido.', 'success');
                        loadClients();
                    } else {
                        Swal.fire('Erro', data.message, 'error');
                    }
                } catch (e) {
                    Swal.fire('Erro', 'Erro ao processar exclusão.', 'error');
                }
            }
        };
    })();
</script>

<?php
// projetos.php - Página independente de Gestão de Projetos
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';

session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Era 'projetos' — permissão que não existe em nenhum Tipo de Usuário (nem
// aparece na tela de Usuários > Tipos de Usuário), então SEMPRE redirecionava
// de volta pro dashboard pra qualquer usuário restrito. "Projetos" é o mesmo
// módulo de "Clientes" (é um submenu dele no sidebar).
if (!userHasPermission('clientes')) {
    header('Location: admin.php');
    exit;
}
if (userMustHideSubmenuItem('clientes_ocultar_projetos_standalone')) {
    header('Location: admin.php?section=clientes');
    exit;
}

$activeMenu = 'projetos';
$pageTitle = 'Projetos';

// Include Layout Start
include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Conteúdo da Página -->
<div class="w-full">
    <header class="bg-white border-b border-gray-200 px-4 md:px-8 py-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h1 class="text-xl md:text-2xl font-bold text-gray-900">Projetos</h1>
                <p class="text-xs md:text-sm text-gray-500 mt-0.5">Gerencie o ciclo de vida e andamento dos projetos</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="relatorio_portfolio.php" class="px-3 py-2 bg-white border border-gray-200 text-gray-700 rounded-lg hover:border-indigo-500 hover:text-indigo-600 transition text-xs md:text-sm font-medium flex items-center gap-1.5">
                    <i class="fas fa-file-pdf"></i> Relatório / Portfólio
                </a>
                <button onclick="window.showModalNovoProjeto()" class="px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-xs md:text-sm font-medium flex items-center shadow-lg shadow-blue-500/30">
                    <i class="fas fa-plus mr-1.5"></i>Novo Projeto
                </button>
            </div>
        </div>
    </header>

    <div class="p-4 md:p-8 space-y-6">
        <!-- Cards de Métricas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm relative overflow-hidden group hover:border-blue-300 transition-colors">
                <div class="flex items-center justify-between mb-4">
                    <p class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Total</p>
                    <span class="p-2 bg-blue-50 text-blue-600 rounded-lg group-hover:scale-110 transition-transform"><i class="fas fa-folder"></i></span>
                </div>
                <p class="text-3xl font-bold text-gray-900" id="statTotal">--</p>
                <div class="absolute bottom-0 left-0 w-full h-1 bg-blue-500 transform scale-x-0 group-hover:scale-x-100 transition-transform origin-left"></div>
            </div>
            
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm relative overflow-hidden group hover:border-emerald-300 transition-colors">
                <div class="flex items-center justify-between mb-4">
                    <p class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Projetos Ativos</p>
                    <span class="p-2 bg-emerald-50 text-emerald-600 rounded-lg group-hover:scale-110 transition-transform"><i class="fas fa-rocket"></i></span>
                </div>
                <div class="flex items-end gap-2">
                    <p class="text-3xl font-bold text-emerald-600" id="statOngoing">--</p>
                    <p class="text-xs text-gray-400 mb-1 font-medium">Em andamento / Planejado</p>
                </div>
                <div class="absolute bottom-0 left-0 w-full h-1 bg-emerald-500 transform scale-x-0 group-hover:scale-x-100 transition-transform origin-left"></div>
            </div>

            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm relative overflow-hidden group hover:border-red-300 transition-colors">
                <div class="flex items-center justify-between mb-4">
                    <p class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Cancelados</p>
                    <span class="p-2 bg-red-50 text-red-600 rounded-lg group-hover:scale-110 transition-transform"><i class="fas fa-ban"></i></span>
                </div>
                <p class="text-3xl font-bold text-red-600" id="statCompleted">--</p>
                <div class="absolute bottom-0 left-0 w-full h-1 bg-red-500 transform scale-x-0 group-hover:scale-x-100 transition-transform origin-left"></div>
            </div>

            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm relative overflow-hidden group hover:border-purple-300 transition-colors">
                <div class="flex items-center justify-between mb-4">
                    <p class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Recorrentes</p>
                    <span class="p-2 bg-purple-50 text-purple-600 rounded-lg group-hover:scale-110 transition-transform"><i class="fas fa-sync"></i></span>
                </div>
                <div class="flex items-end gap-2">
                    <p class="text-3xl font-bold text-purple-600" id="statRecurring">--</p>
                    <p class="text-xs text-gray-400 mb-1 font-medium">Assinatura Asaas</p>
                </div>
                <div class="absolute bottom-0 left-0 w-full h-1 bg-purple-500 transform scale-x-0 group-hover:scale-x-100 transition-transform origin-left"></div>
            </div>
        </div>

        <!-- Filtros e Busca -->
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                <div class="md:col-span-1">
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Buscar</label>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="filterSearch" placeholder="Nome, domínio..." 
                               class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Fase</label>
                    <select id="filterLifecycle" class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:border-blue-500 outline-none bg-white">
                        <option value="">Todas</option>
                        <option value="IN_PROGRESS">Em andamento</option>
                        <option value="PENDING_APPROVAL">Em aprovação</option>
                        <option value="PLANNED">Planejado</option>
                        <option value="COMPLETED">Concluído</option>
                        <option value="ON_HOLD">Pausado</option>
                        <option value="CANCELED">Cancelado</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Recorrência</label>
                    <select id="filterRecurring" class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:border-blue-500 outline-none bg-white">
                        <option value="">Todos</option>
                        <option value="YES">Recorrentes (Asaas)</option>
                        <option value="NO">Avulsos/Não Recorrentes</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Status</label>
                    <select id="filterStatus" class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:border-blue-500 outline-none bg-white">
                        <option value="">Todos</option>
                        <option value="active">Ativo</option>
                        <option value="suspended">Suspenso</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Tipo</label>
                    <select id="filterType" class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:border-blue-500 outline-none bg-white">
                        <option value="">Todos</option>
                        <option value="WEBSITE">Site / Sistema Web</option>
                        <option value="REVISTA">Revista</option>
                        <option value="GRAFICO">Projeto Gráfico</option>
                        <option value="OUTRO">Outro</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Tabela de Projetos -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Projeto</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Cliente</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Fase</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Financeiro</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Valor</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="projectsTableBody" class="divide-y divide-gray-100">
                        <tr>
                            <td colspan="6" class="py-12 text-center text-gray-500">
                                <i class="fas fa-circle-notch fa-spin text-3xl mb-3 text-blue-500"></i>
                                <p>Carregando projetos...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <!-- Paginação simples -->
            <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between text-sm text-gray-500 bg-gray-50">
                <span id="showingText">Mostrando 0 projetos</span>
            </div>
        </div>
    </div>
</div>

<!-- Footer/Scripts -->
<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

<!-- Script Específico da Página -->
<script>
    (function() {
        let allProjects = [];

        // Inicializar
        loadProjects();

        const filterSearch = document.getElementById('filterSearch');
        const filterLifecycle = document.getElementById('filterLifecycle');
        const filterStatus = document.getElementById('filterStatus');
        const filterRecurring = document.getElementById('filterRecurring');
        const filterType = document.getElementById('filterType');

        if(filterSearch) filterSearch.addEventListener('input', applyFilters);
        if(filterLifecycle) filterLifecycle.addEventListener('change', applyFilters);
        if(filterStatus) filterStatus.addEventListener('change', applyFilters);
        if(filterRecurring) filterRecurring.addEventListener('change', applyFilters);
        if(filterType) filterType.addEventListener('change', applyFilters);

        // Tipos de projeto que nao sao site/sistema web nao precisam de dominio/URL/repositorio/WHM.
        const PROJECT_TYPE_MAP = {
            WEBSITE: { label: 'Site / Sistema', icon: 'fa-globe', cls: 'bg-blue-100 text-blue-700' },
            REVISTA: { label: 'Revista', icon: 'fa-book-open', cls: 'bg-pink-100 text-pink-700' },
            GRAFICO: { label: 'Projeto Gráfico', icon: 'fa-palette', cls: 'bg-amber-100 text-amber-700' },
            OUTRO: { label: 'Outro', icon: 'fa-tag', cls: 'bg-gray-100 text-gray-700' }
        };

        async function loadProjects() {
            try {
                const response = await fetch('api_projects.php?action=list_all');
                const data = await response.json();

                if (data.success) {
                    allProjects = data.projects;
                    updateStats(allProjects);
                    applyFilters();
                } else {
                    console.error('Erro API:', data);
                    Swal.fire('Erro', 'Falha ao carregar projetos: ' + (data.message || 'Erro desconhecido'), 'error');
                }
            } catch (error) {
                console.error(error);
                Swal.fire('Erro', 'Erro de conexão.', 'error');
            }
        }

        // Cards HTML Logic (Inject here via JS or update HTML structure above)
        // Como o HTML é estático no PHP, vou ter que pedir para substituir o bloco HTML inteiro via replace.
        
        function updateStats(projects) {
            const statTotal = document.getElementById('statTotal');
            if(statTotal) {
                statTotal.innerText = projects.length;
                
                const canceledCount = projects.filter(p =>
                    (p.lifecycle_status || '').toUpperCase() === 'CANCELED'
                ).length;

                const activeCount = projects.filter(p => {
                    const s = (p.lifecycle_status || '').toUpperCase();
                    return s !== 'CANCELED' && s !== 'COMPLETED';
                }).length;

                const recurringCount = projects.filter(p => 
                    p.asaas_subscription_id && (parseFloat(p.monthly_value) > 0) && p.status === 'active'
                ).length;

                document.getElementById('statOngoing').innerText = activeCount;
                document.getElementById('statCompleted').innerText = canceledCount;
                if(document.getElementById('statRecurring')) {
                    document.getElementById('statRecurring').innerText = recurringCount;
                }
            }
        }

        function applyFilters() {
            const search = (document.getElementById('filterSearch').value || '').toLowerCase();
            const lifecycle = (document.getElementById('filterLifecycle').value || '').toUpperCase();
            const status = document.getElementById('filterStatus').value;
            const recurring = document.getElementById('filterRecurring').value;
            const type = document.getElementById('filterType') ? document.getElementById('filterType').value : '';

            const filtered = allProjects.filter(p => {
                const pName = (p.name || '').toLowerCase();
                const pDomain = (p.domain || '').toLowerCase();
                const pClient = (p.client_name || '').toLowerCase();

                const matchesSearch = pName.includes(search) || pDomain.includes(search) || pClient.includes(search);

                const pLifecycle = (p.lifecycle_status || 'PLANNED').toUpperCase();
                let matchesLifecycle = true;
                if (lifecycle) matchesLifecycle = pLifecycle === lifecycle;

                const matchesStatus = status ? p.status === status : true;

                let matchesRecurring = true;
                const isRec = p.asaas_subscription_id && (parseFloat(p.monthly_value) > 0) && p.status === 'active';
                if (recurring === 'YES') matchesRecurring = isRec;
                if (recurring === 'NO') matchesRecurring = !isRec;

                const matchesType = type ? (p.project_type || 'WEBSITE') === type : true;

                return matchesSearch && matchesLifecycle && matchesStatus && matchesRecurring && matchesType;
            });

            renderTable(filtered);
        }

        function formatDate(dateStr) {
            if(!dateStr) return '';
            const parts = dateStr.split(' ')[0].split('-');
            if(parts.length !== 3) return dateStr;
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        }

        function renderTable(projects) {
            const tbody = document.getElementById('projectsTableBody');
            if(!tbody) return;

            document.getElementById('showingText').innerText = `Mostrando ${projects.length} projetos`;

            if (projects.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="py-12 text-center text-gray-500">
                            <i class="fas fa-folder-open text-4xl mb-3 text-gray-300"></i>
                            <p>Nenhum projeto encontrado.</p>
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = projects.map(p => {
                const typeInfo = PROJECT_TYPE_MAP[p.project_type] || PROJECT_TYPE_MAP.WEBSITE;
                const isWeb = (p.project_type || 'WEBSITE') === 'WEBSITE';
                return `
                <tr onclick="window.location.href='project_admin.php?id=${p.id}'" class="cursor-pointer hover:bg-blue-50 transition duration-150 group border-b border-gray-100 last:border-0 relative">
                    <td class="px-6 py-4">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-blue-50 flex items-center justify-center text-blue-600 mr-3">
                                <i class="fas ${typeInfo.icon}"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-gray-900">${p.name}</span>
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium ${typeInfo.cls}">${typeInfo.label}</span>
                                    ${p.asaas_subscription_id && parseFloat(p.monthly_value) > 0 && p.status === 'active'
                                        ? '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-purple-100 text-purple-800" title="Assinatura Recorrente Ativa"><i class="fas fa-sync-alt mr-1 animate-spin-slow"></i>RECORRENTE</span>'
                                        : ''}
                                </div>
                                <div class="text-xs text-gray-500">
                                    ${isWeb ? (p.domain ? `<a href="https://${p.domain}" target="_blank" class="hover:text-blue-600" onclick="event.stopPropagation()">${p.domain} <i class="fas fa-external-link-alt text-[10px]"></i></a>` : 'Sem domínio') : ''}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm font-medium text-gray-700">${p.client_name || 'Desconhecido'}</div>
                    </td>
                    <td class="px-6 py-4">
                        ${renderLifecycleBadge(p.lifecycle_status)}
                    </td>
                    <td class="px-6 py-4">
                        ${renderStatusBadge(p.status)}
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm text-gray-900 font-medium">
                            ${new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(p.monthly_value || 0)}
                        </div>
                        <div class="text-xs text-gray-500">${p.plan_name || 'Personalizado'}</div>
                        ${p.next_billing_date 
                            ? `<div class="text-[10px] text-purple-600 font-bold mt-1 uppercase" title="Próxima fatura da assinatura"><i class="fas fa-sync-alt mr-1"></i>Vence: ${formatDate(p.next_billing_date)}</div>`
                            : (p.next_one_time_due 
                                ? `<div class="text-[10px] text-amber-600 font-bold mt-1 uppercase" title="Próximo vencimento avulso"><i class="far fa-calendar-alt mr-1"></i>Vence: ${formatDate(p.next_one_time_due)}</div>`
                                : '')
                        }
                    </td>
                    <td class="px-6 py-4 text-right relative z-10" onclick="event.stopPropagation()">
                        <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition duration-200">
                            <button onclick="window.transferProject(${p.id}, '${p.name.replace(/'/g, "\\'")}')" class="p-2 text-amber-600 hover:bg-amber-100 rounded-lg" title="Transferir Cliente">
                                <i class="fas fa-exchange-alt text-sm"></i>
                            </button>
                            <a href="project_admin.php?id=${p.id}" class="p-2 text-blue-600 hover:bg-blue-100 rounded-lg" title="Gerenciar Projeto">
                                <i class="fas fa-cog text-sm"></i>
                            </a>
                            <button onclick="window.deleteProject(${p.id}, '${p.name.replace(/'/g, "\\'")}')" class="p-2 text-red-500 hover:bg-red-100 rounded-lg" title="Excluir Projeto">
                                <i class="fas fa-trash text-sm"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
            }).join('');
        }

        const LIFECYCLE_MAP = {
            'IN_PROGRESS':      { label: 'Em andamento',  cls: 'bg-blue-100 text-blue-700 border-blue-200' },
            'PENDING_APPROVAL': { label: 'Em aprovação',  cls: 'bg-purple-100 text-purple-700 border-purple-200' },
            'PLANNED':          { label: 'Planejado',     cls: 'bg-gray-100 text-gray-700 border-gray-200' },
            'ON_HOLD':          { label: 'Pausado',       cls: 'bg-orange-100 text-orange-700 border-orange-200' },
            'COMPLETED':        { label: 'Concluído',     cls: 'bg-emerald-100 text-emerald-700 border-emerald-200' },
            'CANCELED':         { label: 'Cancelado',     cls: 'bg-red-100 text-red-700 border-red-200' },
        };

        function renderLifecycleBadge(lifecycle) {
            const key = (lifecycle || '').toUpperCase();
            const info = LIFECYCLE_MAP[key] || { label: lifecycle || 'Planejado', cls: 'bg-gray-100 text-gray-700 border-gray-200' };
            return `<span class="px-2 py-1 rounded-full text-xs font-medium border ${info.cls}">${info.label}</span>`;
        }

        function renderStatusBadge(status) {
            const styles = {
                'active': 'text-emerald-600',
                'pending': 'text-yellow-600',
                'suspended': 'text-red-600',
                'completed': 'text-blue-600',
                'cancelled': 'text-gray-600'
            };
            const labels = {
                'active': 'Ativo',
                'pending': 'Pendente',
                'suspended': 'Suspenso',
                'completed': 'Pago',
                'cancelled': 'Cancelado'
            };
            const s = status || 'pending';
            return `<span class="text-xs font-medium ${styles[s] || styles['pending']}">
                <i class="fas fa-circle text-[8px] mr-1"></i> ${labels[s] || s}
            </span>`;
        }

        window.showModalNovoProjeto = function() {
            Swal.fire('Novo Projeto', 'Para criar um projeto, vá até a ficha do cliente > Aba Projetos > Novo Projeto.', 'info');
        };

        window.deleteProject = async function(id, name) {
            const { value: confirm } = await Swal.fire({
                title: 'Excluir Projeto',
                text: `Deseja realmente excluir o projeto "${name}"? Esta ação não pode ser desfeita se não houver cobranças.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Cancelar'
            });

            if (confirm) {
                try {
                    const response = await fetch('api_projects.php?action=delete', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: id })
                    });
                    const data = await response.json();

                    if (data.success) {
                        Swal.fire('Excluído!', 'O projeto foi excluído com sucesso.', 'success');
                        loadProjects();
                    } else {
                        Swal.fire('Erro', data.message || 'Falha ao excluir.', 'error');
                    }
                } catch (error) {
                    console.error(error);
                    Swal.fire('Erro', 'Falha na conexão.', 'error');
                }
            }
        };

        window.transferProject = async function(id, name) {
            // Primeiro buscar a lista de clientes
            Swal.fire({
                title: 'Carregando clientes...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            try {
                const response = await fetch('api_clientes.php?action=list');
                const data = await response.json();
                Swal.close();

                if (!data.success) throw new Exception(data.message);

                const clients = data.clients || [];
                const clientOptions = {};
                clients.forEach(c => {
                    clientOptions[c.id] = c.name;
                });

                const { value: targetClientId } = await Swal.fire({
                    title: 'Transferir Projeto',
                    text: `Selecione o novo cliente para o projeto "${name}":`,
                    input: 'select',
                    inputOptions: clientOptions,
                    inputPlaceholder: 'Selecione um cliente',
                    showCancelButton: true,
                    confirmButtonText: 'Transferir',
                    cancelButtonText: 'Cancelar',
                    inputValidator: (value) => {
                        if (!value) return 'Você precisa selecionar um cliente!';
                    }
                });

                if (targetClientId) {
                    const result = await fetch('api_projects.php?action=transfer', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ 
                            id: id, 
                            target_client_id: targetClientId 
                        })
                    });
                    const resData = await result.json();

                    if (resData.success) {
                        Swal.fire('Transferido!', 'Projeto transferido com sucesso.', 'success');
                        loadProjects();
                    } else {
                        Swal.fire('Erro', resData.message || 'Falha ao transferir.', 'error');
                    }
                }
            } catch (error) {
                console.error(error);
                Swal.fire('Erro', 'Falha ao carregar clientes ou transferir.', 'error');
            }
        };
    })();
</script>

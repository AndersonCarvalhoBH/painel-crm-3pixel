<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!userHasPermission('financeiro')) {
    header('Location: admin.php');
    exit;
}
if (userMustHideSubmenuItem('financeiro_ocultar_historico')) {
    header('Location: admin.php?section=financeiro');
    exit;
}

$pageTitle = 'Histórico de Cobranças';
$activeMenu = 'financeiro-historico';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Header -->
<header class="bg-white border-b border-gray-200 px-4 md:px-8 py-3.5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-lg md:text-2xl font-bold text-gray-900">Histórico de Cobranças Avulsas</h1>
            <p class="text-xs md:text-sm text-gray-500">Gerencie todas as cobranças pontuais</p>
        </div>
        <button onclick="window.location.href='financeiro_criar_cobranca.php'" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl transition text-xs font-semibold shrink-0 whitespace-nowrap self-start sm:self-auto flex items-center justify-center gap-1.5 shadow-sm">
            <i class="fas fa-plus"></i>
            <span>Nova Cobrança</span>
        </button>
    </div>
</header>

<!-- Menu de Navegação entre Seções -->
<div class="bg-white border-b border-gray-200 px-4 md:px-8 py-2.5 overflow-x-auto whitespace-nowrap tabs-scrollable">
    <div class="flex items-center gap-2">
        <a href="financeiro.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>
        <a href="financeiro_criar_cobranca.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-plus-circle"></i>
            <span>Nova Cobrança</span>
        </a>
        <a href="financeiro_historico_cobrancas.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-semibold bg-blue-600 text-white shadow-sm shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-history"></i>
            <span>Histórico</span>
        </a>
        <a href="financeiro_notas_fiscais.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-file-invoice text-purple-500"></i>
            <span>Notas Fiscais</span>
        </a>
    </div>
</div>

<!-- Conteúdo Principal -->
<div class="p-4 md:p-8 space-y-6">
    
    <!-- Cards de Resumo -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-gray-500">Total Gerado</span>
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-chart-line text-blue-600"></i>
                </div>
            </div>
            <div class="text-2xl font-bold text-gray-900" id="totalGerado">R$ 0,00</div>
            <div class="text-xs text-gray-500 mt-1" id="totalCount">0 cobranças</div>
        </div>
        
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-gray-500">Pendente</span>
                <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-yellow-600"></i>
                </div>
            </div>
            <div class="text-2xl font-bold text-gray-900" id="totalPendente">R$ 0,00</div>
            <div class="text-xs text-gray-500 mt-1" id="pendenteCount">0 cobranças</div>
        </div>
        
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-gray-500">Pago</span>
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600"></i>
                </div>
            </div>
            <div class="text-2xl font-bold text-gray-900" id="totalPago">R$ 0,00</div>
            <div class="text-xs text-gray-500 mt-1" id="pagoCount">0 cobranças</div>
        </div>
        
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-gray-500">Vencido</span>
                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-exclamation-circle text-red-600"></i>
                </div>
            </div>
            <div class="text-2xl font-bold text-gray-900" id="totalVencido">R$ 0,00</div>
            <div class="text-xs text-gray-500 mt-1" id="vencidoCount">0 cobranças</div>
        </div>
    </div>
    
    <!-- Filtros -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Status</label>
                <select id="filterStatus" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="all">Todos</option>
                    <option value="draft">Rascunho</option>
                    <option value="pending">Pendente</option>
                    <option value="paid">Pago</option>
                    <option value="overdue">Vencido</option>
                    <option value="cancelled">Cancelado</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Tipo</label>
                <select id="filterType" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="all">Todos</option>
                    <option value="existing_client">Cliente Existente</option>
                    <option value="client_project">Cliente + Projeto</option>
                    <option value="new_client">Novo Cliente</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Data Início</label>
                <input type="date" id="filterDateStart" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Data Fim</label>
                <input type="date" id="filterDateEnd" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div class="flex items-end">
                <button onclick="loadCharges()" class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                    <i class="fas fa-filter mr-2"></i>Filtrar
                </button>
            </div>
        </div>
    </div>
    
    <!-- Tabela de Cobranças -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Cliente</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Tipo</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Descrição</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Valor</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Vencimento</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="text-center py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white" id="chargesTableBody">
                    <tr>
                        <td colspan="8" class="py-12 text-center text-gray-500">
                            <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                            <p>Carregando cobranças...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function formatMoney(value) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
}

function formatDate(dateString) {
    if (!dateString) return '-';
    const [year, month, day] = dateString.split('-');
    return `${day}/${month}/${year}`;
}

function loadCharges() {
    const status = document.getElementById('filterStatus').value;
    const type = document.getElementById('filterType').value;
    const dateStart = document.getElementById('filterDateStart').value;
    const dateEnd = document.getElementById('filterDateEnd').value;
    
    let params = `status=${status}&type=${type}`;
    if (dateStart) params += `&date_start=${dateStart}`;
    if (dateEnd) params += `&date_end=${dateEnd}`;
    
    const tbody = document.getElementById('chargesTableBody');
    tbody.innerHTML = '<tr><td colspan="8" class="py-12 text-center text-gray-500"><i class="fas fa-spinner fa-spin text-2xl mb-2"></i><p>Carregando...</p></td></tr>';
    
    fetch(`api_charges.php?action=list&${params}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                updateStats(data.stats);
                renderChargesTable(data.charges);
            } else {
                tbody.innerHTML = `<tr><td colspan="8" class="py-12 text-center text-red-500">${data.message}</td></tr>`;
            }
        })
        .catch(error => {
            tbody.innerHTML = '<tr><td colspan="8" class="py-12 text-center text-red-500">Erro ao carregar cobranças</td></tr>';
        });
}

function updateStats(stats) {
    document.getElementById('totalGerado').textContent = formatMoney(stats.total_amount || 0);
    document.getElementById('totalCount').textContent = `${stats.total_count || 0} cobranças`;
    
    document.getElementById('totalPendente').textContent = formatMoney(stats.pending_amount || 0);
    document.getElementById('pendenteCount').textContent = `${stats.pending_count || 0} cobranças`;
    
    document.getElementById('totalPago').textContent = formatMoney(stats.paid_amount || 0);
    document.getElementById('pagoCount').textContent = `${stats.paid_count || 0} cobranças`;
    
    document.getElementById('totalVencido').textContent = formatMoney(stats.overdue_amount || 0);
    document.getElementById('vencidoCount').textContent = `${stats.overdue_count || 0} cobranças`;
}

function renderChargesTable(charges) {
    const tbody = document.getElementById('chargesTableBody');
    
    if (charges.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="py-12 text-center text-gray-500"><i class="fas fa-inbox text-4xl mb-3"></i><p>Nenhuma cobrança encontrada</p></td></tr>';
        return;
    }
    
    tbody.innerHTML = charges.map(charge => {
        const statusConfig = {
            'draft': { class: 'bg-gray-100 text-gray-700', label: 'Rascunho', icon: 'fa-file' },
            'pending': { class: 'bg-yellow-100 text-yellow-700', label: 'Pendente', icon: 'fa-clock' },
            'paid': { class: 'bg-green-100 text-green-700', label: 'Pago', icon: 'fa-check-circle' },
            'overdue': { class: 'bg-red-100 text-red-700', label: 'Vencido', icon: 'fa-exclamation-circle' },
            'cancelled': { class: 'bg-gray-100 text-gray-500', label: 'Cancelado', icon: 'fa-times-circle' }
        };
        
        const status = statusConfig[charge.status] || statusConfig['draft'];
        
        return `
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="py-4 px-6">
                    <span class="font-mono text-sm text-gray-600">#${charge.id}</span>
                </td>
                <td class="py-4 px-6">
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-bold text-xs mr-3">
                            ${(charge.customer_name || 'C').substring(0, 2).toUpperCase()}
                        </div>
                        <div>
                            <div class="font-medium text-gray-900 text-sm">${charge.customer_name}</div>
                            <div class="text-xs text-gray-500">${charge.customer_email}</div>
                        </div>
                    </div>
                </td>
                <td class="py-4 px-6">
                    <span class="text-xs px-2 py-1 rounded-full bg-blue-50 text-blue-700">${charge.type_label}</span>
                </td>
                <td class="py-4 px-6">
                    <div class="text-sm text-gray-900 max-w-xs truncate" title="${charge.description}">
                        ${charge.description}
                    </div>
                    ${charge.project_name ? `<div class="text-xs text-gray-500 mt-1"><i class="fas fa-folder mr-1"></i>${charge.project_name}</div>` : ''}
                </td>
                <td class="py-4 px-6">
                    <span class="font-semibold text-gray-900">${formatMoney(charge.total_amount)}</span>
                </td>
                <td class="py-4 px-6">
                    <div class="text-sm text-gray-900">${formatDate(charge.due_date)}</div>
                    ${charge.paid_at ? `<div class="text-xs text-green-600">Pago em ${formatDate(charge.paid_at.split(' ')[0])}</div>` : ''}
                </td>
                <td class="py-4 px-6">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${status.class}">
                        <i class="fas ${status.icon} mr-1"></i>${status.label}
                    </span>
                </td>
                <td class="py-4 px-6">
                    <div class="flex items-center justify-center gap-2">
                        <button onclick="viewCharge(${charge.id})" class="text-blue-600 hover:text-blue-700" title="Ver Detalhes">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${charge.asaas_invoice_url ? `
                            <a href="${charge.asaas_invoice_url}" target="_blank" class="text-green-600 hover:text-green-700" title="Ver Fatura">
                                <i class="fas fa-file-invoice"></i>
                            </a>
                        ` : ''}
                        ${charge.status === 'draft' ? `
                            <button onclick="editCharge(${charge.id})" class="text-gray-600 hover:text-gray-700" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                        ` : ''}
                        ${charge.status !== 'paid' && charge.status !== 'cancelled' ? `
                            <button onclick="cancelCharge(${charge.id})" class="text-red-600 hover:text-red-700" title="Cancelar">
                                <i class="fas fa-times-circle"></i>
                            </button>
                        ` : ''}
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function viewCharge(id) {
    // TODO: Implementar modal de visualização
    alert('Visualizar cobrança #' + id);
}

function editCharge(id) {
    // TODO: Implementar edição
    alert('Editar cobrança #' + id);
}

function cancelCharge(id) {
    if (confirm('Deseja realmente cancelar esta cobrança?')) {
        fetch(`api_charges.php?action=cancel&id=${id}`, { method: 'POST' })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Cobrança cancelada com sucesso!');
                    loadCharges();
                } else {
                    alert('Erro: ' + data.message);
                }
            });
    }
}

// Carregar cobranças ao abrir a seção - SEM filtros de data
console.log('Iniciando carregamento de cobranças...');
document.getElementById('filterDateStart').value = '';
document.getElementById('filterDateEnd').value = '';
document.addEventListener('DOMContentLoaded', () => {
    loadCharges();
});
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!userHasPermission('financeiro')) {
    header('Location: admin.php');
    exit;
}

$pageTitle = 'Notas Fiscais';
$activeMenu = 'financeiro';
include __DIR__ . '/partials/admin_layout_start.php';

$currentMonthStart = date('Y-m-01');
$currentMonthEnd = date('Y-m-t');

try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SELECT id, name FROM clients ORDER BY name ASC");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $clients = [];
}
?>

<!-- Header Padrão -->
<header class="bg-white border-b border-gray-200 px-8 py-4">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Notas Fiscais Cadastradas</h1>
            <p class="text-sm text-gray-500 mt-1">Gestão de todas as notas fiscais dos projetos</p>
        </div>
        
        <!-- Filtros no Header -->
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center bg-gray-50 rounded-lg p-1 border border-gray-200">
                <span class="text-xs font-medium text-gray-500 px-2">Cliente:</span>
                <select id="filtroCliente" class="bg-transparent text-sm border-none focus:ring-0 p-1 text-gray-700 min-w-[150px]">
                    <option value="">Todos os Clientes</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-center bg-gray-50 rounded-lg p-1 border border-gray-200">
                <span class="text-xs font-medium text-gray-500 px-2">Emissão:</span>
                <input type="date" id="filtroInicio" value="<?= $currentMonthStart ?>" class="bg-transparent text-sm border-none focus:ring-0 p-1 text-gray-700">
                <span class="text-gray-400">-</span>
                <input type="date" id="filtroFim" value="<?= $currentMonthEnd ?>" class="bg-transparent text-sm border-none focus:ring-0 p-1 text-gray-700">
            </div>
            <button onclick="carregarNotas()" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition text-sm font-medium flex items-center shadow-sm">
                <i class="fas fa-filter mr-2"></i>Filtrar
            </button>
            <button onclick="exportarRelatorio()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition text-sm font-medium flex items-center shadow-sm">
                <i class="fas fa-file-excel mr-2"></i>Exportar (CSV)
            </button>
            <button onclick="exportarRelatorioPDF()" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition text-sm font-medium flex items-center shadow-sm">
                <i class="fas fa-file-pdf mr-2"></i>Exportar (PDF)
            </button>
        </div>
    </div>
</header>

<!-- Menu de Navegação entre Seções -->
<div class="bg-white border-b border-gray-200 px-4 md:px-8 py-3 flex items-center justify-between gap-4 overflow-x-auto whitespace-nowrap bg-gray-50/50">
    <div class="flex items-center gap-2 md:gap-3">
        <a href="financeiro.php" class="px-3 md:px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-white hover:text-blue-600 transition-all hover:shadow-sm">
            <i class="fas fa-chart-line mr-2 text-blue-500"></i>Dashboard
        </a>
        <div class="h-6 w-px bg-gray-300 mx-1 hidden md:block"></div>
        <a href="financeiro_criar_cobranca.php" class="px-3 md:px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-white hover:text-blue-600 transition-all hover:shadow-sm">
             Nova Cobrança
        </a>
        <a href="financeiro_historico_cobrancas.php" class="px-3 md:px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-white hover:shadow-sm transition-all">
            Histórico
        </a>
        <a href="financeiro_notas_fiscais.php" class="px-3 md:px-4 py-2 rounded-lg text-sm font-medium bg-white text-purple-600 shadow-sm ring-1 ring-gray-200">
            <i class="fas fa-file-invoice mr-2"></i>Notas Fiscais
        </a>
    </div>
</div>

<div class="p-8 space-y-8">
    
    <!-- Cards Resumo -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm relative overflow-hidden group">
            <div class="absolute left-0 top-0 h-full w-1 bg-purple-500"></div>
            <div class="flex justify-between items-start mb-3">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Total de Notas</p>
                    <p class="text-[9px] text-purple-600 font-medium">No período selecionado</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center text-xs">
                    <i class="fas fa-file-invoice"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-900" id="qtdNotas">0</h3>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm relative overflow-hidden group">
            <div class="absolute left-0 top-0 h-full w-1 bg-green-500"></div>
            <div class="flex justify-between items-start mb-3">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Valor Total Emitido</p>
                    <p class="text-[9px] text-green-600 font-medium">No período selecionado</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-green-50 text-green-600 flex items-center justify-center text-xs">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-900" id="valTotalNotas">R$ 0,00</h3>
            </div>
        </div>

    </div>

    <!-- Tabela de Notas Fiscais -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Nº da Nota</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Cliente / Projeto</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Emissão</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Valor</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Upload / Obs</th>
                        <th class="text-center py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white" id="tabelaNotas">
                    <tr>
                        <td colspan="6" class="py-12 text-center text-gray-500">
                            <i class="fas fa-spinner fa-spin mr-2"></i>Carregando notas fiscais...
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
    // Se vier YYYY-MM-DD
    if (dateString.match(/^\d{4}-\d{2}-\d{2}$/)) {
        const [year, month, day] = dateString.split('-');
        return `${day}/${month}/${year}`;
    }
    // Formato YYYY-MM-DD HH:MM:SS
    const parteData = dateString.split(' ')[0];
    if (parteData.match(/^\d{4}-\d{2}-\d{2}$/)) {
        const [year, month, day] = parteData.split('-');
        return `${day}/${month}/${year}`;
    }
    return dateString;
}

function carregarNotas() {
    const inicio = document.getElementById('filtroInicio').value;
    const fim = document.getElementById('filtroFim').value;
    const cliente = document.getElementById('filtroCliente').value;
    
    const tbody = document.getElementById('tabelaNotas');
    tbody.innerHTML = '<tr><td colspan="6" class="py-12 text-center text-gray-500"><i class="fas fa-circle-notch fa-spin text-3xl mb-3 text-purple-500"></i><p>Carregando notas fiscais...</p></td></tr>';
    
    document.getElementById('qtdNotas').innerText = '0';
    document.getElementById('valTotalNotas').innerText = 'R$ 0,00';

    fetch(`api_project_invoices.php?action=list_all&start_date=${inicio}&end_date=${fim}&client_id=${cliente}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('qtdNotas').innerText = data.summary.total_invoices;
                document.getElementById('valTotalNotas').innerText = formatMoney(data.summary.total_amount);
                
                tbody.innerHTML = '';
                if (data.invoices.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="py-12 text-center text-gray-500">Nenhuma nota fiscal encontrada neste período.</td></tr>';
                    return;
                }
                
                data.invoices.forEach(inv => {
                    const dataEmissao = inv.issue_date ? formatDate(inv.issue_date) : '-';
                    const dataUpload = inv.upload_date ? formatDate(inv.upload_date) : '-';
                    const valor = inv.amount ? formatMoney(inv.amount) : '-';
                    
                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-gray-50 transition-colors group';
                    
                    tr.innerHTML = `
                        <td class="py-4 px-6">
                            <div class="flex items-center text-sm font-medium text-gray-900">
                                <i class="fas fa-file-pdf text-red-500 mr-2"></i> ${inv.invoice_number}
                            </div>
                        </td>
                        <td class="py-4 px-6">
                            <div class="text-sm font-medium text-gray-900">${inv.client_name || 'Cliente Removido'}</div>
                            <div class="text-xs text-gray-500"><a href="project_admin.php?id=${inv.project_id}" class="hover:underline hover:text-purple-600">${inv.project_name || 'Projeto ID: '+inv.project_id}</a></div>
                        </td>
                        <td class="py-4 px-6 text-sm text-gray-900">${dataEmissao}</td>
                        <td class="py-4 px-6 text-sm font-medium text-green-600">${valor}</td>
                        <td class="py-4 px-6">
                            <div class="text-xs text-gray-600"><span class="font-medium">Data:</span> ${dataUpload}</div>
                            ${inv.notes ? `<div class="text-xs text-gray-500 mt-1 max-w-xs truncate" title="${inv.notes}"><span class="font-medium">Obs:</span> ${inv.notes}</div>` : ''}
                        </td>
                        <td class="py-4 px-6 text-center">
                            <a href="api_project_invoices.php?action=download&id=${inv.id}" target="_blank" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-50 text-blue-600 hover:bg-blue-100 transition-colors" title="Ver / Download">
                                <i class="fas fa-download text-sm"></i>
                            </a>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            } else {
                tbody.innerHTML = `<tr><td colspan="6" class="py-12 text-center text-red-500">Erro: ${data.message}</td></tr>`;
            }
        })
        .catch(e => {
            console.error(e);
            tbody.innerHTML = '<tr><td colspan="6" class="py-12 text-center text-red-500">Erro ao carregar as notas fiscais.</td></tr>';
        });
}

function exportarRelatorio() {
    const inicio = document.getElementById('filtroInicio').value;
    const fim = document.getElementById('filtroFim').value;
    const cliente = document.getElementById('filtroCliente').value;
    
    const url = `api_project_invoices.php?action=export_csv&start_date=${inicio}&end_date=${fim}&client_id=${cliente}`;
    window.location.href = url;
}

function exportarRelatorioPDF() {
    const inicio = document.getElementById('filtroInicio').value;
    const fim = document.getElementById('filtroFim').value;
    const cliente = document.getElementById('filtroCliente').value;
    
    const url = `api_project_invoices.php?action=export_pdf&start_date=${inicio}&end_date=${fim}&client_id=${cliente}`;
    window.open(url, '_blank');
}

document.addEventListener('DOMContentLoaded', () => {
    carregarNotas();
});
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

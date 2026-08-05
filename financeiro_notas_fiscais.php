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
<header class="bg-white border-b border-gray-200 px-4 md:px-8 py-3.5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-lg md:text-2xl font-bold text-gray-900">Notas Fiscais Cadastradas</h1>
            <p class="text-xs md:text-sm text-gray-500">Gestão de todas as notas fiscais dos projetos</p>
        </div>
        
        <!-- Filtros no Header -->
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center bg-gray-50 rounded-xl p-1 border border-gray-200 text-xs">
                <span class="font-medium text-gray-500 px-1.5 hidden sm:inline">Cliente:</span>
                <select id="filtroCliente" class="bg-transparent text-xs border-none focus:ring-0 p-1 text-gray-700 min-w-[120px]">
                    <option value="">Todos os Clientes</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-center bg-gray-50 rounded-xl p-1 border border-gray-200 text-xs">
                <span class="font-medium text-gray-500 px-1.5 hidden sm:inline">Emissão:</span>
                <input type="date" id="filtroInicio" value="<?= $currentMonthStart ?>" class="bg-transparent text-xs border-none focus:ring-0 p-1 text-gray-700">
                <span class="text-gray-400">-</span>
                <input type="date" id="filtroFim" value="<?= $currentMonthEnd ?>" class="bg-transparent text-xs border-none focus:ring-0 p-1 text-gray-700">
            </div>
            <button onclick="carregarNotas()" class="bg-purple-600 text-white px-3 py-1.5 rounded-xl hover:bg-purple-700 transition text-xs font-semibold flex items-center shadow-sm shrink-0 whitespace-nowrap">
                <i class="fas fa-filter mr-1.5"></i>Filtrar
            </button>
            <button onclick="exportarRelatorio()" class="bg-green-600 text-white px-3 py-1.5 rounded-xl hover:bg-green-700 transition text-xs font-semibold flex items-center shadow-sm shrink-0 whitespace-nowrap">
                <i class="fas fa-file-excel mr-1.5"></i>CSV
            </button>
            <button onclick="exportarRelatorioPDF()" class="bg-red-600 text-white px-3 py-1.5 rounded-xl hover:bg-red-700 transition text-xs font-semibold flex items-center shadow-sm shrink-0 whitespace-nowrap">
                <i class="fas fa-file-pdf mr-1.5"></i>PDF
            </button>
        </div>
    </div>
</header>

<!-- Menu de Navegação entre Seções -->
<div class="bg-white border-b border-gray-200 px-4 md:px-8 py-2.5 overflow-x-auto whitespace-nowrap tabs-scrollable">
    <div class="flex items-center gap-2">
        <a href="financeiro.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-chart-line text-blue-500"></i>
            <span>Dashboard</span>
        </a>
        <a href="financeiro_criar_cobranca.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-plus-circle text-blue-400"></i>
            <span>Nova Cobrança</span>
        </a>
        <a href="financeiro_historico_cobrancas.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-history"></i>
            <span>Histórico</span>
        </a>
        <a href="financeiro_notas_fiscais.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-semibold bg-purple-600 text-white shadow-sm shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-file-invoice"></i>
            <span>Notas Fiscais</span>
        </a>
    </div>
</div>

<div class="p-4 md:p-8 space-y-6 md:space-y-8">
    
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
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Arquivo</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Número NF</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Cliente / Projeto</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Data Emissão</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Valor</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Upload</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white" id="tabelaNotas">
                    <tr>
                        <td colspan="7" class="py-12 text-center text-gray-500">
                            <i class="fas fa-spinner fa-spin mr-2"></i>Carregando notas fiscais...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <!-- Paginação -->
        <div id="paginacaoContainer" class="border-t border-gray-200 px-4 py-3 flex items-center justify-between hidden">
            <div class="text-sm text-gray-500" id="paginacaoInfo"></div>
            <div class="flex items-center gap-1" id="paginacaoBotoes"></div>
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

// ─── Estado de paginação ───────────────────────────────────
let _allInvoices = [];
const PER_PAGE = 10;
let _currentPage = 1;

function renderPage(page) {
    _currentPage = page;
    const tbody = document.getElementById('tabelaNotas');
    const total = _allInvoices.length;
    const totalPages = Math.ceil(total / PER_PAGE);
    const start = (page - 1) * PER_PAGE;
    const end = Math.min(start + PER_PAGE, total);
    const pageItems = _allInvoices.slice(start, end);

    tbody.innerHTML = '';
    if (pageItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-gray-500">Nenhuma nota fiscal encontrada neste período.</td></tr>';
    } else {
        pageItems.forEach(inv => {
            // Usar issue_date se disponível, senão upload_date como fallback
            const dataEmissao = inv.issue_date
                ? formatDate(inv.issue_date)
                : (inv.upload_date ? formatDate(inv.upload_date) : '-');
            const dataUpload = inv.upload_date ? formatDate(inv.upload_date) : '-';
            const valor = inv.amount ? formatMoney(inv.amount) : '-';
            const fileName = inv.file_name || 'Nota Fiscal';
            const fileSize = inv.file_size ? (inv.file_size / 1024).toFixed(1) + ' KB' : '';

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50 transition-colors group';

            tr.innerHTML = `
                <td class="py-3 px-4">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-file-pdf text-red-500 text-lg"></i>
                        <div>
                            <div class="text-xs font-medium text-gray-800 truncate max-w-[180px]" title="${fileName}">${fileName}</div>
                            <div class="text-[10px] text-gray-400">${fileSize}</div>
                        </div>
                    </div>
                </td>
                <td class="py-3 px-4">
                    <div class="text-xs text-gray-700 font-mono truncate max-w-[160px]" title="${inv.invoice_number || '-'}">${inv.invoice_number || '-'}</div>
                </td>
                <td class="py-3 px-4">
                    <div class="text-sm font-medium text-gray-900">${inv.client_name || 'Cliente Removido'}</div>
                    <div class="text-xs text-gray-500"><a href="project_admin.php?id=${inv.project_id}" class="hover:underline hover:text-purple-600">${inv.project_name || 'Projeto ID: '+inv.project_id}</a></div>
                </td>
                <td class="py-3 px-4 text-sm text-gray-900 whitespace-nowrap">${dataEmissao}</td>
                <td class="py-3 px-4 text-sm font-medium text-green-600 whitespace-nowrap">${valor}</td>
                <td class="py-3 px-4">
                    <div class="text-xs text-gray-600">${dataUpload}</div>
                    ${inv.notes ? `<div class="text-xs text-gray-500 mt-0.5 max-w-[120px] truncate" title="${inv.notes}">${inv.notes}</div>` : ''}
                </td>
                <td class="py-3 px-4 text-center">
                    <div class="flex items-center justify-center gap-1.5">
                        <a href="api_project_invoices.php?action=download&id=${inv.id}" target="_blank"
                           class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-colors text-xs font-medium" title="Baixar PDF">
                            <i class="fas fa-download"></i> Baixar
                        </a>
                        <button onclick="editarNota(${inv.id})"
                           class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-500 hover:text-white transition-colors text-xs font-medium" title="Editar">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <button onclick="excluirNota(${inv.id}, this)"
                           class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-colors text-xs font-medium" title="Excluir">
                            <i class="fas fa-trash"></i> Excluir
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    // Atualizar paginação
    const container = document.getElementById('paginacaoContainer');
    const info = document.getElementById('paginacaoInfo');
    const botoes = document.getElementById('paginacaoBotoes');

    if (total === 0) {
        container.classList.add('hidden');
        return;
    }
    container.classList.remove('hidden');
    info.textContent = `Exibindo ${start + 1}–${end} de ${total} nota(s)`;

    botoes.innerHTML = '';
    // Botão Anterior
    const btnPrev = document.createElement('button');
    btnPrev.className = `px-2.5 py-1.5 rounded-lg text-xs font-medium border ${ page === 1 ? 'text-gray-300 border-gray-200 cursor-not-allowed' : 'text-gray-600 border-gray-300 hover:bg-gray-100 cursor-pointer' }`;
    btnPrev.innerHTML = '<i class="fas fa-chevron-left"></i>';
    btnPrev.disabled = page === 1;
    btnPrev.onclick = () => renderPage(page - 1);
    botoes.appendChild(btnPrev);

    // Números de página
    const maxVisible = 5;
    let startPage = Math.max(1, page - Math.floor(maxVisible / 2));
    let endPage = Math.min(totalPages, startPage + maxVisible - 1);
    if (endPage - startPage < maxVisible - 1) startPage = Math.max(1, endPage - maxVisible + 1);

    for (let i = startPage; i <= endPage; i++) {
        const btn = document.createElement('button');
        btn.className = `px-2.5 py-1.5 rounded-lg text-xs font-medium border ${ i === page ? 'bg-purple-600 text-white border-purple-600' : 'text-gray-600 border-gray-300 hover:bg-gray-100' }`;
        btn.textContent = i;
        btn.onclick = () => renderPage(i);
        botoes.appendChild(btn);
    }

    // Botão Próximo
    const btnNext = document.createElement('button');
    btnNext.className = `px-2.5 py-1.5 rounded-lg text-xs font-medium border ${ page === totalPages ? 'text-gray-300 border-gray-200 cursor-not-allowed' : 'text-gray-600 border-gray-300 hover:bg-gray-100 cursor-pointer' }`;
    btnNext.innerHTML = '<i class="fas fa-chevron-right"></i>';
    btnNext.disabled = page === totalPages;
    btnNext.onclick = () => renderPage(page + 1);
    botoes.appendChild(btnNext);
}

function carregarNotas() {
    const inicio = document.getElementById('filtroInicio').value;
    const fim = document.getElementById('filtroFim').value;
    const cliente = document.getElementById('filtroCliente').value;
    
    const tbody = document.getElementById('tabelaNotas');
    tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-gray-500"><i class="fas fa-circle-notch fa-spin text-3xl mb-3 text-purple-500"></i><p>Carregando notas fiscais...</p></td></tr>';
    document.getElementById('paginacaoContainer').classList.add('hidden');
    document.getElementById('qtdNotas').innerText = '0';
    document.getElementById('valTotalNotas').innerText = 'R$ 0,00';

    fetch(`api_project_invoices.php?action=list_all&start_date=${inicio}&end_date=${fim}&client_id=${cliente}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('qtdNotas').innerText = data.summary.total_invoices;
                document.getElementById('valTotalNotas').innerText = formatMoney(data.summary.total_amount);
                _allInvoices = data.invoices;
                renderPage(1);
            } else {
                tbody.innerHTML = `<tr><td colspan="7" class="py-12 text-center text-red-500">Erro: ${data.message}</td></tr>`;
            }
        })
        .catch(e => {
            console.error(e);
            tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-red-500">Erro ao carregar as notas fiscais.</td></tr>';
        });
}

function excluirNota(id, btn) {
    if (!confirm('Tem certeza que deseja excluir esta nota fiscal?')) return;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    const fd = new FormData();
    fd.append('id', id);
    fetch('api_project_invoices.php?action=delete', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                _allInvoices = _allInvoices.filter(inv => inv.id != id);
                document.getElementById('qtdNotas').innerText = _allInvoices.length;
                renderPage(_currentPage > Math.ceil(_allInvoices.length / PER_PAGE) ? Math.max(1, _currentPage - 1) : _currentPage);
            } else {
                alert('Erro: ' + d.message);
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-trash"></i> Excluir';
            }
        })
        .catch(() => { btn.disabled = false; btn.innerHTML = '<i class="fas fa-trash"></i> Excluir'; });
}

function editarNota(id) {
    // Redireciona para o projeto correspondente onde existe a aba de notas fiscais
    const inv = _allInvoices.find(i => i.id == id);
    if (inv) {
        window.open(`project_admin.php?id=${inv.project_id}#invoices`, '_blank');
    }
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

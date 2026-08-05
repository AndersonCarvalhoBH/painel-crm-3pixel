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
$anoAtual = date('Y');
$anoInicio = $anoAtual . '-01-01';
$anoFim    = $anoAtual . '-12-31';

$minAno = 2018;
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SELECT id, name FROM clients ORDER BY name ASC");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $clients = [];
}

try {
    if (!empty($pdo)) {
        $stmtMin = $pdo->query("SELECT MIN(YEAR(COALESCE(issue_date, upload_date))) FROM project_invoices WHERE issue_date IS NOT NULL OR upload_date IS NOT NULL");
        $dbMin = (int)$stmtMin->fetchColumn();
        if ($dbMin >= 2000 && $dbMin <= (int)$anoAtual) {
            $minAno = min($minAno, $dbMin);
        }
    }
} catch (Exception $e) {
    // Keep default minAno
}
?>

<!-- Header Padrão -->
<header class="bg-white border-b border-gray-200 px-4 md:px-8 py-3.5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-lg md:text-2xl font-bold text-gray-900">Notas Fiscais Cadastradas</h1>
            <p class="text-xs md:text-sm text-gray-500">Gestão de todas as notas fiscais dos projetos</p>
        </div>
        <div class="flex items-center gap-2 self-start sm:self-auto">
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

<div class="p-4 md:p-8 space-y-5">

    <!-- Painel de Filtros -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">

            <!-- Filtro Ano -->
            <div class="flex flex-col gap-1">
                <label class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Ano</label>
                <select id="filtroAno" onchange="onAnoChange()" class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2 text-gray-700 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    <option value="all">Todos os Anos</option>
                    <?php for ($y = (int)$anoAtual; $y >= $minAno; $y--): ?>
                        <option value="<?= $y ?>" <?= $y == $anoAtual ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>


            <!-- Filtro Data Início -->
            <div class="flex flex-col gap-1">
                <label class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Data Início</label>
                <input type="date" id="filtroInicio" value="<?= $anoInicio ?>"
                       class="w-full text-sm border border-gray-200 rounded-lg px-3 py-1.5 text-gray-700 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
            </div>

            <!-- Filtro Data Fim -->
            <div class="flex flex-col gap-1">
                <label class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Data Fim</label>
                <input type="date" id="filtroFim" value="<?= $anoFim ?>"
                       class="w-full text-sm border border-gray-200 rounded-lg px-3 py-1.5 text-gray-700 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
            </div>

            <!-- Filtro Cliente (Busca Interativa + AJAX) -->
            <div class="flex flex-col gap-1 relative" id="clienteFilterWrap">
                <label class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Cliente</label>
                <div class="relative">
                    <input type="text" id="filtroClienteBusca"
                           placeholder="Todos os Clientes (digite para buscar...)"
                           oninput="filtrarDropdownClientes()"
                           onfocus="abrirDropdownClientes()"
                           autocomplete="off"
                           class="w-full text-sm border border-gray-200 rounded-lg pl-3 pr-8 py-2 text-gray-700 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    <button type="button" id="btnLimparClienteBusca" onclick="limparClienteBusca()" class="absolute right-2.5 top-2.5 text-gray-400 hover:text-purple-600 hidden text-xs" title="Limpar cliente">
                        <i class="fas fa-times-circle"></i>
                    </button>
                </div>
                <input type="hidden" id="filtroCliente" value="">
                <!-- Dropdown de Sugestões / Clientes -->
                <div id="dropdownClientesBox" class="absolute left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl max-h-60 overflow-y-auto z-50 hidden">
                    <div id="listaClientesDropdown" class="py-1 text-xs divide-y divide-gray-50"></div>
                </div>
            </div>
        </div>

        <!-- Botões de Ação do Filtro -->
        <div class="flex items-center gap-2 pt-1">
            <button onclick="carregarNotas()" class="flex-1 sm:flex-none bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition text-sm font-semibold flex items-center justify-center gap-2 shadow-sm">
                <i class="fas fa-search"></i> Filtrar
            </button>
            <button onclick="limparFiltros()" class="flex-1 sm:flex-none bg-gray-100 text-gray-600 px-4 py-2 rounded-lg hover:bg-gray-200 transition text-sm font-medium flex items-center justify-center gap-2">
                <i class="fas fa-times"></i> Limpar
            </button>
        </div>

        <!-- Atalhos de Mês -->
        <div class="mt-3 pt-3 border-t border-gray-100">
            <span class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider block mb-1.5">Mês rápido:</span>
            <div class="flex flex-wrap gap-1.5" id="mesesBotoes"></div>
        </div>
    </div>

    <!-- Cards Resumo -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-5 shadow-sm relative overflow-hidden">
            <div class="absolute left-0 top-0 h-full w-1 bg-purple-500"></div>
            <div class="flex justify-between items-start mb-2">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Total de Notas</p>
                    <p class="text-[9px] text-purple-600 font-medium">No período selecionado</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center text-xs">
                    <i class="fas fa-file-invoice"></i>
                </div>
            </div>
            <h3 class="text-xl font-bold text-gray-900" id="qtdNotas">0</h3>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-5 shadow-sm relative overflow-hidden">
            <div class="absolute left-0 top-0 h-full w-1 bg-green-500"></div>
            <div class="flex justify-between items-start mb-2">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Valor Total Emitido</p>
                    <p class="text-[9px] text-green-600 font-medium">No período selecionado</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-green-50 text-green-600 flex items-center justify-center text-xs">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
            <h3 class="text-xl font-bold text-gray-900" id="valTotalNotas">R$ 0,00</h3>
        </div>
    </div>

    <!-- Tabela de Notas Fiscais -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="py-3 px-3 sm:px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Arquivo</th>
                        <th class="py-3 px-3 sm:px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden sm:table-cell">Número NF</th>
                        <th class="py-3 px-3 sm:px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Cliente / Projeto</th>
                        <th class="py-3 px-3 sm:px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Emissão</th>
                        <th class="py-3 px-3 sm:px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Valor</th>
                        <th class="py-3 px-3 sm:px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">Upload</th>
                        <th class="text-center py-3 px-3 sm:px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Ações</th>
                    </tr>
                </thead>
                <tbody id="tabelaNotas" class="divide-y divide-gray-200">
                    <tr>
                        <td colspan="7" class="py-12 text-center text-gray-500">
                            <i class="fas fa-spinner fa-spin mr-2"></i>Carregando notas fiscais...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        <div id="paginacaoContainer" class="border-t border-gray-200 px-4 py-3 flex flex-col sm:flex-row items-center justify-between gap-3" style="display:none">
            <div class="text-xs sm:text-sm text-gray-500 text-center sm:text-left" id="paginacaoInfo"></div>
            <div class="flex items-center gap-1 flex-wrap justify-center" id="paginacaoBotoes"></div>
        </div>
    </div>
</div>

<script>
// ─── Utilitários ───────────────────────────────────────────
function formatMoney(v) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v);
}
function formatDate(s) {
    if (!s) return '-';
    var p = s.split('T')[0].split(' ')[0];
    var parts = p.split('-');
    if (parts.length === 3) return parts[2] + '/' + parts[1] + '/' + parts[0];
    return s;
}

// ─── Estado global ─────────────────────────────────────────
var _allInvoices = [];
var PER_PAGE = 10;
var _page = 1;

// ─── Paginação ─────────────────────────────────────────────
function renderPage(page) {
    var tbody = document.getElementById('tabelaNotas');
    var total = _allInvoices.length;
    var totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
    if (page < 1) page = 1;
    if (page > totalPages) page = totalPages;
    _page = page;
    var start = (page - 1) * PER_PAGE;
    var end   = Math.min(start + PER_PAGE, total);
    var items = _allInvoices.slice(start, end);

    tbody.innerHTML = '';
    if (items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-gray-400"><i class="fas fa-file-invoice text-4xl mb-3 block opacity-30"></i>Nenhuma nota fiscal encontrada neste período.</td></tr>';
    } else {
        for (var k = 0; k < items.length; k++) {
            var inv = items[k];
            var dataEmissao = inv.issue_date ? formatDate(inv.issue_date) : (inv.upload_date ? formatDate(inv.upload_date) : '-');
            var dataUpload  = inv.upload_date ? formatDate(inv.upload_date) : '-';
            var valor       = inv.amount ? formatMoney(inv.amount) : '-';
            var fileName    = inv.file_name || 'Nota Fiscal';
            var fileSize    = inv.file_size ? (inv.file_size / 1024).toFixed(1) + ' KB' : '';
            var notesHtml   = inv.notes ? '<div class="text-xs text-gray-400 mt-0.5 max-w-[120px] truncate" title="' + inv.notes + '">' + inv.notes + '</div>' : '';
            var invoiceNum  = inv.invoice_number ? inv.invoice_number : '-';

            var tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50 transition-colors';
            tr.innerHTML =
                '<td class="py-3 px-3 sm:px-4">' +
                    '<div class="flex items-center gap-2">' +
                        '<i class="fas fa-file-pdf text-red-500 text-base sm:text-lg flex-shrink-0"></i>' +
                        '<div class="min-w-0">' +
                            '<div class="text-xs font-medium text-gray-800 truncate max-w-[120px] sm:max-w-[180px]" title="' + fileName + '">' + fileName + '</div>' +
                            '<div class="text-[10px] text-gray-400">' + fileSize + '</div>' +
                            '<div class="text-[10px] text-gray-500 font-mono sm:hidden">NF: ' + invoiceNum + '</div>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
                '<td class="py-3 px-3 sm:px-4 hidden sm:table-cell"><div class="text-xs text-gray-600 font-mono truncate max-w-[150px]" title="' + invoiceNum + '">' + invoiceNum + '</div></td>' +
                '<td class="py-3 px-3 sm:px-4">' +
                    '<div class="text-xs sm:text-sm font-medium text-gray-900 truncate max-w-[120px] sm:max-w-none">' + (inv.client_name || 'Cliente Removido') + '</div>' +
                    '<div class="text-[11px] sm:text-xs text-gray-500 truncate max-w-[120px] sm:max-w-none"><a href="project_admin.php?id=' + inv.project_id + '" class="hover:underline hover:text-purple-600">' + (inv.project_name || 'Projeto #' + inv.project_id) + '</a></div>' +
                '</td>' +
                '<td class="py-3 px-3 sm:px-4 text-xs sm:text-sm text-gray-900 whitespace-nowrap">' + dataEmissao + '</td>' +
                '<td class="py-3 px-3 sm:px-4 text-xs sm:text-sm font-semibold text-green-600 whitespace-nowrap">' + valor + '</td>' +
                '<td class="py-3 px-3 sm:px-4 hidden md:table-cell"><div class="text-xs text-gray-500">' + dataUpload + '</div>' + notesHtml + '</td>' +
                '<td class="py-3 px-3 sm:px-4">' +
                    '<div class="flex items-center justify-center gap-1 sm:gap-1.5">' +
                        '<a href="api_project_invoices.php?action=download&id=' + inv.id + '" target="_blank" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-colors text-xs font-medium" title="Baixar PDF"><i class="fas fa-download"></i><span class="hidden md:inline"> Baixar</span></a>' +
                        '<button onclick="editarNota(' + inv.id + ')" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-500 hover:text-white transition-colors text-xs font-medium" title="Editar"><i class="fas fa-edit"></i><span class="hidden md:inline"> Editar</span></button>' +
                        '<button onclick="excluirNota(' + inv.id + ', this)" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-colors text-xs font-medium" title="Excluir"><i class="fas fa-trash"></i><span class="hidden md:inline"> Excluir</span></button>' +
                    '</div>' +
                '</td>';
            tbody.appendChild(tr);
        }
    }

    // Controles de paginação
    var container = document.getElementById('paginacaoContainer');
    var info      = document.getElementById('paginacaoInfo');
    var botoes    = document.getElementById('paginacaoBotoes');

    if (total === 0) {
        container.style.display = 'none';
        return;
    }
    container.style.display = 'flex';
    info.textContent = 'Exibindo ' + (start + 1) + '–' + end + ' de ' + total + ' nota(s)';

    botoes.innerHTML = '';

    function makePgBtn(label, targetPage, isActive, isDisabled) {
        var b = document.createElement('button');
        b.type = 'button';
        b.innerHTML = label;
        b.disabled = isDisabled;
        if (isActive) {
            b.className = 'px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg text-xs font-semibold bg-purple-600 text-white border border-purple-600';
        } else if (isDisabled) {
            b.className = 'px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg text-xs font-medium text-gray-300 border border-gray-200 cursor-not-allowed';
        } else {
            b.className = 'px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg text-xs font-medium text-gray-600 border border-gray-300 hover:bg-gray-100 cursor-pointer';
            (function(tp) { b.onclick = function() { renderPage(tp); }; })(targetPage);
        }
        return b;
    }

    botoes.appendChild(makePgBtn('<i class="fas fa-chevron-left"></i>', page - 1, false, page === 1));

    var maxVisible = 5;
    var startP = Math.max(1, page - Math.floor(maxVisible / 2));
    var endP   = Math.min(totalPages, startP + maxVisible - 1);
    if (endP - startP < maxVisible - 1) startP = Math.max(1, endP - maxVisible + 1);

    for (var i = startP; i <= endP; i++) {
        botoes.appendChild(makePgBtn(String(i), i, i === page, false));
    }

    botoes.appendChild(makePgBtn('<i class="fas fa-chevron-right"></i>', page + 1, false, page === totalPages));
}

// ─── Carregar notas ────────────────────────────────────────
function carregarNotas() {
    var inicio  = document.getElementById('filtroInicio').value;
    var fim     = document.getElementById('filtroFim').value;
    var cliente = document.getElementById('filtroCliente').value;

    if (!inicio || !fim) { alert('Selecione o período de datas.'); return; }

    var tbody = document.getElementById('tabelaNotas');
    tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-gray-400"><i class="fas fa-circle-notch fa-spin text-3xl mb-3 text-purple-400 block"></i>Carregando notas fiscais...</td></tr>';
    document.getElementById('paginacaoContainer').style.display = 'none';
    document.getElementById('qtdNotas').innerText = '0';
    document.getElementById('valTotalNotas').innerText = 'R$ 0,00';

    fetch('api_project_invoices.php?action=list_all&start_date=' + inicio + '&end_date=' + fim + '&client_id=' + cliente)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                document.getElementById('qtdNotas').innerText      = data.summary.total_invoices;
                document.getElementById('valTotalNotas').innerText = formatMoney(data.summary.total_amount);
                _allInvoices = data.invoices || [];
                renderPage(1);
            } else {
                _allInvoices = [];
                tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-red-500">Erro: ' + (data.message || 'desconhecido') + '</td></tr>';
            }
        })
        .catch(function(e) {
            console.error(e);
            tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-red-500">Erro ao carregar as notas fiscais.</td></tr>';
        });
}

// ─── Filtro por ano / mês rápido ───────────────────────────
var MESES = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];

function onAnoChange() {
    var ano = document.getElementById('filtroAno').value;
    var anoAtual = new Date().getFullYear();
    if (ano === 'all') {
        document.getElementById('filtroInicio').value = '2010-01-01';
        document.getElementById('filtroFim').value    = anoAtual + '-12-31';
        gerarBotoesMeses(anoAtual);
    } else {
        document.getElementById('filtroInicio').value = ano + '-01-01';
        document.getElementById('filtroFim').value    = ano + '-12-31';
        gerarBotoesMeses(ano);
    }
    carregarNotas();
}

function filtrarMes(ano, mes) {
    var anoSel = document.getElementById('filtroAno').value;
    var targetAno = (anoSel === 'all') ? new Date().getFullYear() : parseInt(ano);
    var mm   = mes < 10 ? '0' + mes : String(mes);
    var dias = new Date(targetAno, mes, 0).getDate();
    var dd   = dias < 10 ? '0' + dias : String(dias);
    document.getElementById('filtroInicio').value = targetAno + '-' + mm + '-01';
    document.getElementById('filtroFim').value    = targetAno + '-' + mm + '-' + dd;
    // Highlight ativo
    document.querySelectorAll('.mes-btn').forEach(function(b) {
        b.className = 'mes-btn px-2.5 py-1.5 rounded-lg text-xs font-medium border border-gray-200 bg-white text-gray-600 hover:bg-purple-50 hover:border-purple-400 transition-colors';
    });
    var btn = document.getElementById('mes-btn-' + mes);
    if (btn) btn.className = 'mes-btn px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-purple-600 bg-purple-600 text-white transition-colors';
    carregarNotas();
}

function gerarBotoesMeses(ano) {
    var container = document.getElementById('mesesBotoes');
    container.innerHTML = '';
    var targetAno = (ano === 'all') ? new Date().getFullYear() : ano;

    // Botão "Ano todo"
    var btnAll = document.createElement('button');
    btnAll.type = 'button';
    btnAll.id   = 'mes-btn-0';
    btnAll.className = 'mes-btn px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-purple-600 bg-purple-600 text-white transition-colors';
    btnAll.textContent = 'Ano todo';
    btnAll.onclick = function() {
        var anoSel = document.getElementById('filtroAno').value;
        if (anoSel === 'all') {
            document.getElementById('filtroInicio').value = '2010-01-01';
            document.getElementById('filtroFim').value    = new Date().getFullYear() + '-12-31';
        } else {
            document.getElementById('filtroInicio').value = targetAno + '-01-01';
            document.getElementById('filtroFim').value    = targetAno + '-12-31';
        }
        document.querySelectorAll('.mes-btn').forEach(function(b) {
            b.className = 'mes-btn px-2.5 py-1.5 rounded-lg text-xs font-medium border border-gray-200 bg-white text-gray-600 hover:bg-purple-50 hover:border-purple-400 transition-colors';
        });
        btnAll.className = 'mes-btn px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-purple-600 bg-purple-600 text-white transition-colors';
        carregarNotas();
    };
    container.appendChild(btnAll);

    for (var m = 1; m <= 12; m++) {
        (function(mes) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.id   = 'mes-btn-' + mes;
            btn.className = 'mes-btn px-2.5 py-1.5 rounded-lg text-xs font-medium border border-gray-200 bg-white text-gray-600 hover:bg-purple-50 hover:border-purple-400 transition-colors';
            btn.textContent = MESES[mes - 1];
            btn.onclick = function() { filtrarMes(targetAno, mes); };
            container.appendChild(btn);
        })(m);
    }
}

function limparFiltros() {
    var anoAtual = new Date().getFullYear();
    document.getElementById('filtroAno').value     = anoAtual;
    document.getElementById('filtroInicio').value  = anoAtual + '-01-01';
    document.getElementById('filtroFim').value     = anoAtual + '-12-31';
    document.getElementById('filtroCliente').value = '';
    document.getElementById('filtroClienteBusca').value = '';
    var btnClear = document.getElementById('btnLimparClienteBusca');
    if (btnClear) btnClear.classList.add('hidden');
    document.querySelectorAll('.mes-btn').forEach(function(b) {
        b.className = 'mes-btn px-2.5 py-1.5 rounded-lg text-xs font-medium border border-gray-200 bg-white text-gray-600 hover:bg-purple-50 hover:border-purple-400 transition-colors';
    });
    var btnAll = document.getElementById('mes-btn-0');
    if (btnAll) btnAll.className = 'mes-btn px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-purple-600 bg-purple-600 text-white transition-colors';
    carregarNotas();
}

// ─── Busca Interativa de Clientes (com Fallback AJAX) ────────────────
var ALL_CLIENTS = <?= json_encode($clients) ?>;

function escapeHtml(text) {
    var div = document.createElement('div');
    div.innerText = text;
    return div.innerHTML;
}

function renderListaClientes(items) {
    var box = document.getElementById('listaClientesDropdown');
    if (!box) return;
    box.innerHTML = '';

    // Opção "Todos os Clientes"
    var divAll = document.createElement('div');
    divAll.className = 'px-3 py-2 hover:bg-purple-50 cursor-pointer font-medium text-purple-700 flex items-center justify-between transition-colors';
    divAll.innerHTML = '<span>Todos os Clientes</span>';
    divAll.onclick = function() { selecionarCliente('', ''); };
    box.appendChild(divAll);

    if (!items || items.length === 0) {
        var divEmpty = document.createElement('div');
        divEmpty.className = 'px-3 py-3 text-gray-400 text-center italic';
        divEmpty.textContent = 'Nenhum cliente encontrado';
        box.appendChild(divEmpty);
        return;
    }

    items.forEach(function(c) {
        var d = document.createElement('div');
        d.className = 'px-3 py-2 hover:bg-purple-50 cursor-pointer text-gray-700 flex items-center justify-between transition-colors';
        d.innerHTML = '<span class="font-medium">' + escapeHtml(c.name) + '</span>';
        d.onclick = function() { selecionarCliente(c.id, c.name); };
        box.appendChild(d);
    });
}

function abrirDropdownClientes() {
    var box = document.getElementById('dropdownClientesBox');
    if (box) {
        box.classList.remove('hidden');
        filtrarDropdownClientes();
    }
}

function filtrarDropdownClientes() {
    var termo = (document.getElementById('filtroClienteBusca').value || '').trim().toLowerCase();
    var btnClear = document.getElementById('btnLimparClienteBusca');
    if (btnClear) {
        if (termo.length > 0) btnClear.classList.remove('hidden');
        else if (!document.getElementById('filtroCliente').value) btnClear.classList.add('hidden');
    }

    var filtrados = ALL_CLIENTS.filter(function(c) {
        return (c.name || '').toLowerCase().indexOf(termo) !== -1;
    });

    renderListaClientes(filtrados);
    var box = document.getElementById('dropdownClientesBox');
    if (box) box.classList.remove('hidden');

    // Se digitou algo e não achou na memória local, faz busca AJAX
    if (termo.length >= 2 && filtrados.length === 0) {
        fetch('api_project_invoices.php?action=search_clients&q=' + encodeURIComponent(termo))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success && data.clients) {
                    renderListaClientes(data.clients);
                }
            })
            .catch(function(e) {});
    }
}

function selecionarCliente(id, name) {
    document.getElementById('filtroCliente').value = id;
    var inputBusca = document.getElementById('filtroClienteBusca');
    var btnClear   = document.getElementById('btnLimparClienteBusca');
    if (id) {
        inputBusca.value = name;
        if (btnClear) btnClear.classList.remove('hidden');
    } else {
        inputBusca.value = '';
        if (btnClear) btnClear.classList.add('hidden');
    }
    var box = document.getElementById('dropdownClientesBox');
    if (box) box.classList.add('hidden');
    carregarNotas();
}

function limparClienteBusca() {
    document.getElementById('filtroCliente').value = '';
    document.getElementById('filtroClienteBusca').value = '';
    var btnClear = document.getElementById('btnLimparClienteBusca');
    if (btnClear) btnClear.classList.add('hidden');
    var box = document.getElementById('dropdownClientesBox');
    if (box) box.classList.add('hidden');
    carregarNotas();
}

// Fechar dropdown ao clicar fora
document.addEventListener('click', function(e) {
    var wrap = document.getElementById('clienteFilterWrap');
    if (wrap && !wrap.contains(e.target)) {
        var box = document.getElementById('dropdownClientesBox');
        if (box) box.classList.add('hidden');
    }
});



// ─── Ações ─────────────────────────────────────────────────
function excluirNota(id, btn) {
    if (!confirm('Tem certeza que deseja excluir esta nota fiscal?')) return;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    var fd = new FormData();
    fd.append('id', id);
    fetch('api_project_invoices.php?action=delete', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d.success) {
                _allInvoices = _allInvoices.filter(function(inv) { return inv.id != id; });
                document.getElementById('qtdNotas').innerText = _allInvoices.length;
                var newPage = (_page > Math.ceil(_allInvoices.length / PER_PAGE)) ? Math.max(1, _page - 1) : _page;
                renderPage(newPage);
            } else {
                alert('Erro: ' + d.message);
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-trash"></i> Excluir';
            }
        })
        .catch(function() { btn.disabled = false; btn.innerHTML = '<i class="fas fa-trash"></i> Excluir'; });
}

function editarNota(id) {
    for (var k = 0; k < _allInvoices.length; k++) {
        if (_allInvoices[k].id == id) {
            window.open('project_admin.php?id=' + _allInvoices[k].project_id + '&tab=invoices', '_blank');
            return;
        }
    }
}

function exportarRelatorio() {
    var i = document.getElementById('filtroInicio').value;
    var f = document.getElementById('filtroFim').value;
    var c = document.getElementById('filtroCliente').value;
    window.location.href = 'api_project_invoices.php?action=export_csv&start_date=' + i + '&end_date=' + f + '&client_id=' + c;
}

function exportarRelatorioPDF() {
    var i = document.getElementById('filtroInicio').value;
    var f = document.getElementById('filtroFim').value;
    var c = document.getElementById('filtroCliente').value;
    window.open('api_project_invoices.php?action=export_pdf&start_date=' + i + '&end_date=' + f + '&client_id=' + c, '_blank');
}

// ─── Init ──────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    gerarBotoesMeses(document.getElementById('filtroAno').value);
    carregarNotas();
});
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

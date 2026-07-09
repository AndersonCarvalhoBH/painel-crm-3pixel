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

$pageTitle = 'Financeiro';
$activeMenu = 'financeiro';
include __DIR__ . '/partials/admin_layout_start.php';

$currentMonthStart = date('Y-m-01');
$currentMonthEnd = date('Y-m-t');
?>

<!-- Header Padrão -->
<header class="bg-white border-b border-gray-200 px-8 py-4">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Financeiro</h1>
            <p class="text-sm text-gray-500 mt-1">Fluxo de caixa e cobranças via Asaas</p>
        </div>
        
        <!-- Filtros no Header -->
        <div class="flex items-center gap-2">
            <div class="flex items-center bg-gray-50 rounded-lg p-1 border border-gray-200">
                <span class="text-xs font-medium text-gray-500 px-2">Período:</span>
                <input type="date" id="financeiroInicio" value="<?= $currentMonthStart ?>" class="bg-transparent text-sm border-none focus:ring-0 p-1 text-gray-700">
                <span class="text-gray-400">-</span>
                <input type="date" id="financeiroFim" value="<?= $currentMonthEnd ?>" class="bg-transparent text-sm border-none focus:ring-0 p-1 text-gray-700">
            </div>
            <button onclick="sincronizarAsaas()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition text-sm font-medium flex items-center shadow-sm border border-gray-200 mr-2">
                <i class="fas fa-sync-alt mr-2 text-blue-500"></i>Sincronizar
            </button>
            <button onclick="carregarFinanceiro()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition text-sm font-medium flex items-center shadow-sm">
                <i class="fas fa-filter mr-2"></i>Filtrar
            </button>
        </div>
    </div>
</header>

<!-- Menu de Navegação entre Seções -->
<div class="bg-white border-b border-gray-200 px-4 md:px-8 py-3 flex items-center justify-between gap-4 overflow-x-auto whitespace-nowrap bg-gray-50/50">
    <div class="flex items-center gap-2 md:gap-3">
        <a href="financeiro.php" class="px-3 md:px-4 py-2 rounded-lg text-sm font-medium bg-white text-blue-600 shadow-sm ring-1 ring-gray-200">
            <i class="fas fa-chart-line mr-2"></i>Dashboard
        </a>
        <div class="h-6 w-px bg-gray-300 mx-1 hidden md:block"></div>
        <button onclick="abrirNovaReceitaManual()" class="px-3 md:px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-white hover:text-green-600 transition-all hover:shadow-sm">
            <i class="fas fa-hand-holding-dollar mr-2 text-green-500"></i>Receita Pix
        </button>
        <button onclick="abrirNovaDespesa()" class="px-3 md:px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-white hover:text-red-600 transition-all hover:shadow-sm">
            <i class="fas fa-minus-circle mr-2 text-red-400"></i><span class="hidden md:inline">Nova </span>Despesa
        </button>
        <a href="financeiro_criar_cobranca.php" class="px-3 md:px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-white hover:text-blue-600 transition-all hover:shadow-sm">
            <i class="fas fa-plus-circle mr-2 text-blue-400"></i><span class="hidden md:inline">Nova </span>Cobrança
        </a>
        <a href="financeiro_historico_cobrancas.php" class="px-3 md:px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-white hover:shadow-sm transition-all">
            <i class="fas fa-history mr-2"></i>Histórico
        </a>
        <a href="financeiro_notas_fiscais.php" class="px-3 md:px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-white hover:shadow-sm transition-all">
            <i class="fas fa-file-invoice mr-2 text-purple-500"></i>Notas Fiscais
        </a>
    </div>
</div>

<div class="p-8 space-y-8">
    
    <!-- Cards Resumo (KPIs) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-4">
        
        <!-- Entradas (Recebido Líquido) -->
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('net')" id="card-net">
            <div class="absolute left-0 top-0 h-full w-1 bg-emerald-500"></div>
            <div class="flex justify-between items-start mb-3">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Entradas (Líquido)</p>
                    <p class="text-[9px] text-emerald-600 font-medium">Já descontado taxas</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
                    <i class="fas fa-arrow-up"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-900" id="valRecebidoNet">R$ -</h3>
                <p class="text-[10px] text-gray-400 mt-1" id="qtdRecebido">- transações</p>
            </div>
        </div>

        <!-- Recebido Bruto -->
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('received')" id="card-received">
            <div class="absolute left-0 top-0 h-full w-1 bg-green-400"></div>
            <div class="flex justify-between items-start mb-3">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Recebido Bruto</p>
                    <p class="text-[9px] text-green-600 font-medium">Valor total recebido</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-green-50 text-green-600 flex items-center justify-center text-xs">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-900" id="valRecebido">R$ -</h3>
                <p class="text-[10px] text-gray-400 mt-1" id="qtdRecebidoBruto">- cobranças</p>
            </div>
        </div>

        <!-- Taxas Asaas -->
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('fees')" id="card-fees">
            <div class="absolute left-0 top-0 h-full w-1 bg-orange-400"></div>
            <div class="flex justify-between items-start mb-3">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Taxas Asaas</p>
                    <p class="text-[9px] text-orange-600 font-medium">Total tarifas cobradas</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-orange-50 text-orange-600 flex items-center justify-center text-xs">
                    <i class="fas fa-percentage"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-orange-600" id="valTaxas">R$ -</h3>
                <!-- Breakdown das duas taxas -->
                <div class="mt-2 space-y-0.5">
                    <div class="flex justify-between items-center">
                        <span class="text-[9px] text-gray-400 flex items-center gap-1">
                            <i class="fas fa-barcode w-3"></i>Boleto/PIX
                        </span>
                        <span class="text-[9px] font-medium text-gray-600" id="feeProcessamento">R$ -</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-[9px] text-gray-400 flex items-center gap-1">
                            <i class="fas fa-bell w-3"></i>Mensagens
                        </span>
                        <span class="text-[9px] font-medium text-gray-600" id="feeMensagem">R$ -</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Saídas (Despesas) -->
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('expenses')" id="card-expenses">
            <div class="absolute left-0 top-0 h-full w-1 bg-red-500"></div>
            <div class="flex justify-between items-start mb-3">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Saídas (Despesas)</p>
                    <p class="text-[9px] text-red-600 font-medium">Custos operacionais</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-red-50 text-red-600 flex items-center justify-center text-xs">
                    <i class="fas fa-arrow-down"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-900" id="valDespesas">R$ -</h3>
                <p class="text-[10px] text-gray-400 mt-1" id="qtdDespesas">- lançamentos</p>
            </div>
        </div>

        <!-- Lucro Líquido -->
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
            <div class="absolute left-0 top-0 h-full w-1 bg-blue-600"></div>
            <div class="flex justify-between items-start mb-3">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Resultado (Lucro)</p>
                    <p class="text-[9px] text-blue-600 font-medium">Entradas - Saídas</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-900" id="valLucro">R$ -</h3>
                <p class="text-[10px] text-gray-400 mt-1">Saldo do período</p>
            </div>
        </div>

        <!-- A Receber -->
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('pending')" id="card-pending">
            <div class="absolute left-0 top-0 h-full w-1 bg-blue-400"></div>
            <div class="flex justify-between items-start mb-3">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">A Receber</p>
                    <p class="text-[9px] text-blue-500 font-medium">Previsão de entrada</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center text-xs">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-900" id="valAReceber">R$ -</h3>
                <p class="text-[10px] text-gray-400 mt-1" id="qtdAReceber">- faturas</p>
            </div>
        </div>

        <!-- Vencido -->
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('overdue')" id="card-overdue">
            <div class="absolute left-0 top-0 h-full w-1 bg-red-600"></div>
            <div class="flex justify-between items-start mb-3">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Vencidas</p>
                    <p class="text-[9px] text-red-600 font-medium">Atrasadas</p>
                </div>
                <div class="w-7 h-7 rounded-full bg-red-50 text-red-600 flex items-center justify-center text-xs">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-900" id="valVencido">R$ -</h3>
                <p class="text-[10px] text-gray-400 mt-1" id="qtdVencido">- faturas</p>
            </div>
        </div>
    </div>

    <!-- Gráfico de Evolução -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="text-base font-semibold text-gray-900 mb-6">Evolução Financeira</h3>
        <div class="relative h-80 w-full">
            <canvas id="financeiroChart"></canvas>
        </div>
    </div>

    <!-- Tabela de Lançamentos -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-200 flex justify-between items-center bg-gray-50/50">
            <div class="flex items-center gap-3">
                <h3 class="text-base font-semibold text-gray-900">Extrato de Lançamentos</h3>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600" id="tableCountBadge">0 itens</span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700 hidden" id="filterActiveBadge">
                    <i class="fas fa-filter mr-1"></i><span id="filterActiveText">Todos</span>
                    <button onclick="filterByCard('all')" class="ml-1.5 hover:text-blue-900" title="Limpar filtro">
                        <i class="fas fa-times text-[10px]"></i>
                    </button>
                </span>
            </div>
            <button onclick="exportarRelatorio()" class="inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                <i class="fas fa-download mr-1.5 text-gray-400"></i>Exportar
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Cliente</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Descrição</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Datas</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Valor</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="text-center py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white" id="tabelaFinanceiro">
                    <tr>
                        <td colspan="6" class="py-12 text-center text-gray-500">
                            <i class="fas fa-spinner fa-spin mr-2"></i>Carregando dados...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <!-- Paginação (Visual) -->
        <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex items-center justify-between">
            <div class="text-xs text-gray-500">
                Mostrando todos os registros do período
            </div>
        </div>
    </div>
</div>

<!-- Modal Nova Despesa -->
<div id="modalNovaDespesa" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900 bg-opacity-50 hidden transition-opacity">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4 p-6 relative">
        <button onclick="document.getElementById('modalNovaDespesa').classList.add('hidden')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="fas fa-times"></i>
        </button>
        <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center"><i class="fas fa-minus-circle text-red-500 mr-2"></i> Nova Despesa</h3>
        <form id="formNovaDespesa" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Descrição</label>
                <input type="text" name="description" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Ex: Conta de Luz">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Valor (R$)</label>
                <input type="text" name="amount" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500 money-mask" placeholder="0,00">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data</label>
                <input type="date" name="date" required value="<?= date('Y-m-d') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Categoria</label>
                <select name="category" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="Operacional">Operacional</option>
                    <option value="Pessoal">Pessoal</option>
                    <option value="Marketing">Marketing</option>
                    <option value="Serviços">Serviços</option>
                    <option value="Impostos">Impostos</option>
                    <option value="Outros">Outros</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    <i class="fas fa-university mr-1 text-gray-400"></i>Conta / Banco de Saída
                </label>
                <select name="bank_account_id" id="selectBankDespesa" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">-- Selecione o banco (opcional) --</option>
                </select>
                <p class="text-xs text-gray-400 mt-1">Bancos externos cadastrados em Configurações → Contas Bancárias</p>
            </div>
            <div class="flex items-center">
                <input type="checkbox" name="recurring" id="despesaRecorrente" class="h-4 w-4 text-blue-600 border-gray-300 rounded">
                <label for="despesaRecorrente" class="ml-2 block text-sm text-gray-900">Despesa Recorrente (Mensal)</label>
            </div>
            <div class="pt-2">
                <button type="submit" class="w-full bg-red-600 text-white py-2 rounded-lg font-medium hover:bg-red-700 transition shadow-sm flex justify-center items-center">
                    <span>Registrar Despesa</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Nova Receita Manual (PIX) -->
<div id="modalNovaReceitaManual" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900 bg-opacity-50 hidden transition-opacity">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4 p-6 relative">
        <button onclick="document.getElementById('modalNovaReceitaManual').classList.add('hidden')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="fas fa-times"></i>
        </button>
        <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center"><i class="fas fa-plus-circle text-green-500 mr-2"></i> Receita Pix (Manual)</h3>
        <form id="formNovaReceitaManual" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cliente</label>
                <input type="text" name="client_name" list="clientsDatalist" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Nome do Cliente ou Empresa">
                <datalist id="clientsDatalist"></datalist>
                <p class="text-xs text-gray-500 mt-1">Selecione da lista ou digite um novo.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Descrição</label>
                <input type="text" name="description" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Ex: Projeto Logo">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Valor Recebido (R$)</label>
                <input type="text" name="value" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500 money-mask" placeholder="0,00">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data do Recebimento</label>
                <input type="date" name="paid_at" required value="<?= date('Y-m-d') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    <i class="fas fa-university mr-1 text-gray-400"></i>Banco / Conta de Destino
                </label>
                <select name="bank_account_id" id="selectBankReceita" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-green-500 focus:border-green-500">
                    <option value="">-- Selecione o banco (opcional) --</option>
                </select>
                <p class="text-xs text-gray-400 mt-1">Bancos externos cadastrados em Configurações → Contas Bancárias</p>
            </div>
            <div class="pt-2">
                <button type="submit" class="w-full bg-green-600 text-white py-2 rounded-lg font-medium hover:bg-green-700 transition shadow-sm flex justify-center items-center">
                    <span>Registrar Entrada</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
    return dateString;
}

function sincronizarAsaas() {
    Swal.fire({
        title: 'Sincronizando...',
        text: 'Buscando saídas e transferências do Asaas',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('api_financeiro.php?action=sync')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Sincronizado!',
                    text: data.message,
                    timer: 2000,
                    showConfirmButton: false
                });
                carregarFinanceiro();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Erro na Sincronização',
                    text: data.message
                });
            }
        })
        .catch(e => {
            console.error(e);
            Swal.fire({
                icon: 'error',
                title: 'Erro',
                text: 'Falha na comunicação com o servidor.'
            });
        });
}

function carregarFinanceiro() {
    const inicio = document.getElementById('financeiroInicio').value;
    const fim = document.getElementById('financeiroFim').value;
    
    // Mostra loading
    const tbody = document.getElementById('tabelaFinanceiro');
    if(tbody) {
        tbody.innerHTML = '<tr><td colspan="6" class="py-12 text-center text-gray-500"><div class="flex flex-col items-center justify-center"><i class="fas fa-circle-notch fa-spin text-3xl mb-3 text-blue-500"></i><p>Sincronizando com Asaas...</p></div></td></tr>';
    }
    
    // Reset cards com loading state suave
    ['Recebido', 'RecebidoNet', 'Despesas', 'Lucro', 'AReceber'].forEach(k => {
        const el = document.getElementById(`val${k}`);
        if(el) el.classList.add('opacity-50');
    });
    
    // Armazena dados globais
    window.financeiroData = [];
    window.financeiroExpenses = [];

    fetch(`api_financeiro.php?action=list&start_date=${inicio}&end_date=${fim}`)
        .then(r => {
            if (r.status === 401) {
                window.location.href = 'login.php';
                throw new Error('Sessão expirada');
            }
            if (!r.ok) throw new Error(`HTTP ${r.status}`);
            return r.json();
        })
        .then(data => {
            if (data.success) {
                window.financeiroData = data.payments;
                window.financeiroExpenses = data.expenses || [];
                window.financeiroClients = data.clients_list || [];
                window.financeiroCategories = data.categories || [];
                atualizarSelectCategorias();
                atualizarCards(data.summary);
                renderizarGrafico(data.chart);
                
                // If filter was active, re-apply
                if(activeCardFilter !== 'all') filterByCard(activeCardFilter);
                else filterByCard('all');
                
            } else {
                if (data.redirect) { window.location.href = data.redirect; return; }
                if(tbody) tbody.innerHTML = `<tr><td colspan="6" class="py-12 text-center text-red-500 bg-red-50"><i class="fas fa-exclamation-circle text-2xl mb-2"></i><p>${data.message}</p></td></tr>`;
            }
        })
        .catch(e => {
            console.error('Erro financeiro:', e);
            if (e.message !== 'Sessão expirada') {
                if(tbody) tbody.innerHTML = '<tr><td colspan="6" class="py-12 text-center text-red-500"><p>Erro de conexão com o servidor.</p></td></tr>';
            }
        })
        .finally(() => {
             ['Recebido', 'RecebidoNet', 'Despesas', 'Lucro', 'AReceber'].forEach(k => {
                const el = document.getElementById(`val${k}`);
                if(el) el.classList.remove('opacity-50');
            });
        });
}

let financeiroChartInstance = null;

function renderizarGrafico(chartData) {
    const ctx = document.getElementById('financeiroChart');
    if(!ctx) return;
    
    // Destruir anterior se existir
    if(financeiroChartInstance) {
        financeiroChartInstance.destroy();
    }
    
    if(!chartData || chartData.length === 0) return;
    
    const labels = chartData.map(d => d.date);
    const dataReceived = chartData.map(d => d.received);
    const dataExpenses = chartData.map(d => d.expenses);
    const dataPending = chartData.map(d => d.pending);
    
    financeiroChartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Receitas',
                    data: dataReceived,
                    backgroundColor: '#10b981',
                    borderRadius: 4,
                    barPercentage: 0.6,
                    stack: 'Stack 0',
                },
                {
                    label: 'Despesas',
                    data: dataExpenses,
                    backgroundColor: '#ef4444',
                    borderRadius: 4,
                    barPercentage: 0.6,
                    stack: 'Stack 1', 
                },
                {
                    label: 'A Receber',
                    data: dataPending,
                    backgroundColor: '#3b82f6',
                    borderRadius: 4,
                    barPercentage: 0.6,
                    stack: 'Stack 2',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: { usePointStyle: true, boxWidth: 8 }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) { label += ': '; }
                            if (context.parsed.y !== null) {
                                label += new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(context.parsed.y);
                            }
                            return label;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { borderDash: [2, 4], drawBorder: false },
                    ticks: {
                        callback: function(value) {
                            return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL', maximumSignificantDigits: 3 }).format(value);
                        }
                    },
                    stacked: true
                },
                x: {
                    grid: { display: false },
                    stacked: true
                }
            }
        }
    });
}


function atualizarCards(summary) {
    const safe = (id, text) => {
        const el = document.getElementById(id);
        if (el) el.innerText = text;
    };

    // Card: Entradas Líquidas
    safe('valRecebidoNet', formatMoney(summary.received_net_value));
    safe('qtdRecebido',    `${summary.received_count} transações`);

    // Card: Recebido Bruto
    safe('valRecebido',    formatMoney(summary.received_value));
    safe('qtdRecebidoBruto', `${summary.received_count} cobranças`);

    // Card: Taxas Asaas (breakdown: processamento + mensagem)
    const processingFees   = summary.processing_fees   || 0;
    const notifFees        = summary.notification_fees  || 0;
    const totalFees        = summary.received_fees      || (processingFees + notifFees);
    const pctTaxas         = summary.received_value > 0
        ? ((totalFees / summary.received_value) * 100).toFixed(1)
        : '0.0';
    safe('valTaxas',         formatMoney(totalFees));
    safe('feeProcessamento', formatMoney(processingFees));
    safe('feeMensagem',      formatMoney(notifFees));
    safe('qtdTaxas',         `${pctTaxas}% do bruto recebido`);

    // Card: Saídas (Despesas)
    safe('valDespesas', formatMoney(summary.total_expenses));
    const expenseCount = window.financeiroExpenses ? window.financeiroExpenses.length : 0;
    safe('qtdDespesas', `${expenseCount} lançamentos`);

    // Card: Resultado (Lucro)
    safe('valLucro', formatMoney(summary.profit));
    const profitEl = document.getElementById('valLucro');
    if (profitEl) {
        if (summary.profit >= 0) {
            profitEl.classList.remove('text-red-600');
            profitEl.classList.add('text-gray-900');
        } else {
            profitEl.classList.remove('text-gray-900');
            profitEl.classList.add('text-red-600');
        }
    }

    // Card: A Receber
    safe('valAReceber', formatMoney(summary.pending_value));
    safe('qtdAReceber', `${summary.pending_count} faturas`);

    // Cards extras opcionais
    safe('valVencido', formatMoney(summary.overdue_value));
    safe('valTotal',   formatMoney(summary.total_value));
}

// Variável global
let activeCardFilter = 'all';

function filterByCard(filterType) {
    activeCardFilter = filterType;
    
    // Remover classes ativas do menu lateral do dashboard se existirem
    const items = document.querySelectorAll('.dashboard-kpi');
    items.forEach(el => el.classList.remove('bg-gray-100', 'border-blue-500'));
    
    // Atualizar badge de filtro
    const filterLabels = {
        'all': 'Todos os Lançamentos',
        'net': 'Entradas (Líquido)',
        'received': 'Recebido Bruto',
        'fees': 'Taxas Asaas',
        'expenses': 'Saídas (Despesas)',
        'pending': 'A Receber',
        'overdue': 'Vencidas'
    };
    
    const badge = document.getElementById('filterActiveBadge');
    const text = document.getElementById('filterActiveText');
    if(badge && text) {
        if(filterType === 'all') {
            badge.classList.add('hidden');
        } else {
            badge.classList.remove('hidden');
            text.innerText = filterLabels[filterType] || filterType;
        }
    }

    // Reset highlight
    ['net', 'expenses', 'pending', 'received', 'fees', 'overdue', 'all'].forEach(type => {
        const card = document.getElementById(`card-${type}`);
        if (card) card.classList.remove('ring-2', 'ring-blue-500', 'shadow-lg');
    });
    
    // Highlight
    const activeCard = document.getElementById(`card-${filterType}`);
    if (activeCard) activeCard.classList.add('ring-2', 'ring-blue-500', 'shadow-lg');
    
    // Filter Data
    let filteredItems = [];
    
    if (filterType === 'all') {
        // Show everything mixed? Or just payments?
        // Let's show everything mixed chronologically.
        filteredItems = [...window.financeiroData];
        if(window.financeiroExpenses) {
            // Convert expenses to match payment structure for display
            const exps = window.financeiroExpenses.map(e => ({
                id: 'exp_' + e.id,
                description: e.description,
                customer_name: e.category, // Use category as "Client" column
                value: parseFloat(e.amount),
                net_value: parseFloat(e.amount),
                status: 'EXPENSE',
                payment_date: e.date,
                is_expense: true
            }));
            filteredItems = filteredItems.concat(exps);
        }
    } else if (filterType === 'expenses') {
        if(window.financeiroExpenses) {
             filteredItems = window.financeiroExpenses.map(e => ({
                id: 'exp_' + e.id,
                description: e.description,
                customer_name: e.category, 
                value: parseFloat(e.amount),
                net_value: parseFloat(e.amount),
                status: 'EXPENSE',
                payment_date: e.date,
                is_expense: true
            }));
        }
    } else if (filterType === 'pending') {
         filteredItems = window.financeiroData.filter(p => p.status === 'PENDING');
    } else if (filterType === 'overdue') {
         filteredItems = window.financeiroData.filter(p => p.status === 'OVERDUE');
    } else if (filterType === 'received' || filterType === 'net') {
         // Recebido Bruto e Líquido: todos os pagamentos pagos
         filteredItems = window.financeiroData.filter(p => p.status === 'RECEIVED' || p.status === 'CONFIRMED');
    } else if (filterType === 'fees') {
         // Taxas: mostra pagamentos recebidos — a coluna valor vai exibir a taxa
         filteredItems = window.financeiroData.filter(p =>
             (p.status === 'RECEIVED' || p.status === 'CONFIRMED') && !p.is_manual
         );
    }

    // Sort chronologically
    filteredItems.sort((a, b) => {
        const dA = a.payment_date || a.due_date || a.date;
        const dB = b.payment_date || b.due_date || b.date;
        return new Date(dB) - new Date(dA);
    });

    atualizarTabela(filteredItems);
}

function atualizarTabela(items) {
    const tbody = document.getElementById('tabelaFinanceiro');
    const badge = document.getElementById('tableCountBadge');
    
    if(!tbody) return;
    tbody.innerHTML = '';
    
    if(badge) badge.innerText = `${items.length} itens`;
    
    if (items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="py-16 text-center text-gray-500">Nenhum registro encontrado.</td></tr>';
        return;
    }
    
    items.forEach(p => {
        // Handle Expense Row
        if(p.is_expense) {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-red-50 transition-colors group bg-red-50/10';
            tr.innerHTML = `
                <td class="py-4 px-6">
                    <div class="flex items-center">
                        <div class="h-8 w-8 rounded-full bg-red-100 flex items-center justify-center text-red-600 font-bold mr-3 text-xs">
                            <i class="fas fa-minus"></i>
                        </div>
                        <div>
                            <div class="font-medium text-gray-900 text-sm">${p.description}</div>
                            <div class="text-xs text-gray-500">${p.customer_name}</div>
                        </div>
                    </div>
                </td>
                <td class="py-4 px-6 text-sm text-gray-600">Despesa Operacional</td>
                <td class="py-4 px-6 text-sm font-medium text-gray-900">${formatDate(p.payment_date)}</td>
                <td class="py-4 px-6 font-medium text-red-600 text-sm">- ${formatMoney(p.value)}</td>
                <td class="py-4 px-6">
                    <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset bg-red-100 text-red-700 ring-red-600/20">
                        PAGO
                    </span>
                </td>
                <td class="py-4 px-6 text-center">
                   <button onclick="deleteExpense('${p.id.replace('exp_','')}')" class="text-red-400 hover:text-red-600 p-2"><i class="fas fa-trash"></i></button>
                </td>
            `;
            tbody.appendChild(tr);
            return;
        }

        // Handle Payment Row (Normal)
        let statusConfig = {
            'RECEIVED': { class: 'bg-green-100 text-green-700 ring-green-600/20', icon: 'fa-check', label: 'Recebido' },
            'CONFIRMED': { class: 'bg-green-100 text-green-700 ring-green-600/20', icon: 'fa-check', label: 'Confirmado' },
            'PENDING': { class: 'bg-blue-50 text-blue-700 ring-blue-700/10', icon: 'fa-clock', label: 'A Receber' },
            'OVERDUE': { class: 'bg-red-50 text-red-700 ring-red-600/10', icon: 'fa-exclamation-circle', label: 'Vencido' }
        };

        let config = statusConfig[p.status] || { class: 'bg-gray-100 text-gray-800', icon: 'fa-circle', label: p.status };
        if (p.is_manual) {
            config = { class: 'bg-purple-100 text-purple-700 ring-purple-600/20', icon: 'fa-hand-holding-dollar', label: 'Manual' };
        }
        
        let dateHtml = '';
        if(p.status === 'RECEIVED' || p.status === 'CONFIRMED') {
             dateHtml = `<div class="flex flex-col"><span class="text-xs font-medium text-gray-900">Pago: ${formatDate(p.payment_date)}</span><span class="text-[10px] text-gray-500">Venc: ${formatDate(p.due_date)}</span></div>`;
        } else {
             dateHtml = `<span class="text-sm text-gray-900 font-medium">${formatDate(p.due_date)}</span>`;
        }
        
        // Modo Taxas: mostrar fee ao invés do valor bruto
        const isFeeMode = activeCardFilter === 'fees';
        let valDisplay;
        if (isFeeMode) {
            const feeVal = typeof p.fee === 'number' ? p.fee : (p.value - p.net_value);
            valDisplay = `<div class="flex flex-col">
                <span class="font-bold text-orange-600 text-sm">${formatMoney(feeVal)}</span>
                <span class="text-[10px] text-gray-400 line-through">${formatMoney(p.value)}</span>
            </div>`;
        } else if(p.is_manual && p.net_value !== p.value) {
            valDisplay = `<div class="flex flex-col"><span class="line-through text-xs text-gray-400">${formatMoney(p.value)}</span><span class="text-purple-600 font-bold">${formatMoney(p.net_value)}</span></div>`;
        } else {
            valDisplay = formatMoney(p.value);
        }

        const tr = document.createElement('tr');
        tr.className = isFeeMode ? 'hover:bg-orange-50 transition-colors group' : 'hover:bg-gray-50 transition-colors group';
        tr.innerHTML = `
            <td class="py-4 px-6">
                <div class="flex items-center">
                    <div class="h-8 w-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-500 font-bold mr-3 text-xs">
                        ${(p.customer_name || 'C').substring(0,2).toUpperCase()}
                    </div>
                    <div>
                        <div class="font-medium text-gray-900 text-sm">${p.customer_name || 'Cliente Externo'}</div>
                        <div class="text-xs text-gray-500">${p.customer_cpf_cnpj || ''}</div>
                    </div>
                </div>
            </td>
            <td class="py-4 px-6 text-sm text-gray-600 max-w-xs truncate">${p.description || '-'}</td>
            <td class="py-4 px-6">${dateHtml}</td>
            <td class="py-4 px-6 font-medium text-gray-900 text-sm">${valDisplay}</td>
            <td class="py-4 px-6">
                <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset ${isFeeMode ? 'bg-orange-100 text-orange-700 ring-orange-400/30' : config.class}">
                    <i class="fas ${isFeeMode ? 'fa-percentage' : config.icon} mr-1.5 text-[10px]"></i>${isFeeMode ? 'Taxa' : config.label}
                </span>
            </td>
            <td class="py-4 px-6 text-center">
                <div class="flex items-center justify-center gap-1">
                ${p.invoice_url ? `<a href="${p.invoice_url}" target="_blank" class="text-gray-400 hover:text-blue-600 p-1.5" title="Boleto"><i class="fas fa-file-invoice-dollar"></i></a>` : ''}
                
                ${p.invoice_url ? `
                    <div class="relative group inline-block">
                        <button class="text-green-500 hover:text-green-600 p-1.5" title="Enviar WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </button>
                        <div class="absolute right-0 bottom-full mb-2 hidden group-hover:block z-50">
                            <div class="bg-white border border-gray-200 rounded-lg shadow-xl p-1 flex flex-col min-w-[120px]">
                                <button onclick="enviarWhatsApp('${(p.customer_phone || '').replace(/\D/g,'')}', '${(p.customer_name || '').replace(/'/g,"\\\\'")}', ${p.value}, '${p.due_date}', '${p.invoice_url}', 'fatura')" class="text-left px-3 py-1.5 text-[10px] hover:bg-gray-100 rounded text-gray-700 flex items-center gap-2">
                                    <i class="fas fa-paper-plane text-blue-500"></i> Enviar Fatura
                                </button>
                                ${p.status === 'OVERDUE' ? `
                                <button onclick="enviarWhatsApp('${(p.customer_phone || '').replace(/\D/g,'')}', '${(p.customer_name || '').replace(/'/g,"\\\\'")}', ${p.value}, '${p.due_date}', '${p.invoice_url}', 'atraso')" class="text-left px-3 py-1.5 text-[10px] hover:bg-gray-100 rounded text-gray-700 flex items-center gap-2">
                                    <i class="fas fa-clock text-orange-500"></i> Cobrar Atraso
                                </button>
                                <button onclick="enviarWhatsApp('${(p.customer_phone || '').replace(/\D/g,'')}', '${(p.customer_name || '').replace(/'/g,"\\\\'")}', ${p.value}, '${p.due_date}', '${p.invoice_url}', 'bloqueio')" class="text-left px-3 py-1.5 text-[10px] hover:bg-gray-100 rounded text-gray-700 flex items-center gap-2">
                                    <i class="fas fa-ban text-red-500"></i> Aviso Bloqueio
                                </button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                ` : ''}

                ${(!p.is_manual && (p.status === 'PENDING' || p.status === 'OVERDUE')) ? `<button onclick="abrirBaixaManual('${p.id}', '${(p.customer_name||'').replace(/'/g,"\\\\'")}'  , ${p.value}, '${p.due_date}')" class="text-purple-500 hover:text-purple-700 p-1.5" title="Baixa Manual"><i class="fas fa-hand-holding-dollar"></i></button>` : ''}
                <button onclick="deletePayment('${p.id}')" class="text-red-400 hover:text-red-600 p-1.5" title="Deletar permanentemente"><i class="fas fa-trash"></i></button>
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function abrirBaixaManual(paymentId, clientName, value, dueDate) {
    const today = new Date().toISOString().split('T')[0];
    const formattedValue = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2 }).format(value);
    
    Swal.fire({
        title: '<i class="fas fa-hand-holding-dollar text-purple-500 mr-2"></i> Baixa Manual',
        html: `
            <div class="text-left space-y-4 mt-4">
                <div class="bg-purple-50 border border-purple-200 rounded-lg p-3">
                    <p class="text-sm font-medium text-purple-800"><i class="fas fa-user mr-1"></i> ${clientName}</p>
                    <p class="text-xs text-purple-600 mt-1">Valor original: <strong>R$ ${formattedValue}</strong></p>
                    ${dueDate ? `<p class="text-xs text-purple-600">Vencimento: <strong>${formatDate(dueDate)}</strong></p>` : ''}
                </div>
                
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                    <p class="text-xs text-yellow-800"><i class="fas fa-exclamation-triangle mr-1"></i> 
                        Esta ação irá <strong>registrar o pagamento manualmente</strong> e <strong>remover a cobrança do Asaas</strong>.
                    </p>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Valor Recebido (R$)</label>
                    <input type="number" id="swalPaidValue" step="0.01" min="0.01" value="${value}" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Data do Pagamento</label>
                    <input type="date" id="swalPaidAt" value="${today}" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Forma de Pagamento</label>
                    <select id="swalPaymentMethod" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        <option value="PIX_DIRETO">PIX Direto</option>
                        <option value="TRANSFERENCIA">Transferência Bancária</option>
                        <option value="DINHEIRO">Dinheiro</option>
                        <option value="CHEQUE">Cheque</option>
                        <option value="OUTRO">Outro</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Observação (opcional)</label>
                    <textarea id="swalNotes" rows="2" placeholder="Ex: Pix recebido direto na conta PJ" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-purple-500 focus:border-transparent resize-none"></textarea>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-check mr-1"></i> Confirmar Baixa',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#7c3aed',
        cancelButtonColor: '#6b7280',
        width: '480px',
        customClass: {
            popup: 'rounded-xl',
            confirmButton: 'rounded-lg text-sm font-medium',
            cancelButton: 'rounded-lg text-sm font-medium'
        },
        preConfirm: () => {
            const paidValue = parseFloat(document.getElementById('swalPaidValue').value);
            const paidAt = document.getElementById('swalPaidAt').value;
            const paymentMethod = document.getElementById('swalPaymentMethod').value;
            const notes = document.getElementById('swalNotes').value;
            
            if (!paidValue || paidValue <= 0) {
                Swal.showValidationMessage('Informe um valor válido');
                return false;
            }
            if (!paidAt) {
                Swal.showValidationMessage('Informe a data do pagamento');
                return false;
            }
            
            return { paidValue, paidAt, paymentMethod, notes };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            executarBaixaManual(paymentId, result.value);
        }
    });
}

function executarBaixaManual(paymentId, dados) {
    // Loading
    Swal.fire({
        title: 'Processando...',
        html: '<div class="flex flex-col items-center"><i class="fas fa-circle-notch fa-spin text-3xl text-purple-500 mb-3"></i><p class="text-sm text-gray-600">Registrando baixa manual e removendo do Asaas...</p></div>',
        allowOutsideClick: false,
        showConfirmButton: false
    });
    
    fetch('api_financeiro.php?action=manual_confirm', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            asaas_payment_id: paymentId,
            paid_value: dados.paidValue,
            paid_at: dados.paidAt + ' ' + new Date().toTimeString().split(' ')[0],
            payment_method: dados.paymentMethod,
            notes: dados.notes
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Baixa Registrada!',
                html: `<p class="text-sm text-gray-600">${data.message}</p>`,
                confirmButtonColor: '#7c3aed',
                confirmButtonText: 'OK',
                customClass: { popup: 'rounded-xl' }
            });
            // Recarregar dados
            carregarFinanceiro();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Erro',
                html: `<p class="text-sm text-red-600">${data.message}</p>`,
                confirmButtonColor: '#ef4444',
                customClass: { popup: 'rounded-xl' }
            });
        }
    })
    .catch(err => {
        console.error('Erro na baixa manual:', err);
        Swal.fire({
            icon: 'error',
            title: 'Erro de Conexão',
            text: 'Não foi possível conectar ao servidor.',
            confirmButtonColor: '#ef4444',
            customClass: { popup: 'rounded-xl' }
        });
    });
}

function exportarRelatorio() {
    if(!window.financeiroData || window.financeiroData.length === 0) {
        alert('Sem dados para exportar.');
        return;
    }
    
    const items = window.financeiroData;
    let csvContent = "data:text/csv;charset=utf-8,";
    csvContent += "Cliente;Documento;Descricao;Status;Valor Bruto;Valor Liquido;Taxas;Vencimento;Pagamento\n"; // Cabeçalho
    
    items.forEach(function(row) {
        let rowData = [
            row.customer_name,
            row.customer_cpf_cnpj,
            row.description,
            row.status,
            row.value,
            row.net_value,
            row.fee,
            row.due_date,
            row.payment_date || ''
        ];
        csvContent += rowData.join(";") + "\n";
    });
    
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "financeiro_export.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Funções de Despesas
let bankAccountsCache = [];

function carregarBancos(selectorId) {
    const sel = document.getElementById(selectorId);
    if (!sel) return;
    if (bankAccountsCache.length > 0) {
        popularSelectBanco(sel, bankAccountsCache);
        return;
    }
    fetch('api_financeiro.php?action=list_banks')
        .then(r => r.json())
        .then(data => {
            bankAccountsCache = (data.banks || []).filter(b => b.active == 1);
            popularSelectBanco(sel, bankAccountsCache);
        })
        .catch(() => {});
}

function popularSelectBanco(sel, banks) {
    // Manter a opção vazia
    sel.innerHTML = '<option value="">-- Selecione o banco (opcional) --</option>';
    const typeLabel = { pix: 'Pix', corrente: 'Corrente', poupanca: 'Poupança', carteira: 'Carteira' };
    banks.forEach(b => {
        const opt = document.createElement('option');
        opt.value = b.id;
        opt.textContent = `${b.name} (${b.bank_name} · ${typeLabel[b.account_type] || b.account_type})`;
        sel.appendChild(opt);
    });
    // Se tiver apenas um banco, pré-seleciona
    if (banks.length === 1) sel.value = banks[0].id;
}

function abrirNovaDespesa() {
    document.getElementById('modalNovaDespesa').classList.remove('hidden');
    if(typeof $ !== 'undefined' && $.fn.mask) {
        $('.money-mask').mask('#.##0,00', {reverse: true});
    }
    carregarBancos('selectBankDespesa');
}

// Form Submit
const formDespesa = document.getElementById('formNovaDespesa');
if(formDespesa) {
    formDespesa.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        
        // Parse amount from money mask
        let amountStr = data.amount;
        if(amountStr.includes(',')) {
            amountStr = amountStr.replace(/\./g, '').replace(',', '.');
        }
        data.amount = parseFloat(amountStr);
        
        fetch('api_financeiro.php?action=create_expense', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(r => r.json())
        .then(res => {
            if(res.success) {
                document.getElementById('modalNovaDespesa').classList.add('hidden');
                this.reset();
                Swal.fire({
                    icon: 'success',
                    title: 'Despesa Registrada',
                    text: 'A despesa foi salva com sucesso!',
                    timer: 1500,
                    showConfirmButton: false
                });
                carregarFinanceiro(); // Reload
            } else {
                Swal.fire('Erro', res.message, 'error');
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire('Erro', 'Erro ao conectar.', 'error');
        });
    });
}

function deletePayment(id) {
    Swal.fire({
        title: 'Deletar Cobrança?',
        text: "Esta ação é irreversível! Se for uma cobrança do Asaas, ela será cancelada. Se for manual, será removida do sistema.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Sim, deletar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Processando...',
                html: '<i class="fas fa-circle-notch fa-spin text-3xl text-red-500"></i>',
                showConfirmButton: false,
                allowOutsideClick: false
            });

            fetch('api_financeiro.php?action=delete_payment', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            })
            .then(r => r.json())
            .then(res => {
                if(res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Removido!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    carregarFinanceiro();
                } else {
                    Swal.fire('Erro', res.message, 'error');
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire('Erro', 'Erro de conexão.', 'error');
            });
        }
    });
}

function deleteExpense(id) {
    Swal.fire({
        title: 'Tem certeza?',
        text: "Deseja remover esta despesa?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Sim, remover'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('api_financeiro.php?action=delete_expense', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            })
            .then(r => r.json())
            .then(res => {
                if(res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Removido!',
                        timer: 1000,
                        showConfirmButton: false
                    });
                    carregarFinanceiro();
                } else {
                    Swal.fire('Erro', res.message, 'error');
                }
            });
        }
    });
}

// Funções de Receita Manual (Pix)
function abrirNovaReceitaManual() {
    document.getElementById('modalNovaReceitaManual').classList.remove('hidden');
    if(typeof $ !== 'undefined' && $.fn.mask) {
        $('.money-mask').mask('#.##0,00', {reverse: true});
    }
    
    // Populate Datalist de clientes
    const datalist = document.getElementById('clientsDatalist');
    if(datalist && window.financeiroClients) {
        datalist.innerHTML = '';
        window.financeiroClients.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.name;
            datalist.appendChild(opt);
        });
    }

    // Carregar bancos externos
    carregarBancos('selectBankReceita');
}

// Form Submit Receita Manual
const formReceitaManual = document.getElementById('formNovaReceitaManual');
if(formReceitaManual) {
    formReceitaManual.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        
        // Parse amount
        let amountStr = data.value;
        if(amountStr.includes(',')) {
            amountStr = amountStr.replace(/\./g, '').replace(',', '.');
        }
        data.value = parseFloat(amountStr);
        
        // Disable button
        const btn = this.querySelector('button[type="submit"]');
        if(btn) btn.disabled = true;

        fetch('api_financeiro.php?action=create_manual_revenue', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(r => r.json())
        .then(res => {
            if(res.success) {
                document.getElementById('modalNovaReceitaManual').classList.add('hidden');
                this.reset();
                Swal.fire({
                    icon: 'success',
                    title: 'Receita Registrada',
                    text: 'A entrada foi registrada com sucesso!',
                    timer: 1500,
                    showConfirmButton: false
                });
                carregarFinanceiro(); // Reload data
            } else {
                Swal.fire('Erro', res.message, 'error');
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire('Erro', 'Erro ao conectar.', 'error');
        })
        .finally(() => {
            if(btn) btn.disabled = false;
        });
    });
}

// Funções de Categoria de Despesa
function atualizarSelectCategorias() {
    const sel = document.querySelector('#formNovaDespesa select[name="category"]');
    if(!sel) return;
    
    const current = sel.value;
    sel.innerHTML = '';
    
    // Default or Fetched
    const cats = (window.financeiroCategories && window.financeiroCategories.length > 0) 
        ? window.financeiroCategories 
        : ['Operacional', 'Pessoal', 'Marketing', 'Serviços', 'Impostos', 'Outros']; // Fallback
        
    cats.forEach(cat => {
        const opt = document.createElement('option');
        opt.value = cat;
        opt.textContent = cat;
        sel.appendChild(opt);
    });
    
    // Add "New" option
    const newOpt = document.createElement('option');
    newOpt.value = '__new__';
    newOpt.textContent = '+ Nova Categoria...';
    newOpt.style.fontWeight = 'bold';
    newOpt.style.color = '#2563eb';
    sel.appendChild(newOpt);
    
    // Restore selection
    if(current && current !== '__new__') {
        let exists = false;
        for(let i=0; i<sel.options.length; i++) {
            if(sel.options[i].value === current) exists = true;
        }
        if(exists) sel.value = current;
    }
    
    if(!sel.hasAttribute('data-listener-added')) {
        sel.addEventListener('change', handleCategoryChange);
        sel.setAttribute('data-listener-added', 'true');
    }
}

function handleCategoryChange(e) {
    if(e.target.value === '__new__') {
        Swal.fire({
            title: 'Nova Categoria',
            input: 'text',
            inputLabel: 'Nome da Categoria',
            showCancelButton: true,
            confirmButtonText: 'Criar',
            showLoaderOnConfirm: true,
            preConfirm: (name) => {
                if(!name) return Swal.showValidationMessage('Nome obrigatório');
                return fetch('api_financeiro.php?action=add_category', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({name: name})
                })
                .then(response => {
                    if (!response.ok) throw new Error(response.statusText);
                    return response.json();
                })
                .catch(error => {
                    Swal.showValidationMessage(`Erro: ${error}`);
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                if(result.value.success) {
                    Swal.fire({ title: 'Sucesso!', icon: 'success', timer: 1000, showConfirmButton: false });
                    if(!window.financeiroCategories) window.financeiroCategories = [];
                    window.financeiroCategories.push(result.value.name);
                    window.financeiroCategories.sort();
                    atualizarSelectCategorias(); // Reload select
                    
                    // Select new
                    const sel = document.querySelector('#formNovaDespesa select[name="category"]');
                    if(sel) sel.value = result.value.name;
                } else {
                    Swal.fire('Erro', result.value.message || 'Erro desconhecido', 'error');
                    e.target.selectedIndex = 0;
                }
            } else {
                e.target.selectedIndex = 0;
            }
        });
    }
}

function enviarWhatsApp(phone, nome, valor, vencimento, link, type = 'fatura') {
    if (!phone || phone.trim() === '') {
        Swal.fire({
            icon: 'warning',
            title: 'Telefone não encontrado',
            text: 'Este cliente não possui telefone cadastrado no sistema.',
            confirmButtonColor: '#3b82f6'
        });
        return;
    }
    const valFormatado = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(valor);
    const dataVenc = formatDate(vencimento);
    
    let texto = "";
    
    if (type === 'atraso') {
        texto = `Olá, *${nome}*!\n\nNotamos que sua fatura no valor de *${valFormatado}*, vencida em *${dataVenc}*, ainda não consta como paga em nosso sistema. 🧐\n\nCaso já tenha efetuado o pagamento, por favor desconsidere esta mensagem. Caso contrário, segue o link para regularização:\n\n🔗 ${link}\n\nQualquer dúvida, estamos à disposição!`;
    } else if (type === 'bloqueio') {
        texto = `⚠️ *AVISO IMPORTANTE: ${nome}*\n\nIdentificamos uma pendência financeira referente à fatura de *${valFormatado}* (Vencimento: *${dataVenc}*).\n\nInfelizmente, devido ao atraso, seu acesso/serviço está sujeito a *suspensão imediata*. 🚫\n\nPara evitar o bloqueio, por favor realize o pagamento pelo link abaixo:\n\n🔗 ${link}\n\nApós o pagamento, a liberação é automática.`;
    } else {
        // Padrão: Fatura
        texto = `Olá, *${nome}*!\n\nSua fatura no valor de *${valFormatado}* com vencimento para *${dataVenc}* já está disponível. ✅\n\nSegue o link para pagamento:\n\n🔗 ${link}\n\nQualquer dúvida, estamos à disposição!`;
    }
    
    // Adicionar DDI do Brasil (55) se tiver 10 ou 11 digitos
    let foneFinal = phone.replace(/\D/g, '');
    if (foneFinal.length === 10 || foneFinal.length === 11) {
        foneFinal = '55' + foneFinal;
    }
    
    const url = `https://api.whatsapp.com/send?phone=${foneFinal}&text=${encodeURIComponent(texto)}`;
    window.open(url, '_blank');
}

// Inicia carregamento
document.addEventListener('DOMContentLoaded', () => {
    carregarFinanceiro();
});
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

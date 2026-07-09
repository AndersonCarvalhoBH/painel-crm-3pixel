<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// SeÃ§Ã£o Financeiro
$currentMonthStart = date('Y-m-01');
$currentMonthEnd = date('Y-m-t');
?>

<!-- Header PadrÃ£o -->
<header class="bg-white border-b border-gray-200 px-8 py-4">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Financeiro</h1>
            <p class="text-sm text-gray-500 mt-1">Fluxo de caixa e cobranÃ§as via Asaas</p>
        </div>
        
        <!-- Filtros no Header -->
        <div class="flex items-center gap-2">
            <div class="flex items-center bg-gray-50 rounded-lg p-1 border border-gray-200">
                <span class="text-xs font-medium text-gray-500 px-2">PerÃ­odo:</span>
                <input type="date" id="financeiroInicio" value="<?= $currentMonthStart ?>" class="bg-transparent text-sm border-none focus:ring-0 p-1 text-gray-700">
                <span class="text-gray-400">-</span>
                <input type="date" id="financeiroFim" value="<?= $currentMonthEnd ?>" class="bg-transparent text-sm border-none focus:ring-0 p-1 text-gray-700">
            </div>
            <button onclick="sincronizarAsaas()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition text-sm font-medium flex items-center shadow-sm border border-gray-200 mr-2"><i class="fas fa-sync-alt mr-2 text-blue-500"></i>Sincronizar</button><button onclick="carregarFinanceiro()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition text-sm font-medium flex items-center shadow-sm">
                <i class="fas fa-filter mr-2"></i>Filtrar
            </button>
        </div>
    </div>
</header>

<!-- Menu de NavegaÃ§Ã£o entre SeÃ§Ãµes -->
<div class="bg-white border-b border-gray-200 px-8 py-3">
    <div class="flex items-center gap-2">
        <a href="financial_admin.php#financeiro" class="financial-tab px-4 py-2 rounded-lg text-sm font-medium transition-colors" data-section="financeiro">
            <i class="fas fa-chart-line mr-2"></i>Dashboard
        </a>
        <a href="financial_admin.php#criar-cobranca" class="financial-tab px-4 py-2 rounded-lg text-sm font-medium transition-colors" data-section="criar-cobranca">
            <i class="fas fa-plus-circle mr-2"></i>Nova CobranÃ§a
        </a>
        <a href="financial_admin.php#historico-cobrancas" class="financial-tab px-4 py-2 rounded-lg text-sm font-medium transition-colors" data-section="historico-cobrancas">
            <i class="fas fa-history mr-2"></i>HistÃ³rico
        </a>
    </div>
</div>

<script>
    // Atualizar tabs ativas
    function updateFinancialTabs() {
        const hash = window.location.hash.substring(1) || 'financeiro';
        document.querySelectorAll('.financial-tab').forEach(tab => {
            const section = tab.dataset.section;
            if (section === hash) {
                tab.classList.add('bg-blue-600', 'text-white');
                tab.classList.remove('bg-gray-100', 'text-gray-700', 'hover:bg-gray-200');
            } else {
                tab.classList.remove('bg-blue-600', 'text-white');
                tab.classList.add('bg-gray-100', 'text-gray-700', 'hover:bg-gray-200');
            }
        });
    }
    
    // Atualizar ao carregar
    window.addEventListener('load', updateFinancialTabs);
    window.addEventListener('hashchange', updateFinancialTabs);
    updateFinancialTabs();
</script>

<!-- ConteÃºdo Principal -->
<div class="p-8 space-y-8">
    
    <!-- Cards Resumo -->
    <!-- Cards Resumo -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Recebido Bruto -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('received')" id="card-received">
            <div class="absolute left-0 top-0 h-full w-1 bg-green-500"></div>
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Recebido (Bruto)</p>
                    <p class="text-[10px] text-green-600 font-medium">Total de entradas</p>
                </div>
                <div class="w-8 h-8 rounded-full bg-green-50 text-green-600 flex items-center justify-center">
                    <i class="fas fa-arrow-down"></i>
                </div>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-900" id="valRecebido">R$ -</h3>
                <p class="text-xs text-gray-400 mt-1" id="qtdRecebido">- transaÃ§Ãµes</p>
            </div>
        </div>

        <!-- Recebido LÃ­quido -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('net')" id="card-net">
            <div class="absolute left-0 top-0 h-full w-1 bg-emerald-500"></div>
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Recebido (LÃ­quido)</p>
                    <p class="text-[10px] text-emerald-600 font-medium">Entradas (apÃ³s taxas)</p>
                </div>
                <div class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fas fa-hand-holding-dollar"></i>
                </div>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-900" id="valRecebidoNet">R$ -</h3>
                <p class="text-xs text-gray-400 mt-1">Taxas descontadas</p>
            </div>
        </div>

        <!-- Saldo Real -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('profit')" id="card-profit">
            <div class="absolute left-0 top-0 h-full w-1 bg-indigo-500"></div>
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Saldo do PerÃ­odo</p>
                    <p class="text-[10px] text-indigo-600 font-medium">LÃ­quido - Despesas</p>
                </div>
                <div class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-900" id="valProfit">R$ -</h3>
                <p class="text-xs text-gray-400 mt-1" id="labelProfit">Resultado final</p>
            </div>
        </div>

        <!-- Taxas -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('fees')" id="card-fees">
            <div class="absolute left-0 top-0 h-full w-1 bg-orange-500"></div>
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Custos & Taxas</p>
                    <p class="text-[10px] text-orange-600 font-medium">Boletos e PIX</p>
                </div>
                <div class="w-8 h-8 rounded-full bg-orange-50 text-orange-600 flex items-center justify-center">
                    <i class="fas fa-receipt"></i>
                </div>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-900" id="valTaxas">R$ -</h3>
                <p class="text-xs text-gray-400 mt-1">Total de descontos</p>
            </div>
        </div>

        <!-- A Receber -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('pending')" id="card-pending">
            <div class="absolute left-0 top-0 h-full w-1 bg-blue-500"></div>
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">A Receber</p>
                    <p class="text-[10px] text-blue-600 font-medium">Em aberto (no prazo)</p>
                </div>
                <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-900" id="valAReceber">R$ -</h3>
                <p class="text-xs text-gray-400 mt-1" id="qtdAReceber">- transaÃ§Ãµes</p>
            </div>
        </div>

        <!-- Vencido -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('overdue')" id="card-overdue">
            <div class="absolute left-0 top-0 h-full w-1 bg-red-500"></div>
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Vencido</p>
                    <p class="text-[10px] text-red-600 font-medium">NÃ£o pago</p>
                </div>
                <div class="w-8 h-8 rounded-full bg-red-50 text-red-600 flex items-center justify-center">
                    <i class="fas fa-exclamation"></i>
                </div>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-900" id="valVencido">R$ -</h3>
                <p class="text-xs text-gray-400 mt-1" id="qtdVencido">- transaÃ§Ãµes</p>
            </div>
        </div>

        <!-- Total -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group cursor-pointer" onclick="filterByCard('all')" id="card-all">
            <div class="absolute left-0 top-0 h-full w-1 bg-gray-500"></div>
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Total Gerado</p>
                    <p class="text-[10px] text-gray-500 font-medium">Soma do perÃ­odo</p>
                </div>
                <div class="w-8 h-8 rounded-full bg-gray-50 text-gray-600 flex items-center justify-center">
                    <i class="fas fa-chart-pie"></i>
                </div>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-900" id="valTotal">R$ -</h3>
                <p class="text-xs text-gray-400 mt-1" id="qtdTotal">- transaÃ§Ãµes</p>
            </div>
        </div>
    </div>

    <!-- GrÃ¡fico de EvoluÃ§Ã£o -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="text-base font-semibold text-gray-900 mb-6">EvoluÃ§Ã£o Financeira</h3>
        <div class="relative h-80 w-full">
            <canvas id="financeiroChart"></canvas>
        </div>
    </div>

    <!-- Tabela de LanÃ§amentos -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-200 flex justify-between items-center bg-gray-50/50">
            <div class="flex items-center gap-3">
                <h3 class="text-base font-semibold text-gray-900">Extrato de LanÃ§amentos</h3>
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
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">DescriÃ§Ã£o</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Datas</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Valor</th>
                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="text-center py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">AÃ§Ãµes</th>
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
        <!-- PaginaÃ§Ã£o (Visual) -->
        <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex items-center justify-between">
            <div class="text-xs text-gray-500">
                Mostrando todos os registros do perÃ­odo
            </div>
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
    return dateString;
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
    ['Recebido', 'RecebidoNet', 'Taxas', 'AReceber', 'Vencido', 'Total'].forEach(k => {
        const el = document.getElementById(`val${k}`);
        if(el) el.classList.add('opacity-50');
    });
    
    // Armazena dados globais
    window.financeiroData = [];

    fetch(`api_financeiro?start_date=${inicio}&end_date=${fim}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                window.financeiroData = data.payments; // Guarda para exportaÃ§Ã£o
                atualizarCards(data.summary);
                renderizarGrafico(data.chart);
                atualizarTabela(data.payments);
            } else {
                if(tbody) tbody.innerHTML = `<tr><td colspan="6" class="py-12 text-center text-red-500 bg-red-50"><i class="fas fa-exclamation-circle text-2xl mb-2"></i><p>${data.message}</p></td></tr>`;
            }
        })
        .catch(e => {
            console.error(e);
            if(tbody) tbody.innerHTML = '<tr><td colspan="6" class="py-12 text-center text-red-500"><p>Erro de conexÃ£o com o servidor.</p></td></tr>';
        })
        .finally(() => {
             ['Recebido', 'RecebidoNet', 'Taxas', 'AReceber', 'Vencido', 'Total'].forEach(k => {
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
    const dataPending = chartData.map(d => d.pending);
    const dataOverdue = chartData.map(d => d.overdue);
    
    financeiroChartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Recebido',
                    data: dataReceived,
                    backgroundColor: '#10b981',
                    borderRadius: 4,
                    barPercentage: 0.6,
                    stack: 'Stack 0',
                },
                {
                    label: 'A Receber',
                    data: dataPending,
                    backgroundColor: '#3b82f6',
                    borderRadius: 4,
                    barPercentage: 0.6,
                    stack: 'Stack 1',
                },
                {
                    label: 'Vencido',
                    data: dataOverdue,
                    backgroundColor: '#ef4444',
                    borderRadius: 4,
                    barPercentage: 0.6,
                    stack: 'Stack 1',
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
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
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
                    grid: {
                        borderDash: [2, 4],
                        drawBorder: false,
                    },
                    ticks: {
                        callback: function(value) {
                            return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL', maximumSignificantDigits: 3 }).format(value);
                        }
                    },
                    stacked: true
                },
                x: {
                    grid: {
                        display: false
                    },
                    stacked: true
                }
            }
        }
    });
}


function atualizarCards(summary) {
    document.getElementById('valRecebido').innerText = formatMoney(summary.received_value);
    document.getElementById('qtdRecebido').innerText = `${summary.received_count} transaÃ§Ãµes`;
    
    document.getElementById('valRecebidoNet').innerText = formatMoney(summary.received_net_value);
    document.getElementById('valTaxas').innerText = formatMoney(summary.received_fees);

    document.getElementById('valAReceber').innerText = formatMoney(summary.pending_value);
    document.getElementById('qtdAReceber').innerText = `${summary.pending_count} transaÃ§Ãµes`;
    
    document.getElementById('valVencido').innerText = formatMoney(summary.overdue_value);
    document.getElementById('qtdVencido').innerText = `${summary.overdue_count} transaÃ§Ãµes`;
    
    document.getElementById('valTotal').innerText = formatMoney(summary.total_value);
    document.getElementById('qtdTotal').innerText = `${summary.total_count} transaÃ§Ãµes`;
}

// VariÃ¡vel global para controlar o filtro ativo
let activeCardFilter = 'all';

// FunÃ§Ã£o de filtro interativo por card
function filterByCard(filterType) {
    activeCardFilter = filterType;
    
    // Remover destaque de todos os cards
    ['received', 'net', 'fees', 'pending', 'overdue', 'all'].forEach(type => {
        const card = document.getElementById(`card-${type}`);
        if (card) {
            card.classList.remove('ring-2', 'ring-blue-500', 'shadow-lg');
        }
    });
    
    // Destacar o card clicado
    const activeCard = document.getElementById(`card-${filterType}`);
    if (activeCard) {
        activeCard.classList.add('ring-2', 'ring-blue-500', 'shadow-lg');
    }
    
    // Atualizar badge de filtro ativo
    const filterBadge = document.getElementById('filterActiveBadge');
    const filterText = document.getElementById('filterActiveText');
    
    const filterLabels = {
        'all': 'Todos',
        'received': 'Recebidos (Bruto)',
        'net': 'Recebidos (LÃ­quido)',
        'fees': 'Custos & Taxas',
        'pending': 'A Receber',
        'overdue': 'Vencidos'
    };
    
    if (filterType === 'all') {
        filterBadge.classList.add('hidden');
    } else {
        filterBadge.classList.remove('hidden');
        filterText.innerText = filterLabels[filterType] || filterType;
    }
    
    // Filtrar dados
    let filteredPayments = [];
    
    if (filterType === 'all') {
        filteredPayments = window.financeiroData;
    } else if (filterType === 'received' || filterType === 'net' || filterType === 'fees') {
        // Todos esses mostram pagamentos recebidos
        filteredPayments = window.financeiroData.filter(p => p.status === 'RECEIVED' || p.status === 'CONFIRMED');
    } else if (filterType === 'pending') {
        filteredPayments = window.financeiroData.filter(p => p.status === 'PENDING');
    } else if (filterType === 'overdue') {
        filteredPayments = window.financeiroData.filter(p => p.status === 'OVERDUE');
    }
    
    // Atualizar tabela com dados filtrados
    atualizarTabela(filteredPayments);
}

function atualizarTabela(payments) {
    const tbody = document.getElementById('tabelaFinanceiro');
    const badge = document.getElementById('tableCountBadge');
    
    if(!tbody) return;
    tbody.innerHTML = '';
    
    // Modo especial: mostrar apenas taxas
    if (activeCardFilter === 'fees') {
        // Filtrar apenas pagamentos com taxas
        const paymentsWithFees = payments.filter(p => p.fee && p.fee > 0);
        
        if(badge) badge.innerText = `${paymentsWithFees.length} taxas`;
        
        if (paymentsWithFees.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-16 text-center text-gray-500"><div class="flex flex-col items-center"><i class="fas fa-receipt text-gray-300 text-4xl mb-3"></i><span class="text-sm font-medium">Nenhuma taxa encontrada neste perÃ­odo.</span></div></td></tr>';
            return;
        }
        
        paymentsWithFees.forEach(p => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-orange-50 transition-colors group';
            tr.innerHTML = `
                <td class="py-4 px-6">
                    <div class="flex items-center">
                        <div class="h-8 w-8 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 font-bold mr-3 text-xs">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div>
                            <div class="font-medium text-gray-900 text-sm">${p.customer_name || 'Cliente Externo'}</div>
                            <div class="text-xs text-gray-500">${p.customer_cpf_cnpj || ''}</div>
                        </div>
                    </div>
                </td>
                <td class="py-4 px-6">
                    <div class="text-sm text-gray-600">
                        <div class="font-medium">Taxa: ${p.description || 'CobranÃ§a'}</div>
                        <div class="text-xs text-gray-500 mt-1">
                            <i class="fas fa-arrow-right text-[10px] mr-1"></i>
                            Bruto: ${formatMoney(p.value)} â†’ LÃ­quido: ${formatMoney(p.net_value)}
                        </div>
                    </div>
                </td>
                <td class="py-4 px-6">
                    <div class="flex flex-col">
                        <span class="text-xs font-medium text-gray-900">Pago em: ${formatDate(p.payment_date)}</span>
                        <span class="text-[10px] text-gray-500">Venceu: ${formatDate(p.due_date)}</span>
                    </div>
                </td>
                <td class="py-4 px-6">
                    <div class="text-lg font-bold text-orange-600">
                        ${formatMoney(p.fee)}
                    </div>
                    <div class="text-[10px] text-gray-500 mt-0.5">Descontado</div>
                </td>
                <td class="py-4 px-6">
                    <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset bg-orange-50 text-orange-700 ring-orange-600/20">
                        <i class="fas fa-money-bill-wave mr-1.5 text-[10px]"></i>Taxa Paga
                    </span>
                </td>
                <td class="py-4 px-6 text-center">
                    ${p.invoice_url ? `
                        <a href="${p.invoice_url}" target="_blank" class="text-gray-400 hover:text-blue-600 transition-colors p-2 rounded hover:bg-blue-50" title="Ver Comprovante">
                            <i class="fas fa-file-invoice-dollar text-lg"></i>
                        </a>
                    ` : '<span class="text-gray-300">-</span>'}
                </td>
            `;
            tbody.appendChild(tr);
        });
        return;
    }
    
    // Modo normal: mostrar transaÃ§Ãµes completas
    if(badge) badge.innerText = `${payments.length} itens`;
    
    if (payments.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="py-16 text-center text-gray-500"><div class="flex flex-col items-center"><i class="fas fa-search text-gray-300 text-4xl mb-3"></i><span class="text-sm font-medium">Nenhum lanÃ§amento encontrado neste perÃ­odo.</span></div></td></tr>';
        return;
    }
    
    payments.forEach(p => {
        let statusConfig = {
            'RECEIVED': { class: 'bg-green-100 text-green-700 ring-green-600/20', icon: 'fa-check', label: 'Recebido' },
            'CONFIRMED': { class: 'bg-green-100 text-green-700 ring-green-600/20', icon: 'fa-check', label: 'Confirmado' },
            'PENDING': { class: 'bg-blue-50 text-blue-700 ring-blue-700/10', icon: 'fa-clock', label: 'A Receber' },
            'OVERDUE': { class: 'bg-red-50 text-red-700 ring-red-600/10', icon: 'fa-exclamation-circle', label: 'Vencido' }
        };

        // Fallback
        let config = statusConfig[p.status] || { class: 'bg-gray-100 text-gray-800', icon: 'fa-circle', label: p.status };
        
        // Override para pagamentos manuais
        if (p.is_manual) {
            config = { class: 'bg-purple-100 text-purple-700 ring-purple-600/20', icon: 'fa-hand-holding-dollar', label: 'Manual' };
        }
        
        // Datas
        let dateHtml = '';
        if(p.status === 'RECEIVED' || p.status === 'CONFIRMED') {
             dateHtml = `
                <div class="flex flex-col">
                    <span class="text-xs font-medium text-gray-900">Pago em: ${formatDate(p.payment_date)}</span>
                    <span class="text-[10px] text-gray-500">Venceu: ${formatDate(p.due_date)}</span>
                </div>
             `;
        } else {
             dateHtml = `
                <span class="text-sm text-gray-900 font-medium">${formatDate(p.due_date)}</span>
             `;
        }

        const tr = document.createElement('tr');
        tr.className = 'hover:bg-gray-50 transition-colors group';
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
            <td class="py-4 px-6">
                <div class="text-sm text-gray-600 max-w-xs truncate" title="${p.description || ''}">
                    ${p.description || '<span class="italic text-gray-400">Sem descriÃ§Ã£o</span>'}
                </div>
            </td>
            <td class="py-4 px-6">
                ${dateHtml}
            </td>
            <td class="py-4 px-6 font-medium ${p.is_expense ? 'text-red-600' : 'text-gray-900'} text-sm">${p.is_expense ? '-' : ''}${formatMoney(p.value)}</td>
            <td class="py-4 px-6">
                <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset ${config.class}">
                    <i class="fas ${config.icon} mr-1.5 text-[10px]"></i>${config.label}
                </span>
            </td>
            <td class="py-4 px-6 text-center">
                <div class="flex items-center justify-center gap-1">
                ${p.invoice_url ? `
                    <a href="${p.invoice_url}" target="_blank" class="text-gray-400 hover:text-blue-600 transition-colors p-1.5 rounded hover:bg-blue-50" title="Ver Comprovante/Boleto">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </a>
                ` : ''}
                ${(!p.is_manual && (p.status === 'PENDING' || p.status === 'OVERDUE')) ? `
                    <button onclick="abrirBaixaManual('${p.id}', '${(p.customer_name || '').replace(/'/g, '\\\'')}', ${p.value}, '${p.due_date || ''}')" 
                        class="text-purple-500 hover:text-purple-700 transition-colors p-1.5 rounded hover:bg-purple-50" 
                        title="Dar Baixa Manual">
                        <i class="fas fa-hand-holding-dollar"></i>
                    </button>
                ` : ''}
                ${p.is_manual ? `
                    <span class="text-purple-400 p-1.5" title="Baixa manual${p.manual_notes ? ': ' + p.manual_notes : ''}">
                        <i class="fas fa-info-circle"></i>
                    </span>
                ` : ''}
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

// ============================================================
// BAIXA MANUAL DE PAGAMENTO
// ============================================================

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
                        Esta aÃ§Ã£o irÃ¡ <strong>registrar o pagamento manualmente</strong> e <strong>remover a cobranÃ§a do Asaas</strong>.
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
                        <option value="TRANSFERENCIA">TransferÃªncia BancÃ¡ria</option>
                        <option value="DINHEIRO">Dinheiro</option>
                        <option value="CHEQUE">Cheque</option>
                        <option value="OUTRO">Outro</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">ObservaÃ§Ã£o (opcional)</label>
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
                Swal.showValidationMessage('Informe um valor vÃ¡lido');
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
    
    fetch('api_financeiro?action=manual_confirm', {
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
            function sincronizarAsaas() {
    Swal.fire({
        title: "Sincronizando...",
        text: "Buscando saÃ­das e transferÃªncias do Asaas",
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch("api_financeiro?action=sync")
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: "success",
                    title: "Sincronizado!",
                    text: data.message,
                    timer: 2000
                });
                carregarFinanceiro();
            } else {
                Swal.fire("Erro", data.message, "error");
            }
        })
        .catch(e => {
            console.error(e);
            Swal.fire("Erro", "Falha na conexÃ£o com o servidor", "error");
        });
}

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
            title: 'Erro de ConexÃ£o',
            text: 'NÃ£o foi possÃ­vel conectar ao servidor.',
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
    csvContent += "Cliente;Documento;Descricao;Status;Valor Bruto;Valor Liquido;Taxas;Vencimento;Pagamento\n"; // CabeÃ§alho
    
    items.forEach(function(row) {
        let rowData = [
            row.customer_name,
            row.customer_cpf_cnpj,
            row.description,
            row.status_label,
            row.status_label,
            row.value.toFixed(2).replace('.', ','),
            row.net_value ? row.net_value.toFixed(2).replace('.', ',') : '',
            row.fee ? row.fee.toFixed(2).replace('.', ',') : '',
            row.due_date,
            row.payment_date || ''
        ];
        // Tratar aspas e separadores
        let csvRow = rowData.map(str => {
            let s = String(str).replace(/"/g, '""');
            return `"${s}"`;
        }).join(";");
        
        csvContent += csvRow + "\n";
    });
    
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    const inicio = document.getElementById('financeiroInicio').value;
    const fim = document.getElementById('financeiroFim').value;
    link.setAttribute("download", `financeiro_${inicio}_${fim}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Inicializar
function sincronizarAsaas() {
    Swal.fire({
        title: "Sincronizando...",
        text: "Buscando saÃ­das e transferÃªncias do Asaas",
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch("api_financeiro?action=sync")
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: "success",
                    title: "Sincronizado!",
                    text: data.message,
                    timer: 2000
                });
                carregarFinanceiro();
            } else {
                Swal.fire("Erro", data.message, "error");
            }
        })
        .catch(e => {
            console.error(e);
            Swal.fire("Erro", "Falha na conexÃ£o com o servidor", "error");
        });
}

carregarFinanceiro();
</script>


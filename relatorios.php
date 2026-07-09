<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!userHasPermission('relatorios')) {
    header('Location: admin.php');
    exit;
}

$pageTitle = 'Relatórios e KPIs';
$activeMenu = 'relatorios';
include __DIR__ . '/partials/admin_layout_start.php';

// Carregar manifesto de relatórios
$reportManifest = @json_decode(@file_get_contents(__DIR__ . '/config/reports_manifest.json'), true) ?? [];

// Extrair listas para popular filtros dinamicamente
$pdo = Database::getInstance()->getConnection();

// Planos
$planosSt = $pdo->query("SELECT id as value, name as label FROM plans ORDER BY name ASC");
$planos = $planosSt->fetchAll(PDO::FETCH_ASSOC);

// Categorias financeiras
$catsSt = $pdo->query("SELECT id as value, name as label FROM expense_categories ORDER BY name ASC");
$categorias = $catsSt->fetchAll(PDO::FETCH_ASSOC);

// Responsáveis (Usuários / Admin)
$usersSt = $pdo->query("SELECT id as value, name as label FROM users ORDER BY name ASC");
$usuarios = $usersSt->fetchAll(PDO::FETCH_ASSOC);

// Projetos (para dropdown de projeto_id)
$projSt = $pdo->query("SELECT id as value, name as label FROM projects ORDER BY name ASC LIMIT 200");
$projetos = $projSt->fetchAll(PDO::FETCH_ASSOC);

?>

<script>
    window.REPORT_MANIFEST = <?php echo json_encode($reportManifest, JSON_UNESCAPED_UNICODE); ?>;
    window.REPORT_SELECT_DATA = {
        'plano_id': <?php echo json_encode($planos, JSON_UNESCAPED_UNICODE); ?>,
        'categoria_id': <?php echo json_encode($categorias, JSON_UNESCAPED_UNICODE); ?>,
        'responsavel_id': <?php echo json_encode($usuarios, JSON_UNESCAPED_UNICODE); ?>,
        'projeto_id': <?php echo json_encode($projetos, JSON_UNESCAPED_UNICODE); ?>
    };
</script>

<!-- Header -->
<header class="bg-white border-b border-gray-200 px-8 py-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Relatórios e Inteligência</h1>
            <p class="text-sm text-gray-500 mt-1">Gere relatórios detalhados e exporte em múltiplos formatos</p>
        </div>
    </div>
</header>

<div id="section-relatorios" class="p-8 space-y-6">
    <!-- Filtros -->
    <div id="reports-filters" class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <h3 class="text-base font-bold text-gray-900 mb-4 flex items-center">
            <i class="fas fa-filter mr-2 text-blue-600"></i>Filtros de Relatório
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Tipo de relatório</label>
                <select id="relatorioTipo" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 transition-colors">
                    <?php foreach ($reportManifest as $key => $info): ?>
                        <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($info['label'] ?? ucfirst($key)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Período de Análise</label>
                <input type="text" id="relatorioDateRange" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 transition-colors bg-white cursor-pointer" placeholder="Selecione o período" readonly>
                <input type="hidden" id="relatorioDataInicio">
                <input type="hidden" id="relatorioDataFim">
                <select id="relatorioPeriodo" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 hidden cursor-pointer">
                    <option value="custom">Personalizado</option>
                    <option value="today">Hoje</option>
                    <option value="last_7_days">Últimos 7 dias</option>
                    <option value="last_30_days">Últimos 30 dias</option>
                    <option value="current_month" selected>Mês Atual</option>
                    <option value="last_month">Mês Passado</option>
                    <option value="current_year">Ano Atual</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Cliente Alvo</label>
                <div class="relative">
                    <input type="text" id="relatorioClienteId" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 transition-colors" placeholder="Buscar por Nome, Email ou ID do Cliente...">
                </div>
            </div>
        </div>
        
        <!-- Filtros Específicos (Dinâmicos) -->
        <div id="reports-filtros-especificos" class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-4 pt-4 border-t border-gray-100"></div>
        
        <!-- Ações -->
        <div class="flex flex-wrap gap-3 justify-between items-center mt-6 pt-4 border-t border-gray-100">
            <div class="flex gap-2">
                <button id="btn-gerar-relatorio" class="px-5 py-2.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center font-medium shadow-sm">
                    <i class="fas fa-play mr-2"></i>Gerar Relatório
                </button>
                <button id="btn-limpar-filtros" class="px-5 py-2.5 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition flex items-center font-medium">
                    Limpar
                </button>
            </div>
            <div class="flex gap-2">
                <button id="btn-exportar-pdf" class="px-5 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 transition flex items-center font-medium shadow-sm">
                    <i class="fas fa-file-pdf mr-2"></i>Exportar PDF
                </button>
                <button id="btn-exportar-excel" class="px-5 py-2.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center font-medium shadow-sm">
                    <i class="fas fa-file-excel mr-2"></i>Exportar Excel
                </button>
            </div>
        </div>
    </div>

    <!-- Smart Insights (AI) -->
    <div id="reports-insights-wrapper" class="hidden bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 rounded-xl p-5 shadow-sm relative overflow-hidden">
        <div class="absolute -right-6 -top-6 text-blue-500 opacity-10">
            <i class="fas fa-robot text-8xl"></i>
        </div>
        <h3 class="text-sm font-bold text-blue-900 mb-2 flex items-center">
            <i class="fas fa-bolt text-yellow-500 mr-2"></i> Insight Inteligente
        </h3>
        <p id="smart-insight-text" class="text-sm text-blue-800 leading-relaxed max-w-4xl relative z-10">
            Gerando insights matemáticos...
        </p>
    </div>

    <!-- KPIs de Resumo -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-base font-bold text-gray-900 flex items-center">
                <i class="fas fa-chart-pie mr-2 text-blue-600"></i>Indicadores Chave de Desempenho (KPIs)
            </h3>
            <div id="reports-loading" class="hidden">
                 <div class="flex items-center text-blue-600">
                    <div class="animate-spin rounded-full h-4 w-4 border-2 border-blue-600 border-t-transparent mr-2"></div>
                    <span class="text-sm font-medium">Buscando inteligência...</span>
                 </div>
            </div>
        </div>
        <div id="reports-kpis" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <p class="text-gray-400 italic text-center col-span-full py-8">Gere um relatório para visualizar os indicadores</p>
        </div>
    </div>

    <!-- Gráficos -->
    <div id="reports-charts-container" class="hidden bg-white rounded-xl border border-gray-200 p-6 shadow-sm mb-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-gray-900 flex items-center">
                <i class="fas fa-chart-area mr-2 text-blue-600"></i>Análise Visual do Período
            </h3>
            <span class="text-xs font-semibold px-2 py-1 rounded bg-gray-50 text-gray-500 border border-gray-200">Visão Geral</span>
        </div>
        <div id="reports-charts" class="grid grid-cols-1 md:grid-cols-2 gap-6 h-[22rem]"></div>
    </div>

    <!-- Tabela de Dados -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
            <h3 class="text-base font-bold text-gray-900">Detalhamento dos Dados</h3>
            <span id="rowCount" class="text-xs font-semibold text-gray-500 bg-white px-2 py-1 rounded-full border border-gray-200 hidden">0 registros encontrados</span>
        </div>
        <div id="reports-table" class="overflow-x-auto min-h-[400px]">
             <div class="flex flex-col items-center justify-center h-[400px] text-gray-400">
                 <i class="fas fa-table text-5xl mb-4 opacity-20"></i>
                 <p>Os dados detalhados aparecerão aqui após a geração do relatório.</p>
             </div>
        </div>
    </div>
</div>


<style>
    /* Skeleton Animation */
    @keyframes skeleton-loading {
        0% { background-color: hsl(200, 20%, 80%); }
        100% { background-color: hsl(200, 20%, 95%); }
    }
    .skeleton-kpi {
        animation: skeleton-loading 1s linear infinite alternate;
        border-radius: 0.5rem;
    }
    .skeleton-text {
        height: 1rem;
        width: 100%;
        border-radius: 0.25rem;
        animation: skeleton-loading 1s linear infinite alternate;
    }
    .skeleton-value {
        height: 2rem;
        width: 60%;
        margin-top: 0.5rem;
        border-radius: 0.25rem;
        animation: skeleton-loading 1s linear infinite alternate;
    }

    @media print {
        header, #sidebar, #reports-filters, .actions, .no-print {
            display: none !important;
        }
        #section-relatorios {
            padding: 0 !important;
            margin: 0 !important;
        }
        body {
            background: white !important;
        }
        main {
            padding: 0 !important;
        }
    }
</style>

<!-- Bibliotecas CSS: Flatpickr & Select2/TomSelect Style -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" type="text/css" href="https://npmcdn.com/flatpickr/dist/themes/airbnb.css">

<!-- ChartJS & Plugins -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/pt.js"></script>

<!-- TomSelect JS (Modern Alternative to Select2) -->
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.default.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

<style>
/* Customizando o TomSelect para se parecer com o Tailwind padrao */
.ts-control { border-radius: 0.5rem; border-color: #d1d5db; padding: 0.5rem 0.75rem; box-shadow: none; font-size: 0.875rem; min-height: 38px; }
.ts-control.focus { border-color: #3b82f6; box-shadow: 0 0 0 1px #3b82f6; }
.ts-dropdown { border-radius: 0.5rem; font-size: 0.875rem; border: 1px solid #e5e7eb; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); }
.ts-dropdown .option { padding: 8px 12px; transition: all 0.2s; }
.ts-dropdown .active { background-color: #eff6ff; color: #1e3a8a; }
</style>

<script src="js/reports.js?v=<?= time() ?>"></script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

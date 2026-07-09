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
if (!userHasPermission('planos')) {
    header('Location: admin.php');
    exit;
}

// Page settings
$pageTitle = 'Planos e Cupons';
$activeMenu = 'planos';

include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Planos Section -->
<div id="section-planos" class="section-content">
    <header class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Assinaturas e Planos</h1>
                <p class="text-sm text-gray-500 mt-1">Configure seus produtos e pacotes de hospedagem.</p>
            </div>
            <button onclick="showModalNovoPlano()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                <i class="fas fa-plus mr-2"></i>Criar Novo Plano
            </button>
        </div>
    </header>

    <div class="p-8 space-y-6">
        <!-- Cards de Métricas -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div onclick="filterPlanosByStatus('active')" class="bg-white rounded-xl border border-gray-200 p-5 cursor-pointer hover:shadow-lg hover:border-blue-500 transition-all">
                <p class="text-xs uppercase text-gray-500 font-medium">Planos Ativos</p>
                <p class="text-3xl font-bold text-gray-900 mt-2" id="metricsActiveSubscriptions">-</p>
                <p class="text-xs text-gray-400 mt-1">Com assinantes</p>
            </div>
            <div onclick="mostrarAssinaturasAtivas()" class="bg-white rounded-xl border border-gray-200 p-5 cursor-pointer hover:shadow-lg hover:border-purple-500 transition-all">
                <p class="text-xs uppercase text-gray-500 font-medium">Assinaturas Ativas</p>
                <p class="text-3xl font-bold text-purple-600 mt-2" id="metricsActiveSubscribers">-</p>
                <p class="text-xs text-gray-400 mt-1">Total de assinantes</p>
            </div>
            <div onclick="filterPlanosByStatus('paid')" class="bg-white rounded-xl border border-gray-200 p-5 cursor-pointer hover:shadow-lg hover:border-emerald-500 transition-all">
                <p class="text-xs uppercase text-gray-500 font-medium">Assinaturas Pagas</p>
                <p class="text-3xl font-bold text-emerald-600 mt-2" id="metricsPaidSubscriptions">-</p>
                <p class="text-xs text-gray-400 mt-1">Em dia com pagamento</p>
            </div>
            <div onclick="filterPlanosByStatus('overdue')" class="bg-white rounded-xl border border-gray-200 p-5 cursor-pointer hover:shadow-lg hover:border-amber-500 transition-all">
                <p class="text-xs uppercase text-gray-500 font-medium">Em Atraso</p>
                <p class="text-3xl font-bold text-amber-600 mt-2" id="metricsOverdueSubscriptions">-</p>
                <p class="text-xs text-gray-400 mt-1">Pendentes de pagamento</p>
            </div>
            <div onclick="filterPlanosByStatus('all')" class="bg-white rounded-xl border border-gray-200 p-5 cursor-pointer hover:shadow-lg hover:border-blue-500 transition-all">
                <p class="text-xs uppercase text-gray-500 font-medium">MRR Total</p>
                <p class="text-3xl font-bold text-blue-600 mt-2" id="metricsMRR">R$ 0,00</p>
                <p class="text-xs text-gray-400 mt-1">Receita recorrente mensal</p>
            </div>
        </div>

        <!-- Grid de Planos em Cards -->
        <div>
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Planos Disponíveis</h2>
            <div id="planosCardsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Cards serão inseridos aqui via JavaScript -->
                <div class="col-span-full flex items-center justify-center py-12">
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin text-4xl text-gray-400 mb-3"></i>
                        <p class="text-gray-500">Carregando planos...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card para adicionar novo plano -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6" id="novoPlanoCardContainer" style="display: none;">
            <div onclick="showModalNovoPlano()" class="bg-white rounded-xl border-2 border-dashed border-gray-300 p-6 hover:border-blue-500 hover:bg-blue-50 transition-all cursor-pointer flex flex-col items-center justify-center min-h-[300px]">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-plus text-gray-400 text-2xl"></i>
                </div>
                <p class="text-sm font-medium text-gray-700">Novo Plano</p>
                <p class="text-xs text-gray-500 mt-1 text-center">Clique para criar um novo pacote</p>
            </div>
        </div>
    </div>
</div>

<!-- Cupons Section -->
<div id="section-cupons" class="section-content hidden">
    <header class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Cupons de Desconto</h1>
                <p class="text-sm text-gray-500 mt-1">Gerencie cupons promocionais para seus planos</p>
            </div>
            <button onclick="openCouponModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                <i class="fas fa-plus mr-2"></i>Novo Cupom
            </button>
        </div>
    </header>

    <div class="p-8">
        <!-- Métricas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total de Cupons</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1" id="totalCoupons">0</p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-ticket-alt text-blue-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Cupons Ativos</p>
                        <p class="text-2xl font-bold text-green-600 mt-1" id="activeCoupons">0</p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total de Usos</p>
                        <p class="text-2xl font-bold text-purple-600 mt-1" id="totalUses">0</p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Desconto Total</p>
                        <p class="text-2xl font-bold text-orange-600 mt-1" id="totalDiscount">R$ 0</p>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-tags text-orange-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela de Cupons -->
        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Código</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Descrição</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Desconto</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Validade</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Usos</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="couponsTableBody" class="divide-y divide-gray-200">
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">Carregando...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    // Navegação entre seções
    window.loadSection = function(sectionName) {
        // Esconder todas as seções
        document.querySelectorAll('.section-content').forEach(el => {
            el.classList.add('hidden');
        });

        // Mostrar seção alvo
        const target = document.getElementById('section-' + sectionName);
        if (target) {
            target.classList.remove('hidden');
            
            // Carregar dados específicos se necessário
            if (sectionName === 'planos' && typeof loadPlanos === 'function') {
                loadPlanos();
            }
            if (sectionName === 'cupons' && typeof loadCoupons === 'function') {
                loadCoupons();
            }
        }
    };

    // Navegação por hash
    window.addEventListener('load', function() {
        const hash = window.location.hash.substring(1);
        if (hash) {
            loadSection(hash);
        } else {
            // Seção padrão
            loadSection('planos');
        }
        
        // Carregar dados iniciais
        if (typeof loadPlanos === 'function') {
            setTimeout(() => loadPlanos(), 500);
        }
    });

    window.addEventListener('hashchange', function() {
        const hash = window.location.hash.substring(1);
        if (hash) {
            loadSection(hash);
        }
    });
</script>

<!-- Incluir scripts das APIs se ainda não estiverem incluídos -->
<script src="api_planos.php?get_js=1"></script>
<script src="api_coupons.php?get_js=1"></script>

<!-- Se as funções não existirem, carregar diretamente -->
<script>
    // Fallback: se loadPlanos não estiver definido, tentar carregar do admin.php
    if (typeof loadPlanos !== 'function') {
        console.log('Carregando scripts do admin.php...');
        // Tentar carregar o script inline do admin.php que contém loadPlanos
    }
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

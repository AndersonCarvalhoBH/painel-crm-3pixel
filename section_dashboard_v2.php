<div class="space-y-8">
    <!-- Header de Boas Vindas -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Visão Geral</h1>
            <p class="text-gray-500">Acompanhe o progresso dos seus projetos e solicitações.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-sm text-gray-400"><i class="far fa-calendar mr-1"></i> <?= date('d/m/Y') ?></span>
        </div>
    </div>

    <!-- Cards de KPI -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Projetos Ativos -->
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Projetos Ativos</p>
                <h3 class="text-3xl font-bold text-gray-900" id="dashboard-projects-count">-</h3>
            </div>
            <div class="w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center text-blue-600 text-xl">
                <i class="fas fa-layer-group"></i>
            </div>
        </div>

        <!-- Investimento Mensal -->
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Investimento Mensal</p>
                <h3 class="text-3xl font-bold text-gray-900 kpi-monthly-value">R$ 0,00</h3>
            </div>
            <div class="w-12 h-12 bg-green-50 rounded-xl flex items-center justify-center text-green-600 text-xl">
                <i class="fas fa-sack-dollar"></i>
            </div>
        </div>

        <!-- Chamados -->
         <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Suporte</p>
                <h3 class="text-3xl font-bold text-gray-900" id="dashboard-tickets-kpi">Status</h3>
            </div>
            <div class="w-12 h-12 bg-purple-50 rounded-xl flex items-center justify-center text-purple-600 text-xl">
                <i class="fas fa-headset"></i>
            </div>
        </div>
    </div>

    <!-- Conteúdo Principal -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Meus Projetos Recentes -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-50 flex justify-between items-center">
                <h3 class="font-bold text-gray-900">Projetos em Andamento</h3>
                <button onclick="nav('projects')" class="text-sm text-blue-600 hover:text-blue-700 font-medium">Ver todos</button>
            </div>
            <div class="p-6" id="dashboard-projects-list">
                <!-- Skeleton Loading -->
                <div class="animate-pulse space-y-4">
                    <div class="h-16 bg-gray-100 rounded-xl"></div>
                    <div class="h-16 bg-gray-100 rounded-xl"></div>
                </div>
            </div>
        </div>

        <!-- Chamados Recentes -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-50 flex justify-between items-center">
                <h3 class="font-bold text-gray-900">Chamados Recentes</h3>
                <button onclick="nav('tickets')" class="text-sm text-blue-600 hover:text-blue-700 font-medium">Ver todos</button>
            </div>
            <div class="p-6" id="dashboard-tickets-list">
                <!-- Skeleton Loading -->
                <div class="animate-pulse space-y-4">
                    <div class="h-12 bg-gray-100 rounded-lg"></div>
                    <div class="h-12 bg-gray-100 rounded-lg"></div>
                    <div class="h-12 bg-gray-100 rounded-lg"></div>
                </div>
            </div>
        </div>
    </div>
</div>

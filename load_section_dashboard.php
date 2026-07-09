<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// Dashboard Executivo - Painel Principal
// Carregado via load_section.php

// Obter nome do usuário logado
$userName = $_SESSION['user_name'] ?? 'Usuário';

// Saudação baseada na hora
$hour = (int)date('H');
if ($hour < 12) {
    $greeting = 'Bom dia';
    $greetingIcon = 'fa-sun';
} elseif ($hour < 18) {
    $greeting = 'Boa tarde';
    $greetingIcon = 'fa-cloud-sun';
} else {
    $greeting = 'Boa noite';
    $greetingIcon = 'fa-moon';
}
?>

<!-- Dashboard Header -->
<header class="bg-gradient-to-r from-blue-600 to-indigo-700 text-white px-8 py-6 shadow-lg">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">
                <i class="fas <?= $greetingIcon ?> mr-2 text-yellow-300"></i><?= $greeting ?>, <?= htmlspecialchars($userName) ?>!
            </h1>
            <p class="text-blue-100 mt-1 text-sm">Seja bem-vindo ao seu painel de controle</p>
        </div>
        <div class="flex items-center gap-3">
            <!-- NOTIFICATIONS -->
            <?php include __DIR__ . '/partials/notifications_system.php'; ?>

            <div class="bg-white/20 backdrop-blur px-4 py-2 rounded-lg">
                <i class="fas fa-calendar mr-2"></i>
                <span id="dashboardDate" class="font-medium"><?= date('d/m/Y') ?></span>
            </div>
            <button onclick="loadDashboardData()" class="bg-white/20 hover:bg-white/30 backdrop-blur px-4 py-2 rounded-lg transition">
                <i class="fas fa-sync-alt mr-2"></i>Atualizar
            </button>
        </div>
    </div>
</header>

<div class="p-8 space-y-8 bg-gray-50">
    
    <!-- KPIs Principais -->
    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-6">
        <!-- Recebido Hoje -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-all group">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Recebido Hoje</p>
                    <h3 class="text-3xl font-bold text-gray-900 mt-2" id="kpi-recebido-hoje">R$ -</h3>
                    <p class="text-xs text-green-600 mt-1">
                        <i class="fas fa-arrow-up"></i> Em comparação com ontem
                    </p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                    <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- MRR -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-all group">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">MRR Mensal</p>
                    <h3 class="text-3xl font-bold text-gray-900 mt-2" id="kpi-mrr">R$ -</h3>
                    <p class="text-xs text-blue-600 mt-1" id="kpi-clientes-ativos">- clientes ativos</p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                    <i class="fas fa-chart-line text-blue-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- Tarefas Concluídas -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-all group">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Tarefas (Mês)</p>
                    <h3 class="text-3xl font-bold text-gray-900 mt-2" id="kpi-tarefas-concluidas">-</h3>
                    <p class="text-xs text-indigo-600 mt-1">
                        <span id="kpi-tarefas-progresso">-</span> em progresso
                    </p>
                </div>
                <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                    <i class="fas fa-tasks text-indigo-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- Recebido Este Mês -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-all group">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Recebido (Mês)</p>
                    <h3 class="text-3xl font-bold text-gray-900 mt-2" id="kpi-recebido-mes">R$ -</h3>
                    <p class="text-xs text-emerald-600 mt-1">
                        <i class="fas fa-arrow-up"></i> Meta mensal
                    </p>
                </div>
                <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                    <i class="fas fa-hand-holding-dollar text-emerald-600 text-xl"></i>
                </div>
            </div>
        </div>
        <!-- Clientes em Atraso (Inadimplentes) -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm hover:shadow-md transition-all group cursor-pointer" onclick="openAtrasadosModal()">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Inadimplentes</p>
                    <h3 class="text-3xl font-bold text-gray-900 mt-2" id="kpi-clientes-atraso">0</h3>
                    <p class="text-xs text-red-600 mt-1">
                        <i class="fas fa-exclamation-circle text-[10px]"></i> <span id="kpi-faturas-atraso">0 faturas</span>
                    </p>
                </div>
                <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                    <i class="fas fa-users-slash text-red-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Painel de Atividades: Projetos | Tarefas | Chamados -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- COLUNA 1: Projetos em Andamento -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                            <i class="fas fa-folder-open text-white"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-white">Projetos em Andamento</h3>
                            <p class="text-indigo-200 text-xs">Status: Ativo</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-white/20 text-white text-sm font-bold rounded-full" id="projetos-count">0</span>
                </div>
            </div>
            <div id="projetos-list" class="p-4 space-y-2 max-h-80 overflow-y-auto">
                <div class="text-gray-400 text-sm text-center py-4">
                    <i class="fas fa-spinner fa-spin text-lg mb-2"></i>
                    <p>Carregando projetos...</p>
                </div>
            </div>
            <div class="border-t border-gray-100 p-3">
                <a href="projetos" class="text-indigo-600 hover:text-indigo-700 text-sm font-medium flex items-center justify-center gap-2">
                    Ver todos os projetos <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <!-- COLUNA 2: Tarefas em Aberto -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="bg-gradient-to-r from-amber-500 to-orange-500 px-6 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                            <i class="fas fa-tasks text-white"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-white">Tarefas em Aberto</h3>
                            <p class="text-amber-200 text-xs">Pendentes + Em Progresso</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-white/20 text-white text-sm font-bold rounded-full" id="tarefas-count">0</span>
                </div>
            </div>
            <div id="tarefas-list" class="p-4 space-y-2 max-h-80 overflow-y-auto">
                <div class="text-gray-400 text-sm text-center py-4">
                    <i class="fas fa-spinner fa-spin text-lg mb-2"></i>
                    <p>Carregando tarefas...</p>
                </div>
            </div>
            <div class="border-t border-gray-100 p-3">
                <a href="tarefas" class="text-amber-600 hover:text-amber-700 text-sm font-medium flex items-center justify-center gap-2">
                    Ver todas as tarefas <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <!-- COLUNA 3: Chamados em Aberto -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="bg-gradient-to-r from-red-500 to-rose-500 px-6 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                            <i class="fas fa-headset text-white"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-white">Chamados em Aberto</h3>
                            <p class="text-red-200 text-xs">Aguardando resolução</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-white/20 text-white text-sm font-bold rounded-full" id="chamados-count">0</span>
                </div>
            </div>
            <div id="chamados-list" class="p-4 space-y-2 max-h-80 overflow-y-auto">
                <div class="text-gray-400 text-sm text-center py-4">
                    <i class="fas fa-spinner fa-spin text-lg mb-2"></i>
                    <p>Carregando chamados...</p>
                </div>
            </div>
            <div class="border-t border-gray-100 p-3">
                <a href="tickets_admin" class="text-red-600 hover:text-red-700 text-sm font-medium flex items-center justify-center gap-2">
                    Ver todos os chamados <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Calendário Executivo + Gráfico Financeiro -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- CALENDÁRIO EXECUTIVO -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="bg-gradient-to-r from-slate-700 to-slate-800 px-6 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                            <i class="fas fa-calendar-alt text-white"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-white">Calendário Executivo</h3>
                            <p class="text-slate-300 text-xs" id="calendar-month-label">Fevereiro 2026</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button onclick="changeCalendarMonth(-1)" class="p-2 bg-white/20 hover:bg-white/30 rounded-lg text-white transition">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button onclick="changeCalendarMonth(1)" class="p-2 bg-white/20 hover:bg-white/30 rounded-lg text-white transition">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Legenda -->
            <div class="px-4 py-3 bg-gray-50 border-b border-gray-100 flex flex-wrap gap-3 text-xs">
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-green-500 rounded-full"></span> Pago</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-yellow-500 rounded-full"></span> Pendente</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-red-500 rounded-full"></span> Vencido</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-blue-500 rounded-full"></span> Tarefa</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-purple-500 rounded-full"></span> Chamado</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-indigo-500 rounded-full"></span> Reunião</span>
            </div>
            
            <!-- Calendário Grid -->
            <div class="p-4">
                <!-- Cabeçalho dias da semana -->
                <div class="grid grid-cols-7 gap-1 mb-2 text-center">
                    <div class="text-xs font-semibold text-gray-500 py-1">Dom</div>
                    <div class="text-xs font-semibold text-gray-500 py-1">Seg</div>
                    <div class="text-xs font-semibold text-gray-500 py-1">Ter</div>
                    <div class="text-xs font-semibold text-gray-500 py-1">Qua</div>
                    <div class="text-xs font-semibold text-gray-500 py-1">Qui</div>
                    <div class="text-xs font-semibold text-gray-500 py-1">Sex</div>
                    <div class="text-xs font-semibold text-gray-500 py-1">Sáb</div>
                </div>
                <!-- Dias do mês -->
                <div id="calendar-grid" class="grid grid-cols-7 gap-1">
                    <!-- Preenchido via JS -->
                </div>
            </div>
            
            <!-- Resumo do mês -->
            <div class="px-4 pb-4">
                <div class="grid grid-cols-5 gap-2 text-center text-xs">
                    <div class="bg-green-50 p-2 rounded-lg">
                        <p class="font-bold text-green-700" id="cal-stat-pago">0</p>
                        <p class="text-green-600">Pagos</p>
                    </div>
                    <div class="bg-yellow-50 p-2 rounded-lg">
                        <p class="font-bold text-yellow-700" id="cal-stat-pendente">0</p>
                        <p class="text-yellow-600">Pendentes</p>
                    </div>
                    <div class="bg-red-50 p-2 rounded-lg">
                        <p class="font-bold text-red-700" id="cal-stat-vencido">0</p>
                        <p class="text-red-600">Vencidos</p>
                    </div>
                    <div class="bg-blue-50 p-2 rounded-lg">
                        <p class="font-bold text-blue-700" id="cal-stat-tarefa">0</p>
                        <p class="text-blue-600">Tarefas</p>
                    </div>
                    <div class="bg-purple-50 p-2 rounded-lg">
                        <p class="font-bold text-purple-700" id="cal-stat-chamado">0</p>
                        <p class="text-purple-600">Chamados</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico Financeiro -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-900">Financeiro (30 dias)</h3>
                <div class="flex items-center gap-2 text-xs">
                    <span class="flex items-center gap-1">
                        <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                        Recebido
                    </span>
                    <span class="flex items-center gap-1">
                        <div class="w-3 h-3 bg-blue-500 rounded-full"></div>
                        A Receber
                    </span>
                </div>
            </div>
            <div class="h-64">
                <canvas id="chartFinanceiro"></canvas>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Mini Kanban Visual -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-900">Tarefas por Status</h3>
                <a href="tarefas" class="text-blue-600 hover:text-blue-700 text-sm font-medium">
                    Ver Kanban <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-gray-50 rounded-lg p-4 border-l-4 border-gray-400">
                    <p class="text-xs text-gray-500 mb-1">A Fazer</p>
                    <p class="text-2xl font-bold text-gray-900" id="kanban-pending">0</p>
                </div>
                <div class="bg-blue-50 rounded-lg p-4 border-l-4 border-blue-500">
                    <p class="text-xs text-blue-600 mb-1">Em Progresso</p>
                    <p class="text-2xl font-bold text-blue-900" id="kanban-progress">0</p>
                </div>
                <div class="bg-yellow-50 rounded-lg p-4 border-l-4 border-yellow-500">
                    <p class="text-xs text-yellow-600 mb-1">Em Teste</p>
                    <p class="text-2xl font-bold text-yellow-900" id="kanban-testing">0</p>
                </div>
                <div class="bg-green-50 rounded-lg p-4 border-l-4 border-green-500">
                    <p class="text-xs text-green-600 mb-1">Concluídas</p>
                    <p class="text-2xl font-bold text-green-900" id="kanban-completed">0</p>
                </div>
            </div>
            <div class="mt-4" id="kanban-atrasadas-box"></div>
        </div>

        <!-- Ações Rápidas -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Ações Rápidas</h3>
            <div class="grid grid-cols-3 gap-3">
                <button onclick="window.location='clientes'" class="flex flex-col items-center gap-2 p-3 bg-blue-50 hover:bg-blue-100 rounded-lg transition group">
                    <div class="w-10 h-10 bg-blue-500 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                        <i class="fas fa-user-plus text-white"></i>
                    </div>
                    <span class="text-xs font-medium text-gray-700">Cliente</span>
                </button>
                
                <button onclick="window.location='projetos'" class="flex flex-col items-center gap-2 p-3 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition group">
                    <div class="w-10 h-10 bg-indigo-500 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                        <i class="fas fa-folder-plus text-white"></i>
                    </div>
                    <span class="text-xs font-medium text-gray-700">Projeto</span>
                </button>
                
                <button onclick="window.location='tarefas'" class="flex flex-col items-center gap-2 p-3 bg-purple-50 hover:bg-purple-100 rounded-lg transition group">
                    <div class="w-10 h-10 bg-purple-500 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                        <i class="fas fa-plus-circle text-white"></i>
                    </div>
                    <span class="text-xs font-medium text-gray-700">Tarefa</span>
                </button>
                
                <button onclick="window.location='financeiro_criar_cobranca'" class="flex flex-col items-center gap-2 p-3 bg-green-50 hover:bg-green-100 rounded-lg transition group">
                    <div class="w-10 h-10 bg-green-500 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                        <i class="fas fa-dollar-sign text-white"></i>
                    </div>
                    <span class="text-xs font-medium text-gray-700">Cobrar</span>
                </button>
                
                <button onclick="window.location='emails'" class="flex flex-col items-center gap-2 p-3 bg-orange-50 hover:bg-orange-100 rounded-lg transition group">
                    <div class="w-10 h-10 bg-orange-500 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                        <i class="fas fa-envelope text-white"></i>
                    </div>
                    <span class="text-xs font-medium text-gray-700">Email</span>
                </button>
                
                <button onclick="window.location='relatorios'" class="flex flex-col items-center gap-2 p-3 bg-gray-50 hover:bg-gray-100 rounded-lg transition group">
                    <div class="w-10 h-10 bg-gray-500 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                        <i class="fas fa-chart-bar text-white"></i>
                    </div>
                    <span class="text-xs font-medium text-gray-700">Relatórios</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Timeline de Atividades -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-lg font-semibold text-gray-900">Atividade Recente</h3>
            <button class="text-blue-600 hover:text-blue-700 text-sm font-medium">
                Ver Todas <i class="fas fa-arrow-right ml-1"></i>
            </button>
        </div>
        <div id="timeline-atividades" class="space-y-4">
            <p class="text-gray-500 text-sm">Carregando atividades...</p>
        </div>
    </div>

</div>

<!-- Modal de Detalhes do Dia -->
<div id="dayDetailModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-lg w-full max-h-[80vh] overflow-hidden shadow-2xl">
        <div class="bg-gradient-to-r from-slate-700 to-slate-800 px-6 py-4 text-white flex items-center justify-between">
            <div>
                <h3 class="font-bold text-lg" id="dayDetailTitle">Eventos do Dia</h3>
                <p class="text-sm text-slate-300" id="dayDetailDate"></p>
            </div>
            <button onclick="closeDayDetailModal()" class="p-2 hover:bg-white/20 rounded-lg transition">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="dayDetailContent" class="p-4 max-h-96 overflow-y-auto space-y-3">
            <!-- Eventos do dia -->
        </div>
    </div>
</div>

<!-- Modal de Clientes em Atraso -->
<div id="atrasadosModal" class="hidden fixed inset-0 bg-black/50 z-[60] flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-2xl w-full max-h-[80vh] flex flex-col overflow-hidden shadow-2xl">
        <div class="bg-gradient-to-r from-red-600 to-rose-700 px-6 py-4 text-white flex items-center justify-between">
            <div>
                <h3 class="font-bold text-lg"><i class="fas fa-exclamation-triangle mr-2"></i>Clientes Inadimplentes</h3>
                <p class="text-sm text-red-100">Faturas atrasadas no Asaas</p>
            </div>
            <button onclick="closeAtrasadosModal()" class="p-2 hover:bg-white/20 rounded-lg transition">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-0 overflow-y-auto flex-1">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 border-b border-gray-200 sticky top-0">
                    <tr>
                        <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider text-center">Faturas</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider text-right">Valor Total</th>
                    </tr>
                </thead>
                <tbody id="atrasadosList" class="divide-y divide-gray-200 bg-white">
                    <!-- Preenchido via JS -->
                </tbody>
            </table>
        </div>
        <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-between items-center">
            <span class="text-sm font-medium text-gray-500" id="atrasadosTotalCount">0 clientes listados</span>
            <button onclick="closeAtrasadosModal()" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-50 transition text-sm font-medium">Fechar</button>
        </div>
    </div>
</div>

<script>
// Estado global
let dashboardData = null;
let calendarData = null;
let chartFinanceiroInstance = null;
let currentMonth = new Date().getMonth() + 1;
let currentYear = new Date().getFullYear();

const monthNames = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

// Carregar dados do dashboard
async function loadDashboardData() {
    try {
        const response = await fetch('api_dashboard');
        const result = await response.json();
        
        if (result.success) {
            dashboardData = result.data;
            updateDashboard();
        } else {
            console.error('Erro ao carregar dashboard:', result.message);
        }
    } catch (error) {
        console.error('Erro na requisição:', error);
    }
    
    // Carregar calendário
    loadCalendarData();
}

// Carregar dados do calendário
async function loadCalendarData() {
    try {
        const response = await fetch(`api_calendar?month=${currentMonth}&year=${currentYear}`);
        const result = await response.json();
        
        if (result.success) {
            calendarData = result.data;
            renderCalendar();
            updateCalendarStats();
        }
    } catch (error) {
        console.error('Erro ao carregar calendário:', error);
    }
}

function changeCalendarMonth(delta) {
    currentMonth += delta;
    if (currentMonth > 12) {
        currentMonth = 1;
        currentYear++;
    } else if (currentMonth < 1) {
        currentMonth = 12;
        currentYear--;
    }
    document.getElementById('calendar-month-label').textContent = `${monthNames[currentMonth - 1]} ${currentYear}`;
    loadCalendarData();
}

function renderCalendar() {
    const grid = document.getElementById('calendar-grid');
    grid.innerHTML = '';
    
    const firstDay = new Date(currentYear, currentMonth - 1, 1).getDay();
    const daysInMonth = new Date(currentYear, currentMonth, 0).getDate();
    const today = new Date();
    const todayStr = today.toISOString().split('T')[0];
    
    // Atualizar label
    document.getElementById('calendar-month-label').textContent = `${monthNames[currentMonth - 1]} ${currentYear}`;
    
    // Dias vazios antes
    for (let i = 0; i < firstDay; i++) {
        grid.innerHTML += '<div class="p-2"></div>';
    }
    
    // Dias do mês
    for (let day = 1; day <= daysInMonth; day++) {
        const dateStr = `${currentYear}-${String(currentMonth).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        const events = calendarData?.eventos_por_dia?.[dateStr] || [];
        const isToday = dateStr === todayStr;
        
        let dots = '';
        const hasGreen = events.some(e => e.type === 'fatura_paga');
        const hasYellow = events.some(e => e.type === 'fatura_pendente');
        const hasRed = events.some(e => e.type === 'fatura_vencida');
        const hasBlue = events.some(e => e.type === 'tarefa');
        const hasPurple = events.some(e => e.type === 'chamado');
        const hasIndigo = events.some(e => e.type === 'reuniao');
        
        if (hasGreen) dots += '<span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span>';
        if (hasYellow) dots += '<span class="w-1.5 h-1.5 bg-yellow-500 rounded-full"></span>';
        if (hasRed) dots += '<span class="w-1.5 h-1.5 bg-red-500 rounded-full"></span>';
        if (hasBlue) dots += '<span class="w-1.5 h-1.5 bg-blue-500 rounded-full"></span>';
        if (hasPurple) dots += '<span class="w-1.5 h-1.5 bg-purple-500 rounded-full"></span>';
        if (hasIndigo) dots += '<span class="w-1.5 h-1.5 bg-indigo-500 rounded-full"></span>';
        
        const todayClass = isToday ? 'bg-blue-600 text-white font-bold' : 'bg-gray-50 hover:bg-gray-100';
        const hasEventsClass = events.length > 0 ? 'cursor-pointer' : '';
        
        grid.innerHTML += `
            <div class="p-1 min-h-[50px] ${todayClass} ${hasEventsClass} rounded-lg transition text-center" 
                 ${events.length > 0 ? `onclick="showDayDetail('${dateStr}')"` : ''}>
                <span class="text-sm">${day}</span>
                <div class="flex justify-center gap-0.5 mt-1 flex-wrap">${dots}</div>
            </div>
        `;
    }
}

function updateCalendarStats() {
    if (!calendarData?.stats) return;
    const s = calendarData.stats;
    document.getElementById('cal-stat-pago').textContent = s.faturas_pagas;
    document.getElementById('cal-stat-pendente').textContent = s.faturas_pendentes;
    document.getElementById('cal-stat-vencido').textContent = s.faturas_vencidas;
    document.getElementById('cal-stat-tarefa').textContent = s.tarefas;
    document.getElementById('cal-stat-chamado').textContent = s.chamados;
}

function showDayDetail(dateStr) {
    const events = calendarData?.eventos_por_dia?.[dateStr] || [];
    if (events.length === 0) return;
    
    const [year, month, day] = dateStr.split('-');
    document.getElementById('dayDetailDate').textContent = `${day}/${month}/${year}`;
    
    const content = document.getElementById('dayDetailContent');
    content.innerHTML = events.map(e => {
        const colorMap = { green: 'green', yellow: 'yellow', red: 'red', blue: 'blue', purple: 'purple' };
        const color = colorMap[e.color] || 'gray';
        const value = e.value ? ` - ${formatMoney(e.value)}` : '';
        const typeName = e.is_manual ? 'Baixa Manual' : getEventTypeName(e.type);
        const manualBadge = e.is_manual ? `<span class="inline-flex items-center ml-1 px-1.5 py-0.5 rounded text-[10px] font-medium bg-purple-100 text-purple-700"><i class="fas fa-hand-holding-dollar mr-0.5"></i>${e.payment_method || 'Manual'}</span>` : '';
        const notesHtml = e.notes ? `<p class="text-[10px] text-gray-400 mt-0.5 italic">${escapeHtml(e.notes)}</p>` : '';
        
        return `
            <div class="flex items-start gap-3 p-3 bg-${color}-50 rounded-lg border-l-4 border-${color}-500">
                <div class="w-8 h-8 bg-${color}-100 rounded-lg flex items-center justify-center flex-shrink-0">
                    <i class="fas ${e.icon} text-${color}-600 text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-medium text-gray-900 text-sm">${escapeHtml(e.title)}</p>
                    <p class="text-xs text-gray-500">${typeName}${value}${manualBadge}</p>
                    ${notesHtml}
                </div>
            </div>
        `;
    }).join('');
    
    document.getElementById('dayDetailModal').classList.remove('hidden');
}

function closeDayDetailModal() {
    document.getElementById('dayDetailModal').classList.add('hidden');
}

function getEventTypeName(type) {
    const names = {
        'fatura_paga': 'Fatura Paga',
        'fatura_pendente': 'Fatura Pendente',
        'fatura_vencida': 'Fatura Vencida',
        'tarefa': 'Tarefa',
        'chamado': 'Chamado'
    };
    return names[type] || type;
}

// Atualizar interface
function updateDashboard() {
    if (!dashboardData) return;
    
    const d = dashboardData;
    
    // KPIs
    document.getElementById('kpi-recebido-hoje').innerText = formatMoney(d.financeiro.recebido_hoje);
    document.getElementById('kpi-mrr').innerText = formatMoney(d.clientes.mrr);
    document.getElementById('kpi-clientes-ativos').innerText = `${d.clientes.ativos} clientes ativos`;
    document.getElementById('kpi-tarefas-concluidas').innerText = d.tarefas.concluidas_mes;
    document.getElementById('kpi-tarefas-progresso').innerText = d.tarefas.em_progresso;
    document.getElementById('kpi-recebido-mes').innerText = formatMoney(d.financeiro.recebido_mes);
    document.getElementById('kpi-clientes-atraso').innerText = d.financeiro.clientes_em_atraso_count || 0;
    let totalFaturasAtraso = 0;
    if (d.financeiro.clientes_em_atraso_lista) {
        d.financeiro.clientes_em_atraso_lista.forEach(c => {
            totalFaturasAtraso += c.count;
        });
    }
    document.getElementById('kpi-faturas-atraso').innerText = totalFaturasAtraso + ' faturas';
    
    // Painel de 3 Colunas
    updateProjetosAtivos(d.projetos_ativos || []);
    updateTarefasAbertas(d.tarefas_abertas || []);
    updateChamadosAbertos(d.chamados_abertos || []);
    
    // Mini Kanban
    document.getElementById('kanban-pending').innerText = d.tarefas.pendentes;
    document.getElementById('kanban-progress').innerText = d.tarefas.em_progresso;
    document.getElementById('kanban-testing').innerText = d.tarefas.em_teste || 0;
    document.getElementById('kanban-completed').innerText = d.tarefas.concluidas_mes;
    
    if (d.tarefas.atrasadas > 0) {
        document.getElementById('kanban-atrasadas-box').innerHTML = `
            <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-center">
                <p class="text-red-600 text-sm font-semibold">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    ${d.tarefas.atrasadas} Tarefas Atrasadas
                </p>
            </div>
        `;
    }
    
    // Timeline
    updateTimeline(d.atividades);
    
    // Gráfico
    renderChartFinanceiro(d.grafico_financeiro);
}

function updateProjetosAtivos(projetos) {
    const container = document.getElementById('projetos-list');
    const count = document.getElementById('projetos-count');
    
    count.innerText = projetos.length;
    
    if (projetos.length === 0) {
        container.innerHTML = `
            <div class="text-gray-400 text-sm text-center py-6">
                <i class="fas fa-check-circle text-green-400 text-2xl mb-2"></i>
                <p>Nenhum projeto em andamento</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = projetos.slice(0, 5).map(p => `
        <a href="project_admin.php?project_id=${p.id}&tab=overview" class="block bg-gray-50 hover:bg-indigo-50 rounded-lg p-3 transition group">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-folder text-indigo-600 text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-medium text-gray-900 text-sm truncate">${escapeHtml(p.name)}</p>
                    <p class="text-xs text-gray-500">${escapeHtml(p.client_name || 'Sem cliente')}</p>
                </div>
                <i class="fas fa-chevron-right text-gray-300 group-hover:text-indigo-500"></i>
            </div>
        </a>
    `).join('');
}

function updateTarefasAbertas(tarefas) {
    const container = document.getElementById('tarefas-list');
    const count = document.getElementById('tarefas-count');
    
    count.innerText = tarefas.length;
    
    if (tarefas.length === 0) {
        container.innerHTML = `
            <div class="text-gray-400 text-sm text-center py-6">
                <i class="fas fa-check-circle text-green-400 text-2xl mb-2"></i>
                <p>Nenhuma tarefa pendente</p>
            </div>
        `;
        return;
    }
    
    const priorityColors = {
        'urgent': 'red',
        'high': 'orange',
        'medium': 'yellow',
        'low': 'gray'
    };
    
    container.innerHTML = tarefas.slice(0, 5).map(t => {
        const color = priorityColors[t.priority] || 'gray';
        return `
        <div class="bg-gray-50 hover:bg-amber-50 rounded-lg p-3 transition cursor-pointer" onclick="window.location='tarefas'">
            <div class="flex items-center gap-3">
                <div class="w-2 h-2 bg-${color}-500 rounded-full flex-shrink-0"></div>
                <div class="flex-1 min-w-0">
                    <p class="font-medium text-gray-900 text-sm truncate">${escapeHtml(t.title)}</p>
                    <p class="text-xs text-gray-500">${escapeHtml(t.project_name || 'Sem projeto')}</p>
                </div>
                ${t.due_date ? `<span class="text-xs text-gray-400">${formatShortDate(t.due_date)}</span>` : ''}
            </div>
        </div>
    `}).join('');
}

function updateChamadosAbertos(chamados) {
    const container = document.getElementById('chamados-list');
    const count = document.getElementById('chamados-count');
    
    count.innerText = chamados.length;
    
    if (chamados.length === 0) {
        container.innerHTML = `
            <div class="text-gray-400 text-sm text-center py-6">
                <i class="fas fa-check-circle text-green-400 text-2xl mb-2"></i>
                <p>Nenhum chamado aberto</p>
            </div>
        `;
        return;
    }
    
    const priorityColors = {
        'urgent': 'red',
        'high': 'orange',
        'medium': 'yellow',
        'low': 'gray'
    };
    
    container.innerHTML = chamados.slice(0, 5).map(c => {
        const color = priorityColors[c.priority] || 'gray';
        return `
        <div class="bg-gray-50 hover:bg-red-50 rounded-lg p-3 transition cursor-pointer" onclick="window.location='tickets_admin'">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-${color}-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-ticket-alt text-${color}-600 text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-medium text-gray-900 text-sm truncate">${escapeHtml(c.subject)}</p>
                    <p class="text-xs text-gray-500">${escapeHtml(c.client_name || 'Cliente')}</p>
                </div>
                <i class="fas fa-chevron-right text-gray-300"></i>
            </div>
        </div>
    `}).join('');
}

function updateTimeline(atividades) {
    const container = document.getElementById('timeline-atividades');
    
    if (!atividades || atividades.length === 0) {
        container.innerHTML = '<p class="text-gray-500 text-sm">Nenhuma atividade recente.</p>';
        return;
    }
    
    container.innerHTML = atividades.map(a => {
        return `
            <div class="flex items-start gap-3 pb-4 border-b border-gray-100 last:border-0">
                <div class="w-8 h-8 bg-${a.cor}-100 rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                    <i class="fas ${a.icone} text-${a.cor}-600 text-sm"></i>
                </div>
                <div class="flex-1">
                    <p class="text-sm text-gray-900">${a.texto}</p>
                    <p class="text-xs text-gray-500 mt-0.5">${formatTimestamp(a.tempo)}</p>
                </div>
            </div>
        `;
    }).join('');
}

function renderChartFinanceiro(dados) {
    const ctx = document.getElementById('chartFinanceiro');
    if (!ctx) return;
    
    if (chartFinanceiroInstance) {
        chartFinanceiroInstance.destroy();
    }
    
    let labels = [];
    let dataRecebido = [];
    let dataAReceber = [];
    
    if (dados && dados.labels) {
        labels = dados.labels;
        dataRecebido = dados.recebido || [];
        dataAReceber = dados.a_receber || [];
    } else {
        // Dados padrão se não houver dados da API
        for (let i = 29; i >= 0; i--) {
            const d = new Date();
            d.setDate(d.getDate() - i);
            labels.push(d.getDate() + '/' + (d.getMonth() + 1));
            dataRecebido.push(0);
            dataAReceber.push(0);
        }
    }
    
    chartFinanceiroInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Recebido',
                data: dataRecebido,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'A Receber',
                data: dataAReceber,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'R$ ' + value.toFixed(0);
                        }
                    }
                }
            }
        }
    });
}

function formatMoney(value) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value || 0);
}

function formatTimestamp(timestamp) {
    const d = new Date(timestamp);
    const now = new Date();
    const diff = Math.floor((now - d) / 1000);
    
    if (diff < 60) return 'Agora mesmo';
    if (diff < 3600) return Math.floor(diff / 60) + ' minutos atrás';
    if (diff < 86400) return Math.floor(diff / 3600) + ' horas atrás';
    return Math.floor(diff / 86400) + ' dias atrás';
}

function formatShortDate(dateStr) {
    if (!dateStr) return '';
    const [year, month, day] = dateStr.split('-');
    return `${day}/${month}`;
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function openAtrasadosModal() {
    const listContainer = document.getElementById('atrasadosList');
    listContainer.innerHTML = '';
    
    if (!dashboardData || !dashboardData.financeiro.clientes_em_atraso_lista) return;
    const lista = dashboardData.financeiro.clientes_em_atraso_lista;
    
    if (lista.length === 0) {
        listContainer.innerHTML = '<tr><td colspan="3" class="px-6 py-8 text-center text-gray-500"><div class="flex flex-col items-center"><i class="fas fa-check-circle text-green-400 text-4xl mb-3"></i><p>Nenhum cliente inadimplente no momento! 🎉</p></div></td></tr>';
    } else {
        lista.forEach(c => {
            listContainer.innerHTML += `
                <tr class="hover:bg-red-50 transition-colors">
                    <td class="px-6 py-4">
                        <div class="font-medium text-gray-900">${escapeHtml(c.name)}</div>
                        <div class="text-[10px] text-gray-400">Asaas ID: ${escapeHtml(c.id)}</div>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 border border-red-200">
                            ${c.count} pendente(s)
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right font-bold text-red-600">
                        ${formatMoney(c.total)}
                    </td>
                </tr>
            `;
        });
    }
    
    document.getElementById('atrasadosTotalCount').innerText = `${lista.length} clientes listados`;
    document.getElementById('atrasadosModal').classList.remove('hidden');
}

function closeAtrasadosModal() {
    document.getElementById('atrasadosModal').classList.add('hidden');
}

// Inicializar
loadDashboardData();
setInterval(loadDashboardData, 60000); // Atualizar a cada 1 minuto
</script>

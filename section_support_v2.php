<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Central de Ajuda</h1>
            <p class="text-gray-500">Abra chamados e acompanhe suas solicitações de suporte.</p>
        </div>
        <button onclick="openTicketModal()" class="bg-blue-600 text-white px-5 py-2.5 rounded-xl font-medium shadow-lg shadow-blue-600/20 hover:bg-blue-700 transition-all flex items-center gap-2">
            <i class="fas fa-plus"></i> Novo Chamado
        </button>
    </div>

    <!-- Filtros Rápidos (Visual apenas por enquanto) -->
    <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-hide">
        <button class="px-4 py-2 bg-gray-900 text-white rounded-lg text-sm font-medium whitespace-nowrap">Todos</button>
        <button class="px-4 py-2 bg-white border border-gray-200 text-gray-600 rounded-lg text-sm font-medium hover:bg-gray-50 whitespace-nowrap">Abertos</button>
        <button class="px-4 py-2 bg-white border border-gray-200 text-gray-600 rounded-lg text-sm font-medium hover:bg-gray-50 whitespace-nowrap">Resolvidos</button>
    </div>

    <!-- Loading -->
    <div id="tickets-loading" class="hidden py-12 text-center">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mb-4"></div>
        <p class="text-gray-500">Carregando chamados...</p>
    </div>

    <!-- Empty State -->
    <div id="tickets-empty" class="hidden flex flex-col items-center justify-center py-16 bg-white rounded-2xl border border-dashed border-gray-200">
        <div class="w-16 h-16 bg-blue-50 rounded-full flex items-center justify-center mb-4 text-blue-400 text-2xl">
            <i class="fas fa-check"></i>
        </div>
        <h3 class="text-lg font-medium text-gray-900">Tudo certo por aqui!</h3>
        <p class="text-gray-500 mt-1 mb-6">Você não tem nenhum chamado em aberto.</p>
        <button onclick="openTicketModal()" class="text-blue-600 font-medium hover:underline">Abrir novo chamado</button>
    </div>

    <!-- Lista -->
    <div id="tickets-container" class="space-y-4 hidden">
        <!-- Injetado via JS -->
    </div>
</div>

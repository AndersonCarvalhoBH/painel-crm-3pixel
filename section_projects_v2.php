<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Meus Projetos</h1>
            <p class="text-gray-500">Gerencie e acompanhe o progresso de todos os seus projetos.</p>
        </div>
        <div>
            <span class="bg-blue-50 text-blue-700 px-4 py-2 rounded-lg text-sm font-medium">
                <span id="total-projects-page">0</span> Projetos Totais
            </span>
        </div>
    </div>

    <!-- Loading State -->
    <div id="projects-loading-page" class="py-12 text-center">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mb-4"></div>
        <p class="text-gray-500">Carregando seus projetos...</p>
    </div>

    <!-- Empty State -->
    <div id="projects-empty-page" class="hidden py-16 text-center bg-white rounded-2xl border border-dashed border-gray-200">
        <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400 text-2xl">
            <i class="fas fa-folder-open"></i>
        </div>
        <h3 class="text-lg font-medium text-gray-900">Nenhum projeto encontrado</h3>
        <p class="text-gray-500 mt-1">Você ainda não tem projetos ativos conosco.</p>
    </div>

    <!-- Grid de Projetos -->
    <div id="projects-container-page" class="hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        <!-- Injetado via JS -->
    </div>
</div>

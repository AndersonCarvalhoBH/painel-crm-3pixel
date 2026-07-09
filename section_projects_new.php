
            <!-- Projects Section - REDESIGNED -->
            <div id="projects-section" class="section-content hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-project-diagram text-purple-600"></i>
                            Meus Projetos
                        </h2>
                        <p class="text-gray-500 text-sm mt-1">Acompanhe o status e entregas</p>
                    </div>
                </div>
                
                <!-- Filters & Stats -->
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Stat Card -->
                    <div class="bg-gradient-to-br from-purple-600 to-indigo-700 rounded-xl p-6 text-white shadow-lg lg:col-span-1">
                        <i class="fas fa-rocket text-3xl mb-4 opacity-80"></i>
                        <h3 class="text-lg font-semibold mb-1">Total de Projetos</h3>
                        <p class="text-4xl font-bold" id="total-projects-page">0</p>
                        <p class="text-sm opacity-75 mt-2">Em todas as categorias</p>
                    </div>
                    
                    <!-- Search & Filter -->
                    <div class="bg-white rounded-xl border border-gray-200 p-6 lg:col-span-3 flex flex-col justify-center">
                        <div class="flex flex-col md:flex-row gap-4">
                            <div class="flex-1 relative">
                                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                                <input type="text" id="projectSearch" placeholder="Buscar projeto..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                            </div>
                            <div class="flex gap-2 overflow-x-auto pb-2 md:pb-0">
                                <button onclick="filterProjects('all')" class="bg-purple-100 text-purple-700 px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap hover:bg-purple-200 transition">Todos</button>
                                <button onclick="filterProjects('in_progress')" class="bg-gray-100 text-gray-600 px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap hover:bg-gray-200 transition">Em Andamento</button>
                                <button onclick="filterProjects('completed')" class="bg-gray-100 text-gray-600 px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap hover:bg-gray-200 transition">Concluídos</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Projects Grid -->
                <!-- Loading -->
                <div id="projects-loading-page" class="bg-white rounded-xl border border-gray-200 p-12 text-center">
                    <i class="fas fa-spinner fa-spin text-4xl text-gray-400 mb-4"></i>
                    <p class="text-gray-500 text-lg">Carregando seus projetos...</p>
                </div>
                
                <!-- Empty State -->
                <div id="projects-empty-page" class="hidden bg-white rounded-xl border border-gray-200 p-16 text-center">
                    <div class="w-24 h-24 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-folder-open text-5xl text-gray-300"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Nenhum projeto encontrado</h3>
                    <p class="text-gray-500">Você ainda não tem projetos nesta categoria.</p>
                </div>
                
                <!-- Grid Container -->
                <div id="projects-container-page" class="hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <!-- JS will populate -->
                </div>
            </div>
            
            <script>
            // JS específico para esta seção (opcional, pode ficar no main)
            function filterProjects(status) {
                // Implementar lógica visual de filtro aqui ou chamar função global
                // Por enquanto apenas visual dos botões
                const buttons = document.querySelectorAll('[onclick^="filterProjects"]');
                buttons.forEach(btn => {
                    if (btn.getAttribute('onclick').includes(status)) {
                         btn.classList.remove('bg-gray-100', 'text-gray-600');
                         btn.classList.add('bg-purple-100', 'text-purple-700');
                    } else {
                         btn.classList.add('bg-gray-100', 'text-gray-600');
                         btn.classList.remove('bg-purple-100', 'text-purple-700');
                    }
                });
                
                // Recarregar com filtro (global function needed)
                if (typeof loadProjects === 'function') {
                    loadProjects(status);
                }
            }
            </script>

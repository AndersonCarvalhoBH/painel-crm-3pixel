
            <!-- Support Section - REDESIGNED -->
            <div id="tickets-section" class="section-content hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-headset text-blue-600"></i>
                            Central de Ajuda
                        </h2>
                        <p class="text-gray-500 text-sm mt-1">Gerencie seus chamados e solicitações de suporte</p>
                    </div>
                    <button onclick="openTicketModal()" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition shadow-lg hover:shadow-xl flex items-center gap-2 font-medium">
                        <i class="fas fa-plus"></i>
                        Novo Chamado
                    </button>
                </div>
                
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                    <!-- Sidebar de Filtros -->
                    <div class="lg:col-span-1 space-y-4">
                        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
                            <h3 class="font-semibold text-gray-900 mb-4 px-2">Status</h3>
                            <div class="space-y-1">
                                <button onclick="filterTickets('all')" class="ticket-filter w-full text-left px-4 py-2 rounded-lg bg-blue-50 text-blue-700 font-medium flex items-center justify-between transition" data-filter="all">
                                    <span>Todos</span>
                                    <span id="count-all" class="bg-white text-blue-600 px-2 py-0.5 rounded text-xs">0</span>
                                </button>
                                <button onclick="filterTickets('open')" class="ticket-filter w-full text-left px-4 py-2 rounded-lg text-gray-600 hover:bg-gray-50 flex items-center justify-between transition" data-filter="open">
                                    <span>Abertos</span>
                                    <span id="count-open" class="bg-gray-100 text-gray-600 px-2 py-0.5 rounded text-xs">0</span>
                                </button>
                                <button onclick="filterTickets('resolved')" class="ticket-filter w-full text-left px-4 py-2 rounded-lg text-gray-600 hover:bg-gray-50 flex items-center justify-between transition" data-filter="resolved">
                                    <span>Resolvidos</span>
                                    <span id="count-resolved" class="bg-gray-100 text-gray-600 px-2 py-0.5 rounded text-xs">0</span>
                                </button>
                            </div>
                        </div>
                        
                        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-xl p-6 text-white text-center shadow-lg">
                            <i class="fab fa-whatsapp text-4xl mb-3 opacity-90"></i>
                            <h3 class="font-bold text-lg mb-1">Precisa de urgência?</h3>
                            <p class="text-sm text-blue-100 mb-4 line-clamp-2">Fale diretamente com nossa equipe via WhatsApp</p>
                            <a href="https://wa.me/55YYXXXXXXXXX" target="_blank" class="inline-block bg-white text-blue-600 px-4 py-2 rounded-lg font-bold text-sm hover:bg-blue-50 transition w-full">
                                Iniciar Conversa
                            </a>
                        </div>
                    </div>
                    
                    <!-- Lista de Tickets -->
                    <div class="lg:col-span-3">
                         <!-- Loading -->
                        <div id="tickets-loading" class="bg-white rounded-xl border border-gray-200 p-12 text-center">
                            <i class="fas fa-spinner fa-spin text-3xl text-gray-300 mb-3"></i>
                            <p class="text-gray-500">Carregando chamados...</p>
                        </div>
                        
                        <!-- Empty State -->
                        <div id="tickets-empty" class="hidden bg-white rounded-xl border border-gray-200 p-16 text-center">
                            <div class="w-20 h-20 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-check text-4xl text-green-400"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900 mb-1">Tudo limpo por aqui!</h3>
                            <p class="text-gray-500 mb-6">Você não tem chamados com este status.</p>
                            <button onclick="openTicketModal()" class="text-blue-600 hover:underline font-medium">Abrir novo chamado</button>
                        </div>
                        
                        <!-- Container Tickets -->
                        <div id="tickets-container" class="space-y-4 hidden">
                            <!-- JS vai popular -->
                        </div>
                    </div>
                </div>
            </div>

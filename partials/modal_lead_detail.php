
<!-- Modal Detalhes do Lead (Estilo Perfex) - Atualizado em: 2026-02-25 23:29 -->
<div id="modalLeadDetail" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900 bg-opacity-75 hidden transition-opacity duration-300">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-6xl mx-4 relative flex flex-col h-[90vh]">
        
        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-white sticky top-0 rounded-t-lg z-10">
            <div class="flex items-center space-x-4">
                <h2 class="text-xl font-bold text-gray-800" id="viewLeadName">Carregando...</h2>
                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600" id="viewLeadId">#0</span>
            </div>
            <div class="flex items-center space-x-2">
                <button onclick="editLeadFromView()" class="text-blue-600 hover:text-blue-800 font-medium text-sm px-3 py-1 border border-blue-200 rounded hover:bg-blue-50 transition-colors">
                    <i class="fas fa-edit mr-1"></i> Editar
                </button>
                <button onclick="document.getElementById('modalLeadDetail').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 focus:outline-none ml-2">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        </div>

        <!-- Toolbar / Actions -->
        <div class="bg-gray-50 px-6 py-2 border-b border-gray-200 flex space-x-2">
            <button onclick="convertLeadFromView()" class="bg-green-600 hover:bg-green-700 text-white text-xs font-bold py-1.5 px-3 rounded shadow-sm flex items-center">
                <i class="fas fa-user-check mr-1.5"></i> Converter em Cliente
            </button>
            <button onclick="openMeetScheduleForLead()" class="bg-red-600 hover:bg-red-700 text-white text-xs font-bold py-1.5 px-3 rounded shadow-sm flex items-center">
                <i class="fab fa-google mr-1.5"></i> Agendar Meet
            </button>
        </div>
        
        <!-- Tabs -->
        <div class="px-6 border-b border-gray-200 bg-white">
            <nav class="-mb-px flex space-x-6 overflow-x-auto custom-scrollbar" aria-label="Tabs">
                <button onclick="switchTab('profile')" class="tab-btn active-tab border-b-2 border-blue-500 py-4 px-1 text-sm font-medium text-blue-600" data-tab="profile">
                    <i class="fas fa-user mr-2"></i> Perfil
                </button>
                <button onclick="switchTab('proposals')" class="tab-btn border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300" data-tab="proposals">
                    <i class="fas fa-file-contract mr-2"></i> Propostas
                </button>
                <button onclick="switchTab('notes')" class="tab-btn border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300" data-tab="notes">
                    <i class="fas fa-sticky-note mr-2"></i> Notas
                </button>
                <button onclick="switchTab('activity')" class="tab-btn border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300" data-tab="activity">
                    <i class="fas fa-history mr-2"></i> Atividade
                </button>
                <button onclick="switchTab('meetings')" class="tab-btn border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300" data-tab="meetings">
                    <i class="fas fa-video mr-2"></i> Reuniões
                </button>
            </nav>
        </div>

        <!-- Content Area -->
        <div class="flex-1 overflow-y-auto p-6 bg-gray-50" id="modalViewContent">
            
            <!-- Tab: Profile -->
            <div id="tab-profile" class="tab-content block space-y-6">
                <!-- Status Bar -->
                <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 mb-6 flex justify-between items-center">
                    <div>
                        <span class="text-xs text-gray-500 font-bold uppercase tracking-wide">Status Atual</span>
                        <div class="text-lg font-bold text-gray-800 flex items-center mt-1">
                            <span class="w-3 h-3 rounded-full mr-2 bg-gray-400" id="viewLeadStatusColor"></span>
                            <span id="viewLeadStatusLabel">Novo</span>
                        </div>
                    </div>
                     <div>
                        <span class="text-xs text-gray-500 font-bold uppercase tracking-wide">Valor</span>
                        <div class="text-lg font-bold text-gray-800 mt-1" id="viewLeadValue">R$ 0,00</div>
                    </div>
                     <div>
                        <span class="text-xs text-gray-500 font-bold uppercase tracking-wide">Criado em</span>
                        <div class="text-sm font-medium text-gray-700 mt-1" id="viewLeadCreated">--/--/----</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Left Col -->
                    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                        <h4 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-4 border-b pb-2">Informações do Lead</h4>
                        <dl class="space-y-4 text-sm">
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-gray-500">Nome:</dt>
                                <dd class="col-span-2 font-medium text-gray-900" id="viewLeadNameTable">--</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-gray-500">Empresa:</dt>
                                <dd class="col-span-2 font-medium text-gray-900" id="viewLeadCompany">--</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-gray-500">E-mail:</dt>
                                <dd class="col-span-2 text-blue-600 hover:underline cursor-pointer" id="viewLeadEmail">--</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-gray-500">Website:</dt>
                                <dd class="col-span-2 text-blue-600 hover:underline" id="viewLeadWebsite">--</dd>
                            </div>
                             <div class="grid grid-cols-3 gap-2">
                                <dt class="text-gray-500">Telefone:</dt>
                                <dd class="col-span-2 font-medium text-gray-900" id="viewLeadPhone">--</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Right Col -->
                    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                        <h4 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-4 border-b pb-2">Informações Gerais</h4>
                        <dl class="space-y-4 text-sm">
                             <div class="grid grid-cols-3 gap-2">
                                <dt class="text-gray-500">Fonte:</dt>
                                <dd class="col-span-2 font-medium text-gray-900" id="viewLeadSource">--</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-gray-500">Atribuído a:</dt>
                                <dd class="col-span-2 font-medium text-gray-900" id="viewLeadAssigned">--</dd>
                            </div>
                             <div class="grid grid-cols-3 gap-2">
                                <dt class="text-gray-500">Endereço:</dt>
                                <dd class="col-span-2 text-gray-700" id="viewLeadAddress">--</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-gray-500">Cidade/UF:</dt>
                                <dd class="col-span-2 text-gray-700" id="viewLeadCityState">--</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Description -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                     <h4 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-4 border-b pb-2">Descrição / Notas Iniciais</h4>
                     <p class="text-gray-700 text-sm whitespace-pre-wrap" id="viewLeadDescription">--</p>
                </div>
            </div>

            <!-- Tab: Proposals -->
            <div id="tab-proposals" class="tab-content hidden">
                 <div class="flex justify-between items-center mb-6">
                     <h3 class="text-lg font-bold text-gray-800">Propostas Enviadas</h3>
                     <button onclick="createNewProposalForLead()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center shadow-sm">
                        <i class="fas fa-plus mr-2"></i> Nova Proposta
                     </button>
                 </div>
                 
                 <div id="viewLeadProposalsList" class="space-y-4">
                     <!-- Populated by JS -->
                 </div>
            </div>

            <!-- Tab: Notes -->
            <div id="tab-notes" class="tab-content hidden">
                 <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 mb-6">
                     <label class="block text-sm font-medium text-gray-700 mb-2">Adicionar Nota</label>
                     <div class="flex space-x-2">
                         <textarea id="newInteractionNote" rows="2" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm p-3" placeholder="Escreva uma nota..."></textarea>
                         <button onclick="addInteraction()" class="bg-blue-600 text-white px-4 rounded-md hover:bg-blue-700 font-medium self-end py-2">
                             <i class="fas fa-paper-plane"></i>
                         </button>
                     </div>
                 </div>
                 
                 <div class="space-y-4" id="viewLeadNotesList">
                     <!-- Populated by JS (Only notes) -->
                 </div>
            </div>
            
            <!-- Tab: Activity -->
            <div id="tab-activity" class="tab-content hidden">
                 <h3 class="text-lg font-bold text-gray-800 mb-4">Histórico de Atividade</h3>
                 <div class="relative pl-6 border-l-2 border-gray-200 space-y-6" id="viewLeadActivityList">
                     <!-- Timeline Items -->
                 </div>
            </div>

            <!-- Tab: Meetings -->
            <div id="tab-meetings" class="tab-content hidden">
                 <div class="flex justify-between items-center mb-6">
                     <h3 class="text-lg font-bold text-gray-800">Reuniões Agendadas</h3>
                     <button onclick="openMeetScheduleForLead()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center shadow-sm">
                        <i class="fab fa-google mr-2"></i> Novo Agendamento
                     </button>
                 </div>
                 
                 <div id="viewLeadMeetingsList" class="space-y-4">
                     <!-- Populated by JS -->
                 </div>
            </div>

        </div>
    </div>
</div>

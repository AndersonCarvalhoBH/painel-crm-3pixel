
<!-- Modal Novo/Editar Lead (Estilo Perfex) -->
<div id="modalNewLead" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900 bg-opacity-50 hidden transition-opacity duration-300">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-5xl mx-4 overflow-hidden relative transform transition-all scale-100 flex flex-col max-h-[95vh]">
        
        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-white sticky top-0 z-10">
            <h3 class="text-xl font-semibold text-gray-800" id="modalLeadTitle">Adicionar novo Lead</h3>
            <button type="button" onclick="closeNewLeadModal()" class="text-gray-400 hover:text-gray-600 focus:outline-none transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        
        <!-- Body (Scrollable) -->
        <div class="p-6 overflow-y-auto custom-scrollbar flex-1">
            <form id="formNewLead" onsubmit="submitNewLead(event)" class="space-y-6">
                <input type="hidden" name="id" id="leadId">
                
                <!-- Top Row: Status, Source, Assigned -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-red-500 mb-1">* Status do Lead</label>
                        <div class="flex">
                            <select name="status" id="newLeadStatus" class="block w-full border border-gray-300 rounded-l-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                                <option value="new">Novo</option>
                                <option value="contacted">Contatado</option>
                                <option value="qualified">Qualificado</option>
                                <option value="proposal">Proposta</option>
                                <option value="negotiation">Negociação</option>
                                <option value="won">Ganho</option>
                                <option value="lost">Perdido</option>
                            </select>
                            <button type="button" class="inline-flex items-center px-3 border border-l-0 border-gray-300 rounded-r-md bg-gray-50 text-gray-500 hover:bg-gray-100 cursor-not-allowed" title="Gestão de Status (Indisponível)">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Source -->
                    <div>
                        <label class="block text-sm font-medium text-red-500 mb-1">* Fonte</label>
                        <div class="flex">
                            <select name="source" id="newLeadSource" class="block w-full border border-gray-300 rounded-l-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                                <option value="manual">Manual</option>
                                <!-- Loaded via JS -->
                            </select>
                            <button type="button" onclick="addNewSource()" class="inline-flex items-center px-3 border border-l-0 border-gray-300 rounded-r-md bg-gray-50 text-gray-500 hover:bg-gray-100 hover:text-blue-600" title="Adicionar Fonte">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Assigned To -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Atribuído a</label>
                        <select name="assigned_to" id="assignedToSelect" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                            <option value="">Carregando...</option>
                        </select>
                    </div>
                </div>

                <!-- Service Type (Replaces Tags) -->
                <div>
                     <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-layer-group mr-1"></i> Tipo de Serviço</label>
                     <div class="flex">
                        <select name="service_type_id" id="serviceTypeSelect" onchange="onServiceTypeChange(this)" class="block w-full border border-gray-300 rounded-l-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                            <option value="">Selecione...</option>
                        </select>
                        <a href="config_service_types.php" target="_blank" class="inline-flex items-center px-3 border border-l-0 border-gray-300 rounded-r-md bg-gray-50 text-gray-500 hover:bg-gray-100 hover:text-blue-600" title="Gerenciar Tipos de Serviço">
                            <i class="fas fa-plus"></i>
                        </a>
                     </div>
                </div>

                <!-- Main Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    
                    <!-- Coluna Esquerda -->
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-red-500 mb-1">* Nome</label>
                            <input type="text" name="name" id="leadNameInput" required class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Endereço de E-mail</label>
                            <input type="email" name="email" id="leadEmailInput" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Website</label>
                            <input type="text" name="website" id="leadWebsiteInput" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Telefone</label>
                            <input type="text" name="phone" id="leadPhoneInput" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3 phone-mask">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Valor do Lead</label>
                            <div class="relative rounded-md shadow-sm">
                                <input type="text" name="value" id="leadValue" class="block w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 pl-3 pr-10 money-mask">
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                    <span class="text-gray-500 sm:text-sm">R$</span>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
                            <input type="text" name="company_name" id="leadCompanyInput" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                        </div>
                    </div>

                    <!-- Coluna Direita -->
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Endereço</label>
                            <textarea name="address" id="leadAddressInput" rows="1" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3 py-2 resize-none"></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Cidade</label>
                            <input type="text" name="city" id="leadCityInput" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
                            <input type="text" name="state" id="leadStateInput" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">País</label>
                            <select name="country" id="leadCountryInput" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3">
                                <option value="Brasil" selected>Brasil</option>
                                <option value="Outro">Outro</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">CEP</label>
                            <input type="text" name="zip_code" id="leadZipCodeInput" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm h-10 px-3 cep-mask">
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Descrição</label>
                    <textarea name="notes" id="leadNotesInput" rows="4" class="block w-full border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm p-3"></textarea>
                </div>

            </form>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end space-x-3 shrink-0">
            <button type="button" onclick="closeNewLeadModal()" class="px-4 py-2 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none transition-colors">Cancelar</button>
            <button type="button" onclick="$('#formNewLead').submit()" class="px-4 py-2 bg-blue-600 border border-transparent rounded-md text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors shadow-sm flex items-center">
                <span id="btnSubmitText">Salvar</span>
                <i id="btnSubmitLoading" class="fas fa-spinner fa-spin hidden ml-2"></i>
            </button>
        </div>
    </div>
</div>

<script>
    $(document).ready(function(){
        if($.fn.mask) {
            $('.phone-mask').mask('(00) 00000-0000');
            $('.money-mask').mask('#.##0,00', {reverse: true});
            $('.cep-mask').mask('00000-000');
        }
        
        loadUsersForSelect();
        loadServiceTypesForSelect();
        loadSources();
    });

    function loadUsersForSelect() {
        $.ajax({
            url: 'api_leads.php',
            method: 'GET',
            data: { action: 'get_users' },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    const select = $('#assignedToSelect');
                    const current = select.val();
                    select.empty();
                    select.append('<option value="">Selecione...</option>');
                    response.users.forEach(user => {
                        select.append(`<option value="${user.id}">${user.name}</option>`);
                    });
                    if(current) select.val(current);
                }
            }
        });
    }

    function loadServiceTypesForSelect() {
        $.ajax({
            url: 'api_service_types.php',
            method: 'GET',
            data: { action: 'list', active: 1 },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    const select = $('#serviceTypeSelect');
                    const current = select.val();
                    select.empty();
                    select.append('<option value="">Selecione um tipo...</option>');
                    response.data.forEach(type => {
                        select.append(`<option value="${type.id}" data-price="${type.default_price}">${type.name}</option>`);
                    });
                    if(current) select.val(current);
                }
            }
        });
    }
    
    function onServiceTypeChange(select) {
        const option = select.options[select.selectedIndex];
        const price = option.getAttribute('data-price');
        
        if (price && parseFloat(price) > 0) {
            const currentVal = $('#leadValue').val();
            if(!currentVal || currentVal === '0,00' || currentVal === '') {
                 const formatted = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2 }).format(price);
                 $('#leadValue').val(formatted);
            }
        }
    }

    function closeNewLeadModal() {
        document.getElementById('modalNewLead').classList.add('hidden');
    }

    function submitNewLead(e) {
        e.preventDefault();
        const btn = $(e.target).closest('.bg-white').find('button.bg-blue-600');
        const text = btn.find('#btnSubmitText');
        const load = btn.find('#btnSubmitLoading');
        
        text.text('Salvando...');
        load.removeClass('hidden');
        btn.prop('disabled', true);

        const formData = new FormData(e.target);
        const data = {};
        formData.forEach((value, key) => data[key] = value);
        
        // Handle Money
        if (data.value) {
            data.value = Number(data.value.replace(/\./g, '').replace(',', '.'));
        }

        const id = $('#leadId').val();
        const action = id ? 'update' : 'create';
        const modalTitle = id ? 'Lead Atualizado!' : 'Lead Criado!';

        $.ajax({
            url: 'api_leads.php?action=' + action,
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: modalTitle,
                        text: response.message || 'Operação realizada com sucesso.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    closeNewLeadModal();
                    if(typeof loadLeads === 'function') loadLeads(); 
                    if(typeof loadStats === 'function') loadStats(); 
                    $('#formNewLead')[0].reset();
                } else {
                    Swal.fire('Erro', response.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                Swal.fire('Erro', 'Erro de conexão.', 'error');
            },
            complete: function() {
                text.text('Salvar');
                load.addClass('hidden');
                btn.prop('disabled', false);
            }
        });
    }

    function loadSources() {
        $.ajax({
            url: 'api_leads.php',
            method: 'GET',
            data: { action: 'get_sources' },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    const select = $('#newLeadSource');
                    const current = select.val();
                    select.empty();
                    response.sources.forEach(src => {
                        const label = src.charAt(0).toUpperCase() + src.slice(1);
                        select.append(`<option value="${src}">${label}</option>`);
                    });
                    if(current) select.val(current);
                }
            }
        });
    }

    function addNewSource() {
        Swal.fire({
            title: 'Nova Fonte',
            text: 'Digite o nome da nova fonte:',
            input: 'text',
            showCancelButton: true,
            confirmButtonText: 'Adicionar',
            cancelButtonText: 'Cancelar',
            inputValidator: (value) => {
                if (!value) return 'Você precisa escrever algo!'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const newSource = result.value.trim();
                const select = $('#newLeadSource');
                select.append(`<option value="${newSource}" selected>${newSource}</option>`);
                Swal.fire('Adicionado!', 'A fonte foi adicionada à lista.', 'success');
            }
        });
    }
</script>

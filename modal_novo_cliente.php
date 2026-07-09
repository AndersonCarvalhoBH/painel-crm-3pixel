<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// modal_novo_cliente.php
?>
<!-- Modal Novo Cliente -->
<div id="modalNovoCliente" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between">
            <h2 class="text-xl font-bold text-gray-900">Novo Cliente</h2>
            <button onclick="window.fecharModalNovoCliente()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="formNovoCliente" class="p-6 space-y-4">
            <!-- Tipo de Pessoa -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Pessoa *</label>
                <div class="flex space-x-4">
                    <label class="flex items-center">
                        <input type="radio" name="personType" value="FISICA" checked onchange="window.alterarTipoPessoa()" class="mr-2">
                        <span class="text-sm">Pessoa Física</span>
                    </label>
                    <label class="flex items-center">
                        <input type="radio" name="personType" value="JURIDICA" onchange="window.alterarTipoPessoa()" class="mr-2">
                        <span class="text-sm">Pessoa Jurídica</span>
                    </label>
                </div>
            </div>

            <!-- Nome -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Nome Completo *</label>
                <input type="text" id="clientName" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>

            <!-- CPF/CNPJ -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <span id="labelCpfCnpj">CPF *</span>
                </label>
                <input type="text" id="clientCpfCnpj" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>

            <!-- Email -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">E-mail *</label>
                <input type="email" id="clientEmail" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>

            <!-- Telefone e Celular -->
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Telefone</label>
                    <input type="text" id="clientPhone" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Celular *</label>
                    <input type="text" id="clientMobile" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>

            <!-- CEP -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">CEP</label>
                <input type="text" id="clientCep" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" onblur="buscarCep(this.value)">
            </div>

            <!-- Endereço -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Endereço</label>
                <input type="text" id="clientAddress" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>

            <!-- Número e Complemento -->
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Número</label>
                    <input type="text" id="clientAddressNumber" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Complemento</label>
                    <input type="text" id="clientComplement" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>

            <!-- Bairro -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Bairro</label>
                <input type="text" id="clientProvince" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>

            <!-- Cidade e Estado -->
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Cidade</label>
                    <input type="text" id="clientCity" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Estado</label>
                    <input type="text" id="clientState" maxlength="2" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>

            <!-- Botões -->
            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                <button type="button" onclick="window.fecharModalNovoCliente()" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium">
                    Cancelar
                </button>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                    <i class="fas fa-save mr-2"></i>Criar Cliente
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
<script>
    // Funções globais para controle do modal
    window.showModalNovoCliente = function() {
        const modal = document.getElementById('modalNovoCliente');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        
        // Aplica máscaras se jQuery e Mask Plugin estiverem carregados
        if (window.jQuery && window.jQuery.fn.mask) {
             $('#clientCpfCnpj').mask('000.000.000-00');
             $('#clientPhone').mask('(00) 0000-0000');
             $('#clientMobile').mask('(00) 00000-0000');
             $('#clientCep').mask('00000-000');
        }
    };

    window.fecharModalNovoCliente = function() {
        const modal = document.getElementById('modalNovoCliente');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        const form = document.getElementById('formNovoCliente');
        if (form) form.reset();
    };

    window.alterarTipoPessoa = function() {
        const selected = document.querySelector('input[name="personType"]:checked');
        if (!selected) return;
        const cpfCnpjInput = document.getElementById('clientCpfCnpj');
        const label = document.getElementById('labelCpfCnpj');
        if (!cpfCnpjInput || !label) return;

        if (selected.value === 'JURIDICA') {
            label.textContent = 'CNPJ *';
            if (window.jQuery && window.jQuery.fn.mask) {
                $('#clientCpfCnpj').mask('00.000.000/0000-00');
            }
        } else {
            label.textContent = 'CPF *';
            if (window.jQuery && window.jQuery.fn.mask) {
                $('#clientCpfCnpj').mask('000.000.000-00');
            }
        }
        cpfCnpjInput.value = '';
    };

    // Handler de Envio do Formulário
    document.getElementById('formNovoCliente').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const btnSubmit = this.querySelector('button[type="submit"]');
        const originalText = btnSubmit.innerHTML;
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Salvando...';

        const personType = document.querySelector('input[name="personType"]:checked').value;
        const name = document.getElementById('clientName').value;
        const cpfCnpj = document.getElementById('clientCpfCnpj').value;
        const email = document.getElementById('clientEmail').value;
        const phone = document.getElementById('clientPhone').value;
        const mobile = document.getElementById('clientMobile').value;
        const cep = document.getElementById('clientCep').value;
        const address = document.getElementById('clientAddress').value;
        const number = document.getElementById('clientAddressNumber').value;
        const complement = document.getElementById('clientComplement').value;
        const province = document.getElementById('clientProvince').value;
        const city = document.getElementById('clientCity').value;
        const state = document.getElementById('clientState').value;

        const formData = new FormData();
        formData.append('personType', personType);
        formData.append('name', name);
        formData.append('cpfCpf', cpfCnpj); // Manter nomes antigos para compatibilidade api
        formData.append('email', email);
        formData.append('phone', phone);
        formData.append('mobile', mobile);
        formData.append('cep', cep);
        formData.append('address', address);
        formData.append('addressNumber', number);
        formData.append('complement', complement);
        formData.append('province', province);
        formData.append('city', city);
        formData.append('state', state);

        try {
            const response = await fetch('api_clients.php?action=create', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                if (data.warning) {
                    Swal.fire({
                        title: 'Cliente criado!',
                        html: `Cliente cadastrado com sucesso.<br><br><small style="color:#b45309">⚠️ ${data.warning}</small>`,
                        icon: 'warning',
                        confirmButtonText: 'OK'
                    });
                } else {
                    Swal.fire('Sucesso!', data.message || 'Cliente cadastrado com sucesso.', 'success');
                }
                window.fecharModalNovoCliente();
                if (typeof loadClients === 'function') {
                    loadClients();
                }
            } else {
                Swal.fire('Erro', data.message || 'Erro ao cadastrar cliente.', 'error');
            }
        } catch (error) {
            console.error(error);
            Swal.fire('Erro', 'Erro de conexão.', 'error');
        } finally {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = originalText;
        }
    });

    // Busca de CEP (ViaCEP)
    async function buscarCep(cep) {
        cep = cep.replace(/\D/g, '');
        if (cep.length !== 8) return;

        try {
            const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
            const data = await response.json();

            if (!data.erro) {
                document.getElementById('clientAddress').value = data.logradouro;
                document.getElementById('clientProvince').value = data.bairro;
                document.getElementById('clientCity').value = data.localidade;
                document.getElementById('clientState').value = data.uf;
                document.getElementById('clientAddressNumber').focus();
            }
        } catch (e) {
            console.error('Erro ao buscar CEP');
        }
    }
</script>

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!userHasPermission('financeiro')) {
    header('Location: admin.php');
    exit;
}
if (userMustHideSubmenuItem('financeiro_ocultar_nova_cobranca')) {
    header('Location: admin.php?section=financeiro');
    exit;
}

$pageTitle = 'Nova Cobrança';
$activeMenu = 'financeiro-criar';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Header -->
<header class="bg-white border-b border-gray-200 px-4 md:px-8 py-3.5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-lg md:text-2xl font-bold text-gray-900">Criar Cobrança Avulsa</h1>
            <p class="text-xs md:text-sm text-gray-500">Serviços pontuais sem assinatura</p>
        </div>
        <button onclick="window.location.href='financeiro_historico_cobrancas.php'" class="px-3.5 py-2 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 transition text-xs font-semibold shrink-0 whitespace-nowrap self-start sm:self-auto flex items-center justify-center gap-1.5">
            <i class="fas fa-list"></i>
            <span>Ver Histórico</span>
        </button>
    </div>
</header>

<!-- Menu de Navegação entre Seções -->
<div class="bg-white border-b border-gray-200 px-4 md:px-8 py-2.5 overflow-x-auto whitespace-nowrap tabs-scrollable">
    <div class="flex items-center gap-2">
        <a href="financeiro.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>
        <a href="financeiro_criar_cobranca.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-semibold bg-blue-600 text-white shadow-sm shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-plus-circle"></i>
            <span>Nova Cobrança</span>
        </a>
        <a href="financeiro_historico_cobrancas.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-history"></i>
            <span>Histórico</span>
        </a>
        <a href="financeiro_notas_fiscais.php" class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-medium text-gray-700 hover:bg-gray-100 transition-all shrink-0 whitespace-nowrap inline-flex items-center gap-1.5">
            <i class="fas fa-file-invoice text-purple-500"></i>
            <span>Notas Fiscais</span>
        </a>
    </div>
</div>

<!-- Conteúdo Principal -->
<div class="p-4 md:p-8">
    <form id="formNovaCobranca" class="max-w-5xl mx-auto space-y-6">
        
        <!-- Tipo de Cobrança -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-tag text-blue-600 mr-2"></i>Tipo de Cobrança
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <label class="cursor-pointer">
                    <input type="radio" name="charge_type" value="existing_client" checked class="hidden charge-type-radio">
                    <div class="border-2 border-gray-200 rounded-lg p-6 text-center hover:border-blue-500 hover:bg-blue-50 transition-all charge-type-card border-blue-500 bg-blue-50">
                        <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-user text-blue-600 text-2xl"></i>
                        </div>
                        <div class="font-semibold text-gray-900 mb-1">Cliente Existente</div>
                        <p class="text-xs text-gray-500">Selecione um cliente já cadastrado</p>
                    </div>
                </label>
                
                <label class="cursor-pointer">
                    <input type="radio" name="charge_type" value="client_project" class="hidden charge-type-radio">
                    <div class="border-2 border-gray-200 rounded-lg p-6 text-center hover:border-blue-500 hover:bg-blue-50 transition-all charge-type-card">
                        <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-folder text-purple-600 text-2xl"></i>
                        </div>
                        <div class="font-semibold text-gray-900 mb-1">Cliente + Projeto</div>
                        <p class="text-xs text-gray-500">Vincule a um projeto específico</p>
                    </div>
                </label>
                
                <label class="cursor-pointer">
                    <input type="radio" name="charge_type" value="new_client" class="hidden charge-type-radio">
                    <div class="border-2 border-gray-200 rounded-lg p-6 text-center hover:border-blue-500 hover:bg-blue-50 transition-all charge-type-card">
                        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-user-plus text-green-600 text-2xl"></i>
                        </div>
                        <div class="font-semibold text-gray-900 mb-1">Novo Cliente</div>
                        <p class="text-xs text-gray-500">Cadastro simplificado</p>
                    </div>
                </label>
            </div>
        </div>
        
        <!-- Cliente Existente -->
        <div id="clienteExistenteDiv" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-user-check text-blue-600 mr-2"></i>Selecionar Cliente
            </h3>
            <div class="relative">
                <input type="text" id="searchCliente" placeholder="Digite o nome do cliente..." 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <div id="clienteResults" class="absolute z-10 w-full bg-white border border-gray-200 rounded-lg shadow-lg mt-1 hidden max-h-60 overflow-y-auto"></div>
            </div>
            <input type="hidden" id="clienteId" name="client_id">
            <div id="clienteSelected" class="mt-4 hidden">
                <div class="flex items-center justify-between p-4 bg-blue-50 border border-blue-200 rounded-lg">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center text-white font-bold mr-3">
                            <span id="clienteInitials"></span>
                        </div>
                        <div>
                            <div class="font-semibold text-gray-900" id="clienteName"></div>
                            <div class="text-sm text-gray-600" id="clienteEmail"></div>
                        </div>
                    </div>
                    <button type="button" onclick="clearCliente()" class="text-red-600 hover:text-red-700">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Projeto (se cliente+projeto) -->
        <div id="projetoDiv" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 hidden">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-folder-open text-purple-600 mr-2"></i>Selecionar Projeto
            </h3>
            <select id="projetoSelect" name="project_id" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <option value="">Carregando projetos...</option>
            </select>
        </div>
        
        <!-- Dados Novo Cliente -->
        <div id="novoClienteDiv" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 hidden">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-user-plus text-green-600 mr-2"></i>Dados do Cliente
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nome Completo *</label>
                    <input type="text" name="customer_name" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="João Silva">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">E-mail *</label>
                    <input type="email" name="customer_email" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="joao@email.com">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Telefone *</label>
                    <input type="tel" name="customer_phone" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="(11) 99999-9999">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">CPF/CNPJ</label>
                    <input type="text" name="customer_document" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="000.000.000-00">
                </div>
            </div>
        </div>
        
        <!-- Itens da Cobrança -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-list-ul text-blue-600 mr-2"></i>Itens da Cobrança
                </h3>
                <button type="button" onclick="addChargeItem()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                    <i class="fas fa-plus mr-2"></i>Adicionar Item
                </button>
            </div>
            <div id="chargeItemsContainer" class="space-y-3">
                <!-- Itens serão adicionados aqui dinamicamente -->
            </div>
            <div class="mt-6 pt-6 border-t border-gray-200">
                <div class="flex justify-between items-center">
                    <span class="text-lg font-semibold text-gray-700">Total da Cobrança:</span>
                    <span class="text-3xl font-bold text-blue-600">R$ <span id="totalAmount">0,00</span></span>
                </div>
            </div>
        </div>
        
        <!-- Configurações -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-cog text-blue-600 mr-2"></i>Configurações da Cobrança
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Data de Vencimento *</label>
                    <input type="date" name="due_date" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Forma de Pagamento</label>
                    <select name="payment_method" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="UNDEFINED">Cliente Escolhe</option>
                        <option value="PIX">PIX</option>
                        <option value="BOLETO">Boleto</option>
                        <option value="CREDIT_CARD">Cartão de Crédito</option>
                    </select>
                </div>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Descrição para Fatura *</label>
                <textarea name="description" rows="3" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Ex: Desenvolvimento de Landing Page"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Observações Internas</label>
                <textarea name="notes" rows="2" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Anotações que não aparecerão na fatura"></textarea>
            </div>
        </div>
        
        <!-- Ações -->
        <div class="flex gap-4">
            <button type="button" onclick="saveAsDraft()" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition font-medium">
                <i class="fas fa-save mr-2"></i>Salvar Rascunho
            </button>
            <button type="submit" class="flex-1 px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-medium text-lg">
                <i class="fas fa-check-circle mr-2"></i>Gerar Cobrança no Asaas
            </button>
        </div>
    </form>
</div>

<script>
// Adicionar primeiro item automaticamente
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('chargeItemsContainer').children.length === 0) {
        addChargeItem();
    }
});

// Gerenciar tipo de cobrança
document.querySelectorAll('.charge-type-radio').forEach(radio => {
    radio.addEventListener('change', function() {
        // Atualizar visual dos cards
        document.querySelectorAll('.charge-type-card').forEach(card => {
            card.classList.remove('border-blue-500', 'bg-blue-50');
            card.classList.add('border-gray-200');
        });
        this.nextElementSibling.classList.remove('border-gray-200');
        this.nextElementSibling.classList.add('border-blue-500', 'bg-blue-50');
        
        // Mostrar/ocultar seções
        const type = this.value;
        document.getElementById('clienteExistenteDiv').classList.toggle('hidden', type === 'new_client');
        document.getElementById('projetoDiv').classList.toggle('hidden', type !== 'client_project');
        document.getElementById('novoClienteDiv').classList.toggle('hidden', type !== 'new_client');
        
        // Se trocou para client_project E já tem cliente selecionado, carregar projetos
        if (type === 'client_project') {
            const clientId = document.getElementById('clienteId').value;
            if (clientId) {
                console.log('Tipo alterado para client_project, carregando projetos para cliente ID:', clientId);
                loadProjectsForCharge(clientId);
            }
        }
    });
});

let itemCounter = 0;

function addChargeItem() {
    itemCounter++;
    const container = document.getElementById('chargeItemsContainer');
    const itemDiv = document.createElement('div');
    itemDiv.className = 'charge-item grid grid-cols-12 gap-3 items-end p-4 bg-gray-50 rounded-lg';
    itemDiv.innerHTML = `
        <div class="col-span-5">
            <label class="block text-xs font-medium text-gray-700 mb-1">Descrição</label>
            <input type="text" name="items[${itemCounter}][description]" required 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                   placeholder="Ex: Design da Landing Page">
        </div>
        <div class="col-span-2">
            <label class="block text-xs font-medium text-gray-700 mb-1">Qtd</label>
            <input type="number" name="items[${itemCounter}][quantity]" value="1" min="0.01" step="0.01" required 
                   class="item-quantity w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                   onchange="calculateItemTotal(this)">
        </div>
        <div class="col-span-2">
            <label class="block text-xs font-medium text-gray-700 mb-1">Valor Unit.</label>
            <input type="number" name="items[${itemCounter}][unit_price]" min="0.01" step="0.01" required 
                   class="item-unit-price w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                   placeholder="0,00" onchange="calculateItemTotal(this)">
        </div>
        <div class="col-span-2">
            <label class="block text-xs font-medium text-gray-700 mb-1">Total</label>
            <input type="text" readonly 
                   class="item-total w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-lg text-sm font-semibold text-gray-900"
                   value="R$ 0,00">
        </div>
        <div class="col-span-1">
            <button type="button" onclick="removeChargeItem(this)" 
                    class="w-full px-3 py-2 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(itemDiv);
}

function removeChargeItem(btn) {
    const items = document.querySelectorAll('.charge-item');
    if (items.length > 1) {
        btn.closest('.charge-item').remove();
        updateGrandTotal();
    } else {
        alert('Deve haver pelo menos um item na cobrança');
    }
}

function calculateItemTotal(input) {
    const item = input.closest('.charge-item');
    const quantity = parseFloat(item.querySelector('.item-quantity').value) || 0;
    const unitPrice = parseFloat(item.querySelector('.item-unit-price').value) || 0;
    const total = quantity * unitPrice;
    
    item.querySelector('.item-total').value = 'R$ ' + total.toFixed(2).replace('.', ',');
    updateGrandTotal();
}

function updateGrandTotal() {
    let grandTotal = 0;
    document.querySelectorAll('.charge-item').forEach(item => {
        const quantity = parseFloat(item.querySelector('.item-quantity').value) || 0;
        const unitPrice = parseFloat(item.querySelector('.item-unit-price').value) || 0;
        grandTotal += quantity * unitPrice;
    });
    
    document.getElementById('totalAmount').textContent = grandTotal.toFixed(2).replace('.', ',');
}

// Busca de clientes
let searchTimeout;
document.getElementById('searchCliente').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const query = this.value.trim();
    
    if (query.length < 2) {
        document.getElementById('clienteResults').classList.add('hidden');
        return;
    }
    
    searchTimeout = setTimeout(() => {
        console.log('Buscando clientes:', query);
        fetch(`api_charges.php?action=search_clients&q=${encodeURIComponent(query)}`)
            .then(r => {
                console.log('Resposta recebida:', r.status);
                return r.json();
            })
            .then(data => {
                console.log('Dados:', data);
                const results = document.getElementById('clienteResults');
                if (data.success && data.clients.length > 0) {
                    results.innerHTML = data.clients.map(c => `
                        <div class="p-3 hover:bg-gray-50 cursor-pointer border-b border-gray-100 last:border-0" 
                             onclick="selectCliente(${c.id}, \`${c.name.replace(/`/g, '\\`')}\`, \`${c.email.replace(/`/g, '\\`')}\`)">
                            <div class="font-medium text-gray-900">${c.name}</div>
                            <div class="text-sm text-gray-500">${c.email}</div>
                        </div>
                    `).join('');
                    results.classList.remove('hidden');
                } else {
                    results.innerHTML = '<div class="p-3 text-gray-500 text-sm">Nenhum cliente encontrado</div>';
                    results.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Erro na busca:', error);
                const results = document.getElementById('clienteResults');
                results.innerHTML = '<div class="p-3 text-red-500 text-sm">Erro ao buscar clientes</div>';
                results.classList.remove('hidden');
            });
    }, 300);
});

function selectCliente(id, name, email) {
    console.log('Cliente selecionado:', id, name);
    
    document.getElementById('clienteId').value = id;
    document.getElementById('clienteName').textContent = name;
    document.getElementById('clienteEmail').textContent = email;
    document.getElementById('clienteInitials').textContent = name.substring(0, 2).toUpperCase();
    document.getElementById('clienteSelected').classList.remove('hidden');
    document.getElementById('searchCliente').value = '';
    document.getElementById('clienteResults').classList.add('hidden');
    
    // Se for tipo cliente+projeto, carregar projetos
    const chargeType = document.querySelector('input[name="charge_type"]:checked').value;
    console.log('Tipo de cobrança:', chargeType);
    
    if (chargeType === 'client_project') {
        console.log('Carregando projetos para cliente ID:', id);
        loadProjectsForCharge(id);
    } else {
        console.log('Tipo não é client_project, projetos não serão carregados');
    }
}

function clearCliente() {
    document.getElementById('clienteId').value = '';
    document.getElementById('clienteSelected').classList.add('hidden');
    document.getElementById('projetoSelect').innerHTML = '<option value="">Selecione um cliente primeiro</option>';
}

function loadProjectsForCharge(clientId) {
    console.log('=== loadProjectsForCharge v3.0 ===');
    console.log('Timestamp:', new Date().toISOString());
    console.log('clientId recebido:', clientId);
    console.log('Tipo:', typeof clientId);
    
    // Esta função usa api_charges.php para evitar conflito com loadProjects global
    console.log('USANDO API: api_charges.php?action=get_projects');
    
    // Garantir que clientId seja um número válido
    clientId = parseInt(clientId);
    
    if (!clientId || isNaN(clientId)) {
        console.error('Cliente ID inválido:', clientId);
        const select = document.getElementById('projetoSelect');
        select.innerHTML = '<option value="">Selecione um cliente primeiro</option>';
        return;
    }
    
    console.log('clientId validado:', clientId);
    
    const select = document.getElementById('projetoSelect');
    select.innerHTML = '<option value="">Carregando projetos...</option>';
    
    const url = `api_charges.php?action=get_projects&client_id=${clientId}`;
    console.log('URL da requisição:', url);
    
    fetch(url)
        .then(r => {
            console.log('Status da resposta:', r.status);
            console.log('Headers:', r.headers);
            if (!r.ok) {
                throw new Error(`HTTP ${r.status}: ${r.statusText}`);
            }
            return r.text(); // Primeiro pegar como texto para ver o que vem
        })
        .then(text => {
            console.log('Resposta raw:', text);
            try {
                const data = JSON.parse(text);
                console.log('Dados parseados:', data);
                
                if (data.success) {
                    if (data.projects && data.projects.length > 0) {
                        select.innerHTML = '<option value="">Selecione um projeto</option>' +
                            data.projects.map(p => `<option value="${p.id}">${p.name} (${p.status})</option>`).join('');
                        console.log(`✅ ${data.projects.length} projetos carregados para ${data.client_name || 'cliente'}`);
                    } else {
                        select.innerHTML = '<option value="">Nenhum projeto encontrado</option>';
                        console.log('⚠️ Nenhum projeto encontrado para este cliente');
                    }
                } else {
                    select.innerHTML = '<option value="">Erro: ' + (data.message || 'desconhecido') + '</option>';
                    console.error('❌ Erro na API:', data.message);
                }
            } catch (e) {
                console.error('❌ Erro ao parsear JSON:', e);
                console.error('Texto recebido:', text);
                select.innerHTML = '<option value="">Erro ao processar resposta</option>';
            }
        })
        .catch(error => {
            console.error('❌ Erro ao carregar projetos:', error);
            select.innerHTML = '<option value="">Erro ao carregar projetos</option>';
        });
}

function saveAsDraft() {
    const formData = new FormData(document.getElementById('formNovaCobranca'));
    formData.append('status', 'draft');
    
    fetch('api_charges.php?action=save_draft', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Rascunho salvo com sucesso!');
            window.location.href = 'financeiro_historico_cobrancas.php';
        } else {
            alert('Erro: ' + data.message);
        }
    });
}

// Flag para prevenir duplo-submit
let isSubmitting = false;

document.getElementById('formNovaCobranca').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Proteção contra duplo-submit
    if (isSubmitting) {
        console.warn('Formulário já sendo enviado, ignorando...');
        return;
    }
    
    const formData = new FormData(this);
    formData.append('status', 'pending');
    
    if (confirm('Deseja gerar esta cobrança no Asaas agora?')) {
        isSubmitting = true;
        const btn = this.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Gerando...';
        
        fetch('api_charges.php?action=create', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            console.log('Resposta criar cobrança:', data);
            
            if (data.success) {
                // Criar modal com link de pagamento
                const paymentUrl = `https://painel.3pixeldesign.com.br/pagar.php?id=${data.charge_id}`;
                
                const modal = document.createElement('div');
                modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
                modal.innerHTML = `
                    <div class="bg-white rounded-2xl p-8 max-w-md w-full mx-4">
                        <div class="text-center">
                            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-check-circle text-green-600 text-3xl"></i>
                            </div>
                            <h2 class="text-2xl font-bold text-gray-900 mb-2">Cobrança Criada!</h2>
                            <p class="text-gray-600 mb-6">A cobrança foi gerada com sucesso no Asaas</p>
                            
                            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                                <div class="text-sm text-gray-500 mb-2">Link de Pagamento:</div>
                                <input type="text" readonly value="${paymentUrl}" 
                                       class="w-full px-3 py-2 bg-white border border-gray-300 rounded text-sm"
                                       onclick="this.select()">
                            </div>
                            
                            <div class="flex gap-3">
                                <button onclick="window.open('${paymentUrl}', '_blank')" 
                                        class="flex-1 px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
                                    <i class="fas fa-external-link-alt mr-2"></i>Abrir Página
                                </button>
                                <button onclick="navigator.clipboard.writeText('${paymentUrl}'); alert('Link copiado!')" 
                                        class="flex-1 px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition font-medium">
                                    <i class="fas fa-copy mr-2"></i>Copiar Link
                                </button>
                            </div>
                            
                            <button onclick="this.closest('.fixed').remove(); window.location.href = 'financeiro_historico_cobrancas.php'" 
                                    class="mt-4 w-full px-4 py-2 text-gray-600 hover:text-gray-800 transition">
                                Ver Histórico
                            </button>
                        </div>
                    </div>
                `;
                
                document.body.appendChild(modal);
                
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle mr-2"></i>Gerar Cobrança no Asaas';
            } else {
                alert('Erro: ' + data.message);
                isSubmitting = false;
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle mr-2"></i>Gerar Cobrança no Asaas';
            }
        })
        .catch(error => {
            console.error('Erro ao criar cobrança:', error);
            alert('Erro ao criar cobrança: ' + error.message);
            isSubmitting = false;
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check-circle mr-2"></i>Gerar Cobrança no Asaas';
        });
    }
});
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!userHasPermission('planos')) {
    header('Location: admin.php');
    exit;
}
$pageTitle = 'Planos e Assinaturas';
$activeMenu = 'planos';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<div id="section-planos" class="section-content">
    <header class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Assinaturas e Planos</h1>
                <p class="text-sm text-gray-500 mt-1">Configure seus produtos e pacotes de hospedagem.</p>
            </div>
            <button onclick="showModalNovoPlano()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                <i class="fas fa-plus mr-2"></i>Criar Novo Plano
            </button>
        </div>
    </header>

    <div class="p-8 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div onclick="filterPlanosByStatus('active')" class="bg-white rounded-xl border border-gray-200 p-5 cursor-pointer hover:shadow-lg hover:border-blue-500 transition-all">
                <p class="text-xs uppercase text-gray-500 font-medium">Planos Ativos</p>
                <p class="text-3xl font-bold text-gray-900 mt-2" id="metricsActiveSubscriptions">-</p>
                <p class="text-xs text-gray-400 mt-1">Com assinantes</p>
            </div>
            <div onclick="mostrarAssinaturasAtivas()" class="bg-white rounded-xl border border-gray-200 p-5 cursor-pointer hover:shadow-lg hover:border-purple-500 transition-all">
                <p class="text-xs uppercase text-gray-500 font-medium">Assinaturas Ativas</p>
                <p class="text-3xl font-bold text-purple-600 mt-2" id="metricsActiveSubscribers">-</p>
                <p class="text-xs text-gray-400 mt-1">Total de assinantes</p>
            </div>
            <div onclick="filterPlanosByStatus('paid')" class="bg-white rounded-xl border border-gray-200 p-5 cursor-pointer hover:shadow-lg hover:border-emerald-500 transition-all">
                <p class="text-xs uppercase text-gray-500 font-medium">Assinaturas Pagas</p>
                <p class="text-3xl font-bold text-emerald-600 mt-2" id="metricsPaidSubscriptions">-</p>
                <p class="text-xs text-gray-400 mt-1">Em dia com pagamento</p>
            </div>
            <div onclick="filterPlanosByStatus('overdue')" class="bg-white rounded-xl border border-gray-200 p-5 cursor-pointer hover:shadow-lg hover:border-amber-500 transition-all">
                <p class="text-xs uppercase text-gray-500 font-medium">Em Atraso</p>
                <p class="text-3xl font-bold text-amber-600 mt-2" id="metricsOverdueSubscriptions">-</p>
                <p class="text-xs text-gray-400 mt-1">Pendentes de pagamento</p>
            </div>
            <div onclick="filterPlanosByStatus('all')" class="bg-white rounded-xl border border-gray-200 p-5 cursor-pointer hover:shadow-lg hover:border-blue-500 transition-all">
                <p class="text-xs uppercase text-gray-500 font-medium">MRR Total</p>
                <p class="text-3xl font-bold text-blue-600 mt-2" id="metricsMRR">R$ 0,00</p>
                <p class="text-xs text-gray-400 mt-1">Receita recorrente mensal</p>
            </div>
        </div>

        <div>
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Planos Disponiveis</h2>
            <div id="planosCardsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Cards inseridos via JS -->
                <div class="col-span-full flex items-center justify-center py-12">
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin text-4xl text-gray-400 mb-3"></i>
                        <p class="text-gray-500">Carregando planos...</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6" id="novoPlanoCardContainer" style="display: none;">
            <div onclick="showModalNovoPlano()" class="bg-white rounded-xl border-2 border-dashed border-gray-300 p-6 hover:border-blue-500 hover:bg-blue-50 transition-all cursor-pointer flex flex-col items-center justify-center min-h-[300px]">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-plus text-gray-400 text-2xl"></i>
                </div>
                <p class="text-sm font-medium text-gray-700">Novo Plano</p>
                <p class="text-xs text-gray-500 mt-1 text-center">Clique para criar um novo pacote</p>
            </div>
        </div>
    </div>
</div>

<script>
let allPlanos = [];
let currentFilter = 'all';

function showModalNovoPlano() {
    const modal = document.createElement('div');
    modal.id = 'planoModal';
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
    modal.onclick = function(e) {
        if (e.target === modal) {
            closePlanoModal();
        }
    };
    modal.innerHTML = `
        <div class="bg-white rounded-xl p-6 w-full max-w-2xl mx-4" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Novo Plano</h3>
                <button onclick="closePlanoModal()" type="button" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="planoForm" onsubmit="savePlano(event)">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome do Plano *</label>
                        <input type="text" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Preço *</label>
                        <input type="number" name="price" step="0.01" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Descrição</label>
                        <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ciclo de Cobrança</label>
                        <select name="billing_cycle" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="weekly">Semanal</option>
                            <option value="biweekly">Quinzenal</option>
                            <option value="monthly" selected>Mensal</option>
                            <option value="bimonthly">Bimestral</option>
                            <option value="quarterly">Trimestral</option>
                            <option value="semiannually">Semestral</option>
                            <option value="yearly">Anual</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Recursos (um por linha)</label>
                        <textarea name="features" rows="4" placeholder="Ex:\n10GB Espaço\n100GB Tráfego\n5 Domínios" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Métodos de Pagamento Permitidos</label>
                        <div class="flex gap-4">
                            <label class="flex items-center">
                                <input type="checkbox" name="allow_pix" value="1" checked class="mr-2"> PIX
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="allow_boleto" value="1" checked class="mr-2"> Boleto
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="allow_credit_card" value="1" checked class="mr-2"> Cartão de Crédito
                            </label>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closePlanoModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition text-sm font-medium">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                        <i class="fas fa-save mr-2"></i>Salvar Plano
                    </button>
                </div>
            </form>
        </div>
    `;
    document.body.appendChild(modal);
}

function closePlanoModal() {
    const modal = document.getElementById('planoModal');
    if (modal) {
        modal.remove();
    }
}

function savePlano(event) {
    event.preventDefault();
    const formData = new FormData(event.target);
    const featuresText = formData.get('features');
    const features = featuresText.split('\n').filter(f => f.trim()).map(f => f.trim());
    
    const planoData = {
        name: formData.get('name'),
        description: formData.get('description'),
        price: parseFloat(formData.get('price')),
        billing_cycle: formData.get('billing_cycle'),
        features: JSON.stringify(features),
        allow_pix: event.target.elements['allow_pix'].checked ? 1 : 0,
        allow_boleto: event.target.elements['allow_boleto'].checked ? 1 : 0,
        allow_credit_card: event.target.elements['allow_credit_card'].checked ? 1 : 0,
        is_active: true
    };
    
    fetch('api_planos.php?action=create', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(planoData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closePlanoModal();
            loadPlanos();
            showNotification('Plano criado com sucesso!', 'success');
        } else {
            alert('Erro: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        alert('Erro ao criar plano');
    });
}

function loadPlanos() {
    fetch('api_planos.php?action=metrics')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderMetrics(data.metrics);
            }
        })
        .catch(error => console.error('Erro ao carregar métricas:', error));

    fetch('api_planos.php?action=list')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allPlanos = data.plans || [];
                fetch('api_planos.php?action=metrics')
                    .then(res => res.json())
                    .then(metricsData => {
                        if (metricsData.success && metricsData.metrics.plans_usage) {
                            allPlanos = allPlanos.map(plano => {
                                const usage = metricsData.metrics.plans_usage.find(p => p.plan_id == plano.id);
                                return {
                                    ...plano,
                                    subscriber_count: usage ? usage.subscriber_count : 0
                                };
                            });
                        }
                        renderPlanos(allPlanos);
                    })
                    .catch(() => renderPlanos(allPlanos));
            }
        })
        .catch(error => console.error('Erro:', error));
}

function renderMetrics(metrics) {
    const activeEl = document.getElementById('metricsActiveSubscriptions');
    const subscribersEl = document.getElementById('metricsActiveSubscribers');
    const paidEl = document.getElementById('metricsPaidSubscriptions');
    const overdueEl = document.getElementById('metricsOverdueSubscriptions');
    const mrrEl = document.getElementById('metricsMRR');

    if (activeEl) activeEl.textContent = metrics.active_plans || allPlanos.length || 0;
    if (subscribersEl) subscribersEl.textContent = metrics.active_subscriptions || 0;
    if (paidEl) paidEl.textContent = metrics.paid_subscriptions || 0;
    if (overdueEl) overdueEl.textContent = metrics.overdue_subscriptions || 0;
    
    const mrr = metrics.mrr || 0;
    if (mrrEl) {
        mrrEl.textContent = 'R$ ' + mrr.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
}

function mostrarAssinaturasAtivas() {
    fetch('api_planos.php?action=list_subscriptions')
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                alert('Erro ao carregar assinaturas: ' + (data.message || 'Erro desconhecido'));
                return;
            }
            
            const subscriptions = data.subscriptions || [];
            
            let html = `
                <div id="modalAssinaturasAtivas" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
                    <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
                        <div class="bg-gradient-to-r from-purple-600 to-indigo-600 px-6 py-4 flex items-center justify-between">
                            <div class="flex items-center">
                                <i class="fas fa-users text-white text-2xl mr-3"></i>
                                <div>
                                    <h3 class="text-xl font-bold text-white">Assinaturas Ativas</h3>
                                    <p class="text-purple-100 text-sm">${subscriptions.length} assinante(s) ativo(s)</p>
                                </div>
                            </div>
                            <button onclick="fecharModalAssinaturasAtivas()" class="text-white hover:text-purple-200 transition">
                                <i class="fas fa-times text-2xl"></i>
                            </button>
                        </div>
                        <div class="p-6 overflow-y-auto max-h-[calc(90vh-120px)]">
                            ${subscriptions.length === 0 ? 
                                '<p class="text-center text-gray-500 py-8">Nenhuma assinatura ativa encontrada</p>' :
                                `<div class="space-y-3">
                                    ${subscriptions.map(sub => `
                                        <div class="bg-gray-50 rounded-lg p-4 hover:bg-gray-100 transition">
                                            <div class="flex items-center justify-between">
                                                <div class="flex-1">
                                                    <div class="flex items-center gap-3">
                                                        <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                                                            <i class="fas fa-user text-purple-600"></i>
                                                        </div>
                                                        <div>
                                                            <p class="font-semibold text-gray-900">${sub.client_name || 'Cliente sem nome'}</p>
                                                            <p class="text-sm text-gray-600">
                                                                <i class="fas fa-box mr-1"></i>${sub.plan_name || 'Plano não identificado'}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <p class="text-lg font-bold text-purple-600">R$ ${parseFloat(sub.monthly_value || 0).toFixed(2).replace('.', ',')}</p>
                                                    <p class="text-xs text-gray-500">por mês</p>
                                                </div>
                                                <a href="ficha_cliente.php?id=${sub.client_id}" class="ml-4 px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition text-sm">
                                                    Ver Cliente
                                                </a>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>`
                            }
                        </div>
                    </div>
                </div>
            `;
            
            const modalDiv = document.createElement('div');
            modalDiv.innerHTML = html;
            document.body.appendChild(modalDiv.firstElementChild);
        })
        .catch(err => {
            alert('Erro ao carregar assinaturas: ' + err.message);
        });
}

function fecharModalAssinaturasAtivas() {
    const modal = document.getElementById('modalAssinaturasAtivas');
    if (modal) {
        modal.remove();
    }
}

function mostrarProjetosDoPlan(planId, planName) {
    fetch(`api_planos.php?action=list_plan_projects&plan_id=${planId}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                alert('Erro ao carregar projetos: ' + (data.message || 'Erro desconhecido'));
                return;
            }
            
            const projects = data.projects || [];
             
            let html = `
                <div id="modalProjetosPlan" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
                    <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
                        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4 flex items-center justify-between">
                            <div class="flex items-center">
                                <i class="fas fa-box text-white text-2xl mr-3"></i>
                                <div>
                                    <h3 class="text-xl font-bold text-white">${planName}</h3>
                                    <p class="text-blue-100 text-sm">${data.active_count} projeto(s) ativo(s) de ${data.total} total</p>
                                </div>
                            </div>
                            <button onclick="fecharModalProjetosPlan()" class="text-white hover:text-blue-200 transition">
                                <i class="fas fa-times text-2xl"></i>
                            </button>
                        </div>
                        <div class="p-6 overflow-y-auto max-h-[calc(90vh-120px)]">
                            ${projects.length === 0 ? 
                                '<p class="text-center text-gray-500 py-8">Nenhum projeto vinculado a este plano</p>' :
                                `<div class="space-y-3">
                                    ${projects.map(proj => `
                                        <div class="bg-gray-50 rounded-lg p-4 hover:bg-gray-100 transition ${proj.status !== 'active' ? 'opacity-60' : ''}">
                                            <div class="flex items-center justify-between">
                                                <div class="flex-1">
                                                    <div class="flex items-center gap-3">
                                                        <div class="w-10 h-10 ${proj.status === 'active' ? 'bg-green-100' : 'bg-gray-200'} rounded-full flex items-center justify-center">
                                                            <i class="fas fa-globe ${proj.status === 'active' ? 'text-green-600' : 'text-gray-400'}"></i>
                                                        </div>
                                                        <div>
                                                            <p class="font-semibold text-gray-900">${proj.project_name || 'Projeto sem nome'}</p>
                                                            <p class="text-sm text-gray-600">
                                                                <i class="fas fa-user mr-1"></i>${proj.client_name || 'Cliente não vinculado'}
                                                            </p>
                                                            ${proj.main_url ? `<a href="${proj.main_url}" target="_blank" class="text-xs text-blue-600 hover:underline"><i class="fas fa-external-link-alt mr-1"></i>${proj.main_url}</a>` : ''}
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="text-right flex items-center gap-3">
                                                    <span class="px-2 py-1 text-xs rounded-full ${proj.status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'}">${proj.status === 'active' ? 'Ativo' : proj.status}</span>
                                                    ${proj.client_id ? `<a href="ficha_cliente.php?id=${proj.client_id}" class="px-3 py-1.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm">Ver Cliente</a>` : ''}
                                                </div>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>`
                            }
                        </div>
                    </div>
                </div>
            `;
            
            const modalDiv = document.createElement('div');
            modalDiv.innerHTML = html;
            document.body.appendChild(modalDiv.firstElementChild);
        })
        .catch(err => {
            alert('Erro ao carregar projetos: ' + err.message);
        });
}

function fecharModalProjetosPlan() {
    const modal = document.getElementById('modalProjetosPlan');
    if (modal) {
        modal.remove();
    }
}

function filterPlanosByStatus(status) {
    currentFilter = status;
    let filteredPlanos = allPlanos;
    
    if (status === 'active') {
        filteredPlanos = allPlanos.filter(p => (p.subscriber_count || 0) > 0);
    } else if (status === 'paid') {
        filteredPlanos = allPlanos.filter(p => (p.subscriber_count || 0) > 0);
    } else if (status === 'overdue') {
        filteredPlanos = allPlanos.filter(p => p.is_active && (p.subscriber_count || 0) === 0);
    }
    
    renderPlanos(filteredPlanos);
    
    const titles = {
        'all': 'Planos Disponiveis',
        'active': 'Planos com Assinantes Ativos',
        'paid': 'Planos com Pagamentos em Dia',
        'overdue': 'Planos sem Assinantes'
    };
    
    const titleEl = document.querySelector('#section-planos h2');
    if (titleEl) {
        titleEl.textContent = titles[status] || 'Planos Disponíveis';
    }
}

function renderPlanos(planos) {
    const container = document.getElementById('planosCardsContainer');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (planos.length === 0) {
        const emptyMessages = {
            'all': 'Nenhum plano cadastrado',
            'active': 'Nenhum plano com assinantes ativos',
            'paid': 'Nenhum plano com pagamentos em dia',
            'overdue': 'Nenhum plano sem assinantes'
        };
        
        container.innerHTML = `
            <div class="col-span-full flex items-center justify-center py-12">
                <div class="text-center">
                    <i class="fas fa-inbox text-4xl text-gray-400 mb-3"></i>
                    <p class="text-gray-500">${emptyMessages[currentFilter] || 'Nenhum plano encontrado'}</p>
                    ${currentFilter !== 'all' ? `
                        <button onclick="filterPlanosByStatus('all')" class="mt-4 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition text-sm font-medium">
                            <i class="fas fa-arrow-left mr-2"></i>Ver Todos os Planos
                        </button>
                    ` : `
                        <button onclick="showModalNovoPlano()" class="mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                            <i class="fas fa-plus mr-2"></i>Criar Primeiro Plano
                        </button>
                    `}
                </div>
            </div>
        `;
        return;
    }
    
    planos.forEach(plano => {
        const features = JSON.parse(plano.features || '[]');
        
        const cycleLabels = {
            weekly: 'Semanal',
            biweekly: 'Quinzenal',
            monthly: 'Mensal',
            bimonthly: 'Bimestral',
            quarterly: 'Trimestral',
            semiannually: 'Semestral',
            yearly: 'Anual'
        };
        const cycleLabel = cycleLabels[plano.billing_cycle] || 'Mensal';
        
        const card = document.createElement('div');
        card.className = 'bg-white rounded-xl border border-gray-200 overflow-hidden hover:shadow-lg transition-shadow';
        card.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-box text-blue-600 text-xl"></i>
                    </div>
                    <span class="px-2.5 py-1 ${plano.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'} rounded-full text-xs font-medium">
                        ${plano.is_active ? 'Ativo' : 'Inativo'}
                    </span>
                </div>
                
                <h3 class="text-lg font-bold text-gray-900 mb-1">${plano.name}</h3>
                <p class="text-xs text-gray-500 mb-4">Pacote: ${plano.description || 'Sem descrição'}</p>
                
                <div class="mb-4">
                    <div class="flex items-baseline">
                        <span class="text-3xl font-bold text-gray-900">R$ ${parseFloat(plano.price).toFixed(2).replace('.', ',')}</span>
                    </div>
                    <p class="text-sm text-gray-500 mt-1">${cycleLabel}</p>
                </div>
                
                <div class="border-t border-gray-200 pt-4 mb-4 cursor-pointer hover:bg-blue-50 rounded-lg transition -mx-2 px-2" onclick="mostrarProjetosDoPlan(${plano.id}, '${plano.name.replace(/'/g, "\\'")}')">
                    <p class="text-xs font-medium text-gray-500 uppercase mb-2">Assinantes <i class="fas fa-external-link-alt text-xs ml-1"></i></p>
                    <p class="text-2xl font-bold text-blue-600" id="planSubscribers${plano.id}">-</p>
                    <p class="text-xs text-gray-400">Clique para ver projetos</p>
                </div>
                
                <div class="space-y-2 mb-4">
                    ${features.slice(0, 4).map(feature => `
                        <div class="flex items-start text-sm text-gray-600">
                            <i class="fas fa-check text-green-500 mr-2 mt-0.5"></i>
                            <span>${feature}</span>
                        </div>
                    `).join('')}
                    ${features.length > 4 ? `<p class="text-xs text-gray-400">+${features.length - 4} recursos</p>` : ''}
                </div>
                
                ${plano.checkout_url ? `
                <div class="border-t border-gray-200 pt-4 mb-4">
                    <p class="text-xs font-medium text-gray-500 uppercase mb-2">
                        <i class="fas fa-shopping-cart mr-1"></i>Checkout Externo
                    </p>
                    <div class="flex gap-2">
                        <button onclick="copyCheckoutLink('${plano.checkout_url}')" class="flex-1 px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-xs font-medium" title="Copiar link do checkout">
                            <i class="fas fa-link mr-1"></i>Copiar Link
                        </button>
                        <button onclick="showCheckoutQRCode('${plano.checkout_url}', '${plano.name}')" class="px-3 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition text-xs font-medium" title="Ver QR Code">
                            <i class="fas fa-qrcode"></i>
                        </button>
                    </div>
                </div>
                ` : ''}
                
                <div class="flex gap-2">
                    <button onclick="editPlano(${plano.id})" class="flex-1 px-3 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium">
                        <i class="fas fa-edit mr-1"></i>Editar
                    </button>
                    <button onclick="deletePlano(${plano.id})" class="px-3 py-2 border border-red-300 text-red-600 rounded-lg hover:bg-red-50 transition text-sm font-medium">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
        container.appendChild(card);
    });

    fetch('api_planos.php?action=metrics')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.metrics.plans_usage) {
                data.metrics.plans_usage.forEach(plan => {
                    const el = document.getElementById('planSubscribers' + plan.plan_id);
                    if (el) el.textContent = plan.subscriber_count || 0;
                });
            }
        })
        .catch(error => {
            console.error('Erro ao carregar uso de planos:', error);
        });
}

function editPlano(id) {
    fetch('api_planos.php?action=get&id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showModalEditarPlano(data.plan);
            } else {
                alert('Erro ao carregar plano: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            alert('Erro ao carregar plano');
        });
}

function showModalEditarPlano(plano) {
    const features = JSON.parse(plano.features || '[]');
    const featuresText = features.join('\\n');
    
    const modal = document.createElement('div');
    modal.id = 'planoEditModal';
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
    modal.onclick = function(e) {
        if (e.target === modal) {
            closePlanoEditModal();
        }
    };
    modal.innerHTML = `
        <div class="bg-white rounded-xl p-6 w-full max-w-2xl mx-4" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Editar Plano</h3>
                <button onclick="closePlanoEditModal()" type="button" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="planoEditForm" onsubmit="updatePlano(event, ${plano.id})">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome do Plano *</label>
                        <input type="text" name="name" value="${plano.name}" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Preço *</label>
                        <input type="number" name="price" value="${plano.price}" step="0.01" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Descrição</label>
                        <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">${plano.description || ''}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ciclo de Cobrança</label>
                        <select name="billing_cycle" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="weekly" ${plano.billing_cycle === 'weekly' ? 'selected' : ''}>Semanal</option>
                            <option value="biweekly" ${plano.billing_cycle === 'biweekly' ? 'selected' : ''}>Quinzenal</option>
                            <option value="monthly" ${plano.billing_cycle === 'monthly' ? 'selected' : ''}>Mensal</option>
                            <option value="bimonthly" ${plano.billing_cycle === 'bimonthly' ? 'selected' : ''}>Bimestral</option>
                            <option value="quarterly" ${plano.billing_cycle === 'quarterly' ? 'selected' : ''}>Trimestral</option>
                            <option value="semiannually" ${plano.billing_cycle === 'semiannually' ? 'selected' : ''}>Semestral</option>
                            <option value="yearly" ${plano.billing_cycle === 'yearly' ? 'selected' : ''}>Anual</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Recursos (um por linha)</label>
                        <textarea name="features" rows="4" placeholder="Ex:\\n10GB Espaço\\n100GB Tráfego\\n5 Domínios" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">${featuresText}</textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Métodos de Pagamento Permitidos</label>
                        <div class="flex gap-4">
                            <label class="flex items-center">
                                <input type="checkbox" name="allow_pix" value="1" ${plano.allow_pix != 0 ? 'checked' : ''} class="mr-2"> PIX
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="allow_boleto" value="1" ${plano.allow_boleto != 0 ? 'checked' : ''} class="mr-2"> Boleto
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="allow_credit_card" value="1" ${plano.allow_credit_card != 0 ? 'checked' : ''} class="mr-2"> Cartão de Crédito
                            </label>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closePlanoEditModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition text-sm font-medium">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                        <i class="fas fa-save mr-2"></i>Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    `;
    document.body.appendChild(modal);
}

function closePlanoEditModal() {
    const modal = document.getElementById('planoEditModal');
    if (modal) {
        modal.remove();
    }
}

function updatePlano(event, id) {
    event.preventDefault();
    const formData = new FormData(event.target);
    const featuresText = formData.get('features');
    const features = featuresText.split('\\n').filter(f => f.trim()).map(f => f.trim());
    
    const planoData = {
        id: id,
        name: formData.get('name'),
        description: formData.get('description'),
        price: parseFloat(formData.get('price')),
        billing_cycle: formData.get('billing_cycle'),
        features: JSON.stringify(features),
        allow_pix: event.target.elements['allow_pix'].checked ? 1 : 0,
        allow_boleto: event.target.elements['allow_boleto'].checked ? 1 : 0,
        allow_credit_card: event.target.elements['allow_credit_card'].checked ? 1 : 0
    };
    
    fetch('api_planos.php?action=update', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(planoData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closePlanoEditModal();
            loadPlanos();
            showNotification('Plano atualizado com sucesso!', 'success');
        } else {
            alert('Erro: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        alert('Erro ao atualizar plano');
    });
}

function deletePlano(id) {
    if (!confirm('Deseja realmente excluir este plano?')) {
        return;
    }
    
    fetch('api_planos.php?action=delete', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadPlanos();
                showNotification('Plano excluído!', 'success');
            } else {
                alert('Erro: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            alert('Erro ao excluir plano');
        });
}

function copyCheckoutLink(checkoutUrl) {
    const fullUrl = `https://painel.3pixeldesign.com.br/checkout/index.php?plan=${checkoutUrl}`;
    
    navigator.clipboard.writeText(fullUrl).then(() => {
        showNotification('Link copiado para a área de transferência!', 'success');
    }).catch(err => {
        console.error('Erro ao copiar:', err);
        const textArea = document.createElement('textarea');
        textArea.value = fullUrl;
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            showNotification('Link copiado!', 'success');
        } catch (err) {
            showNotification('Erro ao copiar link', 'error');
        }
        document.body.removeChild(textArea);
    });
}

function showCheckoutQRCode(checkoutUrl, planName) {
    const fullUrl = `https://painel.3pixeldesign.com.br/checkout/index.php?plan=${checkoutUrl}`;
    const qrCodeUrl = `https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${encodeURIComponent(fullUrl)}`;
    
    Swal.fire({
        title: 'QR Code do Checkout',
        html: `
            <div style="text-align: center;">
                <p style="margin-bottom: 15px; font-size: 16px; font-weight: 600; color: #333;">
                    ${planName}
                </p>
                <img src="${qrCodeUrl}" alt="QR Code" style="max-width: 300px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                <p style="margin-top: 15px; font-size: 14px; color: #666;">
                    <i class="fas fa-mobile-alt mr-2"></i>Escaneie este QR Code para acessar o checkout
                </p>
                <div style="margin-top: 15px; padding: 12px; background: #f5f5f5; border-radius: 8px; border-left: 4px solid #2563eb;">
                    <code style="font-size: 11px; word-break: break-all; color: #555;">${fullUrl}</code>
                </div>
                <button onclick="copyCheckoutLink('${checkoutUrl}')" style="margin-top: 15px; padding: 10px 20px; background: #2563eb; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 500;">
                    <i class="fas fa-copy mr-2"></i>Copiar Link
                </button>
            </div>
        `,
        showCloseButton: true,
        showConfirmButton: false,
        width: '500px'
    });
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-4 rounded-lg shadow-lg z-50 ${
        type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
    }`;
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
            <span>${message}</span>
        </div>
    `;
    document.body.appendChild(notification);
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

document.addEventListener('DOMContentLoaded', () => {
    loadPlanos();
});
</script>
<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Usar permissão de planos para cupons pois estão relacionados
if (!userHasPermission('planos')) {
    header('Location: admin.php');
    exit;
}

$pageTitle = 'Cupons de Desconto';
$activeMenu = 'cupons';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<div id="section-cupons" class="section-content">
    <header class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Cupons de Desconto</h1>
                <p class="text-sm text-gray-500 mt-1">Gerencie cupons promocionais para seus planos</p>
            </div>
            <button onclick="openCouponModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                <i class="fas fa-plus mr-2"></i>Novo Cupom
            </button>
        </div>
    </header>

    <div class="p-8">
        <!-- Métricas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total de Cupons</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1" id="totalCoupons">0</p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-ticket-alt text-blue-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Cupons Ativos</p>
                        <p class="text-2xl font-bold text-green-600 mt-1" id="activeCoupons">0</p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total de Usos</p>
                        <p class="text-2xl font-bold text-purple-600 mt-1" id="totalUses">0</p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Desconto Total</p>
                        <p class="text-2xl font-bold text-orange-600 mt-1" id="totalDiscount">R$ 0</p>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-tags text-orange-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela de Cupons -->
        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Código</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Descrição</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Desconto</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Validade</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Usos</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="couponsTableBody" class="divide-y divide-gray-200">
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">Carregando...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Cupom -->
<div id="couponModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-3xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900" id="couponModalTitle">Novo Cupom</h2>
            <button onclick="closeCouponModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="couponForm" onsubmit="saveCoupon(event)" class="p-6">
            <input type="hidden" id="couponId" name="id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Código -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Código do Cupom <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="couponCode" name="code" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm uppercase"
                           placeholder="Ex: BEMVINDO10"
                           pattern="[A-Z0-9]+"
                           title="Apenas letras maiúsculas e números">
                    <p class="text-xs text-gray-500 mt-1">Apenas letras maiúsculas e números</p>
                </div>
                
                <!-- Descrição -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Descrição</label>
                    <input type="text" id="couponDescription" name="description"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                           placeholder="Ex: Cupom de boas-vindas">
                </div>
                
                <!-- Tipo de Desconto -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Tipo de Desconto <span class="text-red-500">*</span>
                    </label>
                    <select id="couponDiscountType" name="discount_type" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                            onchange="updateDiscountLabel()">
                        <option value="percentage">Percentual (%)</option>
                        <option value="fixed">Valor Fixo (R$)</option>
                    </select>
                </div>
                
                <!-- Valor do Desconto -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <span id="discountValueLabel">Valor do Desconto (%)</span> <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="couponDiscountValue" name="discount_value" required
                           step="0.01" min="0"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                           placeholder="Ex: 10">
                </div>
                
                <!-- Data Início -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Válido a partir de</label>
                    <input type="datetime-local" id="couponValidFrom" name="valid_from"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                
                <!-- Data Fim -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Válido até</label>
                    <input type="datetime-local" id="couponValidUntil" name="valid_until"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                
                <!-- Máximo de Usos -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Máximo de Usos</label>
                    <input type="number" id="couponMaxUses" name="max_uses"
                           min="1"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                           placeholder="Deixe vazio para ilimitado">
                </div>
                
                <!-- Máximo por Usuário -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Máximo por Usuário</label>
                    <input type="number" id="couponMaxUsesPerUser" name="max_uses_per_user"
                           min="1" value="1"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                
                <!-- Valor Mínimo -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Valor Mínimo da Compra (R$)</label>
                    <input type="number" id="couponMinPurchase" name="min_purchase_amount"
                           step="0.01" min="0"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                           placeholder="Deixe vazio para sem mínimo">
                </div>
                
                <!-- Planos Aplicáveis -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Planos Aplicáveis</label>
                    <select id="couponApplicablePlans" name="applicable_plans" multiple
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm h-24">
                        <!-- Será preenchido via JS -->
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Deixe vazio para aplicar a todos os planos</p>
                </div>
                
                <!-- Status -->
                <div class="md:col-span-2">
                    <label class="flex items-center">
                        <input type="checkbox" id="couponIsActive" name="is_active" checked
                               class="w-4 h-4 text-blue-600 border-gray-300 rounded">
                        <span class="ml-2 text-sm text-gray-700">Cupom Ativo</span>
                    </label>
                </div>
            </div>
            
            <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200">
                <button type="button" onclick="closeCouponModal()"
                        class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 text-sm font-medium">
                    Cancelar
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                    <i class="fas fa-save mr-2"></i>Salvar Cupom
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // ========== FUNÇÕES DE CUPONS ==========
    let allCoupons = [];
    let allPlansForCoupons = [];

    async function loadCoupons() {
        try {
            const response = await fetch('api_coupons.php?action=list');
            const data = await response.json();
            
            if (data.success) {
                allCoupons = data.coupons || [];
                renderCouponsTable();
                updateCouponsMetrics();
            }
        } catch (err) {
            console.error('Erro ao carregar cupons:', err);
            document.getElementById('couponsTableBody').innerHTML = 
                '<tr><td colspan="7" class="px-4 py-8 text-center text-red-500">Erro ao carregar cupons</td></tr>';
        }
    }

    function renderCouponsTable() {
        const tbody = document.getElementById('couponsTableBody');
        if (!tbody) return;
        
        if (allCoupons.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Nenhum cupom cadastrado</td></tr>';
            return;
        }
        
        tbody.innerHTML = allCoupons.map(coupon => {
            const discountText = coupon.discount_type === 'percentage' 
                ? `${coupon.discount_value}%` 
                : `R$ ${parseFloat(coupon.discount_value).toFixed(2)}`;
            
            const validUntil = coupon.valid_until 
                ? new Date(coupon.valid_until).toLocaleDateString('pt-BR')
                : 'Sem limite';
            
            const usageText = coupon.max_uses 
                ? `${coupon.current_uses || 0} / ${coupon.max_uses}`
                : `${coupon.current_uses || 0} / ∞`;
            
            const isExpired = coupon.valid_until && new Date(coupon.valid_until) < new Date();
            const isMaxedOut = coupon.max_uses && coupon.current_uses >= coupon.max_uses;
            
            let statusBadge = '';
            if (!coupon.is_active) {
                statusBadge = '<span class="px-2 py-1 text-xs rounded bg-gray-100 text-gray-700">Inativo</span>';
            } else if (isExpired) {
                statusBadge = '<span class="px-2 py-1 text-xs rounded bg-red-100 text-red-700">Expirado</span>';
            } else if (isMaxedOut) {
                statusBadge = '<span class="px-2 py-1 text-xs rounded bg-orange-100 text-orange-700">Esgotado</span>';
            } else {
                statusBadge = '<span class="px-2 py-1 text-xs rounded bg-green-100 text-green-700">Ativo</span>';
            }
            
            return `
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3">
                        <div class="font-mono font-bold text-sm text-blue-600">${coupon.code}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-sm text-gray-900">${coupon.description || '-'}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-sm font-semibold text-gray-900">${discountText}</div>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-700">${validUntil}</td>
                    <td class="px-4 py-3">
                        <div class="text-sm text-gray-900">${usageText}</div>
                        <div class="text-xs text-gray-500">Total: R$ ${parseFloat(coupon.total_discount || 0).toFixed(2)}</div>
                    </td>
                    <td class="px-4 py-3">${statusBadge}</td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <button onclick="editCoupon(${coupon.id})" class="text-blue-600 hover:text-blue-700" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="viewCouponStats(${coupon.id})" class="text-purple-600 hover:text-purple-700" title="Estatísticas">
                                <i class="fas fa-chart-bar"></i>
                            </button>
                            <button onclick="deleteCouponConfirm(${coupon.id})" class="text-red-600 hover:text-red-700" title="Deletar">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function updateCouponsMetrics() {
        const total = allCoupons.length;
        const active = allCoupons.filter(c => c.is_active).length;
        const totalUses = allCoupons.reduce((sum, c) => sum + (parseInt(c.usage_count) || 0), 0);
        const totalDiscount = allCoupons.reduce((sum, c) => sum + (parseFloat(c.total_discount) || 0), 0);
        
        document.getElementById('totalCoupons').textContent = total;
        document.getElementById('activeCoupons').textContent = active;
        document.getElementById('totalUses').textContent = totalUses;
        document.getElementById('totalDiscount').textContent = `R$ ${totalDiscount.toFixed(2)}`;
    }

    async function openCouponModal() {
        document.getElementById('couponModalTitle').textContent = 'Novo Cupom';
        document.getElementById('couponForm').reset();
        document.getElementById('couponId').value = '';
        
        await loadPlansForCoupons();
        
        document.getElementById('couponModal').classList.remove('hidden');
    }

    function closeCouponModal() {
        document.getElementById('couponModal').classList.add('hidden');
    }

    async function loadPlansForCoupons() {
        try {
            const response = await fetch('api_planos.php?action=list');
            const data = await response.json();
            
            if (data.success) {
                allPlansForCoupons = data.plans || [];
                
                const select = document.getElementById('couponApplicablePlans');
                select.innerHTML = allPlansForCoupons.map(plan => 
                    `<option value="${plan.id}">${plan.name} - R$ ${parseFloat(plan.price).toFixed(2)}</option>`
                ).join('');
            }
        } catch (err) {
            console.error('Erro ao carregar planos:', err);
        }
    }

    function updateDiscountLabel() {
        const type = document.getElementById('couponDiscountType').value;
        const label = document.getElementById('discountValueLabel');
        
        if (type === 'percentage') {
            label.textContent = 'Valor do Desconto (%)';
        } else {
            label.textContent = 'Valor do Desconto (R$)';
        }
    }

    async function saveCoupon(event) {
        event.preventDefault();
        
        const couponId = document.getElementById('couponId').value;
        const formData = {
            code: document.getElementById('couponCode').value.toUpperCase(),
            description: document.getElementById('couponDescription').value,
            discount_type: document.getElementById('couponDiscountType').value,
            discount_value: parseFloat(document.getElementById('couponDiscountValue').value),
            valid_from: document.getElementById('couponValidFrom').value || null,
            valid_until: document.getElementById('couponValidUntil').value || null,
            max_uses: document.getElementById('couponMaxUses').value || null,
            max_uses_per_user: parseInt(document.getElementById('couponMaxUsesPerUser').value) || 1,
            min_purchase_amount: document.getElementById('couponMinPurchase').value || null,
            is_active: document.getElementById('couponIsActive').checked ? 1 : 0
        };
        
        const selectedPlans = Array.from(document.getElementById('couponApplicablePlans').selectedOptions)
            .map(opt => opt.value);
        formData.applicable_plans = selectedPlans.length > 0 ? selectedPlans.join(',') : null;
        
        if (couponId) {
            formData.id = couponId;
        }
        
        try {
            const action = couponId ? 'update' : 'create';
            const response = await fetch(`api_coupons.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(formData)
            });
            
            const data = await response.json();
            
            if (data.success) {
                closeCouponModal();
                await loadCoupons();
                showNotification(couponId ? 'Cupom atualizado com sucesso!' : 'Cupom criado com sucesso!', 'success');
            } else {
                alert('Erro: ' + (data.message || 'Erro desconhecido'));
            }
        } catch (err) {
            console.error('Erro ao salvar cupom:', err);
            alert('Erro ao salvar cupom');
        }
    }

    async function editCoupon(couponId) {
        const coupon = allCoupons.find(c => c.id == couponId);
        if (!coupon) return;
        
        await loadPlansForCoupons();
        
        document.getElementById('couponModalTitle').textContent = 'Editar Cupom';
        document.getElementById('couponId').value = coupon.id;
        document.getElementById('couponCode').value = coupon.code;
        document.getElementById('couponDescription').value = coupon.description || '';
        document.getElementById('couponDiscountType').value = coupon.discount_type;
        document.getElementById('couponDiscountValue').value = coupon.discount_value;
        
        if (coupon.valid_from) {
            const validFrom = new Date(coupon.valid_from);
            // Ajustar o fuso horário ou aceitar UTC? O input datetime-local espera YYYY-MM-DDTHH:MM
            // Vamos formatar manualmente para evitar problemas de fuso horário local vs servidor
            const offset = validFrom.getTimezoneOffset() * 60000;
            const validFromLocal = new Date(validFrom.getTime() - offset);
            document.getElementById('couponValidFrom').value = validFromLocal.toISOString().slice(0, 16);
        } else {
             document.getElementById('couponValidFrom').value = '';
        }
        
        if (coupon.valid_until) {
            const validUntil = new Date(coupon.valid_until);
            const offset = validUntil.getTimezoneOffset() * 60000;
            const validUntilLocal = new Date(validUntil.getTime() - offset);
            document.getElementById('couponValidUntil').value = validUntilLocal.toISOString().slice(0, 16);
        } else {
             document.getElementById('couponValidUntil').value = '';
        }
        
        document.getElementById('couponMaxUses').value = coupon.max_uses || '';
        document.getElementById('couponMaxUsesPerUser').value = coupon.max_uses_per_user || 1;
        document.getElementById('couponMinPurchase').value = coupon.min_purchase_amount || '';
        document.getElementById('couponIsActive').checked = coupon.is_active == 1;
        
        if (coupon.applicable_plans) {
            const planIds = coupon.applicable_plans.split(',');
            const select = document.getElementById('couponApplicablePlans');
            Array.from(select.options).forEach(opt => {
                opt.selected = planIds.includes(opt.value);
            });
        }
        
        updateDiscountLabel();
        document.getElementById('couponModal').classList.remove('hidden');
    }

    async function deleteCouponConfirm(couponId) {
        if (!confirm('Deseja realmente deletar este cupom?')) return;
        
        try {
            const response = await fetch('api_coupons.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: couponId })
            });
            
            const data = await response.json();
            if (data.success) {
                await loadCoupons();
                showNotification('Cupom deletado com sucesso!', 'success');
            }
        } catch (err) {
            console.error('Erro ao deletar cupom:', err);
            showNotification('Erro ao deletar cupom', 'error');
        }
    }

    async function viewCouponStats(couponId) {
        try {
            const response = await fetch(`api_coupons.php?action=stats&id=${couponId}`);
            const data = await response.json();
            
            if (data.success) {
                const usage = data.usage || [];
                const coupon = allCoupons.find(c => c.id == couponId);
                
                let html = `
                    <div class="space-y-4 text-left">
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <h3 class="font-semibold text-lg mb-2">Cupom: ${coupon.code}</h3>
                            <p class="text-sm text-gray-600">${coupon.description || ''}</p>
                        </div>
                        
                        <div class="grid grid-cols-3 gap-4">
                            <div class="text-center">
                                <p class="text-2xl font-bold text-blue-600">${usage.length}</p>
                                <p class="text-xs text-gray-600">Total de Usos</p>
                            </div>
                            <div class="text-center">
                                <p class="text-2xl font-bold text-green-600">R$ ${usage.reduce((sum, u) => sum + parseFloat(u.final_amount || 0), 0).toFixed(2)}</p>
                                <p class="text-xs text-gray-600">Receita Total</p>
                            </div>
                            <div class="text-center">
                                <p class="text-2xl font-bold text-orange-600">R$ ${usage.reduce((sum, u) => sum + parseFloat(u.discount_amount || 0), 0).toFixed(2)}</p>
                                <p class="text-xs text-gray-600">Desconto Total</p>
                            </div>
                        </div>
                        
                        <h4 class="font-semibold mt-4">Histórico de Uso</h4>
                        <div class="max-h-64 overflow-y-auto">
                `;
                
                if (usage.length === 0) {
                    html += '<p class="text-gray-500 text-center py-4">Nenhum uso registrado</p>';
                } else {
                    usage.forEach(u => {
                        html += `
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg mb-2">
                                <div>
                                    <p class="font-medium">${u.client_name || 'Cliente não identificado'}</p>
                                    <p class="text-sm text-gray-600">${u.plan_name}</p>
                                    <p class="text-xs text-gray-500">${new Date(u.used_at).toLocaleString('pt-BR')}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm line-through text-gray-500">R$ ${parseFloat(u.original_amount).toFixed(2)}</p>
                                    <p class="text-lg font-bold text-green-600">R$ ${parseFloat(u.final_amount).toFixed(2)}</p>
                                    <p class="text-xs text-orange-600">-R$ ${parseFloat(u.discount_amount).toFixed(2)}</p>
                                </div>
                            </div>
                        `;
                    });
                }
                
                html += '</div></div>';
                
                Swal.fire({
                    title: 'Estatísticas do Cupom',
                    html: html,
                    width: '700px',
                    showCloseButton: true,
                    showConfirmButton: false
                });
            }
        } catch (err) {
            console.error('Erro ao carregar estatísticas:', err);
            showNotification('Erro ao carregar estatísticas', 'error');
        }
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

    // Inicializar módulo de cupons
    document.addEventListener('DOMContentLoaded', () => {
        loadCoupons();
    });
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

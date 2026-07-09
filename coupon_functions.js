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
    
    // Carregar planos disponíveis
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
    
    // Planos aplicáveis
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
        document.getElementById('couponValidFrom').value = validFrom.toISOString().slice(0, 16);
    }
    
    if (coupon.valid_until) {
        const validUntil = new Date(coupon.valid_until);
        document.getElementById('couponValidUntil').value = validUntil.toISOString().slice(0, 16);
    }
    
    document.getElementById('couponMaxUses').value = coupon.max_uses || '';
    document.getElementById('couponMaxUsesPerUser').value = coupon.max_uses_per_user || 1;
    document.getElementById('couponMinPurchase').value = coupon.min_purchase_amount || '';
    document.getElementById('couponIsActive').checked = coupon.is_active == 1;
    
    // Selecionar planos aplicáveis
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
                <div class="space-y-4">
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

window.loadCoupons = loadCoupons;

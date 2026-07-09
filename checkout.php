<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Checkout Público - Venda de Planos
 * Cada plano tem seu próprio link: checkout.php?plan_id=X
 */

require_once __DIR__ . '/config/database.php';

// Capturar ID do plano
$planId = $_GET['plan_id'] ?? null;

if (!$planId) {
    die('Plano não especificado. Acesse via link válido.');
}

// Buscar informações do plano
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare("SELECT * FROM plans WHERE id = ? AND active = 1");
    $stmt->execute([$planId]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        die('Plano não encontrado ou inativo.');
    }
} catch (Exception $e) {
    die('Erro ao carregar plano: ' . $e->getMessage());
}

// Decodificar features
$features = json_decode($plan['features'] ?? '[]', true);
if (!is_array($features)) {
    $features = [];
}

// Carregar configurações da empresa
$appSettings = [];
try {
    $stmt = $pdo->query("SELECT `key`, `value` FROM app_settings");
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
        $appSettings[$row['key']] = $row['value'];
    }
} catch(Exception $e){}

$companyLogo = $appSettings['company_logo'] ?? '';
$companyName = $appSettings['company_name'] ?? '3 Pixel Design';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?= htmlspecialchars($plan['name']) ?> | <?= htmlspecialchars($companyName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .glass-effect { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="gradient-bg min-h-screen py-8 px-4">
    
    <div class="max-w-6xl mx-auto">
        <!-- Logo -->
        <div class="text-center mb-8">
            <?php if(!empty($companyLogo)): ?>
                <img src="<?= htmlspecialchars($companyLogo) ?>" class="h-16 mx-auto mb-4" alt="<?= htmlspecialchars($companyName) ?>">
            <?php else: ?>
                <div class="inline-block bg-white rounded-2xl px-6 py-3 shadow-lg mb-4">
                    <span class="text-2xl font-bold text-purple-600">3 Pixel Design</span>
                </div>
            <?php endif; ?>
            <h1 class="text-white text-3xl font-bold">Checkout Seguro</h1>
        </div>

        <div class="grid md:grid-cols-3 gap-8">
            <!-- Coluna 1: Resumo do Plano -->
            <div class="md:col-span-1">
                <div class="glass-effect rounded-2xl shadow-2xl p-6 sticky top-8">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">
                        <i class="fas fa-box text-purple-600 mr-2"></i><?= htmlspecialchars($plan['name']) ?>
                    </h2>
                    
                    <?php if (!empty($plan['description'])): ?>
                        <p class="text-gray-600 mb-4"><?= htmlspecialchars($plan['description']) ?></p>
                    <?php endif; ?>
                    
                    <div class="bg-purple-50 rounded-xl p-4 mb-4">
                        <div class="text-center">
                            <div id="originalPrice" class="text-4xl font-bold text-purple-600">
                                R$ <?= number_format($plan['monthly_value'] ?? $plan['price'], 2, ',', '.') ?>
                            </div>
                            <div id="discountedPrice" class="hidden">
                                <div class="text-2xl line-through text-gray-500">
                                    R$ <?= number_format($plan['monthly_value'] ?? $plan['price'], 2, ',', '.') ?>
                                </div>
                                <div class="text-4xl font-bold text-green-600 mt-2" id="finalPrice"></div>
                                <div class="text-sm text-green-600 font-semibold mt-1" id="discountBadge"></div>
                            </div>
                            <div class="text-gray-600 text-sm mt-1">
                                <?= $plan['billing_cycle'] === 'yearly' ? 'por ano' : 'por mês' ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Cupom de Desconto -->
                    <div class="border-t border-gray-200 pt-4 mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-ticket-alt text-purple-600 mr-1"></i>Cupom de Desconto
                        </label>
                        <div class="flex gap-2">
                            <input type="text" id="couponCode" 
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm uppercase focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="Digite o código">
                            <button type="button" onclick="applyCoupon()" id="applyCouponBtn"
                                    class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 text-sm font-medium whitespace-nowrap">
                                Aplicar
                            </button>
                        </div>
                        <div id="couponFeedback" class="mt-2 text-sm hidden"></div>
                        <input type="hidden" id="appliedCouponId" name="coupon_id">
                        <input type="hidden" id="appliedDiscountAmount" name="discount_amount">
                    </div>
                    
                    <?php if (!empty($features)): ?>
                        <div class="space-y-2 mb-4">
                            <h3 class="font-semibold text-gray-700 mb-3">
                                <i class="fas fa-check-circle text-green-500 mr-2"></i>O que está incluso:
                            </h3>
                            <?php foreach ($features as $feature): ?>
                                <div class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    <span class="text-gray-700 text-sm"><?= htmlspecialchars($feature) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="border-t pt-4 mt-4">
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-shield-alt text-green-500 mr-2"></i>
                            <span>Pagamento 100% seguro</span>
                        </div>
                        <div class="flex items-center text-sm text-gray-600 mt-2">
                            <i class="fas fa-lock text-green-500 mr-2"></i>
                            <span>Seus dados estão protegidos</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Coluna 2 e 3: Formulário -->
            <div class="md:col-span-2">
                <div class="glass-effect rounded-2xl shadow-2xl p-8">
                    <h2 class="text-2xl font-bold text-gray-800 mb-6">
                        <i class="fas fa-user-circle text-purple-600 mr-2"></i>Seus Dados
                    </h2>
                    
                    <form id="checkoutForm" class="space-y-6">
                        <input type="hidden" name="plan_id" value="<?= $planId ?>">
                        
                        <!-- Nome do Projeto -->
                        <div class="bg-purple-50 p-4 rounded-xl border border-purple-100 mb-6">
                            <label class="block text-sm font-bold text-gray-700 mb-2">
                                <i class="fas fa-rocket text-purple-600 mr-1"></i>Nome do Projeto *
                            </label>
                            <input type="text" name="project_name" required 
                                   class="w-full px-4 py-3 border border-purple-200 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent bg-white"
                                   placeholder="Ex: Minha Loja Virtual, Site Institucional...">
                            <p class="text-xs text-gray-500 mt-1">Dê um nome para identificar seu projeto no painel.</p>
                        </div>

                        <!-- Tipo de Pessoa -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Tipo de Cadastro</label>
                            <div class="grid grid-cols-2 gap-4">
                                <label class="cursor-pointer">
                                    <input type="radio" name="person_type" value="individual" checked class="hidden peer">
                                    <div class="border-2 border-gray-300 peer-checked:border-purple-600 peer-checked:bg-purple-50 rounded-lg p-4 text-center transition">
                                        <i class="fas fa-user text-2xl text-gray-600 peer-checked:text-purple-600 mb-2"></i>
                                        <div class="font-semibold">Pessoa Física</div>
                                    </div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="person_type" value="company" class="hidden peer">
                                    <div class="border-2 border-gray-300 peer-checked:border-purple-600 peer-checked:bg-purple-50 rounded-lg p-4 text-center transition">
                                        <i class="fas fa-building text-2xl text-gray-600 peer-checked:text-purple-600 mb-2"></i>
                                        <div class="font-semibold">Pessoa Jurídica</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Nome/Razão Social -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">
                                <span id="nameLabel">Nome Completo</span> *
                            </label>
                            <input type="text" name="name" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="Seu nome completo">
                        </div>

                        <!-- Email -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">E-mail *</label>
                            <input type="email" name="email" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="seu@email.com">
                        </div>

                        <!-- CPF/CNPJ -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">
                                <span id="documentLabel">CPF</span> *
                            </label>
                            <input type="text" name="document" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="000.000.000-00" id="documentInput">
                        </div>

                        <!-- Telefone -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Telefone/WhatsApp *</label>
                            <input type="tel" name="phone" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="(00) 00000-0000" id="phoneInput">
                        </div>

                        <!-- Endereço -->
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">CEP *</label>
                                <input type="text" name="postal_code" required 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                       placeholder="00000-000" id="postalCodeInput">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Cidade *</label>
                                <input type="text" name="city" required 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                       placeholder="Sua cidade">
                            </div>
                        </div>

                        <div class="grid md:grid-cols-3 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Endereço *</label>
                                <input type="text" name="address" required 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                       placeholder="Rua, número">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Estado *</label>
                                <select name="state" required 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                    <option value="">UF</option>
                                    <option value="AC">AC</option>
                                    <option value="AL">AL</option>
                                    <option value="AP">AP</option>
                                    <option value="AM">AM</option>
                                    <option value="BA">BA</option>
                                    <option value="CE">CE</option>
                                    <option value="DF">DF</option>
                                    <option value="ES">ES</option>
                                    <option value="GO">GO</option>
                                    <option value="MA">MA</option>
                                    <option value="MT">MT</option>
                                    <option value="MS">MS</option>
                                    <option value="MG">MG</option>
                                    <option value="PA">PA</option>
                                    <option value="PB">PB</option>
                                    <option value="PR">PR</option>
                                    <option value="PE">PE</option>
                                    <option value="PI">PI</option>
                                    <option value="RJ">RJ</option>
                                    <option value="RN">RN</option>
                                    <option value="RS">RS</option>
                                    <option value="RO">RO</option>
                                    <option value="RR">RR</option>
                                    <option value="SC">SC</option>
                                    <option value="SP">SP</option>
                                    <option value="SE">SE</option>
                                    <option value="TO">TO</option>
                                </select>
                            </div>
                        </div>

                        <!-- Forma de Pagamento -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-3">Forma de Pagamento *</label>
                            <div class="space-y-3">
                                <label class="flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-purple-500 transition">
                                    <input type="radio" name="payment_method" value="boleto" checked class="mr-3">
                                    <i class="fas fa-barcode text-2xl text-gray-600 mr-3"></i>
                                    <div>
                                        <div class="font-semibold">Boleto Bancário</div>
                                        <div class="text-sm text-gray-600">Compensação em 1-2 dias úteis</div>
                                    </div>
                                </label>
                                <label class="flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-purple-500 transition">
                                    <input type="radio" name="payment_method" value="pix" class="mr-3">
                                    <i class="fas fa-qrcode text-2xl text-gray-600 mr-3"></i>
                                    <div>
                                        <div class="font-semibold">PIX</div>
                                        <div class="text-sm text-gray-600">Aprovação instantânea</div>
                                    </div>
                                </label>
                                <label class="flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-purple-500 transition">
                                    <input type="radio" name="payment_method" value="credit_card" class="mr-3">
                                    <i class="fas fa-credit-card text-2xl text-gray-600 mr-3"></i>
                                    <div>
                                        <div class="font-semibold">Cartão de Crédito</div>
                                        <div class="text-sm text-gray-600">Aprovação imediata</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Termos -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <label class="flex items-start cursor-pointer">
                                <input type="checkbox" name="terms" required class="mt-1 mr-3">
                                <span class="text-sm text-gray-700">
                                    Li e concordo com os <a href="#" class="text-purple-600 hover:underline">Termos de Uso</a> 
                                    e <a href="#" class="text-purple-600 hover:underline">Política de Privacidade</a>
                                </span>
                            </label>
                        </div>

                        <!-- Botão -->
                        <button type="submit" id="submitBtn"
                                class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-4 rounded-lg font-bold text-lg hover:from-purple-700 hover:to-indigo-700 transition shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 duration-200">
                            <i class="fas fa-lock mr-2"></i>Finalizar Compra Segura
                        </button>

                        <p class="text-center text-sm text-gray-600">
                            <i class="fas fa-shield-alt text-green-500 mr-1"></i>
                            Seus dados estão protegidos e criptografados
                        </p>
                    </form>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-8 text-white text-sm">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($companyName) ?>. Todos os direitos reservados.</p>
        </div>
    </div>

    <script>
        // Dados do plano
        const planId = <?= $planId ?>;
        const originalAmount = <?= $plan['monthly_value'] ?? $plan['price'] ?>;
        let appliedCoupon = null;

        // Função para aplicar cupom
        async function applyCoupon() {
            const code = document.getElementById('couponCode').value.trim().toUpperCase();
            const btn = document.getElementById('applyCouponBtn');
            const feedback = document.getElementById('couponFeedback');
            
            if (!code) {
                showCouponFeedback('Digite um código de cupom', 'error');
                return;
            }
            
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            try {
                const response = await fetch('api_coupons.php?action=validate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        code: code,
                        plan_id: planId,
                        amount: originalAmount
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    appliedCoupon = data;
                    applyDiscount(data);
                    showCouponFeedback('✓ Cupom aplicado com sucesso!', 'success');
                    
                    // Salvar dados do cupom
                    document.getElementById('appliedCouponId').value = data.coupon.id;
                    document.getElementById('appliedDiscountAmount').value = data.calculation.discount_amount;
                    
                    // Desabilitar campo e botão
                    document.getElementById('couponCode').disabled = true;
                    btn.innerHTML = '<i class="fas fa-times"></i>';
                    btn.onclick = removeCoupon;
                    btn.classList.remove('bg-purple-600', 'hover:bg-purple-700');
                    btn.classList.add('bg-red-600', 'hover:bg-red-700');
                } else {
                    showCouponFeedback('✗ ' + data.message, 'error');
                    btn.disabled = false;
                    btn.innerHTML = 'Aplicar';
                }
            } catch (error) {
                showCouponFeedback('Erro ao validar cupom', 'error');
                btn.disabled = false;
                btn.innerHTML = 'Aplicar';
            }
        }

        function applyDiscount(data) {
            const originalPriceEl = document.getElementById('originalPrice');
            const discountedPriceEl = document.getElementById('discountedPrice');
            const finalPriceEl = document.getElementById('finalPrice');
            const discountBadgeEl = document.getElementById('discountBadge');
            
            // Ocultar preço original e mostrar com desconto
            originalPriceEl.classList.add('hidden');
            discountedPriceEl.classList.remove('hidden');
            
            // Atualizar valores
            finalPriceEl.textContent = 'R$ ' + data.calculation.final_amount.toFixed(2).replace('.', ',');
            
            const discountText = data.coupon.discount_type === 'percentage' 
                ? `${data.coupon.discount_value}% OFF` 
                : `R$ ${data.coupon.discount_value} OFF`;
            discountBadgeEl.textContent = `Economize ${discountText}`;
        }

        function removeCoupon() {
            appliedCoupon = null;
            
            // Restaurar preço original
            document.getElementById('originalPrice').classList.remove('hidden');
            document.getElementById('discountedPrice').classList.add('hidden');
            
            // Limpar campos
            document.getElementById('couponCode').value = '';
            document.getElementById('couponCode').disabled = false;
            document.getElementById('appliedCouponId').value = '';
            document.getElementById('appliedDiscountAmount').value = '';
            
            // Restaurar botão
            const btn = document.getElementById('applyCouponBtn');
            btn.innerHTML = 'Aplicar';
            btn.onclick = applyCoupon;
            btn.classList.remove('bg-red-600', 'hover:bg-red-700');
            btn.classList.add('bg-purple-600', 'hover:bg-purple-700');
            
            showCouponFeedback('Cupom removido', 'info');
            setTimeout(() => {
                document.getElementById('couponFeedback').classList.add('hidden');
            }, 2000);
        }

        function showCouponFeedback(message, type) {
            const feedback = document.getElementById('couponFeedback');
            feedback.classList.remove('hidden', 'text-green-600', 'text-red-600', 'text-blue-600');
            
            if (type === 'success') {
                feedback.classList.add('text-green-600');
            } else if (type === 'error') {
                feedback.classList.add('text-red-600');
            } else {
                feedback.classList.add('text-blue-600');
            }
            
            feedback.textContent = message;
        }

        // Máscaras de input
        document.getElementById('phoneInput').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 11) {
                value = value.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
            }
            e.target.value = value;
        });

        document.getElementById('postalCodeInput').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = value.replace(/^(\d{5})(\d{3}).*/, '$1-$2');
            e.target.value = value;
        });

        // Alternar entre PF e PJ
        document.querySelectorAll('input[name="person_type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const isCompany = this.value === 'company';
                document.getElementById('nameLabel').textContent = isCompany ? 'Razão Social' : 'Nome Completo';
                document.getElementById('documentLabel').textContent = isCompany ? 'CNPJ' : 'CPF';
                document.getElementById('documentInput').placeholder = isCompany ? '00.000.000/0000-00' : '000.000.000-00';
            });
        });

        // Máscara CPF/CNPJ
        document.getElementById('documentInput').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            const isCompany = document.querySelector('input[name="person_type"]:checked').value === 'company';
            
            if (isCompany) {
                value = value.replace(/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2}).*/, '$1.$2.$3/$4-$5');
            } else {
                value = value.replace(/^(\d{3})(\d{3})(\d{3})(\d{2}).*/, '$1.$2.$3-$4');
            }
            e.target.value = value;
        });

        // Submit do formulário
        document.getElementById('checkoutForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processando...';
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());
            
            try {
                const response = await fetch('checkout_process.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    window.location.href = 'checkout_success.php?checkout_id=' + result.checkout_id;
                } else {
                    alert('Erro: ' + result.message);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-lock mr-2"></i>Finalizar Compra Segura';
                }
            } catch (error) {
                alert('Erro ao processar pagamento. Tente novamente.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-lock mr-2"></i>Finalizar Compra Segura';
            }
        });
    </script>
</body>
</html>

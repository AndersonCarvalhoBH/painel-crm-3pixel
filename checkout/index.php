<?php
/**
 * Página Principal de Checkout
 * Exibe detalhes do plano e formulário de cadastro
 */

session_start();
require_once __DIR__ . '/../config/database.php';

// Pegar slug do plano da URL
$slug = $_GET['plan'] ?? '';

if (empty($slug)) {
    header('Location: ../login.php');
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Carregar configurações da empresa
    $appSettings = [];
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings");
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
            $appSettings[$row['setting_key']] = $row['setting_value'];
        }
    } catch(Exception $e){}
    
    $companyLogo = $appSettings['company_logo'] ?? '';
    // Ajustar caminho relativo se necessário (pois estamos em /checkout/)
    if ($companyLogo && strpos($companyLogo, 'http') !== 0 && strpos($companyLogo, '/') !== 0) {
        $companyLogo = '../' . $companyLogo;
    }
    
    $companyName = $appSettings['company_name'] ?? '3 Pixel Design';
    
    // Buscar plano pelo slug
    $stmt = $pdo->prepare("
        SELECT * FROM plans 
        WHERE checkout_url = ? AND is_active = 1 AND checkout_enabled = 1
    ");
    $stmt->execute([$slug]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        die('Plano não encontrado ou não disponível para checkout.');
    }
    
    // Decodificar features JSON
    $features = json_decode($plan['features'], true) ?? [];
    
} catch (Exception $e) {
    die('Erro ao carregar plano: ' . $e->getMessage());
}

// Gerar token de sessão único
if (!isset($_SESSION['checkout_token'])) {
    $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?= htmlspecialchars($plan['name']) ?> | <?= htmlspecialchars($companyName) ?></title>
    
    <!-- TailwindCSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google reCAPTCHA v3 -->
    <script src="https://www.google.com/recaptcha/api.js?render=6LcExample_SITE_KEY"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/checkout.css">
</head>
<body class="bg-gray-50">
    
    <!-- Header -->
    <header class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <?php if(!empty($companyLogo)): ?>
                        <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>" class="h-10">
                    <?php else: ?>
                        <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($companyName) ?></h1>
                    <?php endif; ?>
                </div>
                <div class="text-sm text-gray-500">
                    <i class="fas fa-lock mr-1"></i> Checkout Seguro
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Coluna Esquerda: Detalhes do Plano -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-lg p-6 sticky top-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">
                        <?= htmlspecialchars($plan['name']) ?>
                    </h2>
                    
                    <div class="mb-4">
                        <div id="originalPrice" class="text-4xl font-bold text-blue-600">
                            R$ <?= number_format($plan['price'], 2, ',', '.') ?>
                        </div>
                        <div id="discountedPrice" class="hidden">
                            <div class="text-2xl line-through text-gray-500">
                                R$ <?= number_format($plan['price'], 2, ',', '.') ?>
                            </div>
                            <div class="text-4xl font-bold text-green-600 mt-2" id="finalPrice"></div>
                            <div class="text-sm text-green-600 font-semibold mt-1" id="discountBadge"></div>
                        </div>
                        <span class="text-gray-600">
                            /<?= $plan['billing_cycle'] === 'monthly' ? 'mês' : 'ano' ?>
                        </span>
                    </div>
                    
                    <!-- Cupom de Desconto -->
                    <div class="border-t pt-4 mb-4">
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
                    
                    <?php if (!empty($plan['description'])): ?>
                    <p class="text-gray-600 mb-6">
                        <?= htmlspecialchars($plan['description']) ?>
                    </p>
                    <?php endif; ?>
                    
                    <?php if (!empty($features)): ?>
                    <div class="border-t pt-4">
                        <h3 class="font-semibold text-gray-900 mb-3">O que está incluído:</h3>
                        <ul class="space-y-2">
                            <?php foreach ($features as $feature): ?>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mt-1 mr-2"></i>
                                <span class="text-gray-700"><?= htmlspecialchars($feature) ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                        <div class="flex items-center text-blue-700">
                            <i class="fas fa-shield-alt mr-2"></i>
                            <span class="text-sm font-medium">Pagamento 100% Seguro</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Coluna Direita: Formulário -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-lg p-6">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Complete seu cadastro</h2>
                    
                    <form id="checkoutForm" method="POST" action="process.php">
                        <input type="hidden" name="plan_id" value="<?= $plan['id'] ?>">
                        <input type="hidden" name="checkout_token" value="<?= $_SESSION['checkout_token'] ?>">
                        
                        <!-- Nome do Projeto -->
                        <div class="mb-8 bg-blue-50 p-6 rounded-lg border border-blue-100">
                            <h3 class="text-lg font-semibold text-blue-900 mb-4">
                                <i class="fas fa-rocket mr-2 text-blue-600"></i>
                                Nome do seu Projeto
                            </h3>
                            <div>
                                <label class="block text-sm font-medium text-blue-800 mb-1">
                                    Como você quer chamar esse projeto? *
                                </label>
                                <input type="text" name="project_name" required
                                       class="w-full px-4 py-3 border border-blue-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white shadow-sm"
                                       placeholder="Ex: Minha Loja Virtual, Site Institucional...">
                                <p class="text-xs text-blue-600 mt-2">
                                    Esse nome será usado para identificar seu projeto no painel.
                                </p>
                            </div>
                        </div>

                        <!-- Informações Pessoais -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-user mr-2 text-blue-600"></i>
                                Informações Pessoais
                            </h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Nome Completo *
                                    </label>
                                    <input type="text" name="name" required
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="João Silva">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        E-mail *
                                    </label>
                                    <input type="email" name="email" required
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="joao@email.com">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Telefone *
                                    </label>
                                    <input type="tel" name="phone" required
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="(11) 99999-9999">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        CPF/CNPJ *
                                    </label>
                                    <input type="text" name="cpf_cnpj" required
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="000.000.000-00">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Endereço -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-map-marker-alt mr-2 text-blue-600"></i>
                                Endereço de Cobrança
                            </h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        CEP *
                                    </label>
                                    <input type="text" name="cep" required id="cep"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="00000-000">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Rua *
                                    </label>
                                    <input type="text" name="street" required id="street"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="Rua Exemplo">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Número *
                                    </label>
                                    <input type="text" name="number" required
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="123">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Complemento
                                    </label>
                                    <input type="text" name="complement"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="Apto 45">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Bairro *
                                    </label>
                                    <input type="text" name="neighborhood" required id="neighborhood"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="Centro">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Cidade *
                                    </label>
                                    <input type="text" name="city" required id="city"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="São Paulo">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Estado *
                                    </label>
                                    <select name="state" required id="state"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">Selecione</option>
                                        <option value="AC">Acre</option>
                                        <option value="AL">Alagoas</option>
                                        <option value="AP">Amapá</option>
                                        <option value="AM">Amazonas</option>
                                        <option value="BA">Bahia</option>
                                        <option value="CE">Ceará</option>
                                        <option value="DF">Distrito Federal</option>
                                        <option value="ES">Espírito Santo</option>
                                        <option value="GO">Goiás</option>
                                        <option value="MA">Maranhão</option>
                                        <option value="MT">Mato Grosso</option>
                                        <option value="MS">Mato Grosso do Sul</option>
                                        <option value="MG">Minas Gerais</option>
                                        <option value="PA">Pará</option>
                                        <option value="PB">Paraíba</option>
                                        <option value="PR">Paraná</option>
                                        <option value="PE">Pernambuco</option>
                                        <option value="PI">Piauí</option>
                                        <option value="RJ">Rio de Janeiro</option>
                                        <option value="RN">Rio Grande do Norte</option>
                                        <option value="RS">Rio Grande do Sul</option>
                                        <option value="RO">Rondônia</option>
                                        <option value="RR">Roraima</option>
                                        <option value="SC">Santa Catarina</option>
                                        <option value="SP">São Paulo</option>
                                        <option value="SE">Sergipe</option>
                                        <option value="TO">Tocantins</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Senha -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-lock mr-2 text-blue-600"></i>
                                Crie sua Senha
                            </h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Senha *
                                    </label>
                                    <input type="password" name="password" required id="password"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="Mínimo 8 caracteres">
                                    <p class="text-xs text-gray-500 mt-1">Mínimo 8 caracteres</p>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Confirmar Senha *
                                    </label>
                                    <input type="password" name="password_confirm" required id="password_confirm"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="Digite novamente">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Método de Pagamento -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-credit-card mr-2 text-blue-600"></i>
                                Método de Pagamento
                            </h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <?php if (!isset($plan['allow_pix']) || $plan['allow_pix'] != 0): ?>
                                <label class="relative flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-blue-500 transition">
                                    <input type="radio" name="payment_method" value="pix" required class="mr-3">
                                    <div>
                                        <i class="fas fa-qrcode text-2xl text-blue-600 mb-1"></i>
                                        <p class="font-medium">PIX</p>
                                        <p class="text-xs text-gray-500">Aprovação imediata</p>
                                    </div>
                                </label>
                                <?php endif; ?>
                                
                                <?php if (!isset($plan['allow_credit_card']) || $plan['allow_credit_card'] != 0): ?>
                                <label class="relative flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-blue-500 transition">
                                    <input type="radio" name="payment_method" value="credit_card" class="mr-3">
                                    <div>
                                        <i class="fas fa-credit-card text-2xl text-blue-600 mb-1"></i>
                                        <p class="font-medium">Cartão</p>
                                        <p class="text-xs text-gray-500">Crédito</p>
                                    </div>
                                </label>
                                <?php endif; ?>
                                
                                <?php if (!isset($plan['allow_boleto']) || $plan['allow_boleto'] != 0): ?>
                                <label class="relative flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-blue-500 transition">
                                    <input type="radio" name="payment_method" value="boleto" class="mr-3">
                                    <div>
                                        <i class="fas fa-barcode text-2xl text-blue-600 mb-1"></i>
                                        <p class="font-medium">Boleto</p>
                                        <p class="text-xs text-gray-500">1-3 dias úteis</p>
                                    </div>
                                </label>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Campos do Cartão de Crédito (ocultos por padrão) -->
                            <div id="creditCardData" class="hidden mt-6 bg-gray-50 border border-gray-200 rounded-lg p-6">
                                <h4 class="text-md font-semibold text-gray-800 mb-4"><i class="fas fa-lock mr-2 text-gray-500"></i>Dados do Cartão (Pagamento Seguro)</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome no Cartão *</label>
                                        <input type="text" name="cc_holder_name" id="cc_holder_name" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Como escrito no cartão">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Número do Cartão *</label>
                                        <input type="text" name="cc_number" id="cc_number" maxlength="19" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="0000 0000 0000 0000">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Validade (MM/AAAA) *</label>
                                        <input type="text" name="cc_expiry" id="cc_expiry" maxlength="7" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="MM/AAAA">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">CVV *</label>
                                        <input type="text" name="cc_cvv" id="cc_cvv" maxlength="4" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="123">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Termos -->
                        <div class="mb-6">
                            <label class="flex items-start">
                                <input type="checkbox" name="terms" required class="mt-1 mr-2">
                                <span class="text-sm text-gray-600">
                                    Eu li e aceito os <a href="#" class="text-blue-600 hover:underline">Termos de Uso</a> 
                                    e a <a href="#" class="text-blue-600 hover:underline">Política de Privacidade</a>
                                </span>
                            </label>
                        </div>
                        
                        <!-- Botão Submit -->
                        <button type="submit" 
                                class="w-full bg-blue-600 text-white py-4 rounded-lg font-semibold text-lg hover:bg-blue-700 transition flex items-center justify-center">
                            <i class="fas fa-lock mr-2"></i>
                            Finalizar Compra - R$ <?= number_format($plan['price'], 2, ',', '.') ?>
                        </button>
                        
                        <p class="text-center text-sm text-gray-500 mt-4">
                            <i class="fas fa-shield-alt mr-1"></i>
                            Seus dados estão protegidos e seguros
                        </p>
                    </form>
                </div>
            </div>
            
        </div>
    </main>
    
    <!-- Footer -->
    <footer class="bg-white border-t mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <p class="text-center text-gray-600 text-sm">
                © <?= date('Y') ?> <?= htmlspecialchars($companyName) ?>. Todos os direitos reservados.
            </p>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script src="assets/checkout.js?v=<?= time() ?>"></script>
    
    <script>
        // Dados do plano
        const planId = <?= $plan['id'] ?>;
        const originalAmount = <?= $plan['price'] ?>;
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
                const response = await fetch('../api_coupons.php?action=validate', {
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
                    
                    // Atualizar botão submit com novo preço
                    updateSubmitButton(data.calculation.final_amount);
                    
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
            
            // Restaurar botão submit
            updateSubmitButton(originalAmount);
            
            // Restaurar botão de cupom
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

        function updateSubmitButton(amount) {
            const submitBtn = document.querySelector('button[type="submit"]');
            submitBtn.innerHTML = `<i class="fas fa-lock mr-2"></i>Finalizar Compra - R$ ${amount.toFixed(2).replace('.', ',')}`;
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

        // Adicionar validação ao formulário
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const couponId = document.getElementById('appliedCouponId').value;
            if (couponId) {
                // Garantir que os dados do cupom sejam enviados
                const couponIdInput = document.createElement('input');
                couponIdInput.type = 'hidden';
                couponIdInput.name = 'coupon_id';
                couponIdInput.value = couponId;
                this.appendChild(couponIdInput);
                
                const discountAmountInput = document.createElement('input');
                discountAmountInput.type = 'hidden';
                discountAmountInput.name = 'discount_amount';
                discountAmountInput.value = document.getElementById('appliedDiscountAmount').value;
                this.appendChild(discountAmountInput);
            }
        });
    </script>
</body>
</html>

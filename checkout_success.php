<?php
/**
 * Página de Sucesso do Checkout
 * Exibida após checkout realizado com sucesso
 */

require_once __DIR__ . '/config/database.php';

$checkoutId = $_GET['checkout_id'] ?? null;

if (!$checkoutId) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Buscar dados do checkout
    $stmt = $pdo->prepare("
        SELECT c.*, p.name as plan_name, p.description as plan_description
        FROM checkouts c
        JOIN plans p ON c.plan_id = p.id
        WHERE c.id = ?
    ");
    $stmt->execute([$checkoutId]);
    $checkout = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$checkout) {
        header('Location: index.php');
        exit;
    }
    
} catch (Exception $e) {
    die('Erro ao carregar dados: ' . $e->getMessage());
}

// Carregar configurações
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
    <title>Checkout Realizado com Sucesso! | <?= htmlspecialchars($companyName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .glass-effect { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
        @keyframes checkmark {
            0% { transform: scale(0) rotate(0deg); }
            50% { transform: scale(1.2) rotate(180deg); }
            100% { transform: scale(1) rotate(360deg); }
        }
        .checkmark-animate {
            animation: checkmark 0.6s ease-in-out;
        }
    </style>
</head>
<body class="gradient-bg min-h-screen py-8 px-4">
    
    <div class="max-w-4xl mx-auto">
        <!-- Logo -->
        <div class="text-center mb-8">
            <?php if(!empty($companyLogo)): ?>
                <img src="<?= htmlspecialchars($companyLogo) ?>" class="h-16 mx-auto" alt="<?= htmlspecialchars($companyName) ?>">
            <?php else: ?>
                <div class="inline-block bg-white rounded-2xl px-6 py-3 shadow-lg">
                    <span class="text-2xl font-bold text-purple-600">3 Pixel Design</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Card Principal -->
        <div class="glass-effect rounded-2xl shadow-2xl p-8 md:p-12 text-center">
            <!-- Ícone de Sucesso -->
            <div class="w-24 h-24 bg-green-500 rounded-full flex items-center justify-center mx-auto mb-6 checkmark-animate">
                <i class="fas fa-check text-white text-5xl"></i>
            </div>

            <!-- Título -->
            <h1 class="text-4xl font-bold text-gray-800 mb-4">
                Checkout Realizado com Sucesso!
            </h1>
            
            <p class="text-xl text-gray-600 mb-8">
                Obrigado por escolher a <strong><?= htmlspecialchars($companyName) ?></strong>!
            </p>

            <!-- Informações do Pedido -->
            <div class="bg-purple-50 rounded-xl p-6 mb-8 text-left">
                <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-receipt text-purple-600 mr-2"></i>
                    Detalhes do Pedido
                </h2>
                
                <div class="space-y-3">
                    <div class="flex justify-between items-center border-b border-purple-100 pb-2">
                        <span class="text-gray-600">Plano:</span>
                        <span class="font-semibold text-gray-800"><?= htmlspecialchars($checkout['plan_name']) ?></span>
                    </div>
                    <div class="flex justify-between items-center border-b border-purple-100 pb-2">
                        <span class="text-gray-600">Valor:</span>
                        <span class="font-semibold text-gray-800">R$ <?= number_format($checkout['amount'], 2, ',', '.') ?></span>
                    </div>
                    <div class="flex justify-between items-center border-b border-purple-100 pb-2">
                        <span class="text-gray-600">Forma de Pagamento:</span>
                        <span class="font-semibold text-gray-800">
                            <?php
                            echo match($checkout['payment_method']) {
                                'boleto' => '<i class="fas fa-barcode mr-1"></i>Boleto Bancário',
                                'pix' => '<i class="fas fa-qrcode mr-1"></i>PIX',
                                'credit_card' => '<i class="fas fa-credit-card mr-1"></i>Cartão de Crédito',
                                default => 'Boleto'
                            };
                            ?>
                        </span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Status:</span>
                        <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm font-semibold">
                            <i class="fas fa-clock mr-1"></i>Aguardando Pagamento
                        </span>
                    </div>
                </div>
            </div>

            <!-- Próximos Passos -->
            <div class="bg-blue-50 rounded-xl p-6 mb-8 text-left">
                <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-list-ol text-blue-600 mr-2"></i>
                    Próximos Passos
                </h2>
                
                <ol class="space-y-4">
                    <li class="flex items-start">
                        <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold mr-3 flex-shrink-0">1</div>
                        <div>
                            <p class="font-semibold text-gray-800">Verifique seu email</p>
                            <p class="text-sm text-gray-600">Enviamos suas credenciais de acesso para <strong><?= htmlspecialchars($checkout['customer_email']) ?></strong></p>
                        </div>
                    </li>
                    
                    <li class="flex items-start">
                        <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold mr-3 flex-shrink-0">2</div>
                        <div>
                            <p class="font-semibold text-gray-800">Realize o pagamento</p>
                            <p class="text-sm text-gray-600">
                                <?php if ($checkout['payment_method'] === 'boleto'): ?>
                                    O boleto foi enviado por email. Você também pode acessá-lo no painel do cliente.
                                <?php elseif ($checkout['payment_method'] === 'pix'): ?>
                                    O código PIX foi enviado por email. Pagamento é confirmado instantaneamente.
                                <?php else: ?>
                                    Seu pagamento será processado em instantes.
                                <?php endif; ?>
                            </p>
                        </div>
                    </li>
                    
                    <li class="flex items-start">
                        <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold mr-3 flex-shrink-0">3</div>
                        <div>
                            <p class="font-semibold text-gray-800">Acesse o painel do cliente</p>
                            <p class="text-sm text-gray-600">Use as credenciais enviadas por email para fazer login</p>
                        </div>
                    </li>
                    
                    <li class="flex items-start">
                        <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold mr-3 flex-shrink-0">4</div>
                        <div>
                            <p class="font-semibold text-gray-800">Preencha o briefing</p>
                            <p class="text-sm text-gray-600">Após confirmação do pagamento, você receberá um link para preencher o briefing do seu projeto</p>
                        </div>
                    </li>
                    
                    <li class="flex items-start">
                        <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold mr-3 flex-shrink-0">5</div>
                        <div>
                            <p class="font-semibold text-gray-800">Aguarde nossa proposta</p>
                            <p class="text-sm text-gray-600">Nossa IA irá gerar uma proposta personalizada baseada no seu briefing</p>
                        </div>
                    </li>
                </ol>
            </div>

            <!-- Informações Importantes -->
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-8 text-left">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-bold text-yellow-800 mb-1">Importante</h3>
                        <div class="text-sm text-yellow-700 space-y-1">
                            <p>• Verifique sua caixa de spam caso não receba o email em alguns minutos</p>
                            <p>• Guarde suas credenciais em local seguro</p>
                            <p>• O projeto será ativado automaticamente após confirmação do pagamento</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Botões de Ação -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="login_cliente.php" 
                   class="bg-gradient-to-r from-purple-600 to-indigo-600 text-white px-8 py-4 rounded-lg font-bold text-lg hover:from-purple-700 hover:to-indigo-700 transition shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 duration-200 flex items-center justify-center">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Acessar Painel do Cliente
                </a>
                
                <a href="mailto:contato@3pixeldesign.com.br" 
                   class="bg-white text-purple-600 border-2 border-purple-600 px-8 py-4 rounded-lg font-bold text-lg hover:bg-purple-50 transition flex items-center justify-center">
                    <i class="fas fa-envelope mr-2"></i>
                    Falar com Suporte
                </a>
            </div>

            <!-- Informações de Contato -->
            <div class="mt-8 pt-8 border-t border-gray-200">
                <p class="text-gray-600 mb-3">Precisa de ajuda? Entre em contato:</p>
                <div class="flex flex-wrap justify-center gap-6 text-sm text-gray-600">
                    <a href="mailto:contato@3pixeldesign.com.br" class="hover:text-purple-600 transition">
                        <i class="fas fa-envelope mr-1"></i>contato@3pixeldesign.com.br
                    </a>
                    <a href="tel:+5511999999999" class="hover:text-purple-600 transition">
                        <i class="fas fa-phone mr-1"></i>(11) 99999-9999
                    </a>
                    <a href="https://wa.me/5511999999999" target="_blank" class="hover:text-purple-600 transition">
                        <i class="fab fa-whatsapp mr-1"></i>WhatsApp
                    </a>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-8 text-white text-sm">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($companyName) ?>. Todos os direitos reservados.</p>
        </div>
    </div>

    <script>
        // Confetti animation (opcional)
        console.log('🎉 Checkout realizado com sucesso!');
    </script>
</body>
</html>

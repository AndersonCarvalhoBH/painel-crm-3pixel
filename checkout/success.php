<?php
/**
 * Página de Sucesso do Checkout
 */

session_start();
require_once __DIR__ . '/../config/database.php';

$sessionToken = $_GET['session'] ?? '';

if (empty($sessionToken)) {
    header('Location: ../login.php');
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Buscar sessão de checkout
    $stmt = $pdo->prepare("
        SELECT cs.*, p.name as plan_name, p.price, p.billing_cycle
        FROM checkout_sessions cs
        JOIN plans p ON cs.plan_id = p.id
        WHERE cs.session_token = ?
    ");
    $stmt->execute([$sessionToken]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        throw new Exception('Sessão não encontrada');
    }
    
    $clientData = json_decode($session['client_data'], true);
    
} catch (Exception $e) {
    die('Erro: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Concluído | 3 Pixel Design</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    
    <div class="min-h-screen flex items-center justify-center px-4">
        <div class="max-w-2xl w-full">
            
            <!-- Card de Sucesso -->
            <div class="bg-white rounded-lg shadow-xl p-8 text-center">
                
                <!-- Ícone de Sucesso -->
                <div class="mb-6">
                    <div class="mx-auto w-20 h-20 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-check text-4xl text-green-600"></i>
                    </div>
                </div>
                
                <!-- Título -->
                <h1 class="text-3xl font-bold text-gray-900 mb-4">
                    <?php if ($session['payment_status'] === 'completed'): ?>
                        Pagamento Confirmado!
                    <?php else: ?>
                        Pedido Recebido!
                    <?php endif; ?>
                </h1>
                
                <!-- Mensagem -->
                <p class="text-gray-600 mb-8">
                    <?php if ($session['payment_status'] === 'completed'): ?>
                        Seu pagamento foi confirmado com sucesso e sua conta já está ativa!
                    <?php elseif ($session['payment_method'] === 'pix'): ?>
                        Aguardando confirmação do pagamento via PIX. Você receberá um e-mail assim que o pagamento for confirmado.
                    <?php elseif ($session['payment_method'] === 'boleto'): ?>
                        Aguardando confirmação do pagamento do boleto. Você receberá um e-mail assim que o pagamento for confirmado.
                    <?php else: ?>
                        Seu pedido foi recebido e está sendo processado.
                    <?php endif; ?>
                </p>
                
                <!-- Detalhes do Pedido -->
                <div class="bg-gray-50 rounded-lg p-6 mb-8 text-left">
                    <h2 class="font-semibold text-gray-900 mb-4">Detalhes do Pedido</h2>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Plano:</span>
                            <span class="font-medium text-gray-900"><?= htmlspecialchars($session['plan_name']) ?></span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-600">Valor:</span>
                            <span class="font-medium text-gray-900">
                                R$ <?= number_format($session['price'], 2, ',', '.') ?>/<?= $session['billing_cycle'] === 'monthly' ? 'mês' : 'ano' ?>
                            </span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-600">Nome:</span>
                            <span class="font-medium text-gray-900"><?= htmlspecialchars($clientData['name']) ?></span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-600">E-mail:</span>
                            <span class="font-medium text-gray-900"><?= htmlspecialchars($clientData['email']) ?></span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-600">Método de Pagamento:</span>
                            <span class="font-medium text-gray-900">
                                <?php
                                $methods = [
                                    'pix' => 'PIX',
                                    'credit_card' => 'Cartão de Crédito',
                                    'boleto' => 'Boleto'
                                ];
                                echo $methods[$session['payment_method']] ?? $session['payment_method'];
                                ?>
                            </span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-600">Status:</span>
                            <span class="font-medium">
                                <?php if ($session['payment_status'] === 'completed'): ?>
                                    <span class="text-green-600">✓ Confirmado</span>
                                <?php else: ?>
                                    <span class="text-yellow-600">⏳ Aguardando Pagamento</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Próximos Passos -->
                <div class="bg-blue-50 rounded-lg p-6 mb-8 text-left">
                    <h2 class="font-semibold text-blue-900 mb-4">
                        <i class="fas fa-info-circle mr-2"></i>
                        Próximos Passos
                    </h2>
                    
                    <ol class="space-y-3 text-blue-900">
                        <?php if ($session['payment_status'] === 'completed'): ?>
                            <li class="flex items-start">
                                <span class="font-bold mr-2">1.</span>
                                <span>Verifique seu e-mail (<?= htmlspecialchars($clientData['email']) ?>) para acessar suas credenciais</span>
                            </li>
                            <li class="flex items-start">
                                <span class="font-bold mr-2">2.</span>
                                <span>Acesse o painel e altere sua senha</span>
                            </li>
                            <li class="flex items-start">
                                <span class="font-bold mr-2">3.</span>
                                <span>Complete seu perfil e comece a usar!</span>
                            </li>
                        <?php else: ?>
                            <li class="flex items-start">
                                <span class="font-bold mr-2">1.</span>
                                <span>Complete o pagamento <?= $session['payment_method'] === 'pix' ? 'via PIX' : ($session['payment_method'] === 'boleto' ? 'do boleto' : '') ?></span>
                            </li>
                            <li class="flex items-start">
                                <span class="font-bold mr-2">2.</span>
                                <span>Aguarde a confirmação por e-mail (geralmente em até 5 minutos)</span>
                            </li>
                            <li class="flex items-start">
                                <span class="font-bold mr-2">3.</span>
                                <span>Acesse o painel com as credenciais enviadas por e-mail</span>
                            </li>
                        <?php endif; ?>
                    </ol>
                </div>
                
                <!-- Botões -->
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <?php if ($session['payment_status'] === 'completed'): ?>
                        <a href="../login.php" 
                           class="bg-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Acessar Painel
                        </a>
                    <?php else: ?>
                        <button onclick="window.location.reload()" 
                                class="bg-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                            <i class="fas fa-sync-alt mr-2"></i>
                            Verificar Status
                        </button>
                    <?php endif; ?>
                    
                    <a href="mailto:contato@3pixeldesign.com.br" 
                       class="bg-gray-200 text-gray-700 px-8 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                        <i class="fas fa-envelope mr-2"></i>
                        Precisa de Ajuda?
                    </a>
                </div>
                
            </div>
            
            <!-- Footer -->
            <p class="text-center text-gray-600 text-sm mt-8">
                © <?= date('Y') ?> 3 Pixel Design. Todos os direitos reservados.
            </p>
            
        </div>
    </div>
    
    <?php if ($session['payment_status'] !== 'completed'): ?>
    <!-- Auto-refresh a cada 30 segundos para verificar status -->
    <script>
        setTimeout(() => {
            window.location.reload();
        }, 30000);
    </script>
    <?php endif; ?>
    
</body>
</html>

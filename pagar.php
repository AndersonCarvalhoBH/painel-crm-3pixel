<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Página Pública de Pagamento - Cobranças Avulsas
 * URL: https://painel.3pixeldesign.com.br/pagar.php?id=CHARGE_ID
 */

require_once __DIR__ . '/config/database.php';

// Obter ID da cobrança
$chargeId = $_GET['id'] ?? '';

if (empty($chargeId)) {
    die('Cobrança não encontrada');
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Buscar cobrança
    $stmt = $pdo->prepare("SELECT * FROM charges_view WHERE id = ?");
    $stmt->execute([$chargeId]);
    $charge = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$charge) {
        die('Cobrança não encontrada');
    }
    
    // Buscar itens
    $stmt = $pdo->prepare("SELECT * FROM charge_items WHERE charge_id = ? ORDER BY sort_order");
    $stmt->execute([$chargeId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Carregar configurações da empresa
    $appSettings = [];
    $stmt = $pdo->query("SELECT `key`, `value` FROM app_settings");
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
        $appSettings[$row['key']] = $row['value'];
    }
    
    $companyLogo = $appSettings['company_logo'] ?? '';
    $companyName = $appSettings['company_name'] ?? '3 Pixel Design';
    
} catch (Exception $e) {
    die('Erro ao carregar cobrança: ' . $e->getMessage());
}

// Se já foi paga, mostrar mensagem
if ($charge['status'] === 'paid') {
    $isPaid = true;
} else {
    $isPaid = false;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento - <?= htmlspecialchars($charge['description']) ?> | <?= htmlspecialchars($companyName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="bg-gray-50">
    
    <!-- Header -->
    <header class="bg-white border-b border-gray-200 py-4">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-center">
                <?php if(!empty($companyLogo)): ?>
                    <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>" class="h-10">
                <?php else: ?>
                    <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($companyName) ?></h1>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="container mx-auto px-4 py-8 max-w-4xl">
        
        <?php if ($isPaid): ?>
            <!-- Cobrança Paga -->
            <div class="bg-white rounded-2xl shadow-lg p-8 text-center">
                <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check-circle text-green-600 text-4xl"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-900 mb-2">Pagamento Confirmado!</h2>
                <p class="text-gray-600 mb-6">Esta cobrança já foi paga em <?= date('d/m/Y', strtotime($charge['paid_at'])) ?></p>
                
                <div class="bg-gray-50 rounded-lg p-6 mb-6">
                    <div class="text-sm text-gray-500 mb-1">Valor Pago</div>
                    <div class="text-3xl font-bold text-green-600">
                        R$ <?= number_format($charge['paid_value'] ?? $charge['total_amount'], 2, ',', '.') ?>
                    </div>
                </div>
                
                <?php if (!empty($charge['asaas_invoice_url'])): ?>
                    <a href="<?= htmlspecialchars($charge['asaas_invoice_url']) ?>" target="_blank" 
                       class="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-file-invoice mr-2"></i>
                        Ver Comprovante
                    </a>
                <?php endif; ?>
            </div>
            
        <?php else: ?>
            <!-- Detalhes da Cobrança -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Coluna Principal -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- Informações da Cobrança -->
                    <div class="bg-white rounded-2xl shadow-lg p-6">
                        <h2 class="text-2xl font-bold text-gray-900 mb-4">Detalhes da Cobrança</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <div class="text-sm text-gray-500 mb-1">Descrição</div>
                                <div class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($charge['description']) ?></div>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <div class="text-sm text-gray-500 mb-1">Cliente</div>
                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($charge['customer_name']) ?></div>
                                </div>
                                <div>
                                    <div class="text-sm text-gray-500 mb-1">Vencimento</div>
                                    <div class="font-medium text-gray-900">
                                        <?php
                                        $dueDate = new DateTime($charge['due_date']);
                                        echo $dueDate->format('d/m/Y');
                                        
                                        $today = new DateTime();
                                        $diff = $today->diff($dueDate);
                                        
                                        if ($charge['status'] === 'overdue') {
                                            echo ' <span class="text-red-600 text-sm">(Vencido)</span>';
                                        } elseif ($diff->days <= 3 && $dueDate > $today) {
                                            echo ' <span class="text-yellow-600 text-sm">(Vence em ' . $diff->days . ' dias)</span>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Itens -->
                    <div class="bg-white rounded-2xl shadow-lg p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">Itens da Cobrança</h3>
                        <div class="space-y-3">
                            <?php foreach ($items as $item): ?>
                                <div class="flex justify-between items-start pb-3 border-b border-gray-100 last:border-0">
                                    <div class="flex-1">
                                        <div class="font-medium text-gray-900"><?= htmlspecialchars($item['description']) ?></div>
                                        <div class="text-sm text-gray-500">
                                            <?= number_format($item['quantity'], 2, ',', '.') ?> x 
                                            R$ <?= number_format($item['unit_price'], 2, ',', '.') ?>
                                        </div>
                                    </div>
                                    <div class="font-semibold text-gray-900">
                                        R$ <?= number_format($item['total_price'], 2, ',', '.') ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Formas de Pagamento -->
                    <?php if (!empty($charge['asaas_payment_id'])): ?>
                        <div class="bg-white rounded-2xl shadow-lg p-6">
                            <h3 class="text-lg font-bold text-gray-900 mb-4">Formas de Pagamento</h3>
                            
                            <div class="space-y-3">
                                <?php if (!empty($charge['asaas_invoice_url'])): ?>
                                    <a href="<?= htmlspecialchars($charge['asaas_invoice_url']) ?>" target="_blank"
                                       class="flex items-center justify-between p-4 border-2 border-gray-200 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition">
                                        <div class="flex items-center">
                                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                                                <i class="fas fa-barcode text-blue-600 text-xl"></i>
                                            </div>
                                            <div>
                                                <div class="font-semibold text-gray-900">Boleto Bancário</div>
                                                <div class="text-sm text-gray-500">Pague em qualquer banco</div>
                                            </div>
                                        </div>
                                        <i class="fas fa-chevron-right text-gray-400"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <a href="<?= htmlspecialchars($charge['asaas_invoice_url']) ?>" target="_blank"
                                   class="flex items-center justify-between p-4 border-2 border-gray-200 rounded-lg hover:border-green-500 hover:bg-green-50 transition">
                                    <div class="flex items-center">
                                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                                            <i class="fas fa-qrcode text-green-600 text-xl"></i>
                                        </div>
                                        <div>
                                            <div class="font-semibold text-gray-900">PIX</div>
                                            <div class="text-sm text-gray-500">Pagamento instantâneo</div>
                                        </div>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400"></i>
                                </a>
                                
                                <a href="<?= htmlspecialchars($charge['asaas_invoice_url']) ?>" target="_blank"
                                   class="flex items-center justify-between p-4 border-2 border-gray-200 rounded-lg hover:border-purple-500 hover:bg-purple-50 transition">
                                    <div class="flex items-center">
                                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                                            <i class="fas fa-credit-card text-purple-600 text-xl"></i>
                                        </div>
                                        <div>
                                            <div class="font-semibold text-gray-900">Cartão de Crédito</div>
                                            <div class="text-sm text-gray-500">Parcelamento disponível</div>
                                        </div>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400"></i>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Sidebar - Resumo -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-2xl shadow-lg p-6 sticky top-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">Resumo</h3>
                        
                        <div class="space-y-3 mb-6">
                            <div class="flex justify-between text-gray-600">
                                <span>Subtotal</span>
                                <span>R$ <?= number_format($charge['total_amount'], 2, ',', '.') ?></span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>Taxas</span>
                                <span>R$ 0,00</span>
                            </div>
                            <div class="border-t border-gray-200 pt-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-lg font-bold text-gray-900">Total</span>
                                    <span class="text-2xl font-bold text-blue-600">
                                        R$ <?= number_format($charge['total_amount'], 2, ',', '.') ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($charge['status'] === 'overdue'): ?>
                            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                                <div class="flex items-start">
                                    <i class="fas fa-exclamation-triangle text-red-600 mt-1 mr-2"></i>
                                    <div class="text-sm text-red-800">
                                        <div class="font-semibold">Cobrança Vencida</div>
                                        <div>Esta cobrança está vencida desde <?= date('d/m/Y', strtotime($charge['due_date'])) ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($charge['asaas_invoice_url'])): ?>
                            <a href="<?= htmlspecialchars($charge['asaas_invoice_url']) ?>" target="_blank"
                               class="block w-full px-6 py-4 bg-blue-600 text-white text-center rounded-lg hover:bg-blue-700 transition font-semibold text-lg">
                                <i class="fas fa-credit-card mr-2"></i>
                                Pagar Agora
                            </a>
                        <?php endif; ?>
                        
                        <div class="mt-4 text-center text-sm text-gray-500">
                            <i class="fas fa-lock mr-1"></i>
                            Pagamento seguro via Asaas
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
    </div>
    
    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 py-6 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p class="text-gray-600 text-sm">
                © <?= date('Y') ?> <?= htmlspecialchars($companyName) ?>. Todos os direitos reservados.
            </p>
            <p class="text-gray-500 text-xs mt-2">
                Dúvidas? Entre em contato conosco.
            </p>
        </div>
    </footer>
    
</body>
</html>

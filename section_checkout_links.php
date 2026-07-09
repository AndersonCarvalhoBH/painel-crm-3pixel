<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Seção de Links de Checkout por Plano
 * Exibe links únicos para cada plano ativo
 */

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Buscar todos os planos ativos
    $stmt = $pdo->query("
        SELECT p.*, 
               COUNT(DISTINCT pr.id) as total_projects,
               COUNT(DISTINCT c.id) as total_checkouts
        FROM plans p
        LEFT JOIN projects pr ON pr.plan_id = p.id
        LEFT JOIN checkouts c ON c.plan_id = p.id
        WHERE p.active = 1
        GROUP BY p.id
        ORDER BY p.monthly_value ASC
    ");
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Buscar estatísticas de checkouts
    $stmt = $pdo->query("
        SELECT 
            plan_id,
            COUNT(*) as total,
            SUM(CASE WHEN payment_status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(amount) as total_revenue
        FROM checkouts
        GROUP BY plan_id
    ");
    $checkoutStats = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $checkoutStats[$row['plan_id']] = $row;
    }
    
} catch (Exception $e) {
    $plans = [];
    $checkoutStats = [];
}

// URL base do site
$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
?>

<div class="bg-white rounded-lg shadow-lg p-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-shopping-cart text-green-600 mr-2"></i>
                Links de Checkout por Plano
            </h2>
            <p class="text-sm text-gray-600 mt-1">Compartilhe estes links para vender seus planos diretamente</p>
        </div>
    </div>

    <?php if (empty($plans)): ?>
        <div class="text-center py-12">
            <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
            <p class="text-gray-500 text-lg mb-4">Nenhum plano ativo encontrado</p>
            <a href="#" onclick="loadSection('planos'); return false;" class="text-blue-600 hover:text-blue-700 font-semibold">
                <i class="fas fa-plus mr-2"></i>Criar Primeiro Plano
            </a>
        </div>
    <?php else: ?>
        
        <!-- Resumo -->
        <div class="grid md:grid-cols-4 gap-4 mb-6">
            <div class="bg-green-50 p-4 rounded-lg">
                <div class="text-2xl font-bold text-green-600"><?= count($plans) ?></div>
                <div class="text-sm text-gray-600">Planos Ativos</div>
            </div>
            <div class="bg-blue-50 p-4 rounded-lg">
                <div class="text-2xl font-bold text-blue-600"><?= array_sum(array_column($checkoutStats, 'total')) ?></div>
                <div class="text-sm text-gray-600">Total de Checkouts</div>
            </div>
            <div class="bg-yellow-50 p-4 rounded-lg">
                <div class="text-2xl font-bold text-yellow-600"><?= array_sum(array_column($checkoutStats, 'pending')) ?></div>
                <div class="text-sm text-gray-600">Pendentes</div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg">
                <div class="text-2xl font-bold text-purple-600">R$ <?= number_format(array_sum(array_column($checkoutStats, 'total_revenue')), 2, ',', '.') ?></div>
                <div class="text-sm text-gray-600">Receita Total</div>
            </div>
        </div>

        <!-- Lista de Planos -->
        <div class="space-y-4">
            <?php foreach ($plans as $plan): ?>
                <?php
                $stats = $checkoutStats[$plan['id']] ?? ['total' => 0, 'approved' => 0, 'pending' => 0, 'total_revenue' => 0];
                $checkoutUrl = $baseUrl . '/checkout.php?plan_id=' . $plan['id'];
                ?>
                
                <div class="border border-gray-200 rounded-lg p-6 hover:shadow-md transition">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-2">
                                <h3 class="text-xl font-bold text-gray-800"><?= htmlspecialchars($plan['name']) ?></h3>
                                <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-semibold">
                                    R$ <?= number_format($plan['monthly_value'] ?? $plan['price'], 2, ',', '.') ?>/mês
                                </span>
                            </div>
                            
                            <?php if (!empty($plan['description'])): ?>
                                <p class="text-sm text-gray-600 mb-3"><?= htmlspecialchars($plan['description']) ?></p>
                            <?php endif; ?>
                            
                            <!-- Estatísticas -->
                            <div class="grid md:grid-cols-4 gap-4 text-sm mb-4">
                                <div class="bg-gray-50 p-3 rounded">
                                    <div class="text-gray-500 text-xs mb-1">Projetos Ativos</div>
                                    <div class="text-lg font-bold text-gray-800"><?= $plan['total_projects'] ?></div>
                                </div>
                                <div class="bg-blue-50 p-3 rounded">
                                    <div class="text-gray-500 text-xs mb-1">Total Checkouts</div>
                                    <div class="text-lg font-bold text-blue-600"><?= $stats['total'] ?></div>
                                </div>
                                <div class="bg-green-50 p-3 rounded">
                                    <div class="text-gray-500 text-xs mb-1">Aprovados</div>
                                    <div class="text-lg font-bold text-green-600"><?= $stats['approved'] ?></div>
                                </div>
                                <div class="bg-purple-50 p-3 rounded">
                                    <div class="text-gray-500 text-xs mb-1">Receita</div>
                                    <div class="text-lg font-bold text-purple-600">R$ <?= number_format($stats['total_revenue'], 2, ',', '.') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Link de Checkout -->
                    <div class="bg-gradient-to-r from-green-50 to-blue-50 p-4 rounded-lg border border-green-200">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-semibold text-gray-700">
                                <i class="fas fa-link mr-2 text-green-600"></i>Link de Checkout
                            </span>
                            <div class="flex gap-2">
                                <button onclick="copyCheckoutLink('<?= $plan['id'] ?>')" class="bg-white hover:bg-gray-50 text-gray-700 px-3 py-1 rounded text-sm font-semibold transition border border-gray-300">
                                    <i class="fas fa-copy mr-1"></i>Copiar
                                </button>
                                <a href="<?= $checkoutUrl ?>" target="_blank" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm font-semibold transition">
                                    <i class="fas fa-external-link-alt mr-1"></i>Abrir
                                </a>
                            </div>
                        </div>
                        <input type="text" 
                               id="checkout-link-<?= $plan['id'] ?>" 
                               value="<?= $checkoutUrl ?>" 
                               readonly 
                               class="w-full px-3 py-2 bg-white border border-gray-300 rounded text-sm font-mono text-gray-700"
                               onclick="this.select()">
                    </div>
                    
                    <!-- QR Code e Compartilhamento -->
                    <div class="mt-4 flex items-center justify-between">
                        <div class="flex gap-2">
                            <button onclick="generateQRCode('<?= $plan['id'] ?>', '<?= addslashes($checkoutUrl) ?>')" 
                                    class="text-gray-600 hover:text-gray-800 text-sm">
                                <i class="fas fa-qrcode mr-1"></i>Gerar QR Code
                            </button>
                            <button onclick="shareCheckout('<?= $plan['id'] ?>', '<?= addslashes($plan['name']) ?>', '<?= addslashes($checkoutUrl) ?>')" 
                                    class="text-gray-600 hover:text-gray-800 text-sm">
                                <i class="fas fa-share-alt mr-1"></i>Compartilhar
                            </button>
                        </div>
                        <a href="#" onclick="loadSection('planos'); return false;" class="text-blue-600 hover:text-blue-700 text-sm">
                            <i class="fas fa-edit mr-1"></i>Editar Plano
                        </a>
                    </div>
                    
                    <!-- QR Code Container (oculto por padrão) -->
                    <div id="qr-container-<?= $plan['id'] ?>" class="hidden mt-4 p-4 bg-white border border-gray-200 rounded text-center">
                        <div id="qr-code-<?= $plan['id'] ?>"></div>
                        <p class="text-xs text-gray-500 mt-2">Escaneie para acessar o checkout</p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Instruções de Uso -->
        <div class="mt-8 p-6 bg-blue-50 rounded-lg border border-blue-200">
            <h3 class="text-lg font-bold text-blue-900 mb-4">
                <i class="fas fa-lightbulb mr-2"></i>Como Usar os Links de Checkout
            </h3>
            
            <div class="space-y-3 text-sm text-blue-800">
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle text-blue-600 mt-1"></i>
                    <div>
                        <strong>WhatsApp:</strong> Envie o link diretamente para seus clientes
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle text-blue-600 mt-1"></i>
                    <div>
                        <strong>Landing Pages:</strong> Adicione botões com os links em suas páginas de vendas
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle text-blue-600 mt-1"></i>
                    <div>
                        <strong>Email Marketing:</strong> Inclua os links em campanhas de email
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle text-blue-600 mt-1"></i>
                    <div>
                        <strong>Redes Sociais:</strong> Compartilhe em posts do Instagram, Facebook, etc.
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle text-blue-600 mt-1"></i>
                    <div>
                        <strong>QR Code:</strong> Imprima em materiais físicos ou apresentações
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>

<!-- QR Code Library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
function copyCheckoutLink(planId) {
    const input = document.getElementById('checkout-link-' + planId);
    input.select();
    input.setSelectionRange(0, 99999);
    
    navigator.clipboard.writeText(input.value).then(() => {
        Swal.fire({
            icon: 'success',
            title: 'Link Copiado!',
            text: 'O link foi copiado para a área de transferência',
            timer: 1500,
            showConfirmButton: false
        });
    }).catch(() => {
        // Fallback para navegadores antigos
        document.execCommand('copy');
        alert('Link copiado para a área de transferência!');
    });
}

function generateQRCode(planId, url) {
    const container = document.getElementById('qr-container-' + planId);
    const qrDiv = document.getElementById('qr-code-' + planId);
    
    // Toggle visibility
    if (!container.classList.contains('hidden')) {
        container.classList.add('hidden');
        return;
    }
    
    // Limpar QR Code anterior
    qrDiv.innerHTML = '';
    
    // Gerar novo QR Code
    new QRCode(qrDiv, {
        text: url,
        width: 200,
        height: 200,
        colorDark: "#000000",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
    
    container.classList.remove('hidden');
}

function shareCheckout(planId, planName, url) {
    const text = `Confira nosso plano ${planName}! Faça sua assinatura agora:`;
    
    if (navigator.share) {
        navigator.share({
            title: planName,
            text: text,
            url: url
        }).catch((error) => console.log('Erro ao compartilhar', error));
    } else {
        // Fallback: copiar link
        copyCheckoutLink(planId);
    }
}
</script>

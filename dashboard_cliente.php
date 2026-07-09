<?php

// Redirecionar para dashboard completo
header('Location: dashboard_cliente_enhanced.php');
exit;

// Arquivo legado. Redirecionamento mantido.
// Credenciais removidas por segurança.
try {
    // $pdo = Database::getInstance()->getConnection(); // Se precisar recuperar no futuro

    
    // Buscar dados do cliente
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$client) {
        session_destroy();
        header('Location: login_cliente.php');
        exit;
    }
    
    // Buscar assinatura atual
    $stmt = $pdo->prepare("
        SELECT s.*, p.name as plan_name, p.description as plan_description, p.price, p.features
        FROM subscriptions s 
        LEFT JOIN plans p ON s.plan_id = p.id 
        WHERE s.client_id = ? 
        ORDER BY s.created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$client['id']]);
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Buscar pagamentos do Asaas
    $payments = [];
    if (!empty($client['asaas_id']) && !empty($apiKey)) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://www.asaas.com/api/v3/payments?customer={$client['asaas_id']}&limit=10");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'access_token: ' . $apiKey,
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $paymentsData = json_decode($response, true);
            $payments = $paymentsData['data'] ?? [];
        }
    }
    
} catch (Exception $e) {
    $error = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minha Conta - 3 Pixel Design</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center">
                        <span class="text-white font-bold text-xl">3P</span>
                    </div>
                    <span class="ml-3 text-xl font-bold text-gray-900">Minha Conta</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-600">
                        <i class="fas fa-user mr-2"></i><?= htmlspecialchars($_SESSION['user_name']) ?>
                    </span>
                    <a href="logout.php" class="text-sm text-red-600 hover:text-red-700">
                        <i class="fas fa-sign-out-alt mr-2"></i>Sair
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Cards de Resumo -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <!-- Status da Conta -->
            <div class="bg-white rounded-xl border border-gray-200 p-6">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">STATUS DA CONTA</p>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php
                            $statusColors = [
                                'active' => 'text-green-600',
                                'overdue' => 'text-red-600',
                                'suspended' => 'text-gray-600'
                            ];
                            $statusLabels = [
                                'active' => 'Ativa',
                                'overdue' => 'Inadimplente',
                                'suspended' => 'Suspensa'
                            ];
                            $statusColor = $statusColors[$client['status']] ?? 'text-gray-600';
                            $statusLabel = $statusLabels[$client['status']] ?? $client['status'];
                            ?>
                            <span class="<?= $statusColor ?>"><?= $statusLabel ?></span>
                        </p>
                    </div>
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-blue-600"></i>
                    </div>
                </div>
            </div>

            <!-- Plano Atual -->
            <div class="bg-white rounded-xl border border-gray-200 p-6">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">PLANO ATUAL</p>
                        <p class="text-2xl font-bold text-gray-900">
                            <?= $subscription ? htmlspecialchars($subscription['plan_name']) : 'Nenhum' ?>
                        </p>
                    </div>
                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-box text-purple-600"></i>
                    </div>
                </div>
                <?php if ($subscription): ?>
                    <p class="text-sm text-gray-600">
                        R$ <?= number_format($subscription['amount'], 2, ',', '.') ?> / <?= $subscription['billing_cycle'] === 'monthly' ? 'mês' : 'ano' ?>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Próximo Vencimento -->
            <div class="bg-white rounded-xl border border-gray-200 p-6">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">PRÓXIMO VENCIMENTO</p>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php
                            if ($subscription && $subscription['next_billing_date']) {
                                echo date('d/m/Y', strtotime($subscription['next_billing_date']));
                            } else {
                                echo '-';
                            }
                            ?>
                        </p>
                    </div>
                    <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar text-yellow-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Meus Dados -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 mb-8">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-user mr-2"></i>Meus Dados
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-600">Nome</p>
                    <p class="text-base font-medium text-gray-900"><?= htmlspecialchars($client['name']) ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Email</p>
                    <p class="text-base font-medium text-gray-900"><?= htmlspecialchars($client['email']) ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">CPF/CNPJ</p>
                    <p class="text-base font-medium text-gray-900"><?= htmlspecialchars($client['cpf_cnpj'] ?? '-') ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Telefone</p>
                    <p class="text-base font-medium text-gray-900"><?= htmlspecialchars($client['mobile_phone'] ?? $client['phone'] ?? '-') ?></p>
                </div>
            </div>
        </div>

        <!-- Histórico de Pagamentos -->
        <div class="bg-white rounded-xl border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-file-invoice-dollar mr-2"></i>Histórico de Pagamentos
            </h2>
            
            <?php if (empty($payments)): ?>
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-inbox text-4xl mb-2"></i>
                    <p>Nenhum pagamento registrado</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Descrição</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Valor</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Vencimento</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($payments as $payment): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="py-4 px-4">
                                        <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($payment['description'] ?? 'Pagamento') ?></p>
                                    </td>
                                    <td class="py-4 px-4">
                                        <p class="text-sm font-medium text-gray-900">R$ <?= number_format($payment['value'], 2, ',', '.') ?></p>
                                    </td>
                                    <td class="py-4 px-4">
                                        <p class="text-sm text-gray-600"><?= date('d/m/Y', strtotime($payment['dueDate'])) ?></p>
                                    </td>
                                    <td class="py-4 px-4">
                                        <?php
                                        $statusColors = [
                                            'RECEIVED' => 'bg-green-100 text-green-700',
                                            'CONFIRMED' => 'bg-green-100 text-green-700',
                                            'PENDING' => 'bg-yellow-100 text-yellow-700',
                                            'OVERDUE' => 'bg-red-100 text-red-700'
                                        ];
                                        $statusLabels = [
                                            'RECEIVED' => 'Pago',
                                            'CONFIRMED' => 'Confirmado',
                                            'PENDING' => 'Pendente',
                                            'OVERDUE' => 'Vencido'
                                        ];
                                        $color = $statusColors[$payment['status']] ?? 'bg-gray-100 text-gray-700';
                                        $label = $statusLabels[$payment['status']] ?? $payment['status'];
                                        ?>
                                        <span class="px-2 py-1 <?= $color ?> rounded-full text-xs font-medium">
                                            <?= $label ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-4">
                                        <?php if (!empty($payment['invoiceUrl'])): ?>
                                            <a href="<?= htmlspecialchars($payment['invoiceUrl']) ?>" target="_blank" 
                                               class="text-blue-600 hover:text-blue-700 mr-2" title="Ver fatura">
                                                <i class="fas fa-file-invoice"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!empty($payment['bankSlipUrl'])): ?>
                                            <a href="<?= htmlspecialchars($payment['bankSlipUrl']) ?>" target="_blank" 
                                               class="text-green-600 hover:text-green-700" title="Ver boleto">
                                                <i class="fas fa-barcode"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

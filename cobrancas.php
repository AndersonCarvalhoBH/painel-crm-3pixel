<?php

// Sistema de cobranças via Asaas
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';

$config = require __DIR__ . '/config/config.php';
$apiKey = $config['asaas']['api_key'] ?? '';

// Ler API Key
$message = '';
$error = '';
$clientId = $_GET['client_id'] ?? null;

// Buscar cliente
$client = null;
if ($clientId) {
    try {
        $pdo = Database::getInstance()->getConnection();
        
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch();
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Deletar cobrança
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_charge') {
    try {
        if (empty($apiKey)) {
            throw new Exception('API Key do Asaas não configurada');
        }
        
        $paymentId = $_POST['payment_id'];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://www.asaas.com/api/v3/payments/' . $paymentId);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'access_token: ' . $apiKey,
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                <i class="fas fa-check-circle mr-2"></i>Cobrança removida com sucesso no Asaas!
            </div>';
        } else {
            $errData = json_decode($response, true);
            $errMessage = $errData['errors'][0]['description'] ?? $response;
            throw new Exception("Erro ao deletar cobrança: $errMessage");
        }
        
    } catch (Exception $e) {
        $error = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
            <i class="fas fa-exclamation-circle mr-2"></i>Erro: ' . htmlspecialchars($e->getMessage()) . '
        </div>';
    }
}

// Criar cobrança
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_charge') {
    try {
        if (empty($apiKey)) {
            throw new Exception('API Key do Asaas não configurada');
        }
        
        if (empty($client['asaas_id'])) {
            throw new Exception('Cliente não possui ID do Asaas. Sincronize o cliente primeiro.');
        }
        
        $chargeData = [
            'customer' => $client['asaas_id'],
            'billingType' => $_POST['billing_type'],
            'value' => floatval($_POST['value']),
            'dueDate' => $_POST['due_date'],
            'description' => $_POST['description'] ?? 'Cobrança',
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://www.asaas.com/api/v3/payments');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($chargeData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'access_token: ' . $apiKey,
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $payment = json_decode($response, true);
            $message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                <i class="fas fa-check-circle mr-2"></i>Cobrança criada com sucesso! ID: ' . htmlspecialchars($payment['id']) . '
            </div>';
        } else {
            throw new Exception("Erro ao criar cobrança: $response");
        }
        
    } catch (Exception $e) {
        $error = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
            <i class="fas fa-exclamation-circle mr-2"></i>Erro: ' . htmlspecialchars($e->getMessage()) . '
        </div>';
    }
}

// Buscar cobranças do cliente
$payments = [];
if ($client && !empty($client['asaas_id']) && !empty($apiKey)) {
    try {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://www.asaas.com/api/v3/payments?customer=' . $client['asaas_id']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'access_token: ' . $apiKey,
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $data = json_decode($response, true);
            $payments = $data['data'] ?? [];
        }
    } catch (Exception $e) {
        // Silenciar erro de busca
    }
}

?>
<?php
$pageTitle = 'Cobrancas - CRM 3 Pixel';
$activeMenu = 'financeiro';
include __DIR__ . '/partials/admin_layout_start.php';
?>
    <div class="p-8">
        <div class="max-w-7xl mx-auto">
            <div class="mb-6">
                <a href="clientes.php" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left mr-2"></i>Voltar para Clientes
                </a>
            </div>

            <?php if (!$client): ?>
                <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-lg">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    Cliente não encontrado. <a href="clientes.php" class="underline">Voltar para lista de clientes</a>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-xl shadow-md p-8 mb-6">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800">
                                <i class="fas fa-dollar-sign mr-3 text-green-600"></i>Cobranças
                            </h1>
                            <p class="text-gray-600 mt-2">Cliente: <strong><?= htmlspecialchars($client['name']) ?></strong></p>
                        </div>
                        
                        <?php if (!empty($client['asaas_id'])): ?>
                            <button onclick="document.getElementById('modalNovaCobranca').classList.remove('hidden')" class="bg-gradient-to-r from-green-500 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-green-600 hover:to-blue-700 transition font-semibold">
                                <i class="fas fa-plus mr-2"></i>Nova Cobrança
                            </button>
                        <?php else: ?>
                            <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-lg text-sm">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                Cliente não sincronizado com Asaas
                            </div>
                        <?php endif; ?>
                    </div>

                    <?= $message ?>
                    <?= $error ?>

                    <!-- Lista de Cobranças -->
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Descrição</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Valor</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vencimento</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($payments)): ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                            <i class="fas fa-inbox text-4xl mb-2"></i>
                                            <p>Nenhuma cobrança encontrada</p>
                                            <p class="text-sm mt-2">Crie uma nova cobrança para este cliente</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($payments as $payment): ?>
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4 text-sm font-mono text-gray-600">
                                                <?= htmlspecialchars(substr($payment['id'], 0, 10)) ?>...
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-900">
                                                <?= htmlspecialchars($payment['description'] ?? 'Cobrança') ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                                                R$ <?= number_format($payment['value'], 2, ',', '.') ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-600">
                                                <?= date('d/m/Y', strtotime($payment['dueDate'])) ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php
                                                $statusColors = [
                                                    'PENDING' => 'bg-yellow-100 text-yellow-800',
                                                    'RECEIVED' => 'bg-green-100 text-green-800',
                                                    'CONFIRMED' => 'bg-blue-100 text-blue-800',
                                                    'OVERDUE' => 'bg-red-100 text-red-800',
                                                ];
                                                $statusColor = $statusColors[$payment['status']] ?? 'bg-gray-100 text-gray-800';
                                                ?>
                                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $statusColor ?>">
                                                    <?= htmlspecialchars($payment['status']) ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-600">
                                                <?php
                                                $billingTypes = [
                                                    'BOLETO' => 'Boleto',
                                                    'CREDIT_CARD' => 'Cartão',
                                                    'PIX' => 'PIX',
                                                ];
                                                echo $billingTypes[$payment['billingType']] ?? $payment['billingType'];
                                                ?>
                                            </td>
                                            <td class="px-6 py-4 flex items-center space-x-2">
                                                <?php if (!empty($payment['invoiceUrl'])): ?>
                                                    <a href="<?= htmlspecialchars($payment['invoiceUrl']) ?>" target="_blank" class="text-blue-600 hover:text-blue-800" title="Ver Fatura">
                                                        <i class="fas fa-file-invoice"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($payment['status'] !== 'RECEIVED' && $payment['status'] !== 'CONFIRMED'): ?>
                                                    <form method="POST" class="inline" onsubmit="return confirm('ATENÇÃO: Deseja realmente deletar esta cobrança no Asaas?')">
                                                        <input type="hidden" name="action" value="delete_charge">
                                                        <input type="hidden" name="payment_id" value="<?= htmlspecialchars($payment['id']) ?>">
                                                        <button type="submit" class="text-red-600 hover:text-red-800" title="Deletar Cobrança">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Nova Cobrança -->
    <div id="modalNovaCobranca" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full p-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-plus-circle mr-2 text-green-600"></i>Nova Cobrança
                </h2>
                <button onclick="document.getElementById('modalNovaCobranca').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="create_charge">
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Descrição *</label>
                        <input type="text" name="description" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Ex: Mensalidade Janeiro/2026">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Valor (R$) *</label>
                        <input type="number" name="value" step="0.01" min="0.01" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="0.00">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Vencimento *</label>
                        <input type="date" name="due_date" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Forma de Pagamento *</label>
                        <select name="billing_type" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="BOLETO">Boleto Bancário</option>
                            <option value="CREDIT_CARD">Cartão de Crédito</option>
                            <option value="PIX">PIX</option>
                        </select>
                    </div>
                </div>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-sm">
                    <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                    A cobrança será criada no Asaas e o cliente receberá notificação por e-mail
                </div>
                
                <div class="flex space-x-4 pt-4">
                    <button type="submit" class="flex-1 bg-gradient-to-r from-green-500 to-blue-600 text-white font-semibold py-3 rounded-lg hover:from-green-600 hover:to-blue-700 transition">
                        <i class="fas fa-check mr-2"></i>Criar Cobrança
                    </button>
                    <button type="button" onclick="document.getElementById('modalNovaCobranca').classList.add('hidden')" class="flex-1 bg-gray-200 text-gray-700 font-semibold py-3 rounded-lg hover:bg-gray-300 transition">
                        <i class="fas fa-times mr-2"></i>Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

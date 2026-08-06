<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/automation_helper.php';

$config = require __DIR__ . '/config/config.php';
$apiKey = $config['asaas']['api_key'] ?? '';
$baseUrl = $config['asaas']['base_url'] ?? 'https://www.asaas.com/api/v3';

$result = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($apiKey)) {
    try {
        $pdo = Database::getInstance()->getConnection();

        $imported = 0;
        $updated = 0;
        $offset = 0;
        $limit = 100;
        $hasMore = true;

        while ($hasMore) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "$baseUrl/customers?limit=$limit&offset=$offset");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'access_token: ' . $apiKey,
                'Content-Type: application/json'
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200) {
                throw new Exception("Asaas API error (HTTP $httpCode): $response");
            }

            $data = json_decode($response, true);
            if (!isset($data['data']) || empty($data['data'])) {
                $hasMore = false;
                break;
            }

            foreach ($data['data'] as $customer) {
                $stmt = $pdo->prepare("SELECT id, user_id FROM clients WHERE asaas_id = ?");
                $stmt->execute([$customer['id']]);
                $exists = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($exists) {
                    $stmt = $pdo->prepare("
                        UPDATE clients SET 
                            name = ?, email = ?, cpf_cnpj = ?, phone = ?, 
                            mobile_phone = ?, address = ?, city = ?, state = ?, 
                            postal_code = ?, status = ?, asaas_customer_id = ?, updated_at = NOW()
                        WHERE asaas_id = ?
                    ");

                    $stmt->execute([
                        $customer['name'],
                        $customer['email'] ?? null,
                        $customer['cpfCnpj'] ?? null,
                        $customer['phone'] ?? null,
                        $customer['mobilePhone'] ?? null,
                        $customer['address'] ?? null,
                        $customer['city'] ?? null,
                        $customer['state'] ?? null,
                        $customer['postalCode'] ?? null,
                        strtolower($customer['status'] ?? 'active'),
                        $customer['id'],
                        $customer['id']
                    ]);

                    $updated++;

                    ensureClientLogin($pdo, [
                        'id' => $exists['id'],
                        'user_id' => $exists['user_id'],
                        'name' => $customer['name'],
                        'email' => $customer['email'] ?? null,
                        'cpf_cnpj' => $customer['cpfCnpj'] ?? null,
                    ]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO clients (
                            asaas_id, asaas_customer_id, name, email, cpf_cnpj, phone, mobile_phone,
                            address, city, state, postal_code, status, origin
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'asaas')
                    ");

                    $stmt->execute([
                        $customer['id'],
                        $customer['id'],
                        $customer['name'],
                        $customer['email'] ?? null,
                        $customer['cpfCnpj'] ?? null,
                        $customer['phone'] ?? null,
                        $customer['mobilePhone'] ?? null,
                        $customer['address'] ?? null,
                        $customer['city'] ?? null,
                        $customer['state'] ?? null,
                        $customer['postalCode'] ?? null,
                        strtolower($customer['status'] ?? 'active')
                    ]);

                    $imported++;

                    $clientId = $pdo->lastInsertId();
                    ensureClientLogin($pdo, [
                        'id' => $clientId,
                        'user_id' => null,
                        'name' => $customer['name'],
                        'email' => $customer['email'] ?? null,
                        'cpf_cnpj' => $customer['cpfCnpj'] ?? null,
                    ]);
                }
            }

            if (empty($data['hasMore'])) {
                $hasMore = false;
            } else {
                $offset += $limit;
            }
        }

        $result = [
            'success' => true,
            'imported' => $imported,
            'updated' => $updated,
            'total' => $imported + $updated
        ];

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

function ensureClientLogin($pdo, $client) {
    if (empty($client['email'])) {
        return;
    }

    if (!empty($client['user_id'])) {
        return;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$client['email']]);
    $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingUser) {
        $stmt = $pdo->prepare("UPDATE clients SET user_id = ? WHERE id = ?");
        $stmt->execute([$existingUser['id'], $client['id']]);
        return;
    }

    // Senha inicial aleatória (não é mais comunicada por e-mail — o cliente define a
    // própria senha pelo link de "Boas-vindas" abaixo, igual ao fluxo de "Esqueci a senha").
    $defaultPassword = bin2hex(random_bytes(16));
    $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password, role, status, must_change_password, created_at, updated_at)
        VALUES (?, ?, ?, 'client', 'active', 1, NOW(), NOW())
    ");
    $stmt->execute([
        $client['name'],
        $client['email'],
        $hashedPassword
    ]);

    $userId = $pdo->lastInsertId();
    $stmt = $pdo->prepare("UPDATE clients SET user_id = ? WHERE id = ?");
    $stmt->execute([$userId, $client['id']]);

    // Dispara o e-mail de boas-vindas com um link de "defina sua senha" (mesmo mecanismo
    // de token usado por forgot_password_cliente.php/reset_password_cliente.php) — nunca
    // enviamos senha nenhuma por e-mail.
    try {
        $resetToken = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
        $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?")
            ->execute([$resetToken, $expires, $userId]);

        global $config;
        $baseUrl = rtrim($config['app']['url'] ?? 'https://painel.3pixeldesign.com.br', '/');

        if (function_exists('triggerAutomation')) {
            triggerAutomation('client.welcome', [
                'client' => ['id' => $client['id'], 'name' => $client['name'], 'email' => $client['email']],
                'email' => $client['email'],
                'set_password_link' => $baseUrl . '/reset_password_cliente.php?token=' . $resetToken,
                'login_url' => $baseUrl . '/login_cliente.php'
            ]);
        }
    } catch (Throwable $e) {
        // Nao bloquear a sincronizacao por falha no envio do e-mail de boas-vindas.
    }
}
?>
<?php
$pageTitle = 'Sincronizar Asaas - CRM 3 Pixel';
$activeMenu = 'integracoes';
include __DIR__ . '/partials/admin_layout_start.php';
?>
    <div class="p-8">
        <div class="max-w-4xl mx-auto">
        <div class="mb-6">
            <a href="admin.php?section=integracoes" class="text-blue-600 hover:text-blue-800">
                <i class="fas fa-arrow-left mr-2"></i>Voltar ao Dashboard
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-md p-8">
            <div class="mb-6">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-sync-alt mr-3 text-blue-600"></i>Sincronizar Clientes do Asaas
                </h1>
                <p class="text-gray-600">Importar todos os clientes do Asaas para o sistema</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <strong>Erro:</strong> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($result['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                    <i class="fas fa-check-circle mr-2"></i>
                    <strong>Sincronizacao concluida com sucesso!</strong>
                </div>

                <div class="grid grid-cols-3 gap-4 mb-6">
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-center">
                        <div class="text-3xl font-bold text-blue-600"><?= $result['imported'] ?></div>
                        <div class="text-sm text-gray-600 mt-1">Novos Clientes</div>
                    </div>
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4 text-center">
                        <div class="text-3xl font-bold text-green-600"><?= $result['updated'] ?></div>
                        <div class="text-sm text-gray-600 mt-1">Atualizados</div>
                    </div>
                    <div class="bg-purple-50 border border-purple-200 rounded-lg p-4 text-center">
                        <div class="text-3xl font-bold text-purple-600"><?= $result['total'] ?></div>
                        <div class="text-sm text-gray-600 mt-1">Total Processados</div>
                    </div>
                </div>

                <div class="flex space-x-4">
                    <a href="admin.php" class="flex-1 bg-blue-500 text-white font-semibold py-3 rounded-lg hover:bg-blue-600 transition text-center">
                        <i class="fas fa-chart-line mr-2"></i>Ver Dashboard
                    </a>
                    <a href="clientes.php" class="flex-1 bg-green-500 text-white font-semibold py-3 rounded-lg hover:bg-green-600 transition text-center">
                        <i class="fas fa-users mr-2"></i>Ver Clientes
                    </a>
                </div>
            <?php else: ?>
                <form method="POST">
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition font-medium">
                        <i class="fas fa-sync-alt mr-2"></i>Iniciar Sincronizacao
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    </div>
<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>




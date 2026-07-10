<?php

// Configuração da API Key do Asaas
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$envFile = __DIR__ . '/.env';
$message = '';

// Salvar API Key e Token do Webhook
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $apiKey = trim($_POST['api_key'] ?? '');
    $webhookToken = trim($_POST['webhook_token'] ?? '');

    $envContent = file_exists($envFile) ? file_get_contents($envFile) : '';

    if (!empty($apiKey)) {
        // Atualizar ou adicionar a API Key
        if (strpos($envContent, 'ASAAS_API_KEY=') !== false) {
            $envContent = preg_replace('/ASAAS_API_KEY=.*/', 'ASAAS_API_KEY=' . $apiKey, $envContent);
        } else {
            $envContent .= "\nASAAS_API_KEY=" . $apiKey;
        }
    }

    if (!empty($webhookToken)) {
        if (strpos($envContent, 'ASAAS_WEBHOOK_TOKEN=') !== false) {
            $envContent = preg_replace('/ASAAS_WEBHOOK_TOKEN=.*/', 'ASAAS_WEBHOOK_TOKEN=' . $webhookToken, $envContent);
        } else {
            $envContent .= "\nASAAS_WEBHOOK_TOKEN=" . $webhookToken;
        }
    }

    if (!empty($apiKey) || !empty($webhookToken)) {
        file_put_contents($envFile, $envContent);
        $message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
            <i class="fas fa-check-circle mr-2"></i>Configuração salva com sucesso!
        </div>';
    }
}

// Ler valores atuais
$currentApiKey = '';
$currentWebhookToken = '';
if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (preg_match('/ASAAS_API_KEY=(.*)/', $envContent, $matches)) {
        $currentApiKey = trim($matches[1]);
    }
    if (preg_match('/ASAAS_WEBHOOK_TOKEN=(.*)/', $envContent, $matches)) {
        $currentWebhookToken = trim($matches[1]);
    }
}
$webhookUrl = rtrim($_SERVER['REQUEST_SCHEME'] ?? 'https', '/') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . '/webhook_asaas.php';

?>
<?php
$pageTitle = 'Configuracao Asaas - CRM 3 Pixel';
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
                    <i class="fas fa-key mr-3 text-blue-600"></i>Configuração Asaas
                </h1>
                <p class="text-gray-600">Configure sua API Key do Asaas para habilitar a integração</p>
            </div>

            <?= $message ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label for="api_key" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-2"></i>API Key do Asaas
                    </label>
                    <input 
                        type="text" 
                        id="api_key" 
                        name="api_key" 
                        value="<?= htmlspecialchars($currentApiKey) ?>"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="Cole sua API Key aqui"
                        required
                    >
                    <p class="text-sm text-gray-500 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        Obtenha sua API Key em: <a href="https://www.asaas.com/config/api" target="_blank" class="text-blue-600 hover:underline">https://www.asaas.com/config/api</a>
                    </p>
                </div>

                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <h3 class="font-semibold text-blue-800 mb-2">
                        <i class="fas fa-lightbulb mr-2"></i>Como obter sua API Key:
                    </h3>
                    <ol class="list-decimal list-inside space-y-1 text-sm text-gray-700">
                        <li>Acesse sua conta no Asaas</li>
                        <li>Vá em Configurações → Integrações → API</li>
                        <li>Copie sua API Key (Production ou Sandbox)</li>
                        <li>Cole no campo acima e salve</li>
                    </ol>
                </div>

                <div class="border-t border-gray-200 pt-6">
                    <label for="webhook_token" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-shield-alt mr-2"></i>Token de Autenticação do Webhook
                    </label>
                    <input
                        type="text"
                        id="webhook_token"
                        name="webhook_token"
                        value="<?= htmlspecialchars($currentWebhookToken) ?>"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="Cole aqui o mesmo token configurado no webhook do Asaas"
                    >
                    <p class="text-sm text-gray-500 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        Esse token precisa ser o <strong>mesmo</strong> cadastrado no Asaas (Configurações → Integrações → Webhooks → Token de autenticação). Ele é enviado pelo Asaas no header <code>asaas-access-token</code> e é conferido pelo <code>webhook_asaas.php</code> antes de processar qualquer evento.
                    </p>
                </div>

                <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-2 text-sm">
                        <i class="fas fa-link mr-2"></i>URL do Webhook (cole no painel do Asaas)
                    </h3>
                    <code class="block bg-white border border-gray-200 rounded px-3 py-2 text-sm text-gray-700 break-all"><?= htmlspecialchars($webhookUrl) ?></code>
                </div>

                <div class="flex space-x-4">
                    <button 
                        type="submit"
                        class="flex-1 bg-gradient-to-r from-blue-500 to-purple-600 text-white font-semibold py-3 rounded-lg hover:from-blue-600 hover:to-purple-700 transition"
                    >
                        <i class="fas fa-save mr-2"></i>Salvar Configuração
                    </button>
                    
                    <?php if (!empty($currentApiKey)): ?>
                        <a 
                            href="sync_asaas.php"
                            class="flex-1 bg-green-500 text-white font-semibold py-3 rounded-lg hover:bg-green-600 transition text-center"
                        >
                            <i class="fas fa-sync-alt mr-2"></i>Sincronizar Clientes
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (!empty($currentApiKey)): ?>
                <div class="mt-8 pt-6 border-t border-gray-200">
                    <h3 class="font-semibold text-gray-800 mb-4">
                        <i class="fas fa-check-circle text-green-600 mr-2"></i>API Key Configurada
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <a href="sync_asaas.php" class="block p-4 border border-gray-200 rounded-lg hover:border-blue-500 transition">
                            <i class="fas fa-download text-blue-600 text-2xl mb-2"></i>
                            <h4 class="font-semibold text-gray-800">Importar Clientes</h4>
                            <p class="text-sm text-gray-600">Importar clientes do Asaas para o sistema</p>
                        </a>
                        
                        <a href="clientes.php" class="block p-4 border border-gray-200 rounded-lg hover:border-blue-500 transition">
                            <i class="fas fa-users text-blue-600 text-2xl mb-2"></i>
                            <h4 class="font-semibold text-gray-800">Gerenciar Clientes</h4>
                            <p class="text-sm text-gray-600">Criar e gerenciar clientes</p>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    </div>
<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>




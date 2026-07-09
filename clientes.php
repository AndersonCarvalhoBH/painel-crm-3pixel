<?php

// Gerenciamento de clientes com integração Asaas
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    $error = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">'
        . '<i class="fas fa-exclamation-circle mr-2"></i>Erro de conexão com o banco'
        . '</div>';
}

// Ler API Key
$envFile = __DIR__ . '/.env';
$apiKey = '';
if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (preg_match('/ASAAS_API_KEY=(.*)/', $envContent, $matches)) {
        $apiKey = trim($matches[1]);
    }
}

$message = '';
if (!isset($error)) {
    $error = '';
}

// Criar cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    try {
        if (!isset($pdo)) {
            throw new Exception('Conexão com banco indisponível');
        }
        
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $cpfCnpj = trim($_POST['cpf_cnpj'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $mobilePhone = trim($_POST['mobile_phone'] ?? '');
        
        // Criar no Asaas primeiro (se API Key configurada)
        $asaasId = null;
        if (!empty($apiKey)) {
            $customerData = [
                'name' => $name,
                'email' => $email,
                'cpfCnpj' => $cpfCnpj,
                'phone' => $phone,
                'mobilePhone' => $mobilePhone
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://www.asaas.com/api/v3/customers');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($customerData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'access_token: ' . $apiKey,
                'Content-Type: application/json'
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                $asaasCustomer = json_decode($response, true);
                $asaasId = $asaasCustomer['id'];
            } else {
                throw new Exception("Erro ao criar cliente no Asaas: $response");
            }
        }
        
        // Inserir no banco local
        $stmt = $pdo->prepare("
            INSERT INTO clients (
                asaas_id, asaas_customer_id, name, email, cpf_cnpj, phone, mobile_phone, status, origin
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?)
        ");
        
        $stmt->execute([
            $asaasId,
            $asaasId,
            $name,
            $email,
            $cpfCnpj,
            $phone,
            $mobilePhone,
            $asaasId ? 'asaas' : 'manual'
        ]);
        
        $message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
            <i class="fas fa-check-circle mr-2"></i>Cliente criado com sucesso' . ($asaasId ? ' e sincronizado com Asaas!' : '!') . '
        </div>';
        
    } catch (Exception $e) {
        $error = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
            <i class="fas fa-exclamation-circle mr-2"></i>Erro: ' . htmlspecialchars($e->getMessage()) . '
        </div>';
    }
}

// Buscar clientes
try {
    if (!isset($pdo)) {
        throw new Exception('Conexão com banco indisponível');
    }
    
    $search = $_GET['search'] ?? '';
    if (!empty($search)) {
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC");
        $stmt->execute(["%$search%", "%$search%"]);
    } else {
        $stmt = $pdo->query("SELECT * FROM clients ORDER BY created_at DESC LIMIT 100");
    }
    
    $clients = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
        <i class="fas fa-exclamation-circle mr-2"></i>Erro ao buscar clientes: ' . htmlspecialchars($e->getMessage()) . '
    </div>';
    $clients = [];
}

?>
<?php
$pageTitle = 'Gerenciar Clientes - CRM 3 Pixel';
$activeMenu = 'clientes';
include __DIR__ . '/partials/admin_layout_start.php';
?>
    <div class="p-8">
        <div class="max-w-7xl mx-auto">
            <div class="mb-6 flex items-center justify-end">
                <div class="flex space-x-3">
                    <a href="config_asaas.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition">
                        <i class="fas fa-cog mr-2"></i>Configurar Asaas
                    </a>
                    <button onclick="sincronizarAsaas()" class="bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition">
                        <i class="fas fa-sync-alt mr-2"></i>Sincronizar com Asaas
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-md p-8 mb-6">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">
                            <i class="fas fa-users mr-3 text-blue-600"></i>Gerenciar Clientes
                        </h1>
                        <p class="text-gray-600 mt-2">Criar e gerenciar clientes com sincronização automática no Asaas</p>
                    </div>
                    
                    <button onclick="document.getElementById('modalNovoCliente').classList.remove('hidden')" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-3 rounded-lg hover:from-blue-600 hover:to-purple-700 transition font-semibold">
                        <i class="fas fa-plus mr-2"></i>Novo Cliente
                    </button>
                </div>

                <?= $message ?>
                <?= $error ?>

                <!-- Busca -->
                <form method="GET" class="mb-6">
                    <div class="flex space-x-3">
                        <input 
                            type="text" 
                            name="search" 
                            value="<?= htmlspecialchars($search) ?>"
                            placeholder="Buscar por nome ou e-mail..."
                            class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        >
                        <button type="submit" class="bg-blue-500 text-white px-6 py-3 rounded-lg hover:bg-blue-600 transition">
                            <i class="fas fa-search mr-2"></i>Buscar
                        </button>
                        <?php if (!empty($search)): ?>
                            <a href="clientes.php" class="bg-gray-500 text-white px-6 py-3 rounded-lg hover:bg-gray-600 transition">
                                <i class="fas fa-times mr-2"></i>Limpar
                            </a>
                        <?php endif; ?>
                    </div>
                </form>

                <!-- Tabela de Clientes -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contato</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">CPF/CNPJ</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Origem</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($clients)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                        <i class="fas fa-inbox text-4xl mb-2"></i>
                                        <p>Nenhum cliente encontrado</p>
                                        <p class="text-sm mt-2">Crie um novo cliente ou sincronize com o Asaas</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($clients as $client): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <?php if (!empty($client['logo_url'])): ?>
                                                    <img src="<?= htmlspecialchars($client['logo_url']) ?>" alt="Logo do cliente" class="w-10 h-10 rounded-full object-cover border border-gray-200">
                                                <?php else: ?>
                                                    <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center text-white font-semibold">
                                                        <?= strtoupper(substr($client['name'], 0, 1)) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="ml-3">
                                                    <a href="ficha_cliente.php?id=<?= $client['id'] ?>" class="text-sm font-medium text-gray-900 hover:text-blue-700"><?= htmlspecialchars($client['name']) ?></a>
                                                    <?php if ($client['asaas_id']): ?>
                                                        <p class="text-xs text-gray-500">
                                                            <i class="fas fa-link mr-1"></i>ID: <?= htmlspecialchars(substr($client['asaas_id'], 0, 10)) ?>...
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <p class="text-sm text-gray-900"><?= htmlspecialchars($client['email'] ?? '-') ?></p>
                                            <p class="text-xs text-gray-500"><?= htmlspecialchars($client['mobile_phone'] ?? $client['phone'] ?? '-') ?></p>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600">
                                            <?= htmlspecialchars($client['cpf_cnpj'] ?? '-') ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                <?= htmlspecialchars($client['status']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $client['origin'] === 'asaas' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800' ?>">
                                                <i class="fas fa-<?= $client['origin'] === 'asaas' ? 'cloud' : 'user' ?> mr-1"></i>
                                                <?= htmlspecialchars($client['origin']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <a href="ficha_cliente.php?id=<?= $client['id'] ?>" class="text-blue-600 hover:text-blue-800 mr-3" title="Ver ficha completa">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button onclick="criarUsuarioCliente(<?= $client['id'] ?>, '<?= htmlspecialchars($client['name']) ?>', '<?= htmlspecialchars($client['email']) ?>')" class="text-purple-600 hover:text-purple-800 mr-3" title="Criar usuário de acesso">
                                                <i class="fas fa-user-plus"></i>
                                            </button>
                                            <a href="cobrancas.php?client_id=<?= $client['id'] ?>" class="text-green-600 hover:text-green-800" title="Ver cobranças">
                                                <i class="fas fa-dollar-sign"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Novo Cliente -->
    <div id="modalNovoCliente" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full p-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-user-plus mr-2 text-blue-600"></i>Novo Cliente
                </h2>
                <button onclick="document.getElementById('modalNovoCliente').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>

            <?php if (!empty($apiKey)): ?>
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-6 text-sm">
                    <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                    Cliente será criado automaticamente no Asaas
                </div>
            <?php else: ?>
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 mb-6 text-sm">
                    <i class="fas fa-exclamation-triangle text-yellow-600 mr-2"></i>
                    Configure a API Key do Asaas para sincronização automática
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="create">
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nome Completo *</label>
                        <input type="text" name="name" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">E-mail *</label>
                        <input type="email" name="email" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">CPF/CNPJ</label>
                        <input type="text" name="cpf_cnpj" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    

                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Celular</label>
                        <input type="text" name="mobile_phone" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                </div>
                
                <div class="flex space-x-4 pt-4">
                    <button type="submit" class="flex-1 bg-gradient-to-r from-blue-500 to-purple-600 text-white font-semibold py-3 rounded-lg hover:from-blue-600 hover:to-purple-700 transition">
                        <i class="fas fa-save mr-2"></i>Criar Cliente
                    </button>
                    <button type="button" onclick="document.getElementById('modalNovoCliente').classList.add('hidden')" class="flex-1 bg-gray-200 text-gray-700 font-semibold py-3 rounded-lg hover:bg-gray-300 transition">
                        <i class="fas fa-times mr-2"></i>Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Sincronizar com Asaas
    function sincronizarAsaas() {
        if (!confirm('Deseja sincronizar todos os clientes do Asaas?\n\nIsso pode levar alguns minutos.')) {
            return;
        }

        const btn = event.target;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sincronizando...';

        fetch('sync_asaas.php', {
            method: 'POST'
        })
        .then(response => response.text())
        .then(data => {
            alert('Sincronização concluída!\n\nRecarregue a página para ver os novos clientes.');
            window.location.reload();
        })
        .catch(error => {
            alert('Erro ao sincronizar: ' + error);
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }

    // Criar usuário para cliente
    function criarUsuarioCliente(clientId, clientName, clientEmail) {
        if (!clientEmail) {
            alert('Cliente não possui e-mail cadastrado.\n\nAdicione um e-mail antes de criar o usuário.');
            return;
        }

        if (!confirm(`Criar usuário de acesso para:\n\n${clientName}\n${clientEmail}\n\nUma senha será gerada automaticamente.`)) {
            return;
        }

        fetch(`api_client_users.php?action=create`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                client_id: clientId,
                name: clientName,
                email: clientEmail,
                role: 'principal'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(`✅ Usuário criado com sucesso!\n\nE-mail: ${clientEmail}\nSenha: ${data.default_password}\n\n⚠️ Anote esta senha! O usuário deverá alterá-la no primeiro acesso.`);
            } else {
                alert('❌ Erro: ' + data.message);
            }
        })
        .catch(error => {
            alert('❌ Erro ao criar usuário: ' + error);
        });
    }
    </script>
<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

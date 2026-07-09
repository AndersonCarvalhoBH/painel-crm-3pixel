<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">Acesso negado</div>';
    exit;
}

$section = $_GET['section'] ?? 'dashboard';

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    switch ($section) {
        case 'dashboard':
            // Buscar dados para dashboard
            $totalClients = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
            $activeClients = $pdo->query("SELECT COUNT(*) FROM clients WHERE status = 'active'")->fetchColumn();
            $overdueClients = $pdo->query("SELECT COUNT(*) FROM clients WHERE status = 'overdue'")->fetchColumn();
            $suspendedClients = $pdo->query("SELECT COUNT(*) FROM clients WHERE status = 'suspended'")->fetchColumn();
            $inactiveClients = $pdo->query("SELECT COUNT(*) FROM clients WHERE status = 'inactive'")->fetchColumn();
            
            // Calcular MRR total (valor fixo por enquanto)
            $mrrTotal = 0;
            try {
                $stmt = $pdo->query("
                    SELECT COALESCE(SUM(p.price), 0) as mrr_total 
                    FROM clients c 
                    LEFT JOIN plans p ON c.plan_id = p.id 
                    WHERE c.status = 'active'
                ");
                $mrrTotal = $stmt->fetch()['mrr_total'];
            } catch (Exception $e) {
                // Se tabela plans não existir, usar valor padrão
                $mrrTotal = $activeClients * 29.90; // Valor médio por cliente
            }
            
            $clients = $pdo->query("SELECT * FROM clients ORDER BY created_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <p class="text-sm text-gray-600 mb-1">CLIENTES ATIVOS</p>
                            <p class="text-3xl font-bold text-gray-900"><?= $activeClients ?></p>
                        </div>
                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-user-check text-green-600"></i>
                        </div>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-arrow-up text-green-600 mr-1"></i>
                        <span class="text-green-600 font-medium">+2,45%</span>
                        <span class="text-gray-500 ml-1">este mês</span>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <p class="text-sm text-gray-600 mb-1">INADIMPLENTES</p>
                            <p class="text-3xl font-bold text-gray-900"><?= $overdueClients ?></p>
                        </div>
                        <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-yellow-600"></i>
                        </div>
                    </div>
                    <div class="flex items-center text-sm">
                        <span class="text-yellow-600 font-medium">Ação necessária</span>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <p class="text-sm text-gray-600 mb-1">SUSPENSOS</p>
                            <p class="text-3xl font-bold text-gray-900"><?= $suspendedClients ?></p>
                        </div>
                        <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-ban text-red-600"></i>
                        </div>
                    </div>
                    <div class="flex items-center text-sm">
                        <span class="text-red-600 font-medium">Aguardando regularização</span>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <p class="text-sm text-gray-600 mb-1">MRR TOTAL</p>
                            <p class="text-3xl font-bold text-gray-900">R$ <?= number_format($mrrTotal, 2, ',', '.') ?></p>
                        </div>
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-dollar-sign text-blue-600"></i>
                        </div>
                    </div>
                    <div class="flex items-center text-sm">
                        <span class="text-gray-500"><?= $activeClients ?> assinaturas ativas</span>
                    </div>
                </div>
            </div>

            <!-- Gráficos -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <!-- Fluxo de Receita (MRR) -->
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Fluxo de Receita (MRR)</h3>
                    <div class="flex items-center justify-center h-48">
                        <div class="text-center">
                            <i class="fas fa-chart-line text-gray-300 text-6xl mb-4"></i>
                            <p class="text-sm text-gray-500">Gráfico de receita mensal</p>
                        </div>
                    </div>
                </div>

                <!-- Saldo da Base -->
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Saldo da Base</h3>
                    <div class="flex items-center justify-center h-48">
                        <div class="relative" style="width: 200px; height: 200px;">
                            <svg viewBox="0 0 100 100" class="transform -rotate-90">
                                <circle cx="50" cy="50" r="40" fill="none" stroke="#e5e7eb" stroke-width="10"/>
                                <circle cx="50" cy="50" r="40" fill="none" stroke="#10b981" stroke-width="10" 
                                    stroke-dasharray="<?= ($activeClients / $totalClients * 251.2) ?> 251.2" 
                                    stroke-linecap="round"/>
                            </svg>
                            <div class="absolute inset-0 flex items-center justify-center">
                                <div class="text-center">
                                    <p class="text-3xl font-bold text-gray-900"><?= $activeClients ?></p>
                                    <p class="text-sm text-gray-500">ATIVOS</p>
                                </div>
                            </div>
                        </div>
                        <div class="ml-8 space-y-2">
                            <div class="flex items-center">
                                <div class="w-3 h-3 bg-green-500 rounded-full mr-2"></div>
                                <span class="text-sm text-gray-600">ATIVOS: <?= $activeClients ?></span>
                            </div>
                            <div class="flex items-center">
                                <div class="w-3 h-3 bg-yellow-500 rounded-full mr-2"></div>
                                <span class="text-sm text-gray-600">INATIVOS: <?= $inactiveClients ?></span>
                            </div>
                            <div class="flex items-center">
                                <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                                <span class="text-sm text-gray-600">SUSPENSOS: <?= $suspendedClients ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Atalhos Rápidos -->
            <div class="mb-8">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Atalhos Rápidos</h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <a href="#" onclick="loadSection('clientes'); return false;" class="bg-white rounded-xl border border-gray-200 p-6 hover:shadow-lg transition-all">
                        <div class="flex items-center justify-between mb-3">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-users text-blue-600 text-xl"></i>
                            </div>
                            <i class="fas fa-arrow-right text-gray-400"></i>
                        </div>
                        <h4 class="font-semibold text-gray-900 mb-1">Ver Clientes</h4>
                        <p class="text-sm text-gray-500"><?= $totalClients ?> clientes cadastrados</p>
                    </a>

                    <a href="#" onclick="loadSection('planos'); return false;" class="bg-white rounded-xl border border-gray-200 p-6 hover:shadow-lg transition-all">
                        <div class="flex items-center justify-between mb-3">
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-box text-purple-600 text-xl"></i>
                            </div>
                            <i class="fas fa-arrow-right text-gray-400"></i>
                        </div>
                        <h4 class="font-semibold text-gray-900 mb-1">Ver Planos</h4>
                        <p class="text-sm text-gray-500">0 planos disponíveis</p>
                    </a>

                    <a href="#" onclick="loadSection('assinaturas'); return false;" class="bg-white rounded-xl border border-gray-200 p-6 hover:shadow-lg transition-all">
                        <div class="flex items-center justify-between mb-3">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-file-invoice-dollar text-green-600 text-xl"></i>
                            </div>
                            <i class="fas fa-arrow-right text-gray-400"></i>
                        </div>
                        <h4 class="font-semibold text-gray-900 mb-1">Ver Assinaturas</h4>
                        <p class="text-sm text-gray-500">0 assinaturas ativas</p>
                    </a>

                    <a href="#" onclick="showModalNovoCliente(); return false;" class="bg-gradient-to-br from-blue-600 to-blue-700 rounded-xl p-6 hover:shadow-lg transition-all">
                        <div class="flex items-center justify-between mb-3">
                            <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-user-plus text-white text-xl"></i>
                            </div>
                            <i class="fas fa-arrow-right text-white text-opacity-60"></i>
                        </div>
                        <h4 class="font-semibold text-white mb-1">Criar Cliente</h4>
                        <p class="text-sm text-white text-opacity-80">Adicionar novo cliente</p>
                    </a>
                </div>
            </div>

            <!-- Clientes Recentes -->
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900">Clientes Recentes</h2>
                        <a href="#" onclick="loadSection('clientes'); return false;" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                            Ver todos <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Cliente</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Email</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($clients as $client): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-4 px-4">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                            <span class="text-blue-600 font-semibold"><?= strtoupper(substr($client['name'], 0, 1)) ?></span>
                                        </div>
                                        <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($client['name']) ?></p>
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-sm text-gray-900">
                                    <?= htmlspecialchars($client['email'] ?? '-') ?>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">
                                        <?= htmlspecialchars($client['status']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4">
                                    <a href="#" onclick="viewClientDetails(<?= $client['id'] ?>); return false;" class="text-blue-600 hover:text-blue-700">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php
            break;
            
        case 'tarefas':
            include __DIR__ . '/load_section_tarefas.php';
            break;
            
        case 'clientes':
            $clients = $pdo->query("SELECT * FROM clients ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900">Gerenciar Clientes e Usuários</h2>
                    <p class="text-sm text-gray-500 mt-1">Gerencie clientes, crie usuários de acesso e sub-usuários</p>
                </div>
                <div class="flex items-center space-x-3">
                    <button onclick="sincronizarAsaas()" class="bg-green-500 text-white px-4 py-3 rounded-lg hover:bg-green-600 transition">
                        <i class="fas fa-sync-alt mr-2"></i>Sincronizar Asaas
                    </button>
                    <button onclick="showModalNovoCliente()" class="bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-plus mr-2"></i>Novo Cliente
                    </button>
                </div>
            </div>
            
            <!-- Filtro de Busca -->
            <div class="mb-4">
                <div class="relative">
                    <input type="text" id="searchClientes" onkeyup="filtrarClientes()" placeholder="Buscar cliente por nome, email ou telefone..." class="w-full px-4 py-3 pl-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <i class="fas fa-search absolute left-3 top-4 text-gray-400"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50">
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Cliente</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Email</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Telefone</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Origem</th>
                                <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (empty($clients)): ?>
                                <tr>
                                    <td colspan="6" class="py-12 text-center">
                                        <i class="fas fa-inbox text-gray-400 text-4xl mb-4"></i>
                                        <p class="text-gray-500">Nenhum cliente cadastrado</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($clients as $client): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-4 px-4">
                                            <div class="flex items-center">
                                                <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                                    <span class="text-blue-600 font-semibold"><?= strtoupper(substr($client['name'], 0, 1)) ?></span>
                                                </div>
                                                <div>
                                                    <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($client['name']) ?></p>
                                                    <p class="text-xs text-gray-500">ID: <?= $client['id'] ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4 text-sm text-gray-900">
                                            <?= htmlspecialchars($client['email'] ?? '-') ?>
                                        </td>
                                        <td class="py-4 px-4 text-sm text-gray-600">
                                            <?= htmlspecialchars($client['mobile_phone'] ?? $client['phone'] ?? '-') ?>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="px-2 py-1 <?= $client['status'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?> rounded-full text-xs font-medium">
                                                <?= htmlspecialchars($client['status']) ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="px-2 py-1 <?= $client['origin'] === 'asaas' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700' ?> rounded-full text-xs font-medium">
                                                <?= htmlspecialchars($client['origin'] ?? 'manual') ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <a href="#" onclick="viewClientDetails(<?= $client['id'] ?>); return false;" class="text-blue-600 hover:text-blue-700 mr-3" title="Ver ficha">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button onclick="criarUsuarioCliente(<?= $client['id'] ?>, '<?= htmlspecialchars($client['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($client['email'] ?? '', ENT_QUOTES) ?>')" class="text-green-600 hover:text-green-700 mr-3" title="Criar usuário">
                                                <i class="fas fa-user-plus"></i>
                                            </button>
                                            <button onclick="excluirCliente(<?= $client['id'] ?>, '<?= htmlspecialchars($client['name']) ?>')" class="text-red-600 hover:text-red-700" title="Excluir">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
                    alert('Sincronização concluída!\n\nRecarregando...');
                    loadSection('clientes');
                    btn.disabled = false;
                    btn.innerHTML = originalText;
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

                fetch('api_client_users.php?action=create', {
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
                        loadSection('clientes');
                    } else {
                        alert('❌ Erro: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('❌ Erro ao criar usuário: ' + error);
                });
            }

            // Filtrar clientes na tabela
            function filtrarClientes() {
                const input = document.getElementById('searchClientes');
                if (!input) return;
                
                const filter = input.value.toUpperCase();
                const table = document.querySelector('#content table tbody');
                if (!table) return;
                
                const rows = table.getElementsByTagName('tr');

                for (let i = 0; i < rows.length; i++) {
                    const row = rows[i];
                    const cells = row.getElementsByTagName('td');
                    let found = false;

                    for (let j = 0; j < cells.length; j++) {
                        const cell = cells[j];
                        if (cell) {
                            const txtValue = cell.textContent || cell.innerText;
                            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                                found = true;
                                break;
                            }
                        }
                    }

                    row.style.display = found ? '' : 'none';
                }
            }

            // Ver detalhes do cliente
            function viewClientDetails(clientId) {
                window.location.href = 'ficha_cliente.php?id=' + clientId;
            }

            // Excluir cliente
            function excluirCliente(clientId, clientName) {
                if (!confirm('Tem certeza que deseja excluir o cliente:\n\n' + clientName + '\n\nEsta ação não pode ser desfeita!')) {
                    return;
                }

                fetch('api_clientes.php?action=delete&id=' + clientId, {
                    method: 'DELETE'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Cliente excluído com sucesso');
                        loadSection('clientes');
                    } else {
                        alert('Erro ao excluir: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Erro ao excluir cliente: ' + error);
                });
            }
            </script>
            <?php
            break;
            
        case 'planos':
            ?>
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Gerenciar Planos</h2>
                <p class="text-sm text-gray-500 mt-1">Configure os planos de hospedagem</p>
            </div>
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-8 text-center">
                <i class="fas fa-box text-blue-600 text-5xl mb-4"></i>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Seção em Desenvolvimento</h3>
                <p class="text-gray-600">A gestão de planos será implementada em breve.</p>
            </div>
            <?php
            break;
            
        case 'assinaturas':
            ?>
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Gerenciar Assinaturas</h2>
                <p class="text-sm text-gray-500 mt-1">Acompanhe as assinaturas ativas</p>
            </div>
            <div class="bg-green-50 border border-green-200 rounded-lg p-8 text-center">
                <i class="fas fa-file-invoice-dollar text-green-600 text-5xl mb-4"></i>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Seção em Desenvolvimento</h3>
                <p class="text-gray-600">A gestão de assinaturas será implementada em breve.</p>
            </div>
            <?php
            break;
            
        case 'hospedagem':
            ?>
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Gerenciar Hospedagem</h2>
                <p class="text-sm text-gray-500 mt-1">Configure servidores e domínios</p>
            </div>
            <div class="bg-purple-50 border border-purple-200 rounded-lg p-8 text-center">
                <i class="fas fa-server text-purple-600 text-5xl mb-4"></i>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Seção em Desenvolvimento</h3>
                <p class="text-gray-600">A gestão de hospedagem será implementada em breve.</p>
            </div>
            <?php
            break;
            
        case 'financeiro':
            ?>
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Relatórios Financeiros</h2>
                <p class="text-sm text-gray-500 mt-1">Acompanhe receitas e despesas</p>
            </div>
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-8 text-center">
                <i class="fas fa-dollar-sign text-yellow-600 text-5xl mb-4"></i>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Seção em Desenvolvimento</h3>
                <p class="text-gray-600">Os relatórios financeiros serão implementados em breve.</p>
            </div>
            <?php
            break;
            
        case 'integracoes':
            // Ler configuração atual do Asaas
            $envFile = __DIR__ . '/.env';
            $asaasKey = '';
            $asaasEnv = 'sandbox';
            
            if (file_exists($envFile)) {
                $envContent = file_get_contents($envFile);
                if (preg_match('/ASAAS_API_KEY=(.+)/', $envContent, $matches)) {
                    $asaasKey = trim($matches[1]);
                }
                if (preg_match('/ASAAS_ENV=(.+)/', $envContent, $matches)) {
                    $asaasEnv = trim($matches[1]);
                }
            }
            ?>
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Integrações</h2>
                <p class="text-sm text-gray-500 mt-1">Configure as integrações com serviços externos</p>
            </div>
            
            <!-- Asaas Integration -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 mb-6">
                <div class="flex items-start justify-between mb-4">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-credit-card text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Asaas</h3>
                            <p class="text-sm text-gray-500">Gateway de pagamento e gestão de cobranças</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 <?= !empty($asaasKey) ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' ?> rounded-full text-xs font-medium">
                        <?= !empty($asaasKey) ? 'Configurado' : 'Não configurado' ?>
                    </span>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="text-sm font-medium text-gray-700">Ambiente</label>
                        <p class="text-base text-gray-900 mt-1">
                            <span class="px-2 py-1 <?= $asaasEnv === 'production' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?> rounded text-sm font-medium">
                                <?= ucfirst($asaasEnv) ?>
                            </span>
                        </p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700">API Key</label>
                        <p class="text-base text-gray-900 mt-1 font-mono text-sm">
                            <?= !empty($asaasKey) ? substr($asaasKey, 0, 20) . '...' : 'Não configurado' ?>
                        </p>
                    </div>
                </div>
                
                <div class="flex space-x-3">
                    <a href="config_asaas.php" target="_blank" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-cog mr-2"></i>Configurar Asaas
                    </a>
                    <a href="https://www.asaas.com/api/v3/docs" target="_blank" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition">
                        <i class="fas fa-book mr-2"></i>Documentação
                    </a>
                </div>
            </div>
            
            <!-- Outras Integrações -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-shield-alt text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Google reCAPTCHA</h3>
                            <p class="text-sm text-gray-500">Proteção contra bots e spam</p>
                        </div>
                    </div>
                    <div class="space-y-3 mb-4">
                        <div>
                            <label class="text-xs font-medium text-gray-700 block mb-1">Versão</label>
                            <select class="w-full text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="v2">reCAPTCHA v2 (Checkbox)</option>
                                <option value="v2-invisible">reCAPTCHA v2 Invisível</option>
                                <option value="v3" selected>reCAPTCHA v3</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-700 block mb-1">Site Key</label>
                            <input type="text" placeholder="6Lc..." class="w-full text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-700 block mb-1">Secret Key</label>
                            <input type="password" placeholder="6Lc..." class="w-full text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                    <button class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition font-medium">
                        <i class="fas fa-save mr-2"></i>Salvar Configuração
                    </button>
                </div>
                
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-envelope text-purple-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Email (SMTP)</h3>
                            <p class="text-sm text-gray-500">Envio de emails transacionais</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-xs font-medium">
                        Em breve
                    </span>
                </div>
                
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fab fa-whatsapp text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">WhatsApp</h3>
                            <p class="text-sm text-gray-500">Notificações via WhatsApp</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-xs font-medium">
                        Em breve
                    </span>
                </div>
                
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-server text-red-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">cPanel/WHM</h3>
                            <p class="text-sm text-gray-500">Gestão de hospedagem</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-xs font-medium">
                        Em breve
                    </span>
                </div>
                
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-bell text-yellow-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Notificações</h3>
                            <p class="text-sm text-gray-500">Push notifications</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-xs font-medium">
                        Em breve
                    </span>
                </div>
            </div>
            <?php
            break;
            
        case 'configuracoes':
            ?>
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Configurações do Sistema</h2>
                <p class="text-sm text-gray-500 mt-1">Configure preferências gerais do sistema</p>
            </div>
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-8 text-center">
                <i class="fas fa-cog text-gray-600 text-5xl mb-4"></i>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Seção em Desenvolvimento</h3>
                <p class="text-gray-600">As configurações gerais serão implementadas em breve.</p>
            </div>
            <?php
            break;
            
        case 'edit_client':
            $clientId = $_GET['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
            $stmt->execute([$clientId]);
            $client = $stmt->fetch();
            
            if (!$client) {
                echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">Cliente não encontrado</div>';
                break;
            }
            ?>
            <div class="mb-6">
                <button onclick="viewClientDetails(<?= $client['id'] ?>)" class="text-blue-600 hover:text-blue-800 mb-4">
                    <i class="fas fa-arrow-left mr-2"></i>Voltar para Ficha
                </button>
                <h2 class="text-2xl font-bold text-gray-900">Editar Cliente</h2>
                <p class="text-sm text-gray-500 mt-1">Atualize as informações do cliente</p>
            </div>
            
            <form id="editClientForm" class="space-y-6">
                <input type="hidden" name="client_id" value="<?= $client['id'] ?>">
                
                <!-- Dados Pessoais -->
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Dados Pessoais</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nome *</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($client['name']) ?>" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($client['email'] ?? '') ?>" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">CPF/CNPJ</label>
                            <input type="text" name="cpf_cnpj" value="<?= htmlspecialchars($client['cpf_cnpj'] ?? '') ?>"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Telefone</label>
                            <input type="text" name="phone" value="<?= htmlspecialchars($client['phone'] ?? '') ?>"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Celular</label>
                            <input type="text" name="mobile_phone" value="<?= htmlspecialchars($client['mobile_phone'] ?? '') ?>"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="active" <?= $client['status'] === 'active' ? 'selected' : '' ?>>Ativo</option>
                                <option value="inactive" <?= $client['status'] === 'inactive' ? 'selected' : '' ?>>Inativo</option>
                                <option value="suspended" <?= $client['status'] === 'suspended' ? 'selected' : '' ?>>Suspenso</option>
                                <option value="overdue" <?= $client['status'] === 'overdue' ? 'selected' : '' ?>>Inadimplente</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Endereço -->
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Endereço</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">CEP</label>
                            <input type="text" name="postal_code" value="<?= htmlspecialchars($client['postal_code'] ?? '') ?>"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Endereço</label>
                            <input type="text" name="address" value="<?= htmlspecialchars($client['address'] ?? '') ?>"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Número</label>
                            <input type="text" name="address_number" value="<?= htmlspecialchars($client['address_number'] ?? '') ?>"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Complemento</label>
                            <input type="text" name="complement" value="<?= htmlspecialchars($client['complement'] ?? '') ?>"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Cidade</label>
                            <input type="text" name="city" value="<?= htmlspecialchars($client['city'] ?? '') ?>"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Estado</label>
                            <input type="text" name="state" value="<?= htmlspecialchars($client['state'] ?? '') ?>" maxlength="2"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                </div>
                
                <!-- Botões -->
                <div class="flex space-x-3">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-medium">
                        <i class="fas fa-save mr-2"></i>Salvar Alterações
                    </button>
                    <button type="button" onclick="viewClientDetails(<?= $client['id'] ?>)" class="bg-gray-100 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-200 transition font-medium">
                        <i class="fas fa-times mr-2"></i>Cancelar
                    </button>
                </div>
            </form>
            
            <script>
                document.getElementById('editClientForm').addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    const submitBtn = this.querySelector('button[type="submit"]');
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Salvando...';
                    
                    fetch('update_client.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Cliente atualizado com sucesso!');
                            viewClientDetails(formData.get('client_id'));
                        } else {
                            alert('Erro ao atualizar cliente: ' + data.message);
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fas fa-save mr-2"></i>Salvar Alterações';
                        }
                    })
                    .catch(error => {
                        alert('Erro ao atualizar cliente: ' + error);
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fas fa-save mr-2"></i>Salvar Alterações';
                    });
                });
            </script>
            <?php
            break;
            
        case 'client_details':
            $clientId = $_GET['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
            $stmt->execute([$clientId]);
            $client = $stmt->fetch();
            
            if (!$client) {
                echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">Cliente não encontrado</div>';
                break;
            }
            ?>
            <div class="mb-6">
                <button onclick="loadSection('clientes')" class="text-blue-600 hover:text-blue-800 mb-4">
                    <i class="fas fa-arrow-left mr-2"></i>Voltar para Clientes
                </button>
                <h2 class="text-2xl font-bold text-gray-900">Ficha do Cliente</h2>
                <p class="text-sm text-gray-500 mt-1">Informações detalhadas do cliente</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Informações Principais -->
                <div class="md:col-span-2 space-y-6">
                    <div class="bg-white rounded-xl border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Dados Pessoais</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm font-medium text-gray-500">Nome</label>
                                <p class="text-base text-gray-900 mt-1"><?= htmlspecialchars($client['name']) ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Email</label>
                                <p class="text-base text-gray-900 mt-1"><?= htmlspecialchars($client['email'] ?? '-') ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">CPF/CNPJ</label>
                                <p class="text-base text-gray-900 mt-1"><?= htmlspecialchars($client['cpf_cnpj'] ?? '-') ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Telefone</label>
                                <p class="text-base text-gray-900 mt-1"><?= htmlspecialchars($client['phone'] ?? '-') ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Celular</label>
                                <p class="text-base text-gray-900 mt-1"><?= htmlspecialchars($client['mobile_phone'] ?? '-') ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Data de Cadastro</label>
                                <p class="text-base text-gray-900 mt-1"><?= date('d/m/Y H:i', strtotime($client['created_at'])) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Endereço</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm font-medium text-gray-500">CEP</label>
                                <p class="text-base text-gray-900 mt-1"><?= htmlspecialchars($client['postal_code'] ?? '-') ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Endereço</label>
                                <p class="text-base text-gray-900 mt-1"><?= htmlspecialchars($client['address'] ?? '-') ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Número</label>
                                <p class="text-base text-gray-900 mt-1"><?= htmlspecialchars($client['address_number'] ?? '-') ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Cidade</label>
                                <p class="text-base text-gray-900 mt-1"><?= htmlspecialchars($client['city'] ?? '-') ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Estado</label>
                                <p class="text-base text-gray-900 mt-1"><?= htmlspecialchars($client['state'] ?? '-') ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Sidebar -->
                <div class="space-y-6">
                    <div class="bg-white rounded-xl border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Status</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-500">Status Atual</label>
                                <p class="mt-1">
                                    <span class="px-3 py-1 <?= $client['status'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?> rounded-full text-sm font-medium">
                                        <?= htmlspecialchars($client['status']) ?>
                                    </span>
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Origem</label>
                                <p class="mt-1">
                                    <span class="px-3 py-1 <?= $client['origin'] === 'asaas' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700' ?> rounded-full text-sm font-medium">
                                        <?= htmlspecialchars($client['origin'] ?? 'manual') ?>
                                    </span>
                                </p>
                            </div>
                            <?php if ($client['asaas_id']): ?>
                            <div>
                                <label class="text-sm font-medium text-gray-500">ID Asaas</label>
                                <p class="text-sm text-gray-900 mt-1 font-mono"><?= htmlspecialchars($client['asaas_id']) ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Ações</h3>
                        <div class="space-y-2">
                            <button onclick="editClient(<?= $client['id'] ?>)" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                                <i class="fas fa-edit mr-2"></i>Editar Cliente
                            </button>
                            <?php if (empty($client['user_id'])): ?>
                            <button onclick="criarUsuarioCliente(<?= $client['id'] ?>, '<?= htmlspecialchars($client['name']) ?>')" class="w-full bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                                <i class="fas fa-user-plus mr-2"></i>Criar Usuário
                            </button>
                            <?php endif; ?>
                            <button onclick="excluirCliente(<?= $client['id'] ?>, '<?= htmlspecialchars($client['name']) ?>')" class="w-full bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">
                                <i class="fas fa-trash mr-2"></i>Excluir Cliente
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            break;
            
        default:
            echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">Seção não encontrada</div>';
    }
    
} catch (Exception $e) {
    echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">Erro: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>

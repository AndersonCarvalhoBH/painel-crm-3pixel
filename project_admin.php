<?php
header('Content-Type: text/html; charset=UTF-8');
session_start();

if (!isset($_SESSION['user_id']) || (($_SESSION['role'] ?? '') !== 'admin')) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';
require_once __DIR__ . '/config/whm.php';

// Faltava esta checagem: qualquer admin conseguia abrir qualquer projeto de
// qualquer cliente, mesmo sem a permissão de módulo 'clientes'.
if (!userHasPermission('clientes')) {
    header('Location: admin.php');
    exit;
}

function tableExists(PDO $pdo, $table) {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return false;
    }
    $quoted = $pdo->quote($table);
    $stmt = $pdo->query("SHOW TABLES LIKE {$quoted}");
    return $stmt ? (bool)$stmt->fetchColumn() : false;
}

function columnExists(PDO $pdo, $table, $column) {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return false;
    }
    $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE " . $pdo->quote($column));
    return $stmt ? (bool)$stmt->fetchColumn() : false;
}

function getPlanValueColumn(PDO $pdo) {
    if (columnExists($pdo, 'plans', 'price')) {
        return 'price';
    }
    if (columnExists($pdo, 'plans', 'monthly_value')) {
        return 'monthly_value';
    }
    if (columnExists($pdo, 'plans', 'monthly_price')) {
        return 'monthly_price';
    }
    return 'price';
}

function getPlanActiveColumn(PDO $pdo) {
    if (columnExists($pdo, 'plans', 'active')) {
        return 'active';
    }
    if (columnExists($pdo, 'plans', 'is_active')) {
        return 'is_active';
    }
    return null;
}

$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
if ($projectId <= 0) {
    header('Location: admin.php?section=clientes');
    exit;
}

$allowedTabs = ['overview', 'training', 'tasks', 'tickets', 'comments', 'files', 'notes', 'briefing', 'contracts', 'proposals', 'checklists', 'invoices'];
$initialTab = strtolower(trim($_GET['tab'] ?? 'overview'));
if (!in_array($initialTab, $allowedTabs, true)) {
    $initialTab = 'overview';
}

try {
    $pdo = Database::getInstance()->getConnection();

    $planValueColumn = getPlanValueColumn($pdo);
    $hasProjectBilling = tableExists($pdo, 'project_billing');

    if ($hasProjectBilling) {
        $sql = "
            SELECT
                p.*,
                c.name AS client_name,
                c.email AS client_email,
                c.asaas_subscription_id,
                pb.mode AS billing_mode,
                pb.plan_id AS billing_plan_id,
                pb.manual_amount,
                pb.billing_cycle,
                pb.next_billing_date,
                pb.grace_period_days,
                pb.is_active AS billing_active,
                pl.name AS plan_name,
                pl.price AS plan_price
            FROM projects p
            INNER JOIN clients c ON c.id = p.client_id
            LEFT JOIN project_billing pb ON pb.project_id = p.id
            LEFT JOIN plans pl ON pl.id = COALESCE(pb.plan_id, p.plan_id)
            WHERE p.id = :id AND p.deleted_at IS NULL
            LIMIT 1
        ";
    } else {
        $sql = "
            SELECT
                p.*,
                c.name AS client_name,
                c.email AS client_email,
                c.asaas_subscription_id,
                pl.name AS plan_name,
                pl.price AS plan_price
            FROM projects p
            INNER JOIN clients c ON c.id = p.client_id
            LEFT JOIN plans pl ON pl.id = p.plan_id
            WHERE p.id = :id AND p.deleted_at IS NULL
            LIMIT 1
        ";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $projectId]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        header('Location: admin.php?section=clientes');
        exit;
    }

    $clientId = (int)$project['client_id'];

    // Restrição "ver só alocados": bloqueia acesso direto pela URL a um projeto
    // em que o usuário não está em project_members.
    if (userMustScopeToAllocatedProjects()) {
        $allocatedProjectIds = getAllocatedProjectIds($pdo, $_SESSION['user_id']);
        if (!in_array($projectId, $allocatedProjectIds, true)) {
            header('Location: admin.php?section=clientes');
            exit;
        }
    }

    // Restrição "ocultar valores financeiros": usada no HTML abaixo pra
    // esconder o painel de Valor do Projeto, a lista de planos com preço, etc.
    $hideClientValues = userMustHideClientValues();

    // VISIBLE TABS INIT
    $visibleTabs = json_decode($project['visible_tabs'] ?? '[]', true);
    if ($project['visible_tabs'] === null) {
        // Default: Todas visíveis
        $visibleTabs = ['overview', 'training', 'tasks', 'comments', 'files', 'notes', 'briefing', 'contracts', 'proposals', 'invoices'];
    }

    $plans = [];
    try {
        $activeColumn = getPlanActiveColumn($pdo);
        if ($activeColumn) {
            $stmt = $pdo->query("SELECT * FROM plans WHERE {$activeColumn} = 1 ORDER BY {$planValueColumn} ASC");
        } else {
            $stmt = $pdo->query("SELECT * FROM plans ORDER BY {$planValueColumn} ASC");
        }
        $plans = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {
        $plans = [];
    }

    // O array $plans vira JSON (planOptions) mais abaixo pro JS montar o select
    // de "Mudar de Plano" — se o perfil oculta valores, o preço não pode nem
    // chegar no HTML/JS (não é só uma questão de não exibir na tela).
    if ($hideClientValues) {
        foreach ($plans as &$planRow) {
            unset($planRow['price'], $planRow['monthly_value'], $planRow['monthly_price']);
        }
        unset($planRow);
    }

    $internalUsers = [];
    try {
        $hasStatus = columnExists($pdo, 'users', 'status');
        if ($hasStatus) {
            $stmt = $pdo->query("SELECT id, name, email FROM users WHERE role <> 'client' AND status = 'active' ORDER BY name ASC");
        } else {
            $stmt = $pdo->query("SELECT id, name, email FROM users WHERE role <> 'client' ORDER BY name ASC");
        }
        $internalUsers = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {
        $internalUsers = [];
    }

    $memberIds = [];
    if (tableExists($pdo, 'project_members')) {
        try {
            $stmt = $pdo->prepare("SELECT user_id FROM project_members WHERE project_id = :id");
            $stmt->execute(['id' => $projectId]);
            $memberIds = array_map('intval', array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'user_id'));
        } catch (Throwable $e) {
            $memberIds = [];
        }
    }

    $whmServers = [];
    if (tableExists($pdo, 'whm_servers')) {
        try {
            $stmt = $pdo->query("SELECT id, name, api_base_url FROM whm_servers WHERE is_active = 1 ORDER BY name ASC");
            $whmServers = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Throwable $e) {
            $whmServers = [];
        }
    }

    $whmAccounts = [];
    if (tableExists($pdo, 'hosting_accounts')) {
        try {
            $stmt = $pdo->query("SELECT username, domain FROM hosting_accounts ORDER BY username ASC LIMIT 500");
            $whmAccounts = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Throwable $e) {
            $whmAccounts = [];
        }
    }

} catch (Throwable $e) {
    error_log('Erro ao carregar projeto: ' . $e->getMessage());
    header('Location: admin.php?section=clientes');
    exit;
}

$pageTitle = 'Projeto - ' . ($project['name'] ?? ('#' . $projectId));
$activeMenu = 'clientes';
include __DIR__ . '/partials/admin_layout_start.php';
?>
<div class="min-h-screen">
    <header class="bg-white border-b border-gray-200 px-6 py-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div class="flex items-center gap-3">
                <a href="ficha_cliente.php?id=<?= (int)$clientId ?>" class="text-gray-600 hover:text-gray-900 text-sm font-medium">
                    <i class="fas fa-arrow-left mr-2"></i>Voltar para cliente
                </a>
                <span class="text-gray-300">|</span>
                <a href="admin.php?section=clientes" class="text-gray-600 hover:text-gray-900 text-sm font-medium">Clientes</a>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="deleteProjectFromPage()" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm font-medium">
                    <i class="fas fa-trash mr-2"></i>Excluir
                </button>
            </div>
        </div>
        <div class="mt-3 flex items-center justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($project['name'] ?? ('Projeto #' . $projectId)) ?></h1>
                    <?php if (!empty($project['asaas_subscription_id']) && ($project['status'] ?? '') === 'active'): ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800 border border-purple-200 shadow-sm">
                            <i class="fas fa-sync-alt mr-1.5 animate-spin-slow"></i>
                            Recorrência Ativa (Asaas)
                        </span>
                    <?php endif; ?>
                </div>
                <p class="text-sm text-gray-500 mt-1">Cliente: <?= htmlspecialchars($project['client_name'] ?? '-') ?></p>
            </div>
        </div>
    </header>

    <div class="p-6 space-y-6">
        <section class="bg-white rounded-xl border border-gray-200 p-5">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
                    <div>
                        <p class="text-gray-500">Status</p>
                        <p class="font-semibold text-gray-900" id="projectStatusLabel"><?= htmlspecialchars($project['status'] ?? '-') ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500">Plano</p>
                        <p class="font-semibold text-gray-900" id="projectPlanLabel"><?= htmlspecialchars($project['plan_name'] ?? '-') ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500">Valor</p>
                        <p class="font-semibold text-gray-900" id="projectValueLabel"><?= $hideClientValues ? '•••' : ('R$ ' . number_format($project['plan_price'] ?? 0, 2, ',', '.')) ?></p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="activateProject()" class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium">Ativar</button>
                    <button type="button" onclick="deactivateProject()" class="px-3 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 text-sm font-medium">Desativar</button>
                    <button type="button" onclick="markProjectPaid()" class="px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">Regularizar</button>
                </div>
            </div>
        </section>

        <section class="bg-white rounded-xl border border-gray-200">
            <div class="border-b border-gray-200 px-4 py-3">
                <div class="tabs-scrollable gap-2" id="projectTabs">
                    <?php 
                    $tabsDefinition = [
                        'overview' => 'Visao geral',
                        'training' => 'Treinamento',
                        'tasks' => 'Tarefas',
                        'tickets' => 'Chamados',
                        'comments' => 'Comentarios',
                        'files' => 'Arquivos',
                        'notes' => 'Notas',
                        'briefing' => 'Briefing',
                        'contracts' => 'Contratos',
                        'proposals' => 'Propostas',
                        'invoices' => 'Notas Fiscais',
                        'checklists' => 'Checklist' // Added Checklist tab
                    ];
                    
                    foreach ($tabsDefinition as $key => $label): 
                        $isVisible = in_array($key, $visibleTabs);
                    ?>
                        <button class="project-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 relative pr-9 transition-all group border border-transparent" data-tab="<?= $key ?>">
                            <?= $label ?>
                            <span onclick="toggleTabVisibility(event, '<?= $key ?>')" 
                                  class="absolute right-1 top-1/2 -translate-y-1/2 p-1.5 rounded-md hover:bg-gray-200 transition-colors z-20" 
                                  title="<?= $isVisible ? 'Visivel para o cliente' : 'Oculto para o cliente' ?>">
                                <i class="fas <?= $isVisible ? 'fa-eye text-green-500' : 'fa-eye-slash text-red-500' ?> text-xs"></i>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="p-5 space-y-6">
                <div id="tab-overview" class="project-tab-panel">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <!-- Coluna Principal (Formulário) - 8 colunas -->
                        <div class="lg:col-span-8">
                    <form id="projectOverviewForm" class="grid grid-cols-1 md:grid-cols-2 gap-4" onsubmit="saveProjectOverview(event)">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nome do projeto</label>
                            <input type="text" id="projectName" class="w-full px-3 py-2 border border-gray-300 rounded-lg" value="<?= htmlspecialchars($project['name'] ?? '') ?>" required>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Projeto</label>
                            <select id="projectTypeSelect" onchange="toggleWebFieldsByType()" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                <?php $currentType = $project['project_type'] ?? 'WEBSITE'; ?>
                                <option value="WEBSITE" <?= $currentType === 'WEBSITE' ? 'selected' : '' ?>>Site / Sistema Web</option>
                                <option value="REVISTA" <?= $currentType === 'REVISTA' ? 'selected' : '' ?>>Revista</option>
                                <option value="GRAFICO" <?= $currentType === 'GRAFICO' ? 'selected' : '' ?>>Projeto Grafico</option>
                                <option value="OUTRO" <?= $currentType === 'OUTRO' ? 'selected' : '' ?>>Outro</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Projetos que nao sao site/sistema web nao precisam de dominio, URL, repositorio nem hospedagem WHM.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                            <select id="projectStatus" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                <option value="active" <?= ($project['status'] ?? '') === 'active' ? 'selected' : '' ?>>Ativo</option>
                                <option value="inactive" <?= ($project['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inativo</option>
                                <option value="suspended" <?= ($project['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspenso</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Lifecycle</label>
                            <select id="projectLifecycle" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                <option value="IN_PROGRESS" <?= ($project['lifecycle_status'] ?? '') === 'IN_PROGRESS' ? 'selected' : '' ?>>Em andamento</option>
                                <option value="PENDING_APPROVAL" <?= ($project['lifecycle_status'] ?? '') === 'PENDING_APPROVAL' ? 'selected' : '' ?>>Em aprovação</option>
                                <option value="PLANNED" <?= ($project['lifecycle_status'] ?? '') === 'PLANNED' ? 'selected' : '' ?>>Planejado</option>
                                <option value="ON_HOLD" <?= ($project['lifecycle_status'] ?? '') === 'ON_HOLD' ? 'selected' : '' ?>>Pausado</option>
                                <option value="COMPLETED" <?= ($project['lifecycle_status'] ?? '') === 'COMPLETED' ? 'selected' : '' ?>>Concluido</option>
                                <option value="CANCELED" <?= ($project['lifecycle_status'] ?? '') === 'CANCELED' ? 'selected' : '' ?>>Cancelado</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Data de inicio</label>
                            <input type="date" id="projectStartDate" class="w-full px-3 py-2 border border-gray-300 rounded-lg" value="<?= htmlspecialchars($project['start_date'] ?? '') ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Prazo</label>
                            <input type="date" id="projectDueDate" class="w-full px-3 py-2 border border-gray-300 rounded-lg" value="<?= htmlspecialchars($project['due_date'] ?? '') ?>">
                        </div>
                        <div class="web-only-field">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Dominio</label>
                            <input type="text" id="projectDomain" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="ex: meusite.com.br" value="<?= htmlspecialchars($project['domain'] ?? '') ?>">
                        </div>
                        <div class="web-only-field">
                            <label class="block text-sm font-medium text-gray-700 mb-1">URL principal</label>
                            <input type="url" id="projectMainUrl" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="https://site.com.br" value="<?= htmlspecialchars($project['main_url'] ?? '') ?>">
                        </div>
                        <div class="web-only-field">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Repositorio</label>
                            <input type="url" id="projectRepository" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="https://github.com/..." value="<?= htmlspecialchars($project['repository_url'] ?? '') ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Plano de manutencao</label>
                            <select id="projectMaintenance" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                <option value="NONE" <?= ($project['maintenance_plan_type'] ?? '') === 'NONE' ? 'selected' : '' ?>>Sem manutencao</option>
                                <option value="MONTHLY" <?= ($project['maintenance_plan_type'] ?? '') === 'MONTHLY' ? 'selected' : '' ?>>Mensal</option>
                                <option value="QUARTERLY" <?= ($project['maintenance_plan_type'] ?? '') === 'QUARTERLY' ? 'selected' : '' ?>>Trimestral</option>
                                <option value="ADHOC" <?= ($project['maintenance_plan_type'] ?? '') === 'ADHOC' ? 'selected' : '' ?>>Avulso</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">SLA prioridade</label>
                            <select id="projectSla" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                <option value="P1" <?= ($project['sla_priority'] ?? '') === 'P1' ? 'selected' : '' ?>>P1</option>
                                <option value="P2" <?= ($project['sla_priority'] ?? '') === 'P2' ? 'selected' : '' ?>>P2</option>
                                <option value="P3" <?= ($project['sla_priority'] ?? '') === 'P3' ? 'selected' : '' ?>>P3</option>
                                <option value="P4" <?= ($project['sla_priority'] ?? '') === 'P4' ? 'selected' : '' ?>>P4</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Descricao</label>
                            <textarea id="projectDescription" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?= htmlspecialchars($project['description'] ?? '') ?></textarea>
                        </div>
                        <div class="md:col-span-2 border-t border-gray-200 pt-4 mt-2 web-only-field">
                            <h3 class="text-sm font-semibold text-gray-900 mb-3">WHM / Hosting</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">WHM account</label>
                                    <input type="text" id="projectWhmAccount" list="projectWhmAccounts" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="ex: cliente123" value="<?= htmlspecialchars($project['whm_account_ref'] ?? '') ?>">
                                    <datalist id="projectWhmAccounts">
                                        <?php foreach ($whmAccounts as $acc): ?>
                                            <option value="<?= htmlspecialchars($acc['username']) ?>"><?= htmlspecialchars(($acc['username'] ?? '') . ' - ' . ($acc['domain'] ?? '')) ?></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Servidor WHM</label>
                                    <select id="projectWhmServer" class="w-full px-3 py-2 border border-gray-300 rounded-lg" onchange="loadWhmPackages()">
                                        <option value="">Usar configuracao global</option>
                                        <?php foreach ($whmServers as $server): ?>
                                            <option value="<?= (int)$server['id'] ?>" <?= ($project['whm_server_id'] ?? '') == $server['id'] ? 'selected' : '' ?>><?= htmlspecialchars(($server['name'] ?? '') . ' - ' . ($server['api_base_url'] ?? '')) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Plano WHM</label>
                                    <select id="projectWhmPlan" class="w-full px-3 py-2 border border-gray-300 rounded-lg" data-initial="<?= htmlspecialchars($project['whm_plan'] ?? '') ?>">
                                        <option value="">Selecione um plano</option>
                                    </select>
                                    <p class="text-xs text-gray-500 mt-1">A lista vem do WHM quando configurado.</p>
                                </div>
                            </div>
                        </div>

                        <div class="md:col-span-2 border-t border-gray-200 pt-4 mt-2">
                            <h3 class="text-sm font-semibold text-gray-900 mb-3">Membros</h3>
                            <input type="text" id="projectMembersSearch" class="w-full mb-2 px-3 py-2 border border-gray-300 rounded-lg" placeholder="Buscar usuario...">
                            <!-- Lista de checkboxes em vez de <select multiple> — o select nativo exige
                                 Ctrl+clique pra marcar mais de um item, o que não é óbvio pra quem usa. -->
                            <div id="projectMembers" class="w-full h-40 overflow-y-auto px-2 py-2 border border-gray-300 rounded-lg space-y-0.5">
                                <?php foreach ($internalUsers as $user): ?>
                                    <label class="flex items-center gap-2 px-2 py-1.5 rounded hover:bg-gray-50 cursor-pointer text-sm" data-member-row>
                                        <input type="checkbox" class="project-member-checkbox rounded border-gray-300" value="<?= (int)$user['id'] ?>" <?= in_array((int)$user['id'], $memberIds, true) ? 'checked' : '' ?>>
                                        <span><?= htmlspecialchars(($user['name'] ?? 'Usuario') . ' (' . ($user['email'] ?? '-') . ')') ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Somente usuarios internos (nao clientes). Marque quantos precisar.</p>
                        </div>

                        <div class="md:col-span-2 flex items-center justify-end">
                            <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                                <i class="fas fa-save mr-2"></i>Salvar alteracoes
                            </button>
                        </div>
                    </form>
                        </div>

                        <!-- Coluna Lateral (Ações) - 4 colunas -->
                        <div class="lg:col-span-4 space-y-4">
                            <!-- Seção Gerenciar Hospedagem WHM -->
                            <div id="whmManagementSection" class="border border-gray-200 rounded-lg p-4 bg-gray-50" style="<?= !empty($project['whm_account_ref']) ? '' : 'display: none;' ?>">
                                <h3 class="text-sm font-semibold text-gray-900 mb-3 flex items-center">
                                    <i class="fas fa-server text-blue-600 mr-2"></i>
                                    Gerenciar Hospedagem
                                </h3>
                                <div class="space-y-2">
                                    <button id="whmSuspendBtn" onclick="whmSuspendProjectAdmin()" class="w-full px-4 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-medium text-sm" style="display: none;">
                                        <i class="fas fa-pause mr-2"></i>Suspender Conta
                                    </button>
                                    <button id="whmUnsuspendBtn" onclick="whmUnsuspendProjectAdmin()" class="w-full px-4 py-2.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-medium text-sm" style="display: none;">
                                        <i class="fas fa-play mr-2"></i>Reativar Conta
                                    </button>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">Suspender/reativar no servidor WHM</p>
                            </div>

                            <!-- Seção Mudar de Plano -->
                            <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                                <h3 class="text-sm font-semibold text-gray-900 mb-3 flex items-center">
                                    <i class="fas fa-exchange-alt text-purple-600 mr-2"></i>
                                    Mudar de Plano
                                </h3>
                                <div class="space-y-3">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Novo Plano</label>
                                        <select id="changePlanSelect" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm">
                                            <option value="">Selecione um novo plano...</option>
                                            <?php foreach ($plans as $plan): ?>
                                                <option value="<?= (int)$plan['id'] ?>">
                                                    <?= htmlspecialchars($plan['name']) ?>
                                                    <?php if (!$hideClientValues): ?>
                                                    (R$ <?= number_format($plan['price'] ?? $plan['monthly_value'] ?? 0, 2, ',', '.') ?>)
                                                    <?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <button onclick="changeProjectPlanAdmin()" class="w-full px-4 py-2.5 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition font-medium text-sm">
                                        <i class="fas fa-sync-alt mr-2"></i>Atualizar Plano e Assinatura
                                    </button>
                                    <p class="text-xs text-gray-500">A assinatura no Asaas será atualizada automaticamente</p>
                                </div>
                            </div>

                            <!-- Seção Valor do Projeto (desenvolvimento avulso, separado da mensalidade) -->
                            <?php if ($hideClientValues): ?>
                            <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                                <h3 class="text-sm font-semibold text-gray-900 mb-3 flex items-center">
                                    <i class="fas fa-file-invoice-dollar text-gray-400 mr-2"></i>
                                    Valor do Projeto
                                </h3>
                                <p class="text-xs text-gray-500">Valores financeiros ocultos para seu perfil de acesso.</p>
                            </div>
                            <?php else: ?>
                            <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                                <h3 class="text-sm font-semibold text-gray-900 mb-3 flex items-center">
                                    <i class="fas fa-file-invoice-dollar text-emerald-600 mr-2"></i>
                                    Valor do Projeto
                                </h3>
                                <div class="space-y-3">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Valor total (desenvolvimento)</label>
                                        <div class="flex gap-2">
                                            <input type="number" id="devValueInput" step="0.01" min="0" placeholder="0,00"
                                                   value="<?= $project['development_value'] !== null ? number_format((float)$project['development_value'], 2, '.', '') : '' ?>"
                                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm">
                                            <button onclick="saveDevelopmentValue()" class="px-3 py-2 bg-gray-700 text-white rounded-lg hover:bg-gray-800 text-sm" title="Salvar valor">
                                                <i class="fas fa-save"></i>
                                            </button>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1">Separado do plano de manutenção mensal — pra cobrança fechada de desenvolvimento.</p>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2 text-center">
                                        <div class="bg-white rounded-lg border border-gray-200 p-2">
                                            <p class="text-[10px] text-gray-500 uppercase font-semibold">Recebido</p>
                                            <p id="devValuePaid" class="text-sm font-bold text-emerald-600">R$ 0,00</p>
                                        </div>
                                        <div class="bg-white rounded-lg border border-gray-200 p-2">
                                            <p class="text-[10px] text-gray-500 uppercase font-semibold">Saldo devedor</p>
                                            <p id="devValueBalance" class="text-sm font-bold text-red-600">R$ 0,00</p>
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-[10px] text-gray-500 uppercase font-semibold mb-1">Pagamentos / Cobranças</p>
                                        <div id="devChargesList" class="space-y-1 max-h-48 overflow-y-auto">
                                            <p class="text-gray-400 text-xs text-center py-2">Carregando...</p>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2">
                                        <button onclick="showRegisterManualPaymentModal()" class="px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-xs font-medium">
                                            <i class="fas fa-hand-holding-usd mr-1"></i>Registrar Recebido
                                        </button>
                                        <button onclick="showGenerateChargeModal()" class="px-3 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 text-xs font-medium">
                                            <i class="fas fa-file-invoice mr-1"></i>Gerar Cobrança
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div id="tab-training" class="project-tab-panel hidden space-y-4">
                    <div class="flex justify-between items-center mb-4 bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Treinamento do Projeto</h3>
                            <p class="text-sm text-gray-500">Adicione vídeos do YouTube para treinamento do cliente.</p>
                        </div>
                        <button onclick="showAddVideoModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium flex items-center gap-2">
                            <i class="fas fa-plus"></i> Adicionar Vídeo
                        </button>
                    </div>
                    
                    <div id="trainingVideosList" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Vídeos serão inseridos aqui -->
                        <div class="col-span-full py-12 text-center text-gray-400">
                             <i class="fas fa-video text-4xl mb-3 opacity-20"></i>
                             <p>Nenhum vídeo de treinamento adicionado ainda.</p>
                        </div>
                    </div>
                </div>

                <!-- Aba Tarefas (Kanban) -->
                <div id="tab-tasks" class="project-tab-panel hidden">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">Quadro de Tarefas</h3>
                        <button onclick="showNewTaskModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                            <i class="fas fa-plus mr-2"></i>Nova Tarefa
                        </button>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4" id="kanbanBoard">
                        <!-- Não Iniciado -->
                        <div class="bg-gray-50 rounded-lg p-3">
                            <h4 class="font-semibold text-sm text-gray-700 mb-3 flex items-center">
                                <span class="w-3 h-3 bg-gray-400 rounded-full mr-2"></span>
                                Não Iniciado
                            </h4>
                            <div class="space-y-2 min-h-[200px]" id="kanban-not_started" data-status="not_started">
                                <!-- Cards de tarefas serão inseridos aqui -->
                            </div>
                        </div>
                        
                        <!-- Em Progresso -->
                        <div class="bg-blue-50 rounded-lg p-3">
                            <h4 class="font-semibold text-sm text-blue-700 mb-3 flex items-center">
                                <span class="w-3 h-3 bg-blue-500 rounded-full mr-2"></span>
                                Em Progresso
                            </h4>
                            <div class="space-y-2 min-h-[200px]" id="kanban-in_progress" data-status="in_progress">
                                <!-- Cards de tarefas serão inseridos aqui -->
                            </div>
                        </div>
                        
                        <!-- Em Teste -->
                        <div class="bg-yellow-50 rounded-lg p-3">
                            <h4 class="font-semibold text-sm text-yellow-700 mb-3 flex items-center">
                                <span class="w-3 h-3 bg-yellow-500 rounded-full mr-2"></span>
                                Em Teste
                            </h4>
                            <div class="space-y-2 min-h-[200px]" id="kanban-testing" data-status="testing">
                                <!-- Cards de tarefas serão inseridos aqui -->
                            </div>
                        </div>
                        
                        <!-- Aguardando Feedback -->
                        <div class="bg-purple-50 rounded-lg p-3">
                            <h4 class="font-semibold text-sm text-purple-700 mb-3 flex items-center">
                                <span class="w-3 h-3 bg-purple-500 rounded-full mr-2"></span>
                                Aguardando Feedback
                            </h4>
                            <div class="space-y-2 min-h-[200px]" id="kanban-awaiting_feedback" data-status="awaiting_feedback">
                                <!-- Cards de tarefas serão inseridos aqui -->
                            </div>
                        </div>
                        
                        <!-- Completo -->
                        <div class="bg-green-50 rounded-lg p-3">
                            <h4 class="font-semibold text-sm text-green-700 mb-3 flex items-center">
                                <span class="w-3 h-3 bg-green-500 rounded-full mr-2"></span>
                                Completo
                            </h4>
                            <div class="space-y-2 min-h-[200px]" id="kanban-completed" data-status="completed">
                                <!-- Cards de tarefas serão inseridos aqui -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Aba Tickets (Chamados) -->
                <div id="tab-tickets" class="project-tab-panel hidden space-y-4">
                    <div class="flex flex-col md:flex-row justify-between items-center bg-gray-50 p-4 rounded-lg border border-gray-200 gap-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Chamados do Projeto</h3>
                            <p class="text-sm text-gray-500">Gerencie solicitações de suporte vinculadas a este projeto.</p>
                        </div>
                        <button type="button" onclick="openCreateProjectTicket()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium flex items-center gap-2 transition shadow-sm">
                             <i class="fas fa-plus"></i> Abrir Chamado
                        </button>
                    </div>

                    <div class="overflow-hidden border border-gray-200 rounded-xl bg-white shadow-sm">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                <tr>
                                    <th class="text-left px-4 py-3 font-medium uppercase text-xs tracking-wider">Assunto</th>
                                    <th class="text-left px-4 py-3 font-medium uppercase text-xs tracking-wider">Status</th>
                                    <th class="text-left px-4 py-3 font-medium uppercase text-xs tracking-wider">Prioridade</th>
                                    <th class="text-left px-4 py-3 font-medium uppercase text-xs tracking-wider">Serviço</th>
                                    <th class="text-left px-4 py-3 font-medium uppercase text-xs tracking-wider">Última Atualização</th>
                                    <th class="text-right px-4 py-3 font-medium uppercase text-xs tracking-wider">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="projectTicketsList" class="divide-y divide-gray-100">
                                <tr><td colspan="6" class="p-8 text-center text-gray-400">
                                    <i class="fas fa-spinner fa-spin mr-2"></i>Carregando chamados...
                                </td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Aba Notas -->
                <div id="tab-notes" class="project-tab-panel hidden">
                    <div class="mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 mb-3">Notas</h3>
                        <p class="text-sm text-gray-600 mb-4">Anotações internas do projeto com editor de texto completo.</p>
                        
                        <button onclick="addNote()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                            <i class="fas fa-sticky-note mr-2"></i>
                            Nova Nota
                        </button>
                    </div>
                    
                    <div class="space-y-3" id="notesList">
                        <!-- Notas serão inseridas aqui -->
                    </div>
                </div>

                <!-- Aba Comentários -->
                <div id="tab-comments" class="project-tab-panel hidden">
                    <div class="mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 mb-3">Comentários do Projeto</h3>
                        <p class="text-sm text-gray-600 mb-4">Converse com a equipe e o cliente sobre o andamento do projeto.</p>
                        
                        <!-- Formulário de novo comentário -->
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-4">
                            <textarea id="newCommentText" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg mb-2" placeholder="Digite seu comentário..."></textarea>
                            <div class="flex items-center justify-between">
                                <label class="flex items-center text-sm text-gray-700">
                                    <input type="checkbox" id="commentIsInternal" class="mr-2">
                                    <span>Comentário interno (apenas equipe)</span>
                                </label>
                                <button onclick="addComment()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                                    <i class="fas fa-paper-plane mr-2"></i>Enviar
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Lista de comentários -->
                    <div class="space-y-3" id="commentsList">
                        <!-- Comentários serão inseridos aqui -->
                    </div>
                </div>

                <!-- Aba Arquivos -->
                <div id="tab-files" class="project-tab-panel hidden">
                    <div class="mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 mb-3">Arquivos do Projeto</h3>
                        <p class="text-sm text-gray-600 mb-4">Faça upload de arquivos relacionados ao projeto. Arraste e solte ou clique para selecionar.</p>
                        
                        <!-- Área de upload drag & drop -->
                        <div id="dropZone" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center bg-gray-50 hover:bg-gray-100 transition cursor-pointer mb-4">
                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                            <p class="text-gray-700 font-medium mb-1">Arraste arquivos aqui ou clique para selecionar</p>
                            <p class="text-sm text-gray-500">Tamanho máximo: 50MB por arquivo</p>
                            <input type="file" id="fileInput" class="hidden" multiple>
                        </div>
                        
                        <!-- Opções de upload -->
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 mb-4 hidden" id="uploadOptions">
                            <div class="flex items-center justify-between">
                                <label class="flex items-center text-sm text-gray-700">
                                    <input type="checkbox" id="fileIsPublic" checked class="mr-2">
                                    <span>Visível para o cliente</span>
                                </label>
                                <button onclick="uploadFiles()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium">
                                    <i class="fas fa-upload mr-2"></i>Fazer Upload
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Lista de arquivos -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="filesList">
                        <!-- Arquivos serão inseridos aqui -->
                    </div>
                </div>

                <!-- Aba Briefings -->
                <div id="tab-briefing" class="project-tab-panel hidden">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-1">Briefings do Projeto</h3>
                            <p class="text-sm text-gray-600">Briefings estruturados baseados em templates</p>
                        </div>
                        <?php if ($userRole !== 'client'): ?>
                        <button onclick="showNewBriefingModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                            <i class="fas fa-plus mr-2"></i>Novo Briefing
                        </button>
                        <?php endif; ?>
                    </div>

                    <!-- Lista de Briefings -->
                    <div id="briefingsList" class="space-y-4">
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                            <p>Carregando briefings...</p>
                        </div>
                    </div>
                </div>

                <!-- Aba Contratos Renovada -->
                <div id="tab-contracts" class="project-tab-panel hidden space-y-4">
                    <div class="flex justify-between items-center bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Contratos do Projeto</h3>
                            <p class="text-sm text-gray-500">Gerencie e gere contratos automáticos para este projeto.</p>
                        </div>
                        <button onclick="openProjectDocModal('CONTRACT')" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium flex items-center gap-2">
                             <i class="fas fa-plus"></i> Novo Contrato
                        </button>
                    </div>

                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="w-full text-sm bg-white">
                            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                <tr>
                                    <th class="text-left px-4 py-3 font-medium">Título</th>
                                    <th class="text-left px-4 py-3 font-medium">Status</th>
                                    <th class="text-left px-4 py-3 font-medium">Criado em</th>
                                    <th class="text-left px-4 py-3 font-medium">Link Público</th>
                                    <th class="text-right px-4 py-3 font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="projectContractsList">
                                <tr><td colspan="5" class="p-4 text-center text-gray-400">Carregando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Aba Propostas Renovada -->
                <div id="tab-proposals" class="project-tab-panel hidden space-y-4">
                    <div class="flex justify-between items-center bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Propostas Comerciais</h3>
                            <p class="text-sm text-gray-500">Envie propostas detalhadas e acompanhe o aceite.</p>
                        </div>
                        <button onclick="openProjectDocModal('PROPOSAL')" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 text-sm font-medium flex items-center gap-2">
                             <i class="fas fa-plus"></i> Nova Proposta
                        </button>
                    </div>

                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="w-full text-sm bg-white">
                            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                <tr>
                                    <th class="text-left px-4 py-3 font-medium">Título</th>
                                    <th class="text-left px-4 py-3 font-medium">Status</th>
                                    <th class="text-left px-4 py-3 font-medium">Criado em</th>
                                    <th class="text-left px-4 py-3 font-medium">Link Público</th>
                                    <th class="text-right px-4 py-3 font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="projectProposalsList">
                                <tr><td colspan="5" class="p-4 text-center text-gray-400">Carregando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Aba Checklists -->
                <div id="tab-checklists" class="project-tab-panel hidden space-y-4">
                    <div class="flex justify-between items-center bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Checklists do Projeto</h3>
                            <p class="text-sm text-gray-500">Acompanhe tarefas de entrega vinculadas a este projeto usando um modelo de checklist.</p>
                        </div>
                        <button onclick="openProjectDocModal('CHECKLIST')" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium flex items-center gap-2">
                             <i class="fas fa-plus"></i> Novo Checklist
                        </button>
                    </div>

                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="w-full text-sm bg-white">
                            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                <tr>
                                    <th class="text-left px-4 py-3 font-medium">Título</th>
                                    <th class="text-left px-4 py-3 font-medium">Status</th>
                                    <th class="text-left px-4 py-3 font-medium">Criado em</th>
                                    <th class="text-left px-4 py-3 font-medium">Link Público</th>
                                    <th class="text-right px-4 py-3 font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="projectChecklistsList">
                                <tr><td colspan="5" class="p-4 text-center text-gray-400">Carregando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Aba Notas Fiscais -->
                <div id="tab-invoices" class="project-tab-panel hidden space-y-4">
                    <div class="mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 mb-3">Notas Fiscais do Projeto</h3>
                        <p class="text-sm text-gray-600 mb-4">Faça upload de notas fiscais em PDF para o cliente visualizar.</p>
                    </div>

                    <!-- Formulário de Upload -->
                    <form id="invoiceUploadForm" class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-4" onsubmit="uploadInvoice(event)">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Número da NF</label>
                                <input type="text" id="invoiceNumber" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Ex: 12345">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Data de Emissão</label>
                                <input type="date" id="invoiceIssueDate" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Valor (R$)</label>
                                <input type="number" step="0.01" min="0" id="invoiceAmount" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="0.00">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Arquivo PDF <span class="text-red-500">*</span></label>
                                <input type="file" id="invoiceFile" accept=".pdf" required onchange="autoParsePdfInvoice(this, false)" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                <div id="pdfParseStatus" class="hidden"></div>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Observações</label>
                                <textarea id="invoiceNotes" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Observações adicionais..."></textarea>
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                                <i class="fas fa-upload mr-2"></i>Enviar Nota Fiscal
                            </button>
                        </div>
                    </form>

                    <!-- Lista de Notas Fiscais -->
                    <div class="border border-gray-200 rounded-lg overflow-hidden">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="text-left px-3 py-2">Arquivo</th>
                                    <th class="text-left px-3 py-2">Número NF</th>
                                    <th class="text-left px-3 py-2">Data Emissão</th>
                                    <th class="text-left px-3 py-2">Valor</th>
                                    <th class="text-left px-3 py-2">Upload</th>
                                    <th class="text-right px-3 py-2">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="invoicesList">
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-gray-500">
                                        <i class="fas fa-spinner fa-spin mr-2"></i>Carregando...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<?php include __DIR__ . '/partials/modal_create_ticket.php'; ?>

<script>
    const PROJECT_ID = <?= json_encode($projectId) ?>;
    const CLIENT_ID = <?= json_encode($clientId) ?>;

    function openCreateProjectTicket() {
        console.log('openCreateProjectTicket called');
        console.log('CLIENT_ID:', CLIENT_ID, 'PROJECT_ID:', PROJECT_ID);
        // Usa a função global do partial, passando IDs para pre-seleção
        if (typeof openCreateModal === 'function') {
            openCreateModal(CLIENT_ID, PROJECT_ID)
                .then(() => console.log('Modal opened'))
                .catch(e => console.error('Error opening modal:', e));
        } else {
            console.error('Modal function openCreateModal not found');
        }
    }

    // Carregar Tickets
    async function loadProjectTickets() {
        const tbody = document.getElementById('projectTicketsList');
        // Se a aba não estiver visível, talvez não carregar? 
        // Mas vamos carregar sempre que chamar para garantir
        
        try {
            // Reusing api_tickets logic assuming it supports filtering by project_id in list
            // Se não suportar, teremos que ajustar api_tickets.php
            // Vou assumir que api_tickets?action=list&project_id=X funciona ou vou implementar.
            // O endpoint atual de tickets lista TODOS. 
            // Vou tentar filtrar no front ou passar parametro.
            
            const res = await fetch(`api_tickets.php?action=list&project_id=${PROJECT_ID}`);
            const data = await res.json();
            
            if (data.success && data.tickets.length > 0) {
                tbody.innerHTML = data.tickets.map(t => {
                    // Status style
                    let statusClass = 'bg-gray-100 text-gray-700';
                    let statusLabel = t.status;
                    if(t.status==='open') { statusClass='bg-blue-100 text-blue-700'; statusLabel='Aberto'; }
                    else if(t.status==='in_progress') { statusClass='bg-yellow-100 text-yellow-700'; statusLabel='Em Andamento'; }
                    else if(t.status==='resolved') { statusClass='bg-green-100 text-green-700'; statusLabel='Resolvido'; }
                    
                    // Priority style
                    let prioIcon = '';
                    if(t.priority==='urgent') prioIcon = '<i class="fas fa-fire text-red-500 mr-1" title="Urgente"></i>';
                    else if(t.priority==='high') prioIcon = '<i class="fas fa-exclamation-circle text-orange-500 mr-1" title="Alta"></i>';

                    return `
                        <tr class="hover:bg-gray-50 transition cursor-pointer" onclick="window.location.href='admin.php?section=tickets&view=${t.id}'"> <!-- Redireciona para gestão de tickets -->
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-900">${t.subject}</p>
                                <p class="text-xs text-gray-500">dept: ${t.department || '-'}</p>
                            </td>
                            <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-medium ${statusClass}">${statusLabel}</span></td>
                            <td class="px-4 py-3 text-gray-600 text-sm">${prioIcon} ${t.priority}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">${t.service || '-'}</td>
                             <td class="px-4 py-3 text-sm text-gray-500">${new Date(t.updated_at).toLocaleDateString()}</td>
                            <td class="px-4 py-3 text-right">
                                <button class="text-blue-600 hover:text-blue-800 p-1"><i class="fas fa-eye"></i></button>
                            </td>
                        </tr>
                    `;
                }).join('');
            } else {
                tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-gray-500">Nenhum chamado encontrado para este projeto.</td></tr>';
            }
        } catch(e) {
            console.error(e);
            tbody.innerHTML = '<tr><td colspan="6" class="p-4 text-center text-red-500">Erro ao carregar chamados.</td></tr>';
        }
    }

    // Hook into tab switching to load tickets
    document.addEventListener('DOMContentLoaded', () => {
        // Se a aba inicial for tickets, carregar
        if (new URLSearchParams(window.location.search).get('tab') === 'tickets') {
            loadProjectTickets();
        }
        
        // Adicionar listener nos botões de aba
        document.querySelectorAll('.project-tab').forEach(btn => {
            btn.addEventListener('click', () => {
                if (btn.dataset.tab === 'tickets') loadProjectTickets();
            });
        });
    });
</script>

<script src="https://cdn.tailwindcss.com"></script>

    <!-- Modal de Notas com WYSIWYG -->
    <div id="noteModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg max-w-3xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900" id="noteModalTitle">Nova Nota</h2>
                <button onclick="closeNoteModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form id="noteForm" class="p-4 space-y-4" onsubmit="saveNote(event)">
                <input type="hidden" id="noteId">
                
                <!-- Título -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Título <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="noteTitle" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                
                <!-- Conteúdo com WYSIWYG -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Conteúdo</label>
                    <textarea id="noteContent" class="w-full px-3 py-2 border border-gray-300 rounded-lg" rows="8"></textarea>
                </div>
                
                <!-- Botões -->
                <div class="flex items-center justify-end gap-2 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeNoteModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Salvar Nota
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de Tarefa -->
    <div id="taskModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900" id="taskModalTitle">Nova Tarefa</h2>
                <button onclick="closeTaskModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form id="taskForm" class="p-4 space-y-4" onsubmit="saveTaskFromProject(event)">
                <input type="hidden" id="taskId">
                <input type="hidden" id="taskProjectId" value="<?= $projectId ?>">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Assunto <span class="text-red-500">*</span></label>
                    <input type="text" id="taskTitle" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Data de Início</label>
                        <input type="date" id="taskStartDate" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Data de Vencimento</label>
                        <input type="date" id="taskDueDate" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Prioridade</label>
                        <select id="taskPriority" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            <option value="low">Baixa</option>
                            <option value="medium" selected>Média</option>
                            <option value="high">Alta</option>
                            <option value="urgent">Urgente</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Responsável</label>
                        <select id="taskAssignedTo" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            <option value="">Selecione...</option>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Descrição</label>
                    <textarea id="taskDescription" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></textarea>
                </div>
                
                <div class="flex items-center justify-end gap-2 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeTaskModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">Cancelar</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Salvar Tarefa</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Editar Nota Fiscal -->
    <div id="editInvoiceModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Editar Nota Fiscal</h2>
                <button onclick="closeEditInvoiceModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form id="editInvoiceForm" class="p-4 space-y-4" onsubmit="saveInvoiceEdit(event)">
                <input type="hidden" id="editInvoiceId">
                <input type="hidden" id="editInvoiceProjectId" value="<?= $projectId ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Número da NF</label>
                        <input type="text" id="editInvoiceNumber" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Ex: 12345">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Data de Emissão</label>
                        <input type="date" id="editInvoiceIssueDate" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Valor (R$)</label>
                        <input type="number" step="0.01" min="0" id="editInvoiceAmount" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Arquivo PDF <span class="text-gray-400 text-xs">(Opcional)</span></label>
                        <input type="file" id="editInvoiceFile" accept=".pdf" onchange="autoParsePdfInvoice(this, true)" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <div id="editPdfParseStatus" class="hidden"></div>
                        <p class="text-xs text-gray-500 mt-1">Deixe em branco para manter o arquivo atual.</p>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Observações</label>
                    <textarea id="editInvoiceNotes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></textarea>
                </div>
                
                <div class="flex items-center justify-end gap-2 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeEditInvoiceModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">Cancelar</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>

<script src="https://cdn.ckeditor.com/4.25.1-lts/standard/ckeditor.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="js/ajax-helper.js"></script>

<script>
    const projectId = <?= (int)$projectId ?>;
    const clientId = <?= (int)$clientId ?>;
    const initialTab = <?= json_encode($initialTab) ?>;
    const planOptions = <?= json_encode($plans, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    // Perfil sem acesso a valores financeiros (permissão 'clientes_ocultar_valores') —
    // usado pro JS não tentar re-renderizar preço em cima de dados que o servidor
    // já mandou mascarados/sem esses campos.
    const hideClientValues = <?= $hideClientValues ? 'true' : 'false' ?>;

    let projectCache = null;
    let contractsLoaded = false;
    let proposalsLoaded = false;
    let briefingLoaded = false;
    let checklistsLoaded = false;
    let invoicesLoaded = false;
    let billingLoaded = false;
    let tasksLoaded = false;
    let commentsLoaded = false;
    let filesLoaded = false;
    let notesLoaded = false;

    function formatCurrency(value) {
        const number = Number(value || 0);
        return number.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
            return map[char] || char;
        });
    }

    async function fetchJsonSafe(url, options = {}) {
        const response = await fetch(url, options);
        const text = await response.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            throw new Error(text || 'Resposta invalida do servidor');
        }
        if (!response.ok || data.success === false) {
            throw new Error(data.message || 'Erro ao processar a solicitacao');
        }
        return data;
    }

    function setTab(tab, updateUrl = true) {
        document.querySelectorAll('.project-tab-panel').forEach((panel) => panel.classList.add('hidden'));
        const target = document.getElementById('tab-' + tab);
        if (target) {
            target.classList.remove('hidden');
        }

        document.querySelectorAll('.project-tab').forEach((btn) => {
            const isActive = btn.dataset.tab === tab;
            btn.classList.toggle('bg-blue-600', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('bg-gray-100', !isActive);
            btn.classList.toggle('text-gray-700', !isActive);
        });

        if (updateUrl) {
            const url = new URL(window.location.href);
            url.searchParams.set('project_id', String(projectId));
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url.toString());
        }

        if (tab === 'billing' && !billingLoaded) {
            loadBilling();
        }
        if (tab === 'tasks' && !tasksLoaded) {
            loadTasks();
        }
        if (tab === 'comments' && !commentsLoaded) {
            loadComments();
        }
        if (tab === 'files' && !filesLoaded) {
            loadFiles();
        }
        if (tab === 'notes' && !notesLoaded) {
            loadNotes();
        }
        if (tab === 'briefing') {
            loadBriefings();
        }
        if (tab === 'contracts' && !contractsLoaded) {
            loadContracts();
        }
        if (tab === 'proposals' && !proposalsLoaded) {
            loadProposals();
        }
        if (tab === 'checklists' && !checklistsLoaded) {
            loadChecklists();
        }
    }

    function initTabs() {
        document.querySelectorAll('.project-tab').forEach((btn) => {
            btn.addEventListener('click', () => setTab(btn.dataset.tab || 'overview'));
        });
        setTab(initialTab || 'overview', false);
    }

    function fillPlanSelect(selectId, selectedId = null) {
        const select = document.getElementById(selectId);
        if (!select) return;
        select.innerHTML = '<option value="">Selecione um plano</option>';
        (planOptions || []).forEach((plan) => {
            const option = document.createElement('option');
            option.value = plan.id;
            option.textContent = hideClientValues ? plan.name : `${plan.name} - ${formatCurrency(plan.price)}`;
            if (selectedId && String(plan.id) === String(selectedId)) {
                option.selected = true;
            }
            select.appendChild(option);
        });
    }

    function toggleBillingFields() {
        const mode = (document.getElementById('billingMode')?.value || 'PLAN').toUpperCase();
        const planWrapper = document.getElementById('billingPlanWrapper');
        const manualWrapper = document.getElementById('billingManualWrapper');
        const cycleWrapper = document.getElementById('billingCycleWrapper');

        if (planWrapper) planWrapper.classList.toggle('hidden', mode !== 'PLAN');
        if (manualWrapper) manualWrapper.classList.toggle('hidden', mode !== 'MANUAL');
        if (cycleWrapper) cycleWrapper.classList.toggle('hidden', mode !== 'MANUAL');
    }

    async function loadProject() {
        const data = await fetchJsonSafe(`api_projects.php?action=get&project_id=${projectId}`);
        projectCache = data.project || null;
        if (!projectCache) return;

        document.getElementById('projectName').value = projectCache.name || '';
        document.getElementById('projectStatus').value = projectCache.status || 'active';
        document.getElementById('projectLifecycle').value = projectCache.lifecycle_status || 'IN_PROGRESS';
        document.getElementById('projectStartDate').value = projectCache.start_date || '';
        document.getElementById('projectDueDate').value = projectCache.due_date || '';
        document.getElementById('projectDomain').value = projectCache.domain || '';
        document.getElementById('projectMainUrl').value = projectCache.main_url || '';
        document.getElementById('projectRepository').value = projectCache.repository_url || '';
        document.getElementById('projectMaintenance').value = projectCache.maintenance_plan_type || 'NONE';
        document.getElementById('projectSla').value = projectCache.sla_priority || 'P3';
        document.getElementById('projectDescription').value = projectCache.description || '';
        document.getElementById('projectWhmAccount').value = projectCache.whm_account_ref || '';
        document.getElementById('projectWhmServer').value = projectCache.whm_server_id || '';

        updateProjectHeader(projectCache);

        const members = Array.isArray(projectCache.members)
            ? projectCache.members.map((m) => String(m.user_id || m.id)).filter(Boolean)
            : [];
        document.querySelectorAll('#projectMembers .project-member-checkbox').forEach((cb) => {
            cb.checked = members.includes(cb.value);
        });

        await loadWhmPackages();
        if (projectCache.whm_plan) {
            const whmPlan = document.getElementById('projectWhmPlan');
            if (whmPlan && !Array.from(whmPlan.options).some((opt) => opt.value === projectCache.whm_plan)) {
                const option = document.createElement('option');
                option.value = projectCache.whm_plan;
                option.textContent = projectCache.whm_plan;
                whmPlan.appendChild(option);
            }
            if (whmPlan) whmPlan.value = projectCache.whm_plan;
        }

        // Controlar visibilidade dos botões WHM
        const whmSection = document.getElementById('whmManagementSection');
        const whmSuspendBtn = document.getElementById('whmSuspendBtn');
        const whmUnsuspendBtn = document.getElementById('whmUnsuspendBtn');
        
        if (projectCache.whm_account_ref) {
            whmSection.style.display = 'block';
            if (projectCache.status === 'suspended') {
                whmSuspendBtn.style.display = 'none';
                whmUnsuspendBtn.style.display = 'block';
            } else {
                whmSuspendBtn.style.display = 'block';
                whmUnsuspendBtn.style.display = 'none';
            }
        } else {
            whmSection.style.display = 'none';
        }

        // Preencher select de mudança de plano
        fillPlanSelect('changePlanSelect', projectCache.plan_id);
    }

    async function whmSuspendProjectAdmin() {
        if (!confirm('Deseja suspender a conta WHM deste projeto?\n\nIsso irá desativar o acesso ao cPanel/site.')) {
            return;
        }
        try {
            await fetchJsonSafe('api_projects.php?action=whm_suspend', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ project_id: projectId })
            });
            alert('Conta WHM suspensa com sucesso!');
            await loadProject();
        } catch (err) {
            alert('Erro ao suspender conta WHM: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function whmUnsuspendProjectAdmin() {
        if (!confirm('Deseja reativar a conta WHM deste projeto?')) {
            return;
        }
        try {
            await fetchJsonSafe('api_projects.php?action=whm_unsuspend', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ project_id: projectId })
            });
            alert('Conta WHM reativada com sucesso!');
            await loadProject();
        } catch (err) {
            alert('Erro ao reativar conta WHM: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function changeProjectPlanAdmin() {
        const newPlanId = document.getElementById('changePlanSelect').value;
        if (!newPlanId) {
            alert('Selecione um plano');
            return;
        }
        if (!confirm('Deseja mudar o plano deste projeto?\n\nA assinatura no Asaas será atualizada automaticamente com o novo valor.')) {
            return;
        }
        try {
            await fetchJsonSafe('api_projects.php?action=change_plan', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ project_id: projectId, new_plan_id: newPlanId })
            });
            alert('Plano alterado e assinatura Asaas atualizada com sucesso!');
            await loadProject();
        } catch (err) {
            alert('Erro ao mudar plano: ' + (err.message || 'Falha inesperada'));
        }
    }

    // ─── Valor do Projeto (desenvolvimento avulso, separado da mensalidade) ───

    function saveDevelopmentValue() {
        const raw = document.getElementById('devValueInput').value;
        const value = raw === '' ? null : parseFloat(raw);
        if (value !== null && (isNaN(value) || value < 0)) {
            alert('Valor inválido');
            return;
        }
        fetchJsonSafe('api_projects.php?action=update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: projectId, development_value: value })
        }).then(() => {
            loadProjectValueSummary();
        }).catch((err) => {
            alert('Erro ao salvar valor do projeto: ' + (err.message || 'Falha inesperada'));
        });
    }

    const DEV_CHARGE_STATUS_STYLE = {
        paid: { label: 'Pago', cls: 'bg-emerald-100 text-emerald-700' },
        pending: { label: 'Pendente', cls: 'bg-yellow-100 text-yellow-700' },
        overdue: { label: 'Vencido', cls: 'bg-red-100 text-red-700' },
        cancelled: { label: 'Cancelado', cls: 'bg-gray-100 text-gray-500' },
        draft: { label: 'Rascunho', cls: 'bg-gray-100 text-gray-500' }
    };

    async function loadProjectValueSummary() {
        const listEl = document.getElementById('devChargesList');
        const paidEl = document.getElementById('devValuePaid');
        const balanceEl = document.getElementById('devValueBalance');
        if (!listEl) return;

        try {
            const data = await fetchJsonSafe(`api_charges.php?action=list&project_id=${projectId}`);
            const charges = data.charges || [];
            const paidAmount = data.stats?.paid_amount || 0;
            const devValue = parseFloat(document.getElementById('devValueInput').value || 0);

            if (paidEl) paidEl.textContent = formatCurrency(paidAmount);
            if (balanceEl) balanceEl.textContent = formatCurrency(Math.max(0, devValue - paidAmount));

            if (charges.length === 0) {
                listEl.innerHTML = '<p class="text-gray-400 text-xs text-center py-2">Nenhum pagamento registrado ainda.</p>';
                return;
            }

            listEl.innerHTML = charges.map((c) => {
                const style = DEV_CHARGE_STATUS_STYLE[c.status] || DEV_CHARGE_STATUS_STYLE.pending;
                const dateStr = c.paid_at ? c.paid_at.substring(0, 10).split('-').reverse().join('/')
                    : (c.due_date ? c.due_date.split('-').reverse().join('/') : '');
                return `
                    <div class="flex items-center justify-between bg-white border border-gray-200 rounded-lg px-2 py-1.5">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-gray-800 truncate" title="${escapeHtml(c.description || '')}">${escapeHtml(c.description || '-')}</p>
                            <p class="text-[10px] text-gray-400">${dateStr}</p>
                        </div>
                        <div class="text-right flex items-center gap-2 shrink-0">
                            <span class="text-xs font-semibold text-gray-700">${formatCurrency(c.total_amount)}</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold ${style.cls}">${style.label}</span>
                        </div>
                    </div>
                `;
            }).join('');
        } catch (err) {
            listEl.innerHTML = `<p class="text-red-500 text-xs text-center py-2">Erro ao carregar: ${escapeHtml(err.message || '')}</p>`;
        }
    }

    async function showRegisterManualPaymentModal() {
        const { value: formValues } = await Swal.fire({
            title: 'Registrar Pagamento Recebido',
            html: `
                <p class="text-xs text-gray-500 mb-3 text-left">Pra quando o cliente já pagou por fora (PIX direto, dinheiro...). Não gera nenhuma cobrança no Asaas, é só pra controle.</p>
                <input id="swal-desc" class="swal2-input" placeholder="Descrição (ex: Entrada, Parcela 2)">
                <input id="swal-amount" type="number" step="0.01" min="0.01" class="swal2-input" placeholder="Valor recebido (R$)">
                <input id="swal-date" type="date" class="swal2-input" value="${new Date().toISOString().substring(0,10)}">
                <select id="swal-method" class="swal2-input">
                    <option value="PIX">PIX</option>
                    <option value="BOLETO">Boleto</option>
                    <option value="CREDIT_CARD">Cartão</option>
                    <option value="UNDEFINED">Dinheiro/Outro</option>
                </select>
            `,
            focusConfirm: false,
            showCancelButton: true,
            confirmButtonText: 'Registrar',
            cancelButtonText: 'Cancelar',
            preConfirm: () => {
                const description = document.getElementById('swal-desc').value.trim();
                const amount = parseFloat(document.getElementById('swal-amount').value);
                const paidAt = document.getElementById('swal-date').value;
                const method = document.getElementById('swal-method').value;
                if (!description) { Swal.showValidationMessage('Descrição é obrigatória'); return false; }
                if (!amount || amount <= 0) { Swal.showValidationMessage('Informe um valor válido'); return false; }
                if (!paidAt) { Swal.showValidationMessage('Informe a data'); return false; }
                return { description, amount, paidAt, method };
            }
        });

        if (!formValues) return;

        try {
            const fd = new FormData();
            fd.append('client_id', clientId);
            fd.append('project_id', projectId);
            fd.append('description', formValues.description);
            fd.append('amount', formValues.amount);
            fd.append('paid_at', formValues.paidAt);
            fd.append('payment_method', formValues.method);

            await fetchJsonSafe('api_charges.php?action=register_manual', { method: 'POST', body: fd });
            Swal.fire('Registrado!', 'Pagamento registrado com sucesso.', 'success');
            loadProjectValueSummary();
        } catch (err) {
            Swal.fire('Erro', err.message || 'Falha ao registrar pagamento', 'error');
        }
    }

    async function showGenerateChargeModal() {
        const { value: formValues } = await Swal.fire({
            title: 'Gerar Cobrança no Asaas',
            html: `
                <p class="text-xs text-gray-500 mb-3 text-left">Cria um boleto/PIX de verdade no Asaas pro cliente pagar. O status é atualizado sozinho quando ele pagar.</p>
                <input id="swal-desc" class="swal2-input" placeholder="Descrição (ex: Entrada, Parcela 2)">
                <input id="swal-amount" type="number" step="0.01" min="0.01" class="swal2-input" placeholder="Valor (R$)">
                <input id="swal-due" type="date" class="swal2-input" placeholder="Vencimento">
                <select id="swal-method" class="swal2-input">
                    <option value="UNDEFINED">Boleto ou PIX</option>
                    <option value="BOLETO">Somente Boleto</option>
                    <option value="PIX">Somente PIX</option>
                </select>
            `,
            focusConfirm: false,
            showCancelButton: true,
            confirmButtonText: 'Gerar Cobrança',
            cancelButtonText: 'Cancelar',
            preConfirm: () => {
                const description = document.getElementById('swal-desc').value.trim();
                const amount = parseFloat(document.getElementById('swal-amount').value);
                const dueDate = document.getElementById('swal-due').value;
                const method = document.getElementById('swal-method').value;
                if (!description) { Swal.showValidationMessage('Descrição é obrigatória'); return false; }
                if (!amount || amount <= 0) { Swal.showValidationMessage('Informe um valor válido'); return false; }
                if (!dueDate) { Swal.showValidationMessage('Informe o vencimento'); return false; }
                return { description, amount, dueDate, method };
            }
        });

        if (!formValues) return;

        try {
            const fd = new FormData();
            fd.append('charge_type', 'client_project');
            fd.append('client_id', clientId);
            fd.append('project_id', projectId);
            fd.append('description', formValues.description);
            fd.append('due_date', formValues.dueDate);
            fd.append('payment_method', formValues.method);
            fd.append('items[0][description]', formValues.description);
            fd.append('items[0][quantity]', '1');
            fd.append('items[0][unit_price]', formValues.amount);

            const result = await fetchJsonSafe('api_charges.php?action=create', { method: 'POST', body: fd });
            const invoiceUrl = result.invoice_url || result.bankslip_url || '';
            await Swal.fire({
                title: 'Cobrança gerada!',
                html: invoiceUrl
                    ? `<p class="text-sm text-gray-600 mb-2">A cobrança foi criada no Asaas.</p><a href="${invoiceUrl}" target="_blank" class="text-blue-600 underline text-sm">Ver fatura / enviar ao cliente</a>`
                    : '<p class="text-sm text-gray-600">A cobrança foi criada no Asaas.</p>',
                icon: 'success'
            });
            loadProjectValueSummary();
        } catch (err) {
            Swal.fire('Erro', err.message || 'Falha ao gerar cobrança no Asaas', 'error');
        }
    }

    function updateProjectHeader(project) {
        const statusLabel = document.getElementById('projectStatusLabel');
        const planLabel = document.getElementById('projectPlanLabel');
        const valueLabel = document.getElementById('projectValueLabel');
        if (statusLabel) statusLabel.textContent = project.status || '-';
        if (planLabel) planLabel.textContent = project.plan_name || '-';

        if (hideClientValues) {
            // api_projects.php (action=get) já vem sem plan_price/manual_amount pra
            // esse perfil — não recalcular "0" em cima disso, senão parece que o
            // projeto não tem cobrança.
            if (valueLabel) valueLabel.textContent = '•••';
            return;
        }

        let value = project.plan_price || project.price;
        if ((project.billing_mode || '').toUpperCase() === 'MANUAL') {
            value = project.manual_amount;
        }
        if ((project.billing_mode || '').toUpperCase() === 'NONE') {
            value = 0;
        }
        if (valueLabel) valueLabel.textContent = formatCurrency(value || 0);
    }

    async function loadWhmPackages() {
        const serverId = document.getElementById('projectWhmServer')?.value || '';
        const planSelect = document.getElementById('projectWhmPlan');
        if (!planSelect) return;
        planSelect.innerHTML = '<option value="">Carregando planos...</option>';
        try {
            const params = new URLSearchParams();
            if (serverId) params.set('server_id', serverId);
            const data = await fetchJsonSafe('api_hosting.php?action=packages&' + params.toString());
            const packages = data.packages || [];
            planSelect.innerHTML = '<option value="">Selecione um plano</option>';
            packages.forEach((pkg) => {
                const option = document.createElement('option');
                option.value = pkg.name;
                option.textContent = pkg.disk ? `${pkg.name} - disco ${pkg.disk}` : pkg.name;
                planSelect.appendChild(option);
            });
        } catch (err) {
            planSelect.innerHTML = '<option value="">Nao foi possivel carregar</option>';
        }
    }

    // Tipos de projeto que nao sao site/sistema web nao precisam de dominio/URL/repositorio/WHM.
    function toggleWebFieldsByType() {
        const select = document.getElementById('projectTypeSelect');
        const isWeb = !select || select.value === 'WEBSITE';
        document.querySelectorAll('#projectOverviewForm .web-only-field').forEach((el) => {
            el.classList.toggle('hidden', !isWeb);
        });
    }
    toggleWebFieldsByType();

    async function saveProjectOverview(event) {
        event.preventDefault();
        const members = Array.from(document.querySelectorAll('#projectMembers .project-member-checkbox:checked'))
            .map((cb) => Number(cb.value))
            .filter(Boolean);
        const payload = {
            id: projectId,
            name: document.getElementById('projectName')?.value.trim(),
            project_type: document.getElementById('projectTypeSelect')?.value || 'WEBSITE',
            status: document.getElementById('projectStatus')?.value,
            lifecycle_status: document.getElementById('projectLifecycle')?.value,
            start_date: document.getElementById('projectStartDate')?.value || null,
            due_date: document.getElementById('projectDueDate')?.value || null,
            domain: document.getElementById('projectDomain')?.value.trim(),
            main_url: document.getElementById('projectMainUrl')?.value.trim(),
            repository_url: document.getElementById('projectRepository')?.value.trim(),
            maintenance_plan_type: document.getElementById('projectMaintenance')?.value,
            sla_priority: document.getElementById('projectSla')?.value,
            description: document.getElementById('projectDescription')?.value,
            whm_account_ref: document.getElementById('projectWhmAccount')?.value.trim(),
            whm_server_id: document.getElementById('projectWhmServer')?.value || null,
            whm_plan: document.getElementById('projectWhmPlan')?.value || null,
            members: members
        };

        try {
            await fetchJsonSafe('api_projects.php?action=update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            await loadProject();
            alert('Projeto atualizado com sucesso.');
        } catch (err) {
            alert('Erro ao atualizar projeto: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function loadBilling() {
        billingLoaded = true;
        fillPlanSelect('billingPlanId');
        try {
            const data = await fetchJsonSafe(`api_projects.php?action=get_billing&project_id=${projectId}`);
            const billing = data.billing || {};
            document.getElementById('billingMode').value = billing.mode || 'PLAN';
            document.getElementById('billingPlanId').value = billing.plan_id || '';
            document.getElementById('billingManualAmount').value = billing.manual_amount || '';
            document.getElementById('billingCycle').value = billing.billing_cycle || 'MONTHLY';
            document.getElementById('billingNextDate').value = billing.next_billing_date || '';
            document.getElementById('billingGraceDays').value = billing.grace_period_days || 0;
            document.getElementById('billingActive').checked = billing.is_active === undefined
                ? true
                : Boolean(Number(billing.is_active));
        } catch (err) {
            document.getElementById('billingMode').value = (projectCache?.billing_mode || 'PLAN').toUpperCase();
            document.getElementById('billingPlanId').value = projectCache?.billing_plan_id || projectCache?.plan_id || '';
            document.getElementById('billingManualAmount').value = projectCache?.manual_amount || '';
            document.getElementById('billingCycle').value = projectCache?.billing_cycle || 'MONTHLY';
            document.getElementById('billingNextDate').value = projectCache?.next_billing_date || '';
            document.getElementById('billingGraceDays').value = projectCache?.grace_period_days || 0;
            document.getElementById('billingActive').checked = projectCache?.billing_active === undefined
                ? true
                : Boolean(Number(projectCache.billing_active));
        }
        toggleBillingFields();
    }

    async function saveProjectBilling(event) {
        event.preventDefault();
        const payload = {
            project_id: projectId,
            mode: (document.getElementById('billingMode')?.value || 'PLAN').toUpperCase(),
            plan_id: document.getElementById('billingPlanId')?.value || null,
            manual_amount: document.getElementById('billingManualAmount')?.value
                ? Number(document.getElementById('billingManualAmount').value)
                : null,
            billing_cycle: document.getElementById('billingCycle')?.value || null,
            next_billing_date: document.getElementById('billingNextDate')?.value || null,
            grace_period_days: Number(document.getElementById('billingGraceDays')?.value || 0),
            is_active: document.getElementById('billingActive')?.checked ? 1 : 0
        };
        try {
            await fetchJsonSafe('api_projects.php?action=update_billing', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            await loadProject();
            alert('Cobranca atualizada com sucesso.');
        } catch (err) {
            alert('Erro ao atualizar cobranca: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function loadBriefing() {
        briefingLoaded = true;
        try {
            const data = await fetchJsonSafe(`api_project_briefing.php?action=get&project_id=${projectId}`);
            const briefing = data.briefing || {};
            let content = '';
            if (briefing.content_json) {
                try {
                    content = JSON.stringify(JSON.parse(briefing.content_json), null, 2);
                } catch (e) {
                    content = briefing.content_json;
                }
            }
            document.getElementById('briefingContent').value = content;
            document.getElementById('briefingNotes').value = briefing.notes || '';
        } catch (err) {
            document.getElementById('briefingContent').value = '';
            document.getElementById('briefingNotes').value = '';
        }
    }

    async function saveBriefing() {
        const raw = document.getElementById('briefingContent')?.value || '';
        let content = raw;
        try {
            content = JSON.parse(raw);
        } catch (e) {
            content = raw;
        }
        const notes = document.getElementById('briefingNotes')?.value || '';
        try {
            await fetchJsonSafe('api_project_briefing.php?action=save', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ project_id: projectId, content_json: content, notes })
            });
            alert('Briefing salvo com sucesso.');
        } catch (err) {
            alert('Erro ao salvar briefing: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function submitBriefing() {
        try {
            await fetchJsonSafe('api_project_briefing.php?action=submit', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ project_id: projectId })
            });
            alert('Briefing enviado.');
        } catch (err) {
            alert('Erro ao enviar briefing: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function approveBriefing() {
        try {
            await fetchJsonSafe('api_project_briefing.php?action=approve', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ project_id: projectId })
            });
            alert('Briefing aprovado.');
        } catch (err) {
            alert('Erro ao aprovar briefing: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function loadContracts() {
        contractsLoaded = true;
        const tbody = document.getElementById('contractsList');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Carregando...</td></tr>';
        try {
            const data = await fetchJsonSafe(`api_project_contracts.php?action=list&project_id=${projectId}`);
            const rows = data.contracts || [];
            tbody.innerHTML = rows.map((row) => {
                const fileLink = row.file_url
                    ? `<a href="${row.file_url}" target="_blank" class="text-blue-600">Arquivo</a>`
                    : '-';
                return `<tr>
                    <td class="px-3 py-2">${escapeHtml(row.title)}</td>
                    <td class="px-3 py-2">${escapeHtml(row.status)}</td>
                    <td class="px-3 py-2">${fileLink}</td>
                    <td class="px-3 py-2 text-right">
                        <button onclick="deleteContract(${row.id})" class="text-red-600 hover:text-red-700">Excluir</button>
                    </td>
                </tr>`;
            }).join('') || '<tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Nenhum contrato</td></tr>';
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="4" class="px-3 py-4 text-center text-red-600">Erro: ${escapeHtml(err.message || 'falha')}</td></tr>`;
        }
    }

    async function createContract(event) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        formData.set('project_id', String(projectId));
        try {
            await fetchJsonSafe('api_project_contracts.php?action=create', {
                method: 'POST',
                body: formData
            });
            form.reset();
            await loadContracts();
        } catch (err) {
            alert('Erro ao criar contrato: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function deleteContract(id) {
        if (!confirm('Deseja excluir este contrato?')) return;
        try {
            await fetchJsonSafe(`api_project_contracts.php?action=delete&id=${id}`);
            await loadContracts();
        } catch (err) {
            alert('Erro ao excluir contrato: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function loadProposals() {
        proposalsLoaded = true;
        const tbody = document.getElementById('proposalsList');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Carregando...</td></tr>';
        try {
            const data = await fetchJsonSafe(`api_project_proposals.php?action=list&project_id=${projectId}`);
            const rows = data.proposals || [];
            tbody.innerHTML = rows.map((row) => {
                const fileLink = row.file_url
                    ? `<a href="${row.file_url}" target="_blank" class="text-blue-600">Arquivo</a>`
                    : '-';
                return `<tr>
                    <td class="px-3 py-2">${escapeHtml(row.title)}</td>
                    <td class="px-3 py-2">${escapeHtml(row.status)}</td>
                    <td class="px-3 py-2">${fileLink}</td>
                    <td class="px-3 py-2 text-right">
                        <button onclick="deleteProposal(${row.id})" class="text-red-600 hover:text-red-700">Excluir</button>
                    </td>
                </tr>`;
            }).join('') || '<tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Nenhuma proposta</td></tr>';
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="4" class="px-3 py-4 text-center text-red-600">Erro: ${escapeHtml(err.message || 'falha')}</td></tr>`;
        }
    }

    async function createProposal(event) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        formData.set('project_id', String(projectId));
        try {
            await fetchJsonSafe('api_project_proposals.php?action=create', {
                method: 'POST',
                body: formData
            });
            form.reset();
            await loadProposals();
        } catch (err) {
            alert('Erro ao criar proposta: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function deleteProposal(id) {
        if (!confirm('Deseja excluir esta proposta?')) return;
        try {
            await fetchJsonSafe(`api_project_proposals.php?action=delete&id=${id}`);
            await loadProposals();
        } catch (err) {
            alert('Erro ao excluir proposta: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function loadChecklists() {
        checklistsLoaded = true;
        const tbody = document.getElementById('projectChecklistsList');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Carregando...</td></tr>';
        try {
            const data = await fetchJsonSafe(`api_client_documents.php?action=list&project_id=${projectId}&type=CHECKLIST`);
            const rows = data.documents || [];
            tbody.innerHTML = rows.map((row) => {
                const publicLink = row.hash 
                    ? `<a href="view_document.php?h=${row.hash}" target="_blank" class="text-blue-600 hover:underline"><i class="fas fa-external-link-alt mr-1"></i>Acessar</a>`
                    : '-';
                    
                let statusBadge = '';
                switch (row.status) {
                    case 'DRAFT': statusBadge = '<span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">Rascunho</span>'; break;
                    case 'SENT': statusBadge = '<span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">Enviado</span>'; break;
                    case 'REJECTED': statusBadge = '<span class="px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full">Recusado</span>'; break;
                    case 'ACCEPTED': statusBadge = '<span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">Aceito</span>'; break;
                    default: statusBadge = `<span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">${row.status}</span>`;
                }
                
                return `<tr>
                    <td class="px-4 py-3 font-medium text-gray-900">${escapeHtml(row.title)}</td>
                    <td class="px-4 py-3">${statusBadge}</td>
                    <td class="px-4 py-3 text-gray-500">${new Date(row.created_at).toLocaleDateString()}</td>
                    <td class="px-4 py-3">${publicLink}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="document_editor.php?id=${row.id}&type=CHECKLIST" class="text-blue-600 hover:text-blue-800 mr-3" title="Editar"><i class="fas fa-edit"></i></a>
                        <button onclick="deleteChecklist(${row.id})" class="text-red-500 hover:text-red-700" title="Excluir"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>`;
            }).join('') || '<tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Nenhum checklist criado.</td></tr>';
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="5" class="px-3 py-4 text-center text-red-600">Erro: ${escapeHtml(err.message || 'falha')}</td></tr>`;
        }
    }

    async function deleteChecklist(id) {
        if (!confirm('Deseja excluir este Checklist?')) return;
        try {
            await fetchJsonSafe(`api_client_documents.php?action=delete`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id, type: 'CHECKLIST'})
            });
            await loadChecklists();
        } catch (err) {
            alert('Erro ao excluir checklist: ' + (err.message || 'Falha inesperada'));
        }
    }

    function openProjectDocModal(type) {
        if (typeof openClientDocModal === 'function') {
            openClientDocModal(type, projectId);
        } else {
             window.location.href = `ficha_cliente.php?id=${clientId}&tab=documents&create=${type}&project_id=${projectId}`;
        }
    }

    async function activateProject() {
        try {
            await fetchJsonSafe('api_projects.php?action=activate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: projectId })
            });
            await loadProject();
            alert('Projeto ativado.');
        } catch (err) {
            alert('Erro ao ativar projeto: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function deactivateProject() {
        try {
            await fetchJsonSafe('api_projects.php?action=deactivate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: projectId })
            });
            await loadProject();
            alert('Projeto desativado.');
        } catch (err) {
            alert('Erro ao desativar projeto: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function markProjectPaid() {
        try {
            await fetchJsonSafe('api_projects.php?action=mark_paid', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ project_id: projectId, client_id: clientId })
            });
            alert('Pagamento regularizado.');
        } catch (err) {
            alert('Erro ao regularizar pagamento: ' + (err.message || 'Falha inesperada'));
        }
    }

    async function deleteProjectFromPage() {
        if (!confirm('Deseja excluir este projeto?')) return;
        try {
            await fetchJsonSafe('api_projects.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: projectId })
            });
            window.location.href = `ficha_cliente.php?id=${clientId}`;
        } catch (err) {
            alert('Erro ao excluir projeto: ' + (err.message || 'Falha inesperada'));
        }
    }

    function initMembersSearch() {
        const search = document.getElementById('projectMembersSearch');
        const list = document.getElementById('projectMembers');
        if (!search || !list) return;
        search.addEventListener('input', () => {
            const term = search.value.trim().toLowerCase();
            Array.from(list.querySelectorAll('[data-member-row]')).forEach((row) => {
                const text = (row.textContent || '').toLowerCase();
                row.hidden = term ? !text.includes(term) : false;
            });
        });
    }

    // ========== FUNÇÕES DE TAREFAS (KANBAN) ==========
    
    let tasksCache = [];
    
    async function loadTasks() {
        if (tasksLoaded) return;
        try {
            const data = await fetchJsonSafe(`api_tasks.php?action=list&project_id=${projectId}`);
            tasksCache = data.tasks || [];
            renderKanban();
            tasksLoaded = true;
        } catch (err) {
            console.error('Erro ao carregar tarefas:', err);
        }
    }
    
    function renderKanban() {
        const statuses = ['not_started', 'in_progress', 'testing', 'awaiting_feedback', 'completed'];
        statuses.forEach(status => {
            const column = document.getElementById(`kanban-${status}`);
            if (!column) return;
            
            const tasks = tasksCache.filter(t => t.status === status);
            column.innerHTML = tasks.length === 0 
                ? '<p class="text-xs text-gray-400 text-center py-4">Nenhuma tarefa</p>'
                : tasks.map(task => renderTaskCard(task)).join('');
        });
    }
    
    function renderTaskCard(task) {
        const priorityColors = {
            low: 'bg-gray-100 text-gray-700',
            medium: 'bg-blue-100 text-blue-700',
            high: 'bg-orange-100 text-orange-700',
            urgent: 'bg-red-100 text-red-700'
        };
        
        return `
            <div class="bg-white border border-gray-200 rounded-lg p-3 shadow-sm hover:shadow-md transition" 
                 draggable="true" ondragstart="handleDragStart(event, ${task.id})" data-task-id="${task.id}">
                <div class="flex items-start justify-between mb-2">
                    <h5 class="font-medium text-sm text-gray-900 flex-1 cursor-pointer" onclick="showTaskDetails(${task.id})">${escapeHtml(task.title)}</h5>
                    <div class="flex items-center gap-2 ml-2">
                        <span class="text-xs px-2 py-1 rounded ${priorityColors[task.priority] || priorityColors.medium}">
                            ${task.priority}
                        </span>
                        <button onclick="event.stopPropagation(); editTask(${task.id})" class="text-blue-600 hover:text-blue-800" title="Editar tarefa">
                            <i class="fas fa-edit text-sm"></i>
                        </button>
                        <button onclick="event.stopPropagation(); deleteTask(${task.id})" class="text-red-600 hover:text-red-800" title="Deletar tarefa">
                            <i class="fas fa-trash text-sm"></i>
                        </button>
                    </div>
                </div>
                ${task.description ? `<p class="text-xs text-gray-600 mb-2 cursor-pointer" onclick="showTaskDetails(${task.id})">${escapeHtml(task.description).substring(0, 80)}...</p>` : ''}
                <div class="flex items-center justify-between text-xs text-gray-500">
                    <span>${task.assigned_name || 'Sem responsável'}</span>
                    ${task.due_date ? `<span>📅 ${task.due_date}</span>` : ''}
                </div>
            </div>
        `;
    }
    
    function handleDragStart(event, taskId) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('taskId', taskId);
    }
    
    // Adicionar event listeners para drag and drop nas colunas
    document.addEventListener('DOMContentLoaded', () => {
        const columns = document.querySelectorAll('[id^="kanban-"]');
        columns.forEach(column => {
            column.addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
            });
            
            column.addEventListener('drop', async (e) => {
                e.preventDefault();
                const taskId = e.dataTransfer.getData('taskId');
                const newStatus = column.dataset.status;
                await moveTask(taskId, newStatus);
            });
        });
    });
    
    async function moveTask(taskId, newStatus) {
        try {
            await fetchJsonSafe('api_tasks.php?action=move', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: taskId, status: newStatus })
            });
            
            const task = tasksCache.find(t => t.id == taskId);
            if (task) task.status = newStatus;
            renderKanban();
        } catch (err) {
            alert('Erro ao mover tarefa: ' + err.message);
        }
    }
    
    async function showNewTaskModal() {
        document.getElementById('taskModalTitle').textContent = 'Nova Tarefa';
        document.getElementById('taskForm').reset();
        document.getElementById('taskId').value = '';
        document.getElementById('taskProjectId').value = projectId;
        
        // Carregar usuários para o select de responsável
        try {
            const response = await fetch('api_users.php?action=list');
            const data = await response.json();
            if (data.success) {
                const select = document.getElementById('taskAssignedTo');
                select.innerHTML = '<option value="">Selecione...</option>';
                data.users.forEach(user => {
                    const option = document.createElement('option');
                    option.value = user.id;
                    option.textContent = user.name;
                    select.appendChild(option);
                });
            }
        } catch (err) {
            console.error('Erro ao carregar usuários:', err);
        }
        
        document.getElementById('taskModal').classList.remove('hidden');
    }
    
    function closeTaskModal() {
        document.getElementById('taskModal').classList.add('hidden');
    }
    
    async function saveTaskFromProject(event) {
        event.preventDefault();
        
        const taskId = document.getElementById('taskId').value;
        const isEdit = taskId && taskId !== '';
        
        const taskData = {
            project_id: projectId,
            title: document.getElementById('taskTitle').value.trim(),
            description: document.getElementById('taskDescription').value.trim(),
            start_date: document.getElementById('taskStartDate').value,
            due_date: document.getElementById('taskDueDate').value,
            priority: document.getElementById('taskPriority').value,
            assigned_to: document.getElementById('taskAssignedTo').value || null
        };
        
        if (isEdit) {
            taskData.id = taskId;
        } else {
            taskData.status = 'not_started';
        }
        
        if (!taskData.title) {
            alert('Digite um título para a tarefa');
            return;
        }
        
        try {
            const action = isEdit ? 'update' : 'create';
            const response = await fetch(`api_tasks.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(taskData)
            });
            
            const data = await response.json();
            if (data.success) {
                closeTaskModal();
                tasksLoaded = false;
                await loadTasks();
                alert(isEdit ? 'Tarefa atualizada com sucesso!' : 'Tarefa criada com sucesso!');
            } else {
                alert(`Erro ao ${isEdit ? 'atualizar' : 'criar'} tarefa: ` + (data.message || 'Erro desconhecido'));
            }
        } catch (err) {
            alert(`Erro ao ${isEdit ? 'atualizar' : 'criar'} tarefa: ` + err.message);
        }
    }
    
    async function createTask(title, description = '') {
        try {
            await fetchJsonSafe('api_tasks.php?action=create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    project_id: projectId,
                    title: title,
                    description: description,
                    status: 'not_started'
                })
            });
            
            tasksLoaded = false;
            await loadTasks();
            alert('Tarefa criada com sucesso!');
        } catch (err) {
            alert('Erro ao criar tarefa: ' + err.message);
        }
    }
    
    function showTaskDetails(taskId) {
        const task = tasksCache.find(t => t.id == taskId);
        if (!task) return;
        
        if (confirm(`Tarefa: ${task.title}\n\nDeseja deletar esta tarefa?`)) {
            deleteTask(taskId);
        }
    }
    
    async function editTask(taskId) {
        const task = tasksCache.find(t => t.id == taskId);
        if (!task) {
            alert('Tarefa não encontrada');
            return;
        }
        
        document.getElementById('taskModalTitle').textContent = 'Editar Tarefa';
        document.getElementById('taskId').value = task.id;
        document.getElementById('taskProjectId').value = projectId;
        document.getElementById('taskTitle').value = task.title || '';
        document.getElementById('taskDescription').value = task.description || '';
        document.getElementById('taskStartDate').value = task.start_date || '';
        document.getElementById('taskDueDate').value = task.due_date || '';
        document.getElementById('taskPriority').value = task.priority || 'medium';
        
        // Carregar usuários para o select de responsável
        try {
            const response = await fetch('api_users.php?action=list');
            const data = await response.json();
            if (data.success) {
                const select = document.getElementById('taskAssignedTo');
                select.innerHTML = '<option value="">Selecione...</option>';
                data.users.forEach(user => {
                    const option = document.createElement('option');
                    option.value = user.id;
                    option.textContent = user.name;
                    if (user.id == task.assigned_to) {
                        option.selected = true;
                    }
                    select.appendChild(option);
                });
            }
        } catch (err) {
            console.error('Erro ao carregar usuários:', err);
        }
        
        document.getElementById('taskModal').classList.remove('hidden');
    }
    
    async function deleteTask(taskId) {
        try {
            await fetchJsonSafe('api_tasks.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: taskId })
            });
            
            tasksCache = tasksCache.filter(t => t.id != taskId);
            renderKanban();
            alert('Tarefa deletada com sucesso!');
        } catch (err) {
            alert('Erro ao deletar tarefa: ' + err.message);
        }
    }
    
    // ========== FUNÇÕES DE NOTAS & SENHAS ==========
    
    let notesCache = [];
    
    async function loadNotes() {
        if (notesLoaded) return;
        try {
            const data = await fetchJsonSafe(`api_notes.php?action=list&project_id=${projectId}`);
            notesCache = data.notes || [];
            renderNotes();
            notesLoaded = true;
        } catch (err) {
            console.error('Erro ao carregar notas:', err);
        }
    }
    
    function renderNotes() {
        const notesList = document.getElementById('notesList');
        if (!notesList) return;
        
        const notes = notesCache.filter(n => n.type === 'note');
        
        if (notes.length === 0) {
            notesList.innerHTML = '<p class="text-sm text-gray-400 text-center py-8">Nenhuma anotação ainda. Crie sua primeira nota!</p>';
        } else {
            notesList.innerHTML = notes.map(note => renderNoteCard(note, false)).join('');
        }
    }
    
    function renderNoteCard(note, isPassword = false) {
        const icon = isPassword ? 'fa-key' : 'fa-sticky-note';
        const color = isPassword ? 'purple' : 'blue';
        
        return `
            <div class="bg-white border border-gray-200 rounded-lg p-4 shadow-sm hover:shadow-md transition">
                <div class="flex items-start justify-between mb-2">
                    <h5 class="font-medium text-sm text-gray-900 flex items-center">
                        <i class="fas ${icon} text-${color}-600 mr-2"></i>
                        ${escapeHtml(note.title)}
                    </h5>
                    <div class="flex items-center gap-2">
                        <button onclick="editNote(${note.id})" class="text-blue-500 hover:text-blue-700">
                            <i class="fas fa-edit text-xs"></i>
                        </button>
                        <button onclick="deleteNote(${note.id})" class="text-red-500 hover:text-red-700">
                            <i class="fas fa-trash text-xs"></i>
                        </button>
                    </div>
                </div>
                ${note.content ? `<div class="text-sm text-gray-700 prose prose-sm max-w-none">${note.content}</div>` : ''}
                <p class="text-xs text-gray-400 mt-2">Por ${note.created_by_name || 'Desconhecido'} em ${note.created_at}</p>
            </div>
        `;
    }
    
    let noteEditor = null;
    
    function addNote() {
        document.getElementById('noteModalTitle').textContent = 'Nova Nota';
        document.getElementById('noteForm').reset();
        document.getElementById('noteId').value = '';
        
        // Inicializar CKEditor se ainda não estiver inicializado
        initNoteEditor();
        if (noteEditor) noteEditor.setData('');
        
        document.getElementById('noteModal').classList.remove('hidden');
    }

    function initNoteEditor() {
        if (!CKEDITOR.instances['noteContent']) {
            noteEditor = CKEDITOR.replace('noteContent', {
                height: 300,
                autoUpdateElement: true, // Sincroniza automaticamente com o textarea
                toolbar: [
                    { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike'] },
                    { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent'] },
                    { name: 'links', items: ['Link', 'Unlink'] },
                    { name: 'insert', items: ['Table', 'HorizontalRule'] },
                    { name: 'styles', items: ['Format', 'Font', 'FontSize'] },
                    { name: 'colors', items: ['TextColor', 'BGColor'] },
                    { name: 'tools', items: ['Maximize'] }
                ]
            });
        } else {
            noteEditor = CKEDITOR.instances['noteContent'];
        }
    }

    function editNote(id) {
        const note = notesCache.find(n => n.id == id);
        if (!note) return;

        document.getElementById('noteModalTitle').textContent = 'Editar Nota';
        document.getElementById('noteId').value = note.id;
        document.getElementById('noteTitle').value = note.title;
        
        initNoteEditor();
        
        const setEditorData = () => {
             const inst = CKEDITOR.instances['noteContent'];
             if (inst) inst.setData(note.content || '');
        };

        if (CKEDITOR.instances['noteContent'] && CKEDITOR.instances['noteContent'].status === 'ready') {
            setEditorData();
        } else {
            CKEDITOR.on('instanceReady', function(evt) {
                if (evt.editor.name === 'noteContent') {
                    setEditorData();
                }
            });
        }
        
        document.getElementById('noteModal').classList.remove('hidden');
    }
    
    function closeNoteModal() {
        document.getElementById('noteModal').classList.add('hidden');
        if (noteEditor) {
            noteEditor.setData('');
        }
    }
    
    async function saveNote(event) {
        event.preventDefault();
        
        // Garantir que o CKEditor sincronize com o textarea (opcional se usar getData)
        if (CKEDITOR.instances['noteContent']) {
            CKEDITOR.instances['noteContent'].updateElement();
        }

        const id = document.getElementById('noteId').value;
        const title = document.getElementById('noteTitle').value.trim();
        const content = CKEDITOR.instances['noteContent'] ? CKEDITOR.instances['noteContent'].getData() : document.getElementById('noteContent').value;
        
        if (!title) {
            alert('Digite um título para a nota');
            return;
        }
        
        const action = id ? 'update' : 'create';
        
        try {
            const params = new URLSearchParams();
            params.append('id', id);
            params.append('project_id', projectId);
            params.append('title', title);
            params.append('content', content);
            params.append('type', 'note');

            await fetchJsonSafe(`api_notes.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params.toString()
            });
            
            closeNoteModal();
            notesLoaded = false;
            await loadNotes();
            alert(id ? 'Nota atualizada com sucesso!' : 'Nota criada com sucesso!');
        } catch (err) {
            alert('Erro ao salvar nota: ' + err.message);
        }
    }
    
    async function deleteNote(noteId) {
        if (!confirm('Deseja realmente deletar?')) return;
        
        try {
            await fetchJsonSafe('api_notes.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: noteId })
            });
            
            notesCache = notesCache.filter(n => n.id != noteId);
            renderNotes();
            alert('Deletado com sucesso!');
        } catch (err) {
            alert('Erro ao deletar: ' + err.message);
        }
    }
    
    // ========== FUNÇÕES DE COMENTÁRIOS ==========
    
    let commentsCache = [];
    
    async function loadComments() {
        if (commentsLoaded) return;
        try {
            const data = await fetchJsonSafe(`api_comments.php?action=list&project_id=${projectId}`);
            commentsCache = data.comments || [];
            renderComments();
            commentsLoaded = true;
        } catch (err) {
            console.error('Erro ao carregar comentários:', err);
        }
    }
    
    function renderComments() {
        const commentsList = document.getElementById('commentsList');
        if (!commentsList) return;
        
        if (commentsCache.length === 0) {
            commentsList.innerHTML = '<p class="text-sm text-gray-400 text-center py-8">Nenhum comentário ainda. Seja o primeiro a comentar!</p>';
            return;
        }
        
        commentsList.innerHTML = commentsCache.map(comment => renderCommentCard(comment)).join('');
    }
    
    function renderCommentCard(comment) {
        const isInternal = comment.is_internal == 1;
        const borderColor = isInternal ? 'border-orange-200 bg-orange-50' : 'border-gray-200 bg-white';
        
        return `
            <div class="border ${borderColor} rounded-lg p-4">
                <div class="flex items-start justify-between mb-2">
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center text-sm font-semibold mr-3">
                            ${(comment.user_name || 'U').charAt(0).toUpperCase()}
                        </div>
                        <div>
                            <p class="font-medium text-sm text-gray-900">${escapeHtml(comment.user_name || 'Usuário')}</p>
                            <p class="text-xs text-gray-500">${comment.created_at}</p>
                        </div>
                    </div>
                    ${isInternal ? '<span class="text-xs px-2 py-1 bg-orange-100 text-orange-700 rounded">Interno</span>' : ''}
                </div>
                <p class="text-sm text-gray-700 whitespace-pre-wrap">${escapeHtml(comment.comment)}</p>
            </div>
        `;
    }
    
    async function addComment() {
        const textarea = document.getElementById('newCommentText');
        const isInternalCheckbox = document.getElementById('commentIsInternal');
        
        const comment = textarea.value.trim();
        if (!comment) {
            alert('Digite um comentário');
            return;
        }
        
        try {
            await fetchJsonSafe('api_comments.php?action=create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    project_id: projectId,
                    comment: comment,
                    is_internal: isInternalCheckbox.checked
                })
            });
            
            textarea.value = '';
            isInternalCheckbox.checked = false;
            commentsLoaded = false;
            await loadComments();
        } catch (err) {
            alert('Erro ao adicionar comentário: ' + err.message);
        }
    }
    
    // ========== FUNÇÕES DE ARQUIVOS ==========
    
    let filesCache = [];
    let selectedFiles = [];
    
    async function loadFiles() {
        if (filesLoaded) return;
        try {
            const data = await fetchJsonSafe(`api_files.php?action=list&project_id=${projectId}`);
            filesCache = data.files || [];
            renderFiles();
            filesLoaded = true;
        } catch (err) {
            console.error('Erro ao carregar arquivos:', err);
        }
    }
    
    function renderFiles() {
        const filesList = document.getElementById('filesList');
        if (!filesList) return;
        
        if (filesCache.length === 0) {
            filesList.innerHTML = '<div class="col-span-full text-sm text-gray-400 text-center py-8">Nenhum arquivo enviado ainda.</div>';
            return;
        }
        
        filesList.innerHTML = filesCache.map(file => renderFileCard(file)).join('');
    }
    
    function renderFileCard(file) {
        const fileIcon = getFileIcon(file.mime_type);
        const fileSize = formatFileSize(file.file_size);
        const isPublic = file.is_public == 1;
        
        return `
            <div class="border border-gray-200 rounded-lg p-4 bg-white hover:shadow-md transition">
                <div class="flex items-start justify-between mb-3">
                    <i class="fas ${fileIcon} text-3xl text-blue-600"></i>
                    <button onclick="deleteFile(${file.id})" class="text-red-500 hover:text-red-700">
                        <i class="fas fa-trash text-sm"></i>
                    </button>
                </div>
                <h5 class="font-medium text-sm text-gray-900 mb-1 truncate" title="${escapeHtml(file.original_filename)}">
                    ${escapeHtml(file.original_filename)}
                </h5>
                <p class="text-xs text-gray-500 mb-2">${fileSize}</p>
                <div class="flex items-center justify-between">
                    <span class="text-xs px-2 py-1 rounded ${isPublic ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'}">
                        ${isPublic ? 'Público' : 'Privado'}
                    </span>
                    <a href="${file.file_path}" download="${escapeHtml(file.original_filename)}" class="text-blue-600 hover:text-blue-700 text-xs">
                        <i class="fas fa-download mr-1"></i>Baixar
                    </a>
                </div>
            </div>
        `;
    }
    
    function getFileIcon(mimeType) {
        if (!mimeType) return 'fa-file';
        if (mimeType.includes('image')) return 'fa-file-image';
        if (mimeType.includes('pdf')) return 'fa-file-pdf';
        if (mimeType.includes('word') || mimeType.includes('document')) return 'fa-file-word';
        if (mimeType.includes('excel') || mimeType.includes('spreadsheet')) return 'fa-file-excel';
        if (mimeType.includes('zip') || mimeType.includes('rar')) return 'fa-file-archive';
        if (mimeType.includes('video')) return 'fa-file-video';
        return 'fa-file';
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }
    
    // Configurar drag & drop
    document.addEventListener('DOMContentLoaded', () => {
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const uploadOptions = document.getElementById('uploadOptions');
        
        if (!dropZone || !fileInput) return;
        
        dropZone.addEventListener('click', () => fileInput.click());
        
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('border-blue-500', 'bg-blue-50');
        });
        
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('border-blue-500', 'bg-blue-50');
        });
        
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('border-blue-500', 'bg-blue-50');
            selectedFiles = Array.from(e.dataTransfer.files);
            showUploadOptions();
        });
        
        fileInput.addEventListener('change', (e) => {
            selectedFiles = Array.from(e.target.files);
            showUploadOptions();
        });
    });
    
    function showUploadOptions() {
        const uploadOptions = document.getElementById('uploadOptions');
        if (selectedFiles.length > 0 && uploadOptions) {
            uploadOptions.classList.remove('hidden');
        }
    }
    
    async function uploadFiles() {
        if (selectedFiles.length === 0) {
            alert('Selecione arquivos para upload');
            return;
        }
        
        const isPublic = document.getElementById('fileIsPublic').checked;
        
        for (const file of selectedFiles) {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('project_id', projectId);
            formData.append('is_public', isPublic ? '1' : '0');
            
            try {
                const response = await fetch('api_files.php?action=upload', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.message || 'Erro no upload');
                }
            } catch (err) {
                alert('Erro ao enviar ' + file.name + ': ' + err.message);
            }
        }
        
        selectedFiles = [];
        document.getElementById('fileInput').value = '';
        document.getElementById('uploadOptions').classList.add('hidden');
        filesLoaded = false;
        await loadFiles();
        alert('Arquivos enviados com sucesso!');
    }
    
    async function deleteFile(fileId) {
        if (!confirm('Deseja realmente deletar este arquivo?')) return;
        
        try {
            await fetchJsonSafe('api_files.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: fileId })
            });
            
            filesCache = filesCache.filter(f => f.id != fileId);
            renderFiles();
            alert('Arquivo deletado com sucesso!');
        } catch (err) {
            alert('Erro ao deletar arquivo: ' + err.message);
        }
    }

    // ========================================
    // FUNÇÕES DE BRIEFING
    // ========================================
    
    // Global variables populated from PHP
    const projectName = <?= json_encode($project['name'] ?? '') ?>;
    const currentUserName = <?= json_encode($_SESSION['name'] ?? $_SESSION['user_name'] ?? 'Usuário') ?>;
    
    let currentBriefingTemplate = null;
    let currentBriefingId = null;
    
    async function loadBriefings() {
        const projectId = <?= $projectId ?>;
        try {
            const response = await fetch(`api_briefings.php?action=list&project_id=${projectId}`);
            const data = await response.json();
            
            if (data.success) {
                renderBriefings(data.briefings);
            } else {
                throw new Error(data.message);
            }
        } catch (err) {
            document.getElementById('briefingsList').innerHTML = `
                <div class="text-center py-8 text-red-500">
                    <i class="fas fa-exclamation-triangle text-2xl mb-2"></i>
                    <p>Erro ao carregar briefings: ${err.message}</p>
                </div>
            `;
        }
    }
    
    function renderBriefings(briefings) {
        const container = document.getElementById('briefingsList');
        const isClient = <?= json_encode(($_SESSION['role'] ?? '') === 'client') ?>;
        
        if (!briefings || briefings.length === 0) {
            container.innerHTML = `
                <div class="text-center py-12 text-gray-500">
                    <i class="fas fa-clipboard-list text-5xl mb-3"></i>
                    <p class="text-lg font-medium">Nenhum briefing criado ainda</p>
                    ${!isClient ? '<p class="text-sm mt-2">Clique em "Novo Briefing" para começar</p>' : ''}
                </div>
            `;
            return;
        }
        
        container.innerHTML = '';
        
        briefings.forEach(briefing => {
            const statusColors = {
                draft: 'bg-gray-100 text-gray-700',
                sent: 'bg-blue-100 text-blue-700',
                completed: 'bg-green-100 text-green-700',
                approved: 'bg-purple-100 text-purple-700'
            };
            
            const statusLabels = {
                draft: 'Rascunho',
                sent: 'Enviado',
                completed: 'Concluído',
                approved: 'Aprovado'
            };
            
            // Parsear template_snapshot se for string
            let templateSnapshot = briefing.template_snapshot;
            if (typeof templateSnapshot === 'string') {
                try {
                    templateSnapshot = JSON.parse(templateSnapshot);
                } catch(e) {
                    templateSnapshot = { fields: [] };
                }
            }
            const fieldsCount = templateSnapshot?.fields?.length || 0;
            
            const card = document.createElement('div');
            card.className = 'bg-white border border-gray-200 rounded-lg p-4 hover:shadow-md transition';
            card.innerHTML = `
                <div class="flex items-start justify-between mb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-clipboard-list text-purple-600 text-xl"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold text-gray-900">${briefing.template_name || 'Sem nome'}</h4>
                            <p class="text-xs text-gray-500">Criado por ${briefing.created_by_name || 'Sistema'}</p>
                        </div>
                    </div>
                    <span class="px-2 py-1 ${statusColors[briefing.status] || 'bg-gray-100 text-gray-700'} rounded-full text-xs font-medium">
                        ${statusLabels[briefing.status] || briefing.status}
                    </span>
                </div>
                
                <div class="flex items-center justify-between text-sm text-gray-600 mb-3">
                    <span><i class="far fa-calendar mr-1"></i>${new Date(briefing.created_at).toLocaleDateString('pt-BR')}</span>
                    <span><i class="fas fa-list mr-1"></i>${fieldsCount} campos</span>
                </div>
                
                <div class="flex items-center gap-2">
                    <button onclick="viewBriefing(${briefing.id})" class="flex-1 px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                        <i class="fas fa-eye mr-1"></i>Visualizar
                    </button>
                    ${!isClient ? `
                        <button onclick="generateBriefingLink(${briefing.id})" class="px-3 py-2 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 text-sm" title="Gerar Link para Cliente">
                            <i class="fas fa-link"></i>
                        </button>
                        <button onclick="editBriefing(${briefing.id})" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm" title="Editar">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="deleteBriefing(${briefing.id})" class="px-3 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 text-sm" title="Excluir">
                            <i class="fas fa-trash"></i>
                        </button>
                    ` : ''}
                </div>
            `;
            container.appendChild(card);
        });
    }
    
    async function showNewBriefingModal() {
        document.getElementById('briefingModal').classList.remove('hidden');
        
        // Populate Sidebar Info
        document.getElementById('briefingProjectName').textContent = projectName;
        document.getElementById('briefingCreatedBy').textContent = currentUserName;
        document.getElementById('briefingCreatedAt').textContent = new Date().toLocaleDateString('pt-BR');

        // Carregar templates ativos
        try {
            const response = await fetch('api_briefing.php?action=list_templates');
            const data = await response.json();
            
            if (data.success) {
                const select = document.getElementById('briefingTemplateSelect');
                select.innerHTML = '<option value="">Selecione um template...</option>';
                
                data.templates.forEach(template => {
                    const option = document.createElement('option');
                    option.value = template.id;
                    option.textContent = `${template.title} (${template.fields_count} campos)`;
                    select.appendChild(option);
                });
            }
        } catch (err) {
            alert('Erro ao carregar templates: ' + err.message);
        }
    }
    
    async function loadTemplateFields() {
        const templateId = document.getElementById('briefingTemplateSelect').value;
        const formContainer = document.getElementById('briefingFieldsContainer');
        const jsonContainer = document.getElementById('briefingJsonContainer');

        if (!templateId) {
            formContainer.classList.add('hidden');
            jsonContainer.classList.add('hidden');
            formContainer.innerHTML = '';
            document.getElementById('templateInfoSidebar').style.display = 'none';
            return;
        }
        
        try {
            const response = await fetch('api_briefing.php?action=get_template&id=' + templateId);
            const data = await response.json();
            
            if (data.success && data.template) {
                const template = data.template;
                
                // Parse fields
                let fields = [];
                if (typeof template.structure_json === 'string') {
                    try { fields = JSON.parse(template.structure_json); } catch(e) {}
                } else if (template.fields) {
                    fields = template.fields; // sometimes it returns .fields
                }

                currentBriefingTemplate = { ...template, fields: fields };
                currentBriefingTemplateSnapshot = currentBriefingTemplate; // In case we need it for new
                
                // Update Sidebar
                document.getElementById('briefingTemplateName').textContent = template.title || template.name;
                document.getElementById('templateInfoSidebar').style.display = 'block';

                document.getElementById('briefingJsonEditor').value = JSON.stringify(fields, null, 4);
                jsonContainer.classList.remove('hidden');
                
                // We keep the fields container hidden in JSON mode
                formContainer.classList.add('hidden');
            }
        } catch (err) {
            alert('Erro ao carregar campos do template: ' + err.message);
        }
    }
    
    function renderBriefingForm(template) {
        const container = document.getElementById('briefingFieldsContainer');
        container.innerHTML = '';
        
        template.fields.forEach(field => {
            const fieldDiv = document.createElement('div');
            
            const label = document.createElement('label');
            label.className = 'block text-sm font-medium text-gray-700 mb-1';
            label.innerHTML = `${field.label} ${field.required ? '<span class="text-red-500">*</span>' : ''}`;
            
            let input;
            
            switch (field.type) {
                case 'textarea':
                    input = document.createElement('textarea');
                    input.rows = 4;
                    input.className = 'w-full px-3 py-2 border border-gray-300 rounded-lg';
                    break;
                    
                case 'select':
                    input = document.createElement('select');
                    input.className = 'w-full px-3 py-2 border border-gray-300 rounded-lg';
                    const emptyOption = document.createElement('option');
                    emptyOption.value = '';
                    emptyOption.textContent = 'Selecione...';
                    input.appendChild(emptyOption);
                    
                    if (field.options) {
                        field.options.forEach(opt => {
                            const option = document.createElement('option');
                            option.value = opt;
                            option.textContent = opt;
                            input.appendChild(option);
                        });
                    }
                    break;
                    
                case 'radio':
                    input = document.createElement('div');
                    input.className = 'space-y-2';
                    if (field.options) {
                        field.options.forEach(opt => {
                            const radioDiv = document.createElement('label');
                            radioDiv.className = 'flex items-center';
                            radioDiv.innerHTML = `
                                <input type="radio" name="${field.field_key}" value="${opt}" class="mr-2" ${field.required ? 'required' : ''}>
                                <span class="text-sm text-gray-700">${opt}</span>
                            `;
                            input.appendChild(radioDiv);
                        });
                    }
                    break;
                    
                case 'checkbox':
                    input = document.createElement('div');
                    input.className = 'space-y-2';
                    if (field.options) {
                        field.options.forEach(opt => {
                            const checkDiv = document.createElement('label');
                            checkDiv.className = 'flex items-center';
                            checkDiv.innerHTML = `
                                <input type="checkbox" name="${field.field_key}[]" value="${opt}" class="mr-2">
                                <span class="text-sm text-gray-700">${opt}</span>
                            `;
                            input.appendChild(checkDiv);
                        });
                    }
                    break;
                    
                case 'number':
                    input = document.createElement('input');
                    input.type = 'number';
                    input.className = 'w-full px-3 py-2 border border-gray-300 rounded-lg';
                    break;
                    
                case 'date':
                    input = document.createElement('input');
                    input.type = 'date';
                    input.className = 'w-full px-3 py-2 border border-gray-300 rounded-lg';
                    break;
                    
                case 'email':
                    input = document.createElement('input');
                    input.type = 'email';
                    input.className = 'w-full px-3 py-2 border border-gray-300 rounded-lg';
                    break;
                    
                case 'url':
                    input = document.createElement('input');
                    input.type = 'url';
                    input.className = 'w-full px-3 py-2 border border-gray-300 rounded-lg';
                    break;
                    
                default: // text
                    input = document.createElement('input');
                    input.type = 'text';
                    input.className = 'w-full px-3 py-2 border border-gray-300 rounded-lg';
            }
            
            if (input.tagName !== 'DIV') {
                input.id = `field_${field.field_key}`;
                input.name = field.field_key;
                if (field.placeholder) input.placeholder = field.placeholder;
                if (field.required && field.type !== 'checkbox') input.required = true;
            }
            
            fieldDiv.appendChild(label);
            fieldDiv.appendChild(input);
            container.appendChild(fieldDiv);
        });
    }
    
    async function saveBriefingWithStatus(status) {
        const id = document.getElementById('briefingId').value;
        const statusFromSidebar = document.getElementById('briefingStatus').value;
        const templateId = document.getElementById('briefingTemplateSelect').value;
        const jsonText = document.getElementById('briefingJsonEditor').value;
        const projectId = <?= $projectId ?>;
        
        if (!templateId && !id) {
            alert('Selecione um template');
            return;
        }
        
        let fieldsArray = [];
        try {
            fieldsArray = JSON.parse(jsonText);
        } catch(e) {
            alert('Formato JSON Inválido!');
            return;
        }

        const snapshot = currentBriefingTemplateSnapshot || {};
        snapshot.fields = fieldsArray;
        
        const action = id ? 'update' : 'create';
        const payload = {
            project_id: projectId,
            template_id: templateId,
            status: status || statusFromSidebar,
            template_snapshot: JSON.stringify(snapshot)
        };
        if (id) payload.id = id;
        
        try {
            const response = await fetch(`api_briefings.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            
            const data = await response.json();
            
            if (data.success) {
                closeBriefingModal();
                await loadBriefings();
                alert('Briefing salvo com sucesso!');
            } else {
                alert('Erro: ' + data.message);
            }
        } catch (err) {
            alert('Erro ao salvar briefing: ' + err.message);
        }
    }
    
    function saveBriefingFromModal(event) {
        event.preventDefault();
        saveBriefingWithStatus('draft'); // Or 'sent' if desired
    }
    
    async function duplicateBriefing() {
        if (!currentBriefingId) {
            alert('Nenhum briefing selecionado');
            return;
        }
        
        if (!confirm('Deseja duplicar este briefing?')) {
            return;
        }
        
        try {
            const response = await fetch('api_briefings.php?action=duplicate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: currentBriefingId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert('Briefing duplicado com sucesso!');
                loadBriefings();
            } else {
                alert('Erro ao duplicar: ' + data.message);
            }
        } catch (err) {
            alert('Erro ao duplicar: ' + err.message);
        }
    }
    
    async function generateBriefingLink(briefingId) {
        const projectId = <?= $projectId ?>;
        const clientId = <?= $project['client_id'] ?>;
        
        try {
            // Buscar o briefing para pegar o template_id
            const briefingRes = await fetch(`api_briefings.php?action=get&id=${briefingId}`);
            const briefingData = await briefingRes.json();
            
            if (!briefingData.success) {
                alert('Erro ao buscar briefing: ' + briefingData.message);
                return;
            }
            
            const templateId = briefingData.briefing.template_id;
            
            // Gerar link público
            const formData = new FormData();
            formData.append('template_id', templateId);
            formData.append('client_id', clientId);
            formData.append('project_id', projectId);
            formData.append('briefing_id', briefingId); // Pass ID to link to existing
            
            const response = await fetch('api_briefing.php?action=create_briefing_link', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                const link = data.link;
                
                // Criar modal com link
                const modal = document.createElement('div');
                modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
                modal.innerHTML = `
                    <div class="bg-white rounded-xl p-6 max-w-2xl w-full mx-4">
                        <h3 class="text-xl font-bold mb-4"><i class="fas fa-link text-green-600 mr-2"></i>Link para Cliente Preencher</h3>
                        <p class="text-sm text-gray-600 mb-4">Compartilhe este link com o cliente para que ele preencha o briefing:</p>
                        <div class="bg-gray-50 p-4 rounded-lg mb-4 border border-gray-200">
                            <code class="text-sm break-all text-blue-600">${link}</code>
                        </div>
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
                            <p class="text-xs text-blue-800">
                                <i class="fas fa-info-circle mr-1"></i>
                                Após o cliente preencher, o briefing aparecerá automaticamente nesta lista com status "Concluído".
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <button onclick="navigator.clipboard.writeText('${link}').then(() => alert('Link copiado para área de transferência!'))" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium">
                                <i class="fas fa-copy mr-2"></i>Copiar Link
                            </button>
                            <button onclick="this.closest('.fixed').remove()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                                Fechar
                            </button>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);
            } else {
                alert('Erro ao gerar link: ' + data.message);
            }
        } catch (err) {
            alert('Erro ao gerar link: ' + err.message);
        }
    }
    
    async function generateClientLink() {
        if (!currentBriefingId) {
            alert('Nenhum briefing selecionado');
            return;
        }
        
        await generateBriefingLink(currentBriefingId);
    }
    
    function closeBriefingModal() {
        const modal = document.getElementById('briefingModal');
        const form = document.getElementById('briefingForm');
        const select = document.getElementById('briefingTemplateSelect');
        const fields = document.getElementById('briefingFieldsContainer');
        
        if (modal) modal.classList.add('hidden');
        if (form) form.classList.add('hidden');
        if (select) select.value = '';
        if (fields) fields.innerHTML = '';
        
        currentBriefingTemplate = null;
    }
    
    async function viewBriefing(id) {
        try {
            const response = await fetch(`api_briefings.php?action=get&id=${id}`);
            const data = await response.json();
            
            if (data.success) {
                const briefing = data.briefing;
                document.getElementById('viewBriefingTitle').textContent = briefing.template_name;
                
                let html = `
                    <div class="mb-6">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="text-sm text-gray-600">Projeto: <strong>${briefing.project_name}</strong></p>
                                <p class="text-sm text-gray-600">Criado por: <strong>${briefing.created_by_name}</strong></p>
                                <p class="text-sm text-gray-600">Data: <strong>${new Date(briefing.created_at).toLocaleDateString('pt-BR')}</strong></p>
                            </div>
                            <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm font-medium">
                                ${briefing.status === 'draft' ? 'Rascunho' : briefing.status === 'completed' ? 'Concluído' : 'Aprovado'}
                            </span>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                `;
                
                briefing.template_snapshot.fields.forEach(field => {
                    const answer = briefing.answers[field.field_key] || '-';
                    const displayValue = Array.isArray(answer) ? answer.join(', ') : answer;
                    
                    html += `
                        <div class="border-b border-gray-200 pb-3">
                            <p class="text-sm font-medium text-gray-700 mb-1">${field.label}</p>
                            <p class="text-sm text-gray-900 whitespace-pre-wrap">${displayValue}</p>
                        </div>
                    `;
                });
                
                html += '</div>';
                
                document.getElementById('viewBriefingContent').innerHTML = html;
                document.getElementById('viewBriefingModal').classList.remove('hidden');
                currentBriefingId = id;
            }
        } catch (err) {
            alert('Erro ao carregar briefing: ' + err.message);
        }
    }
    
    function closeViewBriefingModal() {
        document.getElementById('viewBriefingModal').classList.add('hidden');
        currentBriefingId = null;
    }
    
    async function editBriefing(id) {
        alert('Funcionalidade de edição em desenvolvimento.\n\nPor enquanto, crie um novo briefing.');
    }
    
    async function deleteBriefing(id) {
        if (!confirm('Deseja realmente excluir este briefing?')) return;
        
        try {
            const response = await fetch('api_briefings.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert('Briefing excluído com sucesso!');
                await loadBriefings();
            } else {
                alert('Erro ao excluir: ' + data.message);
            }
        } catch (err) {
            alert('Erro ao excluir briefing: ' + err.message);
        }
    }
    
    async function exportBriefingPDF() {
        if (!currentBriefingId) {
            alert('Nenhum briefing selecionado');
            return;
        }
        
        try {
            const response = await fetch(`api_briefings.php?action=export_pdf&id=${currentBriefingId}`);
            const data = await response.json();
            
            if (data.success) {
                // Criar link temporário para download
                const link = document.createElement('a');
                link.href = data.pdf_url;
                link.download = `briefing_${currentBriefingId}.pdf`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } else {
                alert('Erro ao exportar PDF: ' + data.message);
            }
        } catch (err) {
            alert('Erro ao exportar PDF: ' + err.message);
        }
    }

    document.addEventListener('DOMContentLoaded', async () => {
        initTabs();
        initMembersSearch();
        fillPlanSelect('billingPlanId');
        try {
            await loadProject();
        } catch (err) {
            alert('Erro ao carregar projeto: ' + (err.message || 'Falha inesperada'));
        }
        if (initialTab && initialTab !== 'overview') {
            setTab(initialTab, false);
        }
        if (initialTab === 'training') {
            loadTrainingVideos();
        }
        loadProjectValueSummary();
    });
</script>

<!-- Modal de Briefing (estilo igual ao de tarefas) -->
<div id="briefingModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg w-full max-w-6xl max-h-[90vh] flex overflow-hidden">
        <!-- Conteúdo Principal -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <div class="flex items-center justify-between p-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900" id="briefingModalTitle">Novo Briefing</h2>
                <button onclick="closeBriefingModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <!-- Body com scroll -->
            <div class="flex-1 overflow-y-auto p-6">
                <form id="briefingForm" onsubmit="saveBriefingFromModal(event)">
                    <input type="hidden" id="briefingId" name="id">
                    <input type="hidden" id="briefingProjectId" name="project_id">
                    
                    <!-- Seleção de Template -->
                    <div class="mb-6" id="templateSelectionGroup">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-clipboard-list mr-1"></i>Template
                        </label>
    <select id="briefingTemplateSelect" onchange="loadTemplateFields()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" required>
                            <option value="">Selecione um template...</option>
                        </select>
                    </div>

                    <!-- JSON Editor Container -->
                    <div id="briefingJsonContainer" class="hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-code mr-1"></i>Editor de Estrutura do Briefing (JSON)
                        </label>
                        <p class="text-xs text-gray-500 mb-2 font-medium">Você pode personalizar as perguntas apenas para este cliente nesta tela. O template base não será alterado.</p>
                        <textarea id="briefingJsonEditor" class="w-full h-96 font-mono text-sm bg-slate-800 text-green-400 p-4 rounded-lg outline-none" spellcheck="false"></textarea>
                    </div>

                    <!-- Campos Dinâmicos Originais escondidos mas preservados para não quebrar scripts legados -->
                    <div id="briefingFieldsContainer" class="space-y-4 hidden">
                        <!-- Campos serão inseridos aqui -->
                    </div>

                    <!-- Botões de Ação -->
                    <div id="briefingFormActions" class="flex items-center justify-end gap-2 pt-4 border-t border-gray-200 mt-6">
                        <button type="button" onclick="closeBriefingModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                            Cancelar
                        </button>
                        <button type="button" onclick="saveBriefingWithStatus('draft')" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                            <i class="fas fa-save mr-1"></i>Salvar Rascunho
                        </button>
                        <button type="button" onclick="saveBriefingWithStatus('sent')" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            <i class="fas fa-check mr-1"></i>Concluir
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Sidebar (igual ao de tarefas) -->
        <div class="w-80 border-l border-gray-200 bg-gray-50 p-4 overflow-y-auto">
            <h3 class="text-sm font-semibold text-gray-900 mb-4">Informações do Briefing</h3>
            
            <!-- Status -->
            <div class="mb-4">
                <label class="block text-xs font-medium text-gray-600 mb-1">
                    <i class="fas fa-flag mr-1"></i>Status
                </label>
                <select id="briefingStatus" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                    <option value="draft">Rascunho</option>
                    <option value="completed">Concluído</option>
                    <option value="approved">Aprovado</option>
                </select>
            </div>

            <!-- Projeto -->
            <div class="mb-4">
                <label class="block text-xs font-medium text-gray-600 mb-1">
                    <i class="fas fa-project-diagram mr-1"></i>Projeto
                </label>
                <div class="text-sm text-gray-900 bg-white px-3 py-2 rounded-lg border border-gray-200" id="briefingProjectName">
                    Carregando...
                </div>
            </div>

            <!-- Template Info -->
            <div class="mb-4" id="templateInfoSidebar" style="display:none;">
                <label class="block text-xs font-medium text-gray-600 mb-1">
                    <i class="fas fa-clipboard-list mr-1"></i>Template
                </label>
                <div class="text-sm text-gray-900 bg-white px-3 py-2 rounded-lg border border-gray-200" id="briefingTemplateName">
                    -
                </div>
            </div>

            <!-- Data de Criação -->
            <div class="mb-4">
                <label class="block text-xs font-medium text-gray-600 mb-1">
                    <i class="far fa-calendar mr-1"></i>Criado em
                </label>
                <div class="text-sm text-gray-900" id="briefingCreatedAt">
                    -
                </div>
            </div>

            <!-- Criado por -->
            <div class="mb-4">
                <label class="block text-xs font-medium text-gray-600 mb-1">
                    <i class="fas fa-user mr-1"></i>Criado por
                </label>
                <div class="text-sm text-gray-900" id="briefingCreatedBy">
                    -
                </div>
            </div>

            <!-- Informações do Briefing -->
            <div class="mb-6">
                <h4 class="text-xs font-semibold text-gray-600 mb-2">Status</h4>
                <select id="briefingStatusView" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg" disabled>
                    <option value="draft">Rascunho</option>
                    <option value="completed">Concluído</option>
                    <option value="approved">Aprovado</option>
                </select>
            </div>
            <!-- Ações Rápidas -->
            <div class="mt-6 pt-4 border-t border-gray-300">
                <h4 class="text-xs font-semibold text-gray-600 mb-2">Ações</h4>
                <button onclick="exportBriefingPDF()" class="w-full px-3 py-2 text-sm bg-red-600 text-white rounded-lg hover:bg-red-700 mb-2">
                    <i class="fas fa-file-pdf mr-1"></i>Exportar PDF
                </button>
                <button onclick="duplicateBriefing()" class="w-full px-3 py-2 text-sm bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                    <i class="fas fa-copy mr-1"></i>Duplicar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // VISIBLE TABS LOGIC
    let visibleTabs = <?= json_encode($visibleTabs ?? []) ?>;
    
    async function toggleTabVisibility(event, tabName) {
        event.preventDefault();
        event.stopPropagation();
        
        const btn = event.currentTarget;
        const icon = btn.querySelector('i');
        const isVisible = icon.classList.contains('fa-eye');
        
        // Toggle UI localmente
        if (isVisible) {
            icon.classList.remove('fa-eye', 'text-green-400');
            icon.classList.add('fa-eye-slash', 'text-red-400');
            visibleTabs = visibleTabs.filter(t => t !== tabName);
        } else {
            icon.classList.remove('fa-eye-slash', 'text-red-400');
            icon.classList.add('fa-eye', 'text-green-400');
            if (!visibleTabs.includes(tabName)) visibleTabs.push(tabName);
        }
        
        // Salvar via AJAX
        try {
            const formData = new FormData();
            formData.append('project_id', projectId);
            formData.append('action', 'update_visible_tabs');
            formData.append('tabs', JSON.stringify(visibleTabs));
            
            await fetch('api_project_settings.php', {
                method: 'POST',
                body: formData
            });
            
            // Feedback discreto (opcional)
        } catch (e) {
            console.error('Erro ao salvar visibilidade:', e);
            alert('Erro ao salvar configuração de abas.');
            // Reverter UI (opcional)
        }
    }
    
    <?php include __DIR__ . '/js/project_invoices_admin.js.php'; ?>
    
    // TRAINING VIDEOS LOGIC
    async function loadTrainingVideos() {
        const list = document.getElementById('trainingVideosList');
        try {
            const res = await fetch(`api_project_training.php?action=list&project_id=${projectId}`);
            const data = await res.json();
            
            if (data.success && data.videos.length > 0) {
                list.innerHTML = data.videos.map(v => {
                    const videoId = getYouTubeID(v.video_url);
                    const thumb = videoId ? `https://img.youtube.com/vi/${videoId}/mqdefault.jpg` : '';
                    
                    return `
                        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition group">
                            <div class="aspect-video bg-gray-100 relative">
                                ${thumb ? `<img src="${thumb}" class="w-full h-full object-cover">` : '<div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fas fa-video fa-2x"></i></div>'}
                                <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition flex items-center justify-center">
                                    <a href="${v.video_url}" target="_blank" class="w-12 h-12 bg-white rounded-full flex items-center justify-center text-red-600 opacity-0 group-hover:opacity-100 transition transform scale-75 group-hover:scale-100">
                                        <i class="fas fa-play"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="p-4">
                                <h4 class="font-bold text-gray-900 mb-1 truncate" title="${v.title}">${v.title}</h4>
                                <p class="text-xs text-gray-500 mb-4 line-clamp-2 h-8">${v.description || 'Sem descrição'}</p>
                                <div class="flex justify-between items-center">
                                    <span class="text-[10px] text-gray-400 font-medium">${new Date(v.created_at).toLocaleDateString('pt-BR')}</span>
                                    <button onclick="deleteTrainingVideo(${v.id})" class="text-red-500 hover:text-red-700 text-sm">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            } else {
                list.innerHTML = '<div class="col-span-full py-12 text-center text-gray-400"><i class="fas fa-video text-4xl mb-3 opacity-20"></i><p>Nenhum vídeo de treinamento adicionado ainda.</p></div>';
            }
        } catch (e) {
            console.error(e);
            list.innerHTML = '<div class="col-span-full py-12 text-center text-red-400"><p>Erro ao carregar vídeos.</p></div>';
        }
    }

    function getYouTubeID(url) {
        const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/;
        const match = url.match(regExp);
        return (match && match[2].length === 11) ? match[2] : null;
    }

    function showAddVideoModal() {
        document.getElementById('addVideoModal').classList.remove('hidden');
    }

    function closeAddVideoModal() {
        document.getElementById('addVideoModal').classList.add('hidden');
        document.getElementById('addVideoForm').reset();
    }

    async function saveTrainingVideo(e) {
        e.preventDefault();
        const btn = e.target.querySelector('button[type="submit"]');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Salvando...';

        const payload = {
            project_id: projectId,
            title: document.getElementById('videoTitle').value,
            video_url: document.getElementById('videoUrl').value,
            description: document.getElementById('videoDescription').value
        };

        try {
            const res = await fetch('api_project_training.php?action=create', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.success) {
                closeAddVideoModal();
                loadTrainingVideos();
                Swal.fire('Sucesso', 'Vídeo adicionado com sucesso', 'success');
            } else {
                throw new Error(data.message);
            }
        } catch (err) {
            alert('Erro ao salvar vídeo: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    }

    async function deleteTrainingVideo(id) {
        if (!confirm('Tem certeza que deseja excluir este vídeo?')) return;
        
        try {
            const res = await fetch('api_project_training.php?action=delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id})
            });
            const data = await res.json();
            if (data.success) {
                loadTrainingVideos();
                Swal.fire('Sucesso', 'Vídeo excluído!', 'success');
            } else {
                throw new Error(data.message);
            }
        } catch (err) {
            alert('Erro ao excluir: ' + err.message);
        }
    }
</script>


<!-- MODAL: Criar Documento (Projeto) -->
<div id="modalProjectCreateDoc" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeProjectDocModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" id="modalProjectDocTitle">Novo Documento</h3>
                        <div class="mt-4">
                            <form id="formProjectCreateDoc" onsubmit="generateProjectDocument(event)">
                                <input type="hidden" id="projDocType" name="type">
                                <input type="hidden" id="projDocProjectId" name="project_id" value="<?= $projectId ?>">
                                <input type="hidden" id="projDocClientId" name="client_id" value="<?= $project['client_id'] ?>">

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Modelo (Template) *</label>
                                    <select id="projDocTemplateId" name="template_id" required class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2 border">
                                        <option value="">Carregando modelos...</option>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Título do Documento *</label>
                                    <input type="text" name="title" required class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2 border" placeholder="Ex: Contrato Site Institucional">
                                </div>
                                
                                <div id="projDocDynamicFields" class="space-y-3 bg-gray-50 p-3 rounded-md border border-gray-200">
                                    <p class="text-xs text-gray-500 font-medium uppercase mb-2">Dados Variáveis</p>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label class="text-xs text-gray-600 block">Valor (R$)</label>
                                            <input type="number" step="0.01" name="amount" class="w-full text-sm border-gray-300 rounded p-1">
                                        </div>
                                        <div>
                                            <label class="text-xs text-gray-600 block">Validade/Fim</label>
                                            <input type="date" name="valid_until" class="w-full text-sm border-gray-300 rounded p-1">
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                <button type="button" onclick="generateProjectDocument()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                    Gerar Documento
                </button>
                <button type="button" onclick="closeProjectDocModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                    Cancelar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// --- Project Documents Logic ---
function loadProjectDocuments() {
    console.log('Carregando documentos do projeto <?= $projectId ?>...');
    // Carregar Contratos e Propostas
    fetch(`api_client_documents.php?project_id=<?= $projectId ?>&client_id=<?= $project['client_id'] ?>`)
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            const contracts = data.documents.filter(d => d.type === 'CONTRACT');
            const proposals = data.documents.filter(d => d.type === 'PROPOSAL');
            
            renderProjectDocsTable('projectContractsList', contracts);
            renderProjectDocsTable('projectProposalsList', proposals);
        }
    })
    .catch(err => console.error('Error loading docs:', err));
}

function renderProjectDocsTable(containerId, docs) {
    const tbody = document.getElementById(containerId);
    if(!tbody) return;

    if(docs.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="p-4 text-center text-gray-400">Nenhum documento encontrado.</td></tr>';
        return;
    }

    tbody.innerHTML = docs.map(doc => `
        <tr class="hover:bg-gray-50 border-b border-gray-100 last:border-0">
            <td class="px-4 py-3 text-gray-900 font-medium">${doc.title}</td>
            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs font-semibold ${getStatusColor(doc.status)}">${doc.status_label}</span></td>
            <td class="px-4 py-3 text-gray-500">${doc.created_at_formatted}</td>
            <td class="px-4 py-3">
                <div class="flex items-center gap-2">
                    <input type="text" readonly value="${window.location.origin}/view_document.php?h=${doc.hash}" class="text-xs bg-gray-50 border border-gray-200 rounded px-2 py-1 w-32 truncate select-all">
                    <button onclick="copyToClipboard('${window.location.origin}/view_document.php?h=${doc.hash}')" class="text-gray-400 hover:text-blue-600" title="Copiar"><i class="fas fa-copy"></i></button>
                </div>
            </td>
            <td class="px-4 py-3 text-right">
                <a href="view_document.php?h=${doc.hash}" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm font-medium"><i class="fas fa-external-link-alt mr-1"></i> Abrir</a>
            </td>
        </tr>
    `).join('');
}

function getStatusColor(status) {
    const map = {
        'DRAFT': 'bg-gray-200 text-gray-700',
        'SENT': 'bg-yellow-100 text-yellow-800',
        'SIGNED': 'bg-green-100 text-green-800',
        'ACCEPTED': 'bg-green-100 text-green-800',
        'REJECTED': 'bg-red-100 text-red-800'
    };
    return map[status] || 'bg-gray-100';
}

function openProjectDocModal(type) {
    const modal = document.getElementById('modalProjectCreateDoc');
    modal.classList.remove('hidden');
    document.getElementById('projDocType').value = type;
    document.getElementById('modalProjectDocTitle').innerText = 
        type === 'CONTRACT' ? 'Novo Contrato' : 
        type === 'PROPOSAL' ? 'Nova Proposta' : 'Novo Checklist';
        
    const dynamicFields = document.getElementById('projDocDynamicFields');
    if (dynamicFields) {
        if (type === 'CHECKLIST') {
            dynamicFields.style.display = 'none';
        } else {
            dynamicFields.style.display = 'block';
        }
    }
    
    // Reset Form
    document.querySelector('input[name="title"]').value = '';
    
    // Load Templates
    const select = document.getElementById('projDocTemplateId');
    select.innerHTML = '<option>Carregando...</option>';
    
    fetch(`api_document_templates.php?action=list&type=${type}`)
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                select.innerHTML = '<option value="">Selecione um modelo...</option>' + 
                data.templates.map(t => `<option value="${t.id}">${t.name}</option>`).join('');
            } else {
                select.innerHTML = '<option>Erro ao carregar</option>';
            }
        });
}

function closeProjectDocModal() {
    document.getElementById('modalProjectCreateDoc').classList.add('hidden');
}

function generateProjectDocument(e) {
    if(e) e.preventDefault();
    
    const form = document.getElementById('formProjectCreateDoc');
    const formData = new FormData(form);
    const jsonData = Object.fromEntries(formData.entries());

    const btn = document.querySelector('#modalProjectCreateDoc button[onclick="generateProjectDocument()"]');
    const originalText = btn.innerText;
    btn.disabled = true;
    btn.innerText = 'Gerando...';

    fetch('api_client_documents.php?action=create', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(jsonData)
    })
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            Swal.fire('Sucesso!', 'Documento gerado com sucesso.', 'success');
            closeProjectDocModal();
            loadProjectDocuments(); // Refresh tables
        } else {
            Swal.fire('Erro', data.message || 'Erro desconhecido', 'error');
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire('Erro', 'Falha na requisição', 'error');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerText = originalText;
    });
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
        });
        Toast.fire({ icon: 'success', title: 'Link copiado!' });
    });
}

// Inicializar carregamento ao abrir a página
document.addEventListener('DOMContentLoaded', () => {
    loadProjectDocuments();
});
</script>
<!-- Modal de Visualização de Briefing -->
<div id="viewBriefingModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg w-full max-w-4xl max-h-[90vh] flex flex-col">
        <div class="flex items-center justify-between p-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900" id="viewBriefingTitle">Visualizar Briefing</h2>
            <button onclick="closeViewBriefingModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-6" id="viewBriefingContent">
            <!-- Content -->
        </div>
        <div class="p-4 border-t border-gray-200 flex justify-end gap-2">
            <button onclick="exportBriefingPDF()" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                <i class="fas fa-file-pdf mr-1"></i>Exportar PDF
            </button>
            <button onclick="closeViewBriefingModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                Fechar
            </button>
        </div>
    </div>
</div>

<script>
    // EDIT BRIEFING LOGIC
    async function editBriefing(id) {
        try {
            const response = await fetch(`api_briefings.php?action=get&id=${id}`);
            const data = await response.json();
            
            if (data.success) {
                const briefing = data.briefing;
                currentBriefingId = briefing.id;
                
                // Show Modal
                document.getElementById('briefingModal').classList.remove('hidden');
                
                document.getElementById('briefingModalTitle').textContent = 'Editar Briefing';
                document.getElementById('briefingProjectName').textContent = projectName;
                document.getElementById('briefingCreatedBy').textContent = currentUserName;
                
                // Carregar templates primeiro
                const templatesResponse = await fetch('api_briefing.php?action=list_templates');
                const templatesData = await templatesResponse.json();
                
                if (templatesData.success) {
                    const select = document.getElementById('briefingTemplateSelect');
                    select.innerHTML = '<option value="">Selecione um template...</option>';
                    templatesData.templates.forEach(t => {
                        select.innerHTML += `<option value="${t.id}">${t.title}</option>`;
                    });
                    
                    // Selecionar template do briefing
                    select.value = briefing.template_id;
                    
                    // Buscar campos do template específico
                    const templateResponse = await fetch(`api_briefing.php?action=get_template&id=${briefing.template_id}`);
                    const templateData = await templateResponse.json();
                    
                    if (templateData.success && templateData.template) {
                        // Definir template globalmente
                        currentBriefingTemplate = templateData.template;
                        
                        const fieldsContainer = document.getElementById('briefingFieldsContainer');
                        fieldsContainer.innerHTML = '';
                        if (currentBriefingTemplate.fields && currentBriefingTemplate.fields.length > 0) {
                            document.getElementById('briefingForm').classList.remove('hidden');
                        } else {
                            alert('Template não possui campos configurados');
                        }
                    } else {
                        alert('Erro ao carregar template: ' + (templateData.message || 'Template não encontrado'));
                    }
                }
                
                // Mostrar JSON das perguntas no editor
                if (briefing.template_snapshot) {
                    currentBriefingTemplateSnapshot = briefing.template_snapshot;
                    let fields = briefing.template_snapshot.fields || [];
                    document.getElementById('briefingJsonContainer').classList.remove('hidden');
                    document.getElementById('briefingJsonEditor').value = JSON.stringify(fields, null, 4);
                } else {
                    document.getElementById('briefingJsonContainer').classList.remove('hidden');
                    document.getElementById('briefingJsonEditor').value = '[]';
                }
                
                // Removed parsing answers for DOM as we are using JSON editor
                document.getElementById('briefingStatus').value = briefing.status || 'sent';
                
                // Mostrar botões de ação
                document.getElementById('briefingFormActions').innerHTML = `
                    <button type="button" onclick="saveBriefingWithStatus('${briefing.status}')" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium">
                        <i class="fas fa-save mr-2"></i>Salvar Alterações
                    </button>
                    <button type="button" onclick="closeBriefingModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-medium">
                        Cancelar
                    </button>
                `;
                
            } else {
                alert('Erro ao carregar dados: ' + data.message);
            }
        } catch(e) {
            console.error(e);
            alert('Erro ao carregar edição: ' + e.message);
        }
    }

// Removing duplicate saveBriefingWithStatus function block as we've merged logic above
</script>

<div id="addVideoModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-[100] flex items-center justify-center p-4">
    <div class="bg-white rounded-xl w-full max-w-lg overflow-hidden shadow-2xl transform transition-all">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-bold text-lg text-gray-900">Novo Vídeo de Treinamento</h3>
            <button onclick="closeAddVideoModal()" class="text-gray-400 hover:text-gray-600 transition">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="addVideoForm" onsubmit="saveTrainingVideo(event)" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Título</label>
                <input type="text" id="videoTitle" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" required placeholder="Ex: Como gerenciar seus leads">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">URL do YouTube</label>
                <input type="url" id="videoUrl" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" required placeholder="https://www.youtube.com/watch?v=...">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Descrição (opcional)</label>
                <textarea id="videoDescription" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Breve explicação sobre o que trata este vídeo..."></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="closeAddVideoModal()" class="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg transition">Cancelar</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-bold">Salvar Vídeo</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Hook into tab switch to load videos
    const originalSetTab = setTab;
    window.setTab = function(tabName, pushState = true) {
        if (typeof originalSetTab === 'function') {
            originalSetTab(tabName, pushState);
        }
        if (tabName === 'training') {
            loadTrainingVideos();
        }
    };
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>


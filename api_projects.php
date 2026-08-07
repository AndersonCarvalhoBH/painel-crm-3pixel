<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/WhmService.php';
require_once __DIR__ . '/classes/Logger.php';
require_once __DIR__ . '/helpers/automation_helper.php';

function notifyProjectStarted(PDO $pdo, $projectId) {
    if (!$projectId || !function_exists('triggerAutomation')) return;
    $stmt = $pdo->prepare("SELECT p.id, p.name, p.status, c.id as client_id, c.name as client_name, c.email as client_email FROM projects p JOIN clients c ON c.id = p.client_id WHERE p.id = ?");
    $stmt->execute([$projectId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row['client_email'])) return;

    triggerAutomation('project.started', [
        'project' => ['id' => $row['id'], 'name' => $row['name'], 'status' => $row['status']],
        'client' => ['id' => $row['client_id'], 'name' => $row['client_name'], 'email' => $row['client_email']],
        'email' => $row['client_email']
    ]);
}

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Nao autorizado']);
    exit;
}

require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $logger = new Logger($pdo);

    // Restrições de permissão (ver auditoria de permissões) — aplicadas nas actions
    // que listam/retornam projeto(s), pra valer tanto na tela quanto pra chamada
    // direta da API.
    $scopedToAllocated = userMustScopeToAllocatedProjects();
    $allocatedProjectIds = $scopedToAllocated ? getAllocatedProjectIds($pdo, $_SESSION['user_id']) : null;
    $hideProjectValues = userMustHideClientValues();

    // BillingManager
    require_once __DIR__ . '/classes/BillingManager.php';
    $config_all = require __DIR__ . '/config/config.php';
    $asaasApiKey = $config_all['asaas']['api_key'] ?? '';
    $asaasEnv = $config_all['asaas']['env'] ?? 'production';
    $billingManager = null;
    if (!empty($asaasApiKey)) {
        try {
            $billingManager = new BillingManager($pdo, $asaasApiKey, $asaasEnv);
        } catch (Throwable $e) {
            $logger->error('billing', 'Falha ao inicializar BillingManager: ' . $e->getMessage());
        }
    }
    
    $action = '';
    if (isset($_GET['action'])) $action = $_GET['action'];
    elseif (isset($_POST['action'])) $action = $_POST['action'];
    else {
        $inputJSON = json_decode(file_get_contents('php://input'), true);
        if (isset($inputJSON['action'])) {
            $action = $inputJSON['action'];
        }
    }
    $action = trim($action);

    function safeTableExists(PDO $pdo, $table) {
        try {
            $pdo->query("SELECT 1 FROM `$table` LIMIT 0");
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    function safeColumnExists(PDO $pdo, $table, $column) {
        try {
            $pdo->query("SELECT `$column` FROM `$table` LIMIT 0");
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    $planValueCol = 'price';
    if (safeColumnExists($pdo, 'plans', 'monthly_value')) $planValueCol = 'monthly_value';
    elseif (safeColumnExists($pdo, 'plans', 'monthly_price')) $planValueCol = 'monthly_price';

    $hasBilling = safeTableExists($pdo, 'project_billing');

    switch ($action) {
        case 'list_all':
            // Listar todos os projetos (usado pelo sistema de tarefas)
            $selectFields = [ "p.*", "c.name as client_name", "c.asaas_subscription_id", "pl.name as plan_name", "pl.`{$planValueCol}` as plan_price" ];
            $joins = "LEFT JOIN clients c ON c.id = p.client_id LEFT JOIN plans pl ON pl.id = p.plan_id";
            
            if ($hasBilling) {
                $selectFields[] = "pb.mode as billing_mode_db";
                $selectFields[] = "pb.plan_id as billing_plan_id";
                $selectFields[] = "pb.manual_amount";
                $selectFields[] = "pb.billing_cycle";
                $selectFields[] = "pb.next_billing_date";
                $selectFields[] = "pb.grace_period_days";
                $selectFields[] = "pb.is_active as billing_active";
                $selectFields[] = "otc.next_one_time_due";

                $joins = "
                    LEFT JOIN clients c ON c.id = p.client_id
                    LEFT JOIN (
                        SELECT project_id, MAX(id) as max_id 
                        FROM project_billing 
                        GROUP BY project_id
                    ) pbx ON pbx.project_id = p.id
                    LEFT JOIN project_billing pb ON pb.id = pbx.max_id
                    LEFT JOIN plans pl ON pl.id = COALESCE(pb.plan_id, p.plan_id)
                    LEFT JOIN (
                        SELECT project_id, MIN(due_date) as next_one_time_due
                        FROM one_time_charges
                        WHERE status IN ('pending', 'overdue', 'PENDING', 'OVERDUE')
                        GROUP BY project_id
                    ) otc ON otc.project_id = p.id
                ";
            }

            $sql = "SELECT " . implode(', ', $selectFields) . "
                    FROM projects p
                    {$joins}
                    WHERE p.deleted_at IS NULL";
            $sqlParamsAll = [];
            // Restrição "ver só alocados": usado tanto pela página projetos.php
            // quanto pelo seletor de projeto em tarefas.php.
            if ($scopedToAllocated) {
                if (empty($allocatedProjectIds)) {
                    echo json_encode(['success' => true, 'projects' => []]);
                    break;
                }
                $sql .= " AND p.id IN (" . implode(',', array_fill(0, count($allocatedProjectIds), '?')) . ")";
                $sqlParamsAll = $allocatedProjectIds;
            }
            $sql .= " ORDER BY p.name ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($sqlParamsAll);
            $rawProjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $projects = [];
            foreach ($rawProjects as $row) {
                $mode = $row['billing_mode_db'] ?? 'PLAN';
                if (!$hasBilling && !empty($row['plan_id'])) $mode = 'PLAN';
                elseif (!$hasBilling) $mode = 'NONE';
                if (empty($mode)) $mode = 'PLAN';

                $val = 0.0;
                if ($mode === 'PLAN') {
                    $val = (float)($row['plan_price'] ?? 0);
                } elseif ($mode === 'MANUAL') {
                    $val = (float)($row['manual_amount'] ?? 0);
                }

                $row['billing_mode'] = $mode;
                $row['monthly_value'] = $val;

                if (($row['status'] ?? '') === 'suspended') {
                    $row['situacao_key'] = 'suspended';
                    $row['situacao_label'] = 'Suspenso';
                } elseif (($row['status'] ?? '') === 'inactive') {
                    $row['situacao_key'] = 'subscription_cancelled';
                    $row['situacao_label'] = 'Assinatura Cancelada';
                } elseif ($val > 0) {
                    $row['situacao_key'] = 'subscription_active';
                    $row['situacao_label'] = 'Assinatura Ativa';
                } else {
                    $row['situacao_key'] = 'avulso';
                    $row['situacao_label'] = 'Avulso';
                }

                array_walk_recursive($row, function(&$item) {
                     if (is_string($item) && !mb_check_encoding($item, 'UTF-8')) $item = mb_convert_encoding($item, 'UTF-8', 'ISO-8859-1');
                });

                if ($hideProjectValues) {
                    unset($row['monthly_value'], $row['plan_price'], $row['manual_amount'], $row['development_value']);
                }

                $projects[] = $row;
            }

            echo json_encode(['success' => true, 'projects' => $projects]);
            break;

        case 'list':
            $clientId = $_GET['client_id'] ?? null;
            if (!$clientId) throw new Exception('ID do cliente obrigatorio');

            if ($_SESSION['role'] !== 'admin') {
                $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = ? AND user_id = ?");
                $stmt->execute([$clientId, $_SESSION['user_id']]);
                if (!$stmt->fetch()) throw new Exception('Acesso negado');
            }

            $selectFields = [ "p.*", "c.name as client_name", "c.asaas_subscription_id", "pl.name as plan_name", "pl.`{$planValueCol}` as plan_price" ];
            $joins = "LEFT JOIN clients c ON c.id = p.client_id LEFT JOIN plans pl ON pl.id = p.plan_id";
            
            if ($hasBilling) {
                $selectFields[] = "pb.mode as billing_mode_db";
                $selectFields[] = "pb.plan_id as billing_plan_id";
                $selectFields[] = "pb.manual_amount";
                $selectFields[] = "pb.billing_cycle";
                $selectFields[] = "pb.next_billing_date";
                $selectFields[] = "pb.grace_period_days";
                $selectFields[] = "pb.is_active as billing_active";
                $selectFields[] = "otc.next_one_time_due";

                $joins = "
                    LEFT JOIN clients c ON c.id = p.client_id
                    LEFT JOIN (
                        SELECT project_id, MAX(id) as max_id 
                        FROM project_billing 
                        GROUP BY project_id
                    ) pbx ON pbx.project_id = p.id
                    LEFT JOIN project_billing pb ON pb.id = pbx.max_id
                    LEFT JOIN plans pl ON pl.id = COALESCE(pb.plan_id, p.plan_id)
                    LEFT JOIN (
                        SELECT project_id, MIN(due_date) as next_one_time_due
                        FROM one_time_charges
                        WHERE status IN ('pending', 'overdue', 'PENDING', 'OVERDUE')
                        GROUP BY project_id
                    ) otc ON otc.project_id = p.id
                ";
            }

            $sql = "SELECT " . implode(', ', $selectFields) . "
                    FROM projects p
                    {$joins}
                    WHERE p.client_id = ? AND p.deleted_at IS NULL";
            $sqlParams = [$clientId];
            // Restrição "ver só alocados": só os projetos em que o usuário está em project_members.
            if ($scopedToAllocated) {
                if (empty($allocatedProjectIds)) {
                    echo json_encode(['success' => true, 'projects' => [], 'total_value' => 0]);
                    break;
                }
                $sql .= " AND p.id IN (" . implode(',', array_fill(0, count($allocatedProjectIds), '?')) . ")";
                $sqlParams = array_merge($sqlParams, $allocatedProjectIds);
            }
            $sql .= " ORDER BY p.created_at DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($sqlParams);
            $rawProjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $projects = [];
            $totalValue = 0;

            foreach ($rawProjects as $row) {
                $mode = $row['billing_mode_db'] ?? 'PLAN';
                if (!$hasBilling && !empty($row['plan_id'])) $mode = 'PLAN';
                elseif (!$hasBilling) $mode = 'NONE';
                if (empty($mode)) $mode = 'PLAN';

                $val = 0.0;
                if ($mode === 'PLAN') {
                    $val = (float)($row['plan_price'] ?? 0);
                } elseif ($mode === 'MANUAL') {
                    $val = (float)($row['manual_amount'] ?? 0);
                }

                if (($row['status'] ?? 'active') === 'active') {
                    $totalValue += $val;
                }

                $row['billing_mode'] = $mode;
                $row['monthly_value'] = $val;

                // Situação (Assinatura Ativa/Cancelada/Avulso/Suspenso) calculada aqui, ANTES
                // de mascarar os valores — assim quem tem 'clientes_ocultar_valores' continua
                // vendo a categoria (não é um valor monetário), só não o número em si.
                if (($row['status'] ?? '') === 'suspended') {
                    $row['situacao_key'] = 'suspended';
                    $row['situacao_label'] = 'Suspenso';
                } elseif (($row['status'] ?? '') === 'inactive') {
                    $row['situacao_key'] = 'subscription_cancelled';
                    $row['situacao_label'] = 'Assinatura Cancelada';
                } elseif ($val > 0) {
                    $row['situacao_key'] = 'subscription_active';
                    $row['situacao_label'] = 'Assinatura Ativa';
                } else {
                    $row['situacao_key'] = 'avulso';
                    $row['situacao_label'] = 'Avulso';
                }

                array_walk_recursive($row, function(&$item) {
                     if (is_string($item) && !mb_check_encoding($item, 'UTF-8')) $item = mb_convert_encoding($item, 'UTF-8', 'ISO-8859-1');
                });

                if ($hideProjectValues) {
                    unset($row['monthly_value'], $row['plan_price'], $row['manual_amount'], $row['development_value']);
                }

                $projects[] = $row;
            }

            if ($billingManager && $clientId && !$scopedToAllocated) {
                try {
                    $totalValue = $billingManager->calculateClientTotal($clientId);
                } catch (Exception $e) {
                    // fall back to manual calc finished above
                }
            }
            // Com escopo de alocacao, total_value fica sendo so a soma dos projetos
            // visiveis (calculado no foreach acima) - nao o total real do cliente.
            if ($hideProjectValues) {
                $totalValue = null;
            }

            echo json_encode(['success' => true, 'projects' => $projects, 'total_value' => $totalValue]);
            break;

        case 'get':
            $id = $_GET['id'] ?? $_GET['project_id'] ?? null;
            if (!$id) throw new Exception('ID do projeto obrigatorio');

             $selectFields = [ "p.*", "c.name as client_name", "c.asaas_subscription_id", "pl.name as plan_name", "pl.`{$planValueCol}` as plan_price" ];
            $joins = "LEFT JOIN clients c ON c.id = p.client_id LEFT JOIN plans pl ON pl.id = p.plan_id";
            
            if ($hasBilling) {
                $selectFields[] = "pb.mode as billing_mode_db";
                $selectFields[] = "pb.plan_id as billing_plan_id";
                $selectFields[] = "pb.manual_amount";
                $selectFields[] = "pb.billing_cycle";
                $selectFields[] = "pb.next_billing_date";
                $selectFields[] = "pb.grace_period_days";
                $selectFields[] = "pb.is_active as billing_active";
                $selectFields[] = "otc.next_one_time_due";

                $joins = "
                    LEFT JOIN clients c ON c.id = p.client_id
                    LEFT JOIN (
                        SELECT project_id, MAX(id) as max_id 
                        FROM project_billing 
                        GROUP BY project_id
                    ) pbx ON pbx.project_id = p.id
                    LEFT JOIN project_billing pb ON pb.id = pbx.max_id
                    LEFT JOIN plans pl ON pl.id = COALESCE(pb.plan_id, p.plan_id)
                    LEFT JOIN (
                        SELECT project_id, MIN(due_date) as next_one_time_due
                        FROM one_time_charges
                        WHERE status IN ('pending', 'overdue', 'PENDING', 'OVERDUE')
                        GROUP BY project_id
                    ) otc ON otc.project_id = p.id
                ";
            }

            $sql = "SELECT " . implode(', ', $selectFields) . " 
                    FROM projects p 
                    {$joins}
                    WHERE p.id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            $project = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$project) throw new Exception('Projeto nao encontrado');

            // Restrição "ver só alocados": nega acesso a um projeto em que o usuário
            // não está em project_members, mesmo sabendo o ID (chamada direta da API).
            if ($scopedToAllocated && !in_array((int) $id, $allocatedProjectIds, true)) {
                throw new Exception('Acesso negado');
            }

             $mode = $project['billing_mode_db'] ?? 'PLAN';
             if (!$hasBilling && !empty($project['plan_id'])) $mode = 'PLAN';
             elseif (!$hasBilling) $mode = 'NONE';
             if (empty($mode)) $mode = 'PLAN';
             
             $project['billing_mode'] = $mode;
             if(isset($project['manual_amount'])) $project['manual_amount'] = (float)$project['manual_amount'];
             if(isset($project['plan_price'])) $project['plan_price'] = (float)$project['plan_price'];

             $members = [];
             if (safeTableExists($pdo, 'project_members')) {
                 $stmtM = $pdo->prepare("SELECT user_id FROM project_members WHERE project_id = ?");
                 $stmtM->execute([$id]);
                 $members = $stmtM->fetchAll(PDO::FETCH_ASSOC);
             }
             $project['members'] = $members;

            if ($hideProjectValues) {
                unset($project['plan_price'], $project['manual_amount'], $project['development_value']);
            }

            echo json_encode(['success' => true, 'project' => $project]);
            break;

        case 'update':
            $input = json_decode(file_get_contents('php://input'), true);
            $id = $input['id'] ?? $input['project_id'] ?? null;
            if (!$id) throw new Exception('ID do projeto obrigatorio');
            if ($_SESSION['role'] !== 'admin') throw new Exception('Apenas admin pode editar');

            $wasCompleted = false;
            if (array_key_exists('lifecycle_status', $input)) {
                $wasCompleted = $pdo->prepare("SELECT lifecycle_status FROM projects WHERE id = ?");
                $wasCompleted->execute([$id]);
                $wasCompleted = $wasCompleted->fetchColumn() === 'COMPLETED';
            }

            $fields = [
                'name', 'project_type', 'status', 'lifecycle_status', 'start_date', 'due_date',
                'domain', 'main_url', 'repository_url', 'maintenance_plan_type',
                'sla_priority', 'description', 'whm_account_ref', 'whm_server_id', 'whm_plan',
                'development_value'
            ];

            $set = [];
            $params = [];
            foreach ($fields as $field) {
                if (array_key_exists($field, $input)) {
                    $set[] = "`$field` = ?";
                    $params[] = $input[$field];
                }
            }
            if (!empty($set)) {
                $params[] = $id;
                $stmt = $pdo->prepare("UPDATE projects SET " . implode(', ', $set) . " WHERE id = ?");
                $stmt->execute($params);
            }

            if (isset($input['members']) && is_array($input['members']) && safeTableExists($pdo, 'project_members')) {
                $pdo->prepare("DELETE FROM project_members WHERE project_id = ?")->execute([$id]);
                $stmtM = $pdo->prepare("INSERT INTO project_members (project_id, user_id) VALUES (?, ?)");
                foreach ($input['members'] as $uid) {
                    if ($uid) $stmtM->execute([$id, $uid]);
                }
            }

            // Dispara project.completed só na transição para COMPLETED, não em toda gravação subsequente
            if (!$wasCompleted && ($input['lifecycle_status'] ?? null) === 'COMPLETED' && function_exists('triggerAutomation')) {
                $stmtP = $pdo->prepare("SELECT p.id, p.name, p.status, c.id as client_id, c.name as client_name, c.email as client_email FROM projects p JOIN clients c ON c.id = p.client_id WHERE p.id = ?");
                $stmtP->execute([$id]);
                $projRow = $stmtP->fetch(PDO::FETCH_ASSOC);
                if ($projRow && !empty($projRow['client_email'])) {
                    triggerAutomation('project.completed', [
                        'project' => ['id' => $projRow['id'], 'name' => $projRow['name'], 'status' => $projRow['status']],
                        'client' => ['id' => $projRow['client_id'], 'name' => $projRow['client_name'], 'email' => $projRow['client_email']],
                        'email' => $projRow['client_email']
                    ]);
                }
            }

            $logger->info('project', "Projeto #$id atualizado", $input);
            echo json_encode(['success' => true]);
            break;

        case 'get_billing':
            $id = $_GET['id'] ?? $_GET['project_id'] ?? null;
            if (!$id) throw new Exception('ID obrigatorio');
            if (!$hasBilling) { echo json_encode(['success' => true, 'billing' => []]); exit; }

            $stmt = $pdo->prepare("SELECT * FROM project_billing WHERE project_id = ? ORDER BY id DESC LIMIT 1");
            $stmt->execute([$id]);
            $billing = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'billing' => $billing ?: []]);
            break;

        case 'update_billing':
             $input = json_decode(file_get_contents('php://input'), true);
             $id = $input['id'] ?? $input['project_id'] ?? null;
             if (!$id) throw new Exception('ID obrigatorio');
             if (!$hasBilling) throw new Exception('Sistema de cobranca indisponivel');

             $sql = "INSERT INTO project_billing 
                    (project_id, mode, plan_id, manual_amount, billing_cycle, next_billing_date, grace_period_days, is_active, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE 
                        mode = VALUES(mode), 
                        plan_id = VALUES(plan_id), 
                        manual_amount = VALUES(manual_amount), 
                        billing_cycle = VALUES(billing_cycle), 
                        next_billing_date = VALUES(next_billing_date), 
                        grace_period_days = VALUES(grace_period_days), 
                        is_active = VALUES(is_active)";
             
             $stmt = $pdo->prepare($sql);
             $stmt->execute([
                 $id,
                 $input['mode'] ?? 'PLAN',
                 $input['plan_id'] ?? null,
                 $input['manual_amount'] ?? null,
                 $input['billing_cycle'] ?? 'MONTHLY',
                 $input['next_billing_date'] ?? null,
                 $input['grace_period_days'] ?? 0,
                 $input['is_active'] ?? 1
             ]);
             $logger->info('billing', "Configurações de faturamento do projeto #$id atualizadas", $input);
             echo json_encode(['success' => true]);
             break;

         case 'change_plan':
            $input = json_decode(file_get_contents('php://input'), true);
            $id = $input['id'] ?? $input['project_id'] ?? null;
            $newPlanId = $input['new_plan_id'] ?? null;
            if (!$id || !$newPlanId) throw new Exception('Dados incompletos');

            // "Sem Plano" (avulso): zera a cobrança recorrente do projeto em vez de trocar de plano.
            if ($newPlanId === 'NONE') {
                if ($billingManager) {
                    $result = $billingManager->setProjectNoPlan($id, $_SESSION['user_id']);
                    echo json_encode($result);
                } else if ($hasBilling) {
                    $pdo->prepare("
                        INSERT INTO project_billing
                        (project_id, mode, plan_id, manual_amount, billing_cycle, next_billing_date, grace_period_days, is_active, created_at)
                        VALUES (?, 'NONE', NULL, NULL, 'MONTHLY', NULL, 0, 1, NOW())
                        ON DUPLICATE KEY UPDATE mode = 'NONE', plan_id = NULL, manual_amount = NULL
                    ")->execute([$id]);
                    $logger->info('billing', "Projeto #$id marcado como avulso/sem plano (sem sync asaas)");
                    echo json_encode(['success' => true]);
                } else {
                    throw new Exception('Sistema de cobranca indisponivel para marcar como avulso');
                }
                break;
            }

            if ($billingManager) {
                $result = $billingManager->changeProjectPlan($id, $newPlanId, $_SESSION['user_id']);
                echo json_encode($result);
            } else {
                $pdo->prepare("UPDATE projects SET plan_id = ? WHERE id = ?")->execute([$newPlanId, $id]);
                if ($hasBilling) {
                     $stmt = $pdo->prepare("SELECT * FROM project_billing WHERE project_id = ? ORDER BY id DESC LIMIT 1");
                     $stmt->execute([$id]);
                     $current = $stmt->fetch(PDO::FETCH_ASSOC);

                     $pdo->prepare("
                        INSERT INTO project_billing
                        (project_id, mode, plan_id, manual_amount, billing_cycle, next_billing_date, grace_period_days, is_active, created_at)
                        VALUES (?, 'PLAN', ?, NULL, ?, ?, ?, ?, NOW())
                        ON DUPLICATE KEY UPDATE
                            mode = 'PLAN',
                            plan_id = VALUES(plan_id),
                            manual_amount = NULL
                     ")->execute([
                         $id, $newPlanId,
                         $current['billing_cycle'] ?? 'MONTHLY',
                         $current['next_billing_date'] ?? null,
                         $current['grace_period_days'] ?? 0,
                         $current['is_active'] ?? 1
                     ]);
                }
                $logger->info('billing', "Plano do projeto #$id alterado para #$newPlanId (sem sync asaas)");
                echo json_encode(['success' => true]);
            }
            break;
            
        case 'whm_suspend':
        case 'whm_unsuspend':
            if ($_SESSION['role'] !== 'admin') throw new Exception('Apenas admin pode gerenciar WHM');
            $input = json_decode(file_get_contents('php://input'), true);
            $projectId = $input['project_id'] ?? null;
            if (!$projectId) throw new Exception('ID do projeto necessario');
            
            $stmt = $pdo->prepare("SELECT whm_account_ref, whm_server_id, status FROM projects WHERE id = ?");
            $stmt->execute([$projectId]);
            $proj = $stmt->fetch();
            
            if (!$proj || empty($proj['whm_account_ref'])) throw new Exception('Projeto nao possui conta WHM vinculada');
            
            // CORRECTION: Ensure config is loaded properly
            if (!function_exists('loadWhmConfig')) {
                require_once __DIR__ . '/config/whm.php';
            }
            $whmConfig = loadWhmConfig();
            
            $whm = new WhmService($whmConfig['base_url'], $whmConfig['api_user'], $whmConfig['api_token']);
            
            if ($action === 'whm_suspend') {
                $res = $whm->suspendAccount($proj['whm_account_ref'], 'Suspenso via CRM');
                if ($res['success']) {
                    $pdo->prepare("UPDATE projects SET status = 'suspended' WHERE id = ?")->execute([$projectId]);
                    $logger->warning('whm', "Projeto #$projectId suspenso no WHM via CRM");
                    echo json_encode(['success' => true, 'message' => 'Conta suspensa com sucesso']);
                } else {
                    throw new Exception('Erro ao suspender no WHM: ' . ($res['error'] ?? 'Erro desconhecido'));
                }
            } else {
                 $res = $whm->unsuspendAccount($proj['whm_account_ref']);
                 if ($res['success']) {
                    $pdo->prepare("UPDATE projects SET status = 'active' WHERE id = ?")->execute([$projectId]);
                    $logger->success('whm', "Projeto #$projectId reativado no WHM via CRM");
                    echo json_encode(['success' => true, 'message' => 'Conta reativada com sucesso']);
                } else {
                    throw new Exception('Erro ao reativar no WHM: ' . ($res['error'] ?? 'Erro desconhecido'));
                }
            }
            break;

        case 'get_plans':
            try {
                $stmt = $pdo->query("SELECT * FROM plans ORDER BY price ASC");
                $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (ob_get_length()) ob_clean();
                echo json_encode(['success' => true, 'plans' => $plans]);
                exit;
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
            break;

        case 'create':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!isset($input['client_id'], $input['name'])) throw new Exception('Dados incompletos');
            
            if ($billingManager) {
                $result = $billingManager->addProject($input['client_id'], $input, $_SESSION['user_id']);
                $logger->info('project', "Projeto #" . ($result['project_id']??'?') . " criado via BillingManager", $input);
                if (!empty($result['success'])) {
                    notifyProjectStarted($pdo, $result['project_id'] ?? null);
                }
                echo json_encode($result);
            } else {
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("INSERT INTO projects (client_id, name, project_type, description, domain, start_date, due_date, lifecycle_status, main_url, repository_url, maintenance_plan_type, sla_priority, whm_account_ref, whm_server_id, whm_plan, plan_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([
                        $input['client_id'],
                        $input['name'],
                        $input['project_type'] ?? 'WEBSITE',
                        $input['description'] ?? null,
                        $input['domain'] ?? null,
                        $input['start_date'] ?? null,
                        $input['due_date'] ?? null,
                        $input['lifecycle_status'] ?? 'IN_PROGRESS',
                        $input['main_url'] ?? null,
                        $input['repository_url'] ?? null,
                        $input['maintenance_plan_type'] ?? 'NONE',
                        $input['sla_priority'] ?? 'P3',
                        $input['whm_account_ref'] ?? null,
                        $input['whm_server_id'] ?? null,
                        $input['whm_plan'] ?? null,
                        ($input['billing_mode'] ?? 'PLAN') === 'PLAN' ? ($input['plan_id'] ?? null) : null
                    ]);
                    $projectId = $pdo->lastInsertId();

                    if ($hasBilling) {
                        $stmtB = $pdo->prepare("INSERT INTO project_billing (project_id, mode, plan_id, manual_amount, billing_cycle, next_billing_date, grace_period_days, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                        $stmtB->execute([
                            $projectId,
                            $input['billing_mode'] ?? 'PLAN',
                            $input['plan_id'] ?? null,
                            $input['manual_amount'] ?? null,
                            $input['billing_cycle'] ?? 'MONTHLY',
                            $input['next_billing_date'] ?? null,
                            $input['grace_period_days'] ?? 0,
                            $input['billing_active'] ?? 1
                        ]);
                    }

                    if (isset($input['members']) && is_array($input['members']) && safeTableExists($pdo, 'project_members')) {
                        $stmtM = $pdo->prepare("INSERT INTO project_members (project_id, user_id) VALUES (?, ?)");
                        foreach ($input['members'] as $uid) {
                            if ($uid) $stmtM->execute([$projectId, $uid]);
                        }
                    }

                    $pdo->commit();
                    $logger->info('project', "Projeto #$projectId criado (sem sync asaas)", $input);
                    notifyProjectStarted($pdo, $projectId);
                    echo json_encode(['success' => true, 'id' => $projectId]);
                } catch (Exception $e) {
                    $pdo->rollBack();
                    throw $e;
                }
            }
            break;

        case 'delete':
            $input = json_decode(file_get_contents('php://input'), true);
            $id = $input['id'] ?? null;
            if (!$id) throw new Exception('ID obrigatorio');
            if ($_SESSION['role'] !== 'admin') throw new Exception('Apenas admin pode excluir');

            // Verificar cobranÃ§as do projeto
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM one_time_charges WHERE project_id = ? AND status NOT IN ('cancelled', 'draft')");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('NÃ£o Ã© possÃ­vel excluir o projeto pois ele possui cobranÃ§as vinculadas.');
            }

            if ($billingManager) {
                $result = $billingManager->deactivateProject($id, $_SESSION['user_id']);
                // BillingManager desativa o projeto no financeiro, mas vamos marcar como deletado tambÃ©m
                $stmt = $pdo->prepare("UPDATE projects SET deleted_at = NOW(), status = 'inactive' WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true, 'new_total' => $result['new_total'] ?? 0]);
            } else {
                $stmt = $pdo->prepare("UPDATE projects SET deleted_at = NOW(), status = 'inactive' WHERE id = ?");
                $stmt->execute([$id]);
                $logger->warning('project', "Projeto #$id excluÃ­do (soft delete)");
                echo json_encode(['success' => true]);
            }
            break;

        case 'transfer':
            $input = json_decode(file_get_contents('php://input'), true);
            $id = $input['id'] ?? $input['project_id'] ?? null;
            $targetClientId = $input['target_client_id'] ?? null;

            if (!$id || !$targetClientId) throw new Exception('Dados incompletos');
            if ($_SESSION['role'] !== 'admin') throw new Exception('Apenas admin pode transferir');

            // Verificar cobranÃ§as do projeto
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM one_time_charges WHERE project_id = ? AND status NOT IN ('cancelled', 'draft')");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('NÃ£o Ã© possÃ­vel transferir o projeto pois ele possui cobranÃ§as vinculadas.');
            }

            $pdo->beginTransaction();
            try {
                // Obter IDs originais para log e recalculo
                $stmt = $pdo->prepare("SELECT client_id, name FROM projects WHERE id = ?");
                $stmt->execute([$id]);
                $project = $stmt->fetch();
                if (!$project) throw new Exception('Projeto nÃ£o encontrado');
                $oldClientId = $project['client_id'];

                // Atualizar client_id
                $stmt = $pdo->prepare("UPDATE projects SET client_id = ? WHERE id = ?");
                $stmt->execute([$targetClientId, $id]);

                // Recalcular financeiros se BillingManager estiver disponÃ­vel
                if ($billingManager) {
                    $billingManager->calculateClientTotal($oldClientId);
                    $billingManager->calculateClientTotal($targetClientId);
                    // Nota: Idealmente o BillingManager deveria sincronizar com Asaas aqui, 
                    // mas como estamos transferindo apenas se nÃ£o houver cobranÃ§as (geralmente projetos novos ou sem faturamento ainda), 
                    // o impacto no Asaas deve ser mÃ­nimo ou tratado via rotina de sincronizaÃ§Ã£o.
                }

                $logger->info('project', "Projeto #$id ({$project['name']}) transferido do cliente #$oldClientId para #$targetClientId");
                $pdo->commit();
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        case 'activate':
        case 'deactivate':
            $input = json_decode(file_get_contents('php://input'), true);
            $id = $input['id'] ?? null;
            if (!$id) throw new Exception('ID obrigatorio');
            
            if ($billingManager) {
                if ($action === 'activate') {
                    $result = $billingManager->reactivateProject($id, $_SESSION['user_id']);
                } else {
                    $result = $billingManager->deactivateProject($id, $_SESSION['user_id']);
                }
                echo json_encode(['success' => true, 'new_total' => $result['new_total'] ?? 0]);
            } else {
                $status = ($action === 'activate') ? 'active' : 'inactive';
                $stmt = $pdo->prepare("UPDATE projects SET status = ? WHERE id = ?");
                $stmt->execute([$status, $id]);
                $logger->info('project', "Status do projeto #$id alterado para $status (sem sync asaas)");
                echo json_encode(['success' => true]);
            }
            break;

        case 'add_project_payment':
            $input = json_decode(file_get_contents('php://input'), true);
            $id = $input['project_id'] ?? null;
            if (!$id) throw new Exception('ID do projeto obrigatorio');
            if ($billingManager) {
                $paymentId = $billingManager->addProjectPayment($id, $input['amount'], $input['description'] ?? null, $input['payment_date'] ?? null);
                echo json_encode(['success' => true, 'payment_id' => $paymentId]);
            } else { echo json_encode(['success' => false, 'message' => 'BillingManager indisponivel']); }
            break;

        case 'list_project_payments':
            $id = $_GET['project_id'] ?? null;
            if (!$id) throw new Exception('ID do projeto obrigatorio');
            if ($billingManager) {
                echo json_encode(['success' => true, 'payments' => $billingManager->getProjectPayments($id)]);
            } else { echo json_encode(['success' => true, 'payments' => []]); }
            break;

        case 'delete_project_payment':
            $input = json_decode(file_get_contents('php://input'), true);
            $id = $input['payment_id'] ?? null;
            if (!$id) throw new Exception('ID do pagamento obrigatorio');
            if ($billingManager) {
                $billingManager->deleteProjectPayment($id);
                echo json_encode(['success' => true]);
            }
            break;

        case 'create_asaas_manual_charge':
            try {
                $id = $_GET['id'] ?? null;
                if (!$id) throw new Exception("ID do projeto obrigatorio");

                $stmt = $pdo->prepare("SELECT p.*, c.name as client_name FROM projects p JOIN clients c ON p.client_id = c.id WHERE p.id = ?");
                $stmt->execute([$id]);
                $project = $stmt->fetch();
                if (!$project) throw new Exception("Projeto nao encontrado");

                $value = (float)$project['project_total_value'];
                if ($value <= 0) throw new Exception("Valor do projeto deve ser maior que zero para gerar cobranca");

                $billingManager = new BillingManager($pdo, $config['asaas']['api_key'], $config['asaas']['env']);
                $description = "Cobranca Avulsa - Projeto: " . $project['name'];
                $charge = $billingManager->createOneTimeCharge($id, $value, $description);

                echo json_encode(['success' => true, 'charge' => $charge]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;

        case 'cancel_subscription':
            if ($_SESSION['role'] !== 'admin') throw new Exception('Apenas admin pode cancelar assinaturas');
            $input = json_decode(file_get_contents('php://input'), true);
            $projectId = $input['project_id'] ?? null;
            $deleteWhmAccount = !empty($input['delete_whm']) ? true : false;

            if (!$projectId) throw new Exception('ID do projeto obrigatorio');

            // 1. Buscar dados do projeto e do cliente
            $stmt = $pdo->prepare("
                SELECT p.*, 
                       c.id as client_id_val,
                       c.name as client_name,
                       c.asaas_id,
                       c.asaas_customer_id,
                       c.asaas_subscription_id as client_asaas_sub_id
                FROM projects p
                JOIN clients c ON c.id = p.client_id
                WHERE p.id = ?
            ");
            $stmt->execute([$projectId]);
            $proj = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$proj) throw new Exception('Projeto nao encontrado');

            $clientId = $proj['client_id_val'];
            $whmAccountRef = $proj['whm_account_ref'] ?? null;
            $cancelLog = [];

            // 2. Buscar assinatura Asaas do projeto (via project_billing ou diretamente da subscription)
            $asaasSubscriptionId = null;
            // Primeiro tenta buscar a assinatura da tabela subscriptions ligada ao cliente
            $stmtSub = $pdo->prepare("SELECT asaas_subscription_id FROM subscriptions WHERE client_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1");
            $stmtSub->execute([$clientId]);
            $sub = $stmtSub->fetch(PDO::FETCH_ASSOC);
            if ($sub && !empty($sub['asaas_subscription_id'])) {
                $asaasSubscriptionId = $sub['asaas_subscription_id'];
            }
            // Fallback: tenta no campo do cliente
            if (!$asaasSubscriptionId && !empty($proj['client_asaas_sub_id'])) {
                $asaasSubscriptionId = $proj['client_asaas_sub_id'];
            }
            // Fallback: tenta no project_billing (coluna nao existe em todos os ambientes -
            // project_billing nunca grava asaas_subscription_id, entao isso e so defensivo).
            if (!$asaasSubscriptionId && $hasBilling && safeColumnExists($pdo, 'project_billing', 'asaas_subscription_id')) {
                $stmtPB = $pdo->prepare("SELECT asaas_subscription_id FROM project_billing WHERE project_id = ? ORDER BY id DESC LIMIT 1");
                $stmtPB->execute([$projectId]);
                $pb = $stmtPB->fetch(PDO::FETCH_ASSOC);
                if ($pb && !empty($pb['asaas_subscription_id'])) {
                    $asaasSubscriptionId = $pb['asaas_subscription_id'];
                }
            }

            // 3. Gerenciar conta WHM
            if (!empty($whmAccountRef)) {
                try {
                    if (!function_exists('loadWhmConfig')) {
                        require_once __DIR__ . '/config/whm.php';
                    }
                    $whmConfig = loadWhmConfig();
                    $whm = new WhmService($whmConfig['base_url'], $whmConfig['api_user'], $whmConfig['api_token']);

                    if ($deleteWhmAccount) {
                        // Tentar terminar (deletar) a conta WHM
                        $whmRes = $whm->terminateAccount($whmAccountRef);
                        if (!empty($whmRes['success'])) {
                            $cancelLog[] = "Conta WHM '{$whmAccountRef}' terminada (deletada).";
                            // Limpa referência no projeto e cliente
                            $pdo->prepare("UPDATE projects SET whm_account_ref = NULL WHERE id = ?")->execute([$projectId]);
                            $pdo->prepare("UPDATE clients SET whm_account_ref = NULL WHERE id = ?")->execute([$clientId]);
                        } else {
                            // Fallback: suspender se não conseguiu deletar
                            $whmSuspRes = $whm->suspendAccount($whmAccountRef, 'Cancelamento de assinatura via CRM');
                            if (!empty($whmSuspRes['success'])) {
                                $cancelLog[] = "AVISO: Não foi possível deletar conta WHM '{$whmAccountRef}', conta SUSPENSA como fallback.";
                            } else {
                                $cancelLog[] = "AVISO: Erro ao gerenciar conta WHM '{$whmAccountRef}': " . ($whmRes['error'] ?? 'Erro desconhecido');
                            }
                        }
                    } else {
                        // Apenas suspender a conta WHM
                        $whmRes = $whm->suspendAccount($whmAccountRef, 'Cancelamento de assinatura via CRM');
                        if (!empty($whmRes['success'])) {
                            $cancelLog[] = "Conta WHM '{$whmAccountRef}' suspensa.";
                        } else {
                            $cancelLog[] = "AVISO: Erro ao suspender conta WHM '{$whmAccountRef}': " . ($whmRes['error'] ?? 'Erro desconhecido');
                        }
                    }
                } catch (Throwable $whmErr) {
                    $cancelLog[] = "AVISO: Exceção ao gerenciar WHM: " . $whmErr->getMessage();
                    $logger->error('cancel', 'WHM error during cancel: ' . $whmErr->getMessage());
                }
            } else {
                $cancelLog[] = "Projeto sem conta WHM vinculada - pulando etapa.";
            }

            // 4. Atualizar status do projeto (Mover para antes do recálculo da assinatura)
            $pdo->prepare("UPDATE projects SET status = 'inactive', updated_at = NOW() WHERE id = ?")->execute([$projectId]);
            $cancelLog[] = "Projeto #{$projectId} marcado como inativo.";

            // 5. Verificar se o cliente tem outros projetos ativos
            $stmtOtherProj = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE client_id = ? AND status = 'active' AND id != ? AND deleted_at IS NULL");
            $stmtOtherProj->execute([$clientId, $projectId]);
            $otherActiveCount = (int)$stmtOtherProj->fetchColumn();

            // 6. Sincronizar assinatura no Asaas
            if ($billingManager) {
                try {
                    $res = $billingManager->recalculateClientSubscription($clientId, "Cancelamento do projeto #$projectId", $projectId, $_SESSION['user_id']);
                    if ($res['success']) {
                        if ($res['new_total'] > 0) {
                            $cancelLog[] = "Assinatura Asaas atualizada com o novo valor dos projetos ativos restantes: R$ " . number_format($res['new_total'], 2, ',', '.');
                        } else {
                            $cancelLog[] = "Assinatura Asaas cancelada (sem outros projetos ativos restantes).";
                        }
                    }
                } catch (Throwable $e) {
                    $cancelLog[] = "AVISO: Erro ao recalcular/sincronizar assinatura no Asaas: " . $e->getMessage();
                }
            } else {
                // Fallback caso BillingManager não esteja disponível (comportamento original)
                if ($otherActiveCount === 0 && !empty($asaasSubscriptionId) && !empty($asaasApiKey)) {
                    $asaasEnvLocal = $config_all['asaas']['env'] ?? 'production';
                    $asaasBaseUrl = $asaasEnvLocal === 'production'
                        ? 'https://www.asaas.com/api/v3'
                        : 'https://sandbox.asaas.com/api/v3';

                    $ch = curl_init("{$asaasBaseUrl}/subscriptions/{$asaasSubscriptionId}");
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        'access_token: ' . $asaasApiKey,
                        'Content-Type: application/json'
                    ]);
                    $asaasResponse = curl_exec($ch);
                    $asaasHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);

                    if ($asaasHttpCode === 200 || $asaasHttpCode === 204) {
                        $cancelLog[] = "Assinatura {$asaasSubscriptionId} cancelada no Asaas.";
                        $pdo->prepare("UPDATE subscriptions SET status = 'cancelled', updated_at = NOW() WHERE client_id = ? AND asaas_subscription_id = ?")->execute([$clientId, $asaasSubscriptionId]);
                    } else {
                        $asaasRespDecoded = json_decode($asaasResponse, true);
                        $cancelLog[] = "AVISO: Erro ao cancelar no Asaas (HTTP {$asaasHttpCode}): " . ($asaasRespDecoded['errors'][0]['description'] ?? $asaasResponse);
                    }
                } else {
                    $cancelLog[] = "Outros projetos ativos ainda restam ou nenhuma assinatura Asaas para gerenciar via fallback.";
                }
            }

            // 7. Atualizar status do cliente
            if ($otherActiveCount === 0) {
                // Último projeto ativo: inativar o cliente
                $pdo->prepare("UPDATE clients SET status = 'inactive', service_status = 'CANCELLED', updated_at = NOW() WHERE id = ?")->execute([$clientId]);
                $cancelLog[] = "Cliente #{$clientId} marcado como inativo (sem outros projetos ativos).";
            } else {
                $cancelLog[] = "Cliente #{$clientId} mantido ativo (possui {$otherActiveCount} outros projetos ativos).";
            }

            // 8. Cancelar cobranças locais pendentes
            try {
                $pdo->prepare("UPDATE subscriptions SET status = 'cancelled', updated_at = NOW() WHERE client_id = ? AND project_id = ? AND status = 'active'")->execute([$clientId, $projectId]);
            } catch (Throwable $e) {
                try {
                    if ($otherActiveCount === 0) {
                        $pdo->prepare("UPDATE subscriptions SET status = 'cancelled', updated_at = NOW() WHERE client_id = ? AND status = 'active'")->execute([$clientId]);
                    }
                } catch (Throwable $e2) { /* ignore */ }
            }

            $logger->warning('cancel', "Assinatura do projeto #{$projectId} cancelada", ['steps' => $cancelLog]);

            echo json_encode([
                'success' => true,
                'message' => 'Assinatura cancelada com sucesso.',
                'log' => $cancelLog
            ]);
            break;

        case 'sync_subscription':
            if ($_SESSION['role'] !== 'admin') throw new Exception('Apenas admin pode sincronizar assinaturas');
            $input = json_decode(file_get_contents('php://input'), true);
            $clientId = $input['client_id'] ?? null;
            if (!$clientId) throw new Exception('ID do cliente obrigatorio');
            
            if ($billingManager) {
                $result = $billingManager->recalculateClientSubscription($clientId, 'Sincronizacao manual de assinatura', null, $_SESSION['user_id']);
                echo json_encode($result);
            } else {
                throw new Exception('BillingManager indisponivel');
            }
            break;

        default:
             if (empty($action)) throw new Exception('Acao nao informada');
             throw new Exception('Acao desconhecida: ' . $action);
    }

} catch (Exception $e) {
    if (isset($logger)) $logger->error('system', 'Erro API Projects: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

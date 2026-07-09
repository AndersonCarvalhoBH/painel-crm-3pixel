<?php

// API para gerenciar planos
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexão com o banco']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        listarPlanos();
        break;
    case 'get':
        buscarPlano();
        break;
    case 'create':
        criarPlano();
        break;
    case 'update':
        atualizarPlano();
        break;
    case 'toggle_status':
        toggleStatus();
        break;
    case 'delete':
        excluirPlano();
        break;
    case 'metrics':
        buscarMetricas();
        break;
    case 'list_subscriptions':
        listarAssinaturas();
        break;
    case 'list_plan_projects':
        listarProjetosPorPlano();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function calcularMonthlyValue($price, $billingCycle) {
    // monthly_value agora é sempre igual ao price
    // O cálculo mensal deve ser feito no frontend quando necessário
    return (float)$price;
}

function listarPlanos() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT * FROM plans ORDER BY price ASC");
        $planos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'plans' => $planos]);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao listar planos: ' . $e->getMessage()]);
        exit;
    }
}

function buscarPlano() {
    global $pdo;
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do plano não informado']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM plans WHERE id = ?");
        $stmt->execute([$id]);
        $plano = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$plano) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Plano não encontrado']);
            exit;
        }
        
        echo json_encode(['success' => true, 'plan' => $plano]);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao buscar plano: ' . $e->getMessage()]);
        exit;
    }
}

function criarPlano() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['name']) || !isset($data['price'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        exit;
    }
    
    try {
        $price = floatval($data['price']);
        $billingCycle = $data['billing_cycle'] ?? 'monthly';
        $monthlyValue = calcularMonthlyValue($price, $billingCycle);
        
        $allowPix = isset($data['allow_pix']) ? (int)$data['allow_pix'] : 1;
        $allowCC  = isset($data['allow_credit_card']) ? (int)$data['allow_credit_card'] : 1;
        $allowBoleto = isset($data['allow_boleto']) ? (int)$data['allow_boleto'] : 1;

        $stmt = $pdo->prepare("
            INSERT INTO plans (name, description, price, monthly_value, billing_cycle, features, allow_pix, allow_credit_card, allow_boleto, is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
        ");
        
        $stmt->execute([
            $data['name'],
            $data['description'] ?? '',
            $price,
            $monthlyValue,
            $billingCycle,
            $data['features'] ?? '[]',
            $allowPix,
            $allowCC,
            $allowBoleto
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Plano criado com sucesso']);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao criar plano: ' . $e->getMessage()]);
        exit;
    }
}

function atualizarPlano() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do plano não informado']);
        return;
    }
    
    try {
        $price = floatval($data['price']);
        $billingCycle = $data['billing_cycle'] ?? 'monthly';
        $monthlyValue = calcularMonthlyValue($price, $billingCycle);
        
        $allowPix = isset($data['allow_pix']) ? (int)$data['allow_pix'] : 1;
        $allowCC  = isset($data['allow_credit_card']) ? (int)$data['allow_credit_card'] : 1;
        $allowBoleto = isset($data['allow_boleto']) ? (int)$data['allow_boleto'] : 1;
        
        $stmt = $pdo->prepare("
            UPDATE plans SET 
                name = ?, description = ?, price = ?, monthly_value = ?, billing_cycle = ?, features = ?, allow_pix = ?, allow_credit_card = ?, allow_boleto = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['name'],
            $data['description'] ?? '',
            $price,
            $monthlyValue,
            $billingCycle,
            $data['features'] ?? '[]',
            $allowPix,
            $allowCC,
            $allowBoleto,
            $data['id']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Plano atualizado com sucesso']);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar plano: ' . $e->getMessage()]);
        exit;
    }
}

function toggleStatus() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do plano não informado']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE plans SET is_active = ?, updated_at = NOW() WHERE id = ?
        ");
        
        $stmt->execute([
            $data['is_active'] ? 1 : 0,
            $data['id']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Status atualizado com sucesso']);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar status: ' . $e->getMessage()]);
        exit;
    }
}

function excluirPlano() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do plano não informado']);
        return;
    }
    
    try {
        // Verificar se há assinaturas ativas
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM subscriptions WHERE plan_id = ? AND status = 'active'");
        $stmt->execute([$data['id']]);
        $result = $stmt->fetch();
        
        if ($result['total'] > 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Não é possível excluir um plano com assinaturas ativas']);
            exit;
        }
        
        // Excluir plano
        $stmt = $pdo->prepare("DELETE FROM plans WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Plano excluído com sucesso']);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao excluir plano: ' . $e->getMessage()]);
        exit;
    }
}

function buscarMetricas() {
    global $pdo;
    
    try {
        $metrics = [
            'total_subscriptions' => 0,
            'active_subscriptions' => 0,
            'paid_subscriptions' => 0,
            'overdue_subscriptions' => 0,
            'mrr' => 0,
            'plans_usage' => []
        ];

        // 1. Calcular Assinaturas Ativas (Projetos com planos ativos)
        $stmt = $pdo->query("
            SELECT COUNT(*) as total, COALESCE(SUM(p.monthly_value), 0) as mrr
            FROM projects proj
            INNER JOIN plans p ON proj.plan_id = p.id
            WHERE proj.status = 'active'
        ");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $metrics['active_subscriptions'] = (int)$result['total'];
        $metrics['total_subscriptions'] = (int)$result['total'];
        $metrics['mrr'] = (float)$result['mrr'];

        // 2. Calcular Pagas e Em Atraso via project_billing (se existir)
        try {
            // Pagas: Projetos com próximo vencimento no futuro (em dia)
            $stmtPaid = $pdo->query("
                SELECT COUNT(DISTINCT pb.project_id) as total
                FROM project_billing pb
                INNER JOIN projects proj ON pb.project_id = proj.id
                WHERE proj.status = 'active'
                AND pb.mode = 'RECURRING'
                AND pb.next_billing_date > CURDATE()
            ");
            $metrics['paid_subscriptions'] = (int)$stmtPaid->fetchColumn();

            // Em Atraso: Projetos com vencimento passado
            $stmtOverdue = $pdo->query("
                SELECT COUNT(DISTINCT pb.project_id) as total
                FROM project_billing pb
                INNER JOIN projects proj ON pb.project_id = proj.id
                WHERE proj.status = 'active'
                AND pb.mode = 'RECURRING'
                AND pb.next_billing_date <= CURDATE()
            ");
            $metrics['overdue_subscriptions'] = (int)$stmtOverdue->fetchColumn();
            
        } catch (Exception $e) {
            // Fallback: Estimar 80% pagas se não tiver dados de billing
            $metrics['paid_subscriptions'] = (int)($metrics['active_subscriptions'] * 0.8);
            $metrics['overdue_subscriptions'] = $metrics['active_subscriptions'] - $metrics['paid_subscriptions'];
        }

        // 3. Uso por Plano (contagem de projetos por plano)
        $stmt = $pdo->query("
            SELECT 
                p.id as plan_id,
                p.name as plan_name,
                COUNT(proj.id) as subscriber_count
            FROM plans p
            LEFT JOIN projects proj ON proj.plan_id = p.id AND proj.status = 'active'
            WHERE p.is_active = 1
            GROUP BY p.id
            ORDER BY subscriber_count DESC
        ");
        $metrics['plans_usage'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 4. Contar planos ativos
        $stmt = $pdo->query("SELECT COUNT(*) FROM plans WHERE is_active = 1");
        $metrics['active_plans'] = (int)$stmt->fetchColumn();

        echo json_encode(['success' => true, 'metrics' => $metrics]);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao buscar métricas: ' . $e->getMessage()]);
        exit;
    }
}

function listarAssinaturas() {
    global $pdo;
    
    try {
        // Primeiro, vamos verificar quais colunas existem na tabela clients
        $checkStmt = $pdo->query("SHOW COLUMNS FROM clients");
        $columns = $checkStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Verificar se existe coluna id ou client_id
        $clientIdColumn = in_array('id', $columns) ? 'id' : (in_array('client_id', $columns) ? 'client_id' : null);
        
        if (!$clientIdColumn) {
            throw new Exception('Coluna de ID não encontrada na tabela clients');
        }
        
        // Buscar todas as assinaturas ativas (clientes com planos)
        $query = "
            SELECT 
                clients.{$clientIdColumn} as client_id,
                clients.name as client_name,
                clients.email as client_email,
                plans.id as plan_id,
                plans.name as plan_name,
                plans.monthly_value,
                plans.billing_cycle,
                clients.created_at as subscription_date
            FROM clients
            INNER JOIN plans ON clients.plan_id = plans.id
            WHERE clients.plan_id IS NOT NULL
            AND plans.is_active = 1
            ORDER BY clients.name ASC
        ";
        
        $stmt = $pdo->query($query);
        $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true, 
            'subscriptions' => $subscriptions,
            'total' => count($subscriptions)
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao listar assinaturas: ' . $e->getMessage()]);
    }
}

function listarProjetosPorPlano() {
    global $pdo;
    
    $planId = (int)($_GET['plan_id'] ?? 0);
    
    if (!$planId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do plano não informado']);
        return;
    }
    
    try {
        // Buscar informações do plano
        $stmtPlan = $pdo->prepare("SELECT id, name, price, monthly_value FROM plans WHERE id = ?");
        $stmtPlan->execute([$planId]);
        $plan = $stmtPlan->fetch(PDO::FETCH_ASSOC);
        
        if (!$plan) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Plano não encontrado']);
            return;
        }
        
        // Buscar projetos vinculados ao plano
        $stmt = $pdo->prepare("
            SELECT 
                proj.id,
                proj.name as project_name,
                proj.domain,
                proj.status,
                proj.main_url,
                c.id as client_id,
                c.name as client_name,
                c.email as client_email
            FROM projects proj
            LEFT JOIN clients c ON proj.client_id = c.id
            WHERE proj.plan_id = ?
            ORDER BY proj.status DESC, proj.name ASC
        ");
        $stmt->execute([$planId]);
        $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'plan' => $plan,
            'projects' => $projects,
            'total' => count($projects),
            'active_count' => count(array_filter($projects, fn($p) => $p['status'] === 'active'))
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao listar projetos: ' . $e->getMessage()]);
    }
}
?>

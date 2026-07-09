<?php
session_start();
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');

// Verificar se cliente está logado
if (!isset($_SESSION['client_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Cliente não autenticado']);
    exit;
}

$clientId = (int)$_SESSION['client_id'];
$action = $_GET['action'] ?? '';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexão com banco de dados']);
    exit;
}

switch ($action) {
    case 'get_client_projects':
        getClientProjects($pdo, $clientId);
        break;
    
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function getClientProjects($pdo, $clientId) {
    try {
        // Buscar projetos do cliente com informações completas
        $stmt = $pdo->prepare("
            SELECT 
                p.id,
                p.name,
                p.description,
                p.status,
                p.created_at,
                p.updated_at,
                pb.id as billing_id,
                pb.billing_mode,
                pb.manual_amount,
                pb.next_billing_date,
                pb.is_active as billing_active,
                pl.id as plan_id,
                pl.name as plan_name,
                pl.price as plan_price,
                pl.billing_cycle,
                pl.monthly_value
            FROM projects p
            LEFT JOIN project_billing pb ON pb.project_id = p.id
            LEFT JOIN plans pl ON pb.plan_id = pl.id
            WHERE p.client_id = ?
            ORDER BY p.created_at DESC
        ");
        
        $stmt->execute([$clientId]);
        $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calcular estatísticas
        $stats = [
            'total_projects' => count($projects),
            'active_projects' => 0,
            'inactive_projects' => 0,
            'monthly_total' => 0.0
        ];
        
        foreach ($projects as &$project) {
            // Formatar datas
            $project['created_at_formatted'] = date('d/m/Y', strtotime($project['created_at']));
            if ($project['next_billing_date']) {
                $project['next_billing_formatted'] = date('d/m/Y', strtotime($project['next_billing_date']));
            }
            
            // Calcular valor mensal
            $monthlyValue = 0;
            if ($project['billing_mode'] === 'manual' && $project['manual_amount']) {
                $monthlyValue = (float)$project['manual_amount'];
            } elseif ($project['plan_price']) {
                $price = (float)$project['plan_price'];
                $cycle = strtolower($project['billing_cycle'] ?? 'monthly');
                
                // Converter para valor mensal
                switch ($cycle) {
                    case 'yearly':
                    case 'anual':
                        $monthlyValue = $price / 12;
                        break;
                    case 'semiannually':
                    case 'semestral':
                        $monthlyValue = $price / 6;
                        break;
                    case 'quarterly':
                    case 'trimestral':
                        $monthlyValue = $price / 3;
                        break;
                    case 'bimonthly':
                    case 'bimestral':
                        $monthlyValue = $price / 2;
                        break;
                    case 'monthly':
                    case 'mensal':
                    default:
                        $monthlyValue = $price;
                        break;
                }
            }
            
            $project['monthly_value_calculated'] = $monthlyValue;
            
            // Contar estatísticas
            if ($project['status'] === 'active' && $project['billing_active']) {
                $stats['active_projects']++;
                $stats['monthly_total'] += $monthlyValue;
            } else {
                $stats['inactive_projects']++;
            }
            
            // Traduzir status
            $statusLabels = [
                'active' => 'Ativo',
                'inactive' => 'Inativo',
                'pending' => 'Pendente',
                'suspended' => 'Suspenso',
                'cancelled' => 'Cancelado'
            ];
            $project['status_label'] = $statusLabels[$project['status']] ?? 'Desconhecido';
            
            // Traduzir ciclo de cobrança
            $cycleLabels = [
                'monthly' => 'Mensal',
                'mensal' => 'Mensal',
                'bimonthly' => 'Bimestral',
                'bimestral' => 'Bimestral',
                'quarterly' => 'Trimestral',
                'trimestral' => 'Trimestral',
                'semiannually' => 'Semestral',
                'semestral' => 'Semestral',
                'yearly' => 'Anual',
                'anual' => 'Anual'
            ];
            $project['billing_cycle_label'] = $cycleLabels[$project['billing_cycle']] ?? 'Mensal';
        }
        
        echo json_encode([
            'success' => true,
            'projects' => $projects,
            'stats' => $stats
        ], JSON_UNESCAPED_UNICODE);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao buscar projetos: ' . $e->getMessage()
        ]);
    }
}

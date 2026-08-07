<?php
// API Dashboard - Dados Agregados para Painel Principal
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';

// Restrição "ocultar valores financeiros" — o dashboard principal expõe MRR,
// recebido/a receber, inadimplência etc. pra empresa inteira; quem tem essa
// permissão marcada não pode ver nada disso aqui também.
$hideValues = userMustHideClientValues();

try {
    $pdo = Database::getInstance()->getConnection();

    // Restrição "ver só alocados" — usada nas colunas Projetos em Andamento /
    // Tarefas em Aberto / Chamados em Aberto (ver seções 5, 6 e 7 abaixo).
    $scopedToAllocated = userMustScopeToAllocatedProjects();
    $allocatedProjectIds = $scopedToAllocated ? getAllocatedProjectIds($pdo, $_SESSION['user_id']) : [];

    // 1. FINANCEIRO (Asaas API)
    $envFile = __DIR__ . '/.env';
    $apiKey = '';
    if (file_exists($envFile)) {
        $envContent = file_get_contents($envFile);
        if (preg_match('/ASAAS_API_KEY=(.*)/', $envContent, $matches)) {
            $apiKey = trim($matches[1]);
        }
    }
    
    $financeiro = [
        'recebido_hoje' => 0,
        'recebido_mes' => 0,
        'a_receber_mes' => 0,
        'vencidos' => 0,
        'manual_hoje' => 0,
        'manual_mes' => 0
    ];
    
    // Dados do gráfico financeiro (30 dias)
    $graficoFinanceiro = [
        'labels' => [],
        'recebido' => [],
        'a_receber' => []
    ];
    
    // Criar estrutura para últimos 30 dias
    $datasPorDia = [];
    for ($i = 29; $i >= 0; $i--) {
        $d = new DateTime();
        $d->modify("-$i days");
        $dataStr = $d->format('Y-m-d');
        $graficoFinanceiro['labels'][] = $d->format('d/m');
        $graficoFinanceiro['recebido'][] = 0;
        $graficoFinanceiro['a_receber'][] = 0;
        $datasPorDia[$dataStr] = count($graficoFinanceiro['labels']) - 1; // índice do array
    }
    
    if (!empty($apiKey)) {
        // Recebido hoje
        $hoje = date('Y-m-d');
        $ch = curl_init("https://www.asaas.com/api/v3/payments?paymentDate[ge]=$hoje&paymentDate[le]=$hoje&status=RECEIVED,CONFIRMED,RECEIVED_IN_CASH&limit=100");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['access_token: ' . $apiKey]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $resp = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        if (isset($resp['data'])) {
            foreach ($resp['data'] as $p) {
                $financeiro['recebido_hoje'] += floatval($p['value'] ?? 0);
            }
        }
        
        // DADOS PARA O GRÁFICO: Recebidos nos últimos 30 dias
        $dataInicio30 = date('Y-m-d', strtotime('-29 days'));
        $dataFim30 = date('Y-m-d');
        
        $ch = curl_init("https://www.asaas.com/api/v3/payments?paymentDate[ge]=$dataInicio30&paymentDate[le]=$dataFim30&status=RECEIVED,CONFIRMED,RECEIVED_IN_CASH&limit=200");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['access_token: ' . $apiKey]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $resp = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        if (isset($resp['data'])) {
            foreach ($resp['data'] as $p) {
                $payDate = $p['paymentDate'] ?? null;
                if ($payDate && isset($datasPorDia[$payDate])) {
                    $idx = $datasPorDia[$payDate];
                    $graficoFinanceiro['recebido'][$idx] += floatval($p['value'] ?? 0);
                }
            }
        }
        
        // DADOS PARA O GRÁFICO: Pendentes (a receber) nos últimos 30 dias por due_date
        $ch = curl_init("https://www.asaas.com/api/v3/payments?dueDate[ge]=$dataInicio30&dueDate[le]=$dataFim30&status=PENDING&limit=200");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['access_token: ' . $apiKey]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $resp = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        if (isset($resp['data'])) {
            foreach ($resp['data'] as $p) {
                $dueDate = $p['dueDate'] ?? null;
                if ($dueDate && isset($datasPorDia[$dueDate])) {
                    $idx = $datasPorDia[$dueDate];
                    $graficoFinanceiro['a_receber'][$idx] += floatval($p['value'] ?? 0);
                }
            }
        }
        
        // Recebido este mês (total)
        $mesInicio = date('Y-m-01');
        $mesFim = date('Y-m-t');
        $ch = curl_init("https://www.asaas.com/api/v3/payments?paymentDate[ge]=$mesInicio&paymentDate[le]=$mesFim&status=RECEIVED,CONFIRMED,RECEIVED_IN_CASH&limit=100");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['access_token: ' . $apiKey]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $resp = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        if (isset($resp['data'])) {
            foreach ($resp['data'] as $p) {
                $financeiro['recebido_mes'] += floatval($p['value'] ?? 0);
            }
        }
        
        // A receber este mês
        $ch = curl_init("https://www.asaas.com/api/v3/payments?dueDate[ge]=$mesInicio&dueDate[le]=$mesFim&status=PENDING&limit=100");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['access_token: ' . $apiKey]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $resp = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        if (isset($resp['data'])) {
            foreach ($resp['data'] as $p) {
                $financeiro['a_receber_mes'] += floatval($p['value'] ?? 0);
            }
        }
        
        // Vencidos
        $clientesVencidos = [];
        $ch = curl_init("https://www.asaas.com/api/v3/payments?status=OVERDUE&limit=500");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['access_token: ' . $apiKey]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $resp = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        if (isset($resp['data'])) {
            foreach ($resp['data'] as $p) {
                $val = floatval($p['value'] ?? 0);
                $financeiro['vencidos'] += $val;
                
                $custId = $p['customer'] ?? '';
                if ($custId) {
                    if (!isset($clientesVencidos[$custId])) {
                        $clientesVencidos[$custId] = [
                            'id' => $custId,
                            'name' => 'Cliente Desconhecido',
                            'total' => 0,
                            'count' => 0
                        ];
                    }
                    $clientesVencidos[$custId]['total'] += $val;
                    $clientesVencidos[$custId]['count']++;
                }
            }
            
            // Mapear os nomes do banco local
            if (!empty($clientesVencidos)) {
                $ids = array_keys($clientesVencidos);
                $inClause = rtrim(str_repeat('?,', count($ids)), ',');
                $stmt = $pdo->prepare("SELECT asaas_customer_id, asaas_id, name FROM clients WHERE asaas_customer_id IN ($inClause) OR asaas_id IN ($inClause)");
                $params = array_merge($ids, $ids);
                $stmt->execute($params);
                
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $cid = $row['asaas_customer_id'] ?: $row['asaas_id'];
                    if ($cid && isset($clientesVencidos[$cid])) {
                        $clientesVencidos[$cid]['name'] = $row['name'];
                    }
                }
                
                // Ordenar por maior valor em atraso
                usort($clientesVencidos, function($a, $b) {
                    return $b['total'] <=> $a['total'];
                });
            }
        }
        $financeiro['clientes_em_atraso_lista'] = array_values($clientesVencidos);
        $financeiro['clientes_em_atraso_count'] = count($clientesVencidos);
    }
    
    // ============================================================
    // PAGAMENTOS MANUAIS (tabela manual_payments)
    // ============================================================
    try {
        // Verificar se tabela existe
        $tableCheck = $pdo->query("SHOW TABLES LIKE 'manual_payments'");
        if ($tableCheck->rowCount() > 0) {
            $hoje = date('Y-m-d');
            $mesInicio = date('Y-m-01');
            $mesFim = date('Y-m-t');
            
            // Manual recebido hoje
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_value), 0) as total FROM manual_payments WHERE DATE(paid_at) = ?");
            $stmt->execute([$hoje]);
            $manualHoje = floatval($stmt->fetch(PDO::FETCH_ASSOC)['total']);
            $financeiro['recebido_hoje'] += $manualHoje;
            $financeiro['manual_hoje'] = $manualHoje;
            
            // Manual recebido este mês
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_value), 0) as total FROM manual_payments WHERE DATE(paid_at) >= ? AND DATE(paid_at) <= ?");
            $stmt->execute([$mesInicio, $mesFim]);
            $manualMes = floatval($stmt->fetch(PDO::FETCH_ASSOC)['total']);
            $financeiro['recebido_mes'] += $manualMes;
            $financeiro['manual_mes'] = $manualMes;
            
            // Manual para gráfico 30 dias
            $dataInicio30 = date('Y-m-d', strtotime('-29 days'));
            $dataFim30 = date('Y-m-d');
            $stmt = $pdo->prepare("SELECT DATE(paid_at) as pay_date, SUM(paid_value) as total FROM manual_payments WHERE DATE(paid_at) >= ? AND DATE(paid_at) <= ? GROUP BY DATE(paid_at)");
            $stmt->execute([$dataInicio30, $dataFim30]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $payDate = $row['pay_date'];
                if (isset($datasPorDia[$payDate])) {
                    $idx = $datasPorDia[$payDate];
                    $graficoFinanceiro['recebido'][$idx] += floatval($row['total']);
                }
            }
        }
    } catch (Exception $e) {
        error_log("Dashboard: erro ao buscar pagamentos manuais: " . $e->getMessage());
    }
    
    // 2. CLIENTES
    $clientes = [
        'total' => $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn(),
        'ativos' => $pdo->query("SELECT COUNT(*) FROM clients WHERE status = 'active'")->fetchColumn(),
        'inadimplentes' => $pdo->query("SELECT COUNT(*) FROM clients WHERE status = 'overdue'")->fetchColumn(),
        'suspensos' => $pdo->query("SELECT COUNT(*) FROM clients WHERE status = 'suspended'")->fetchColumn()
    ];
    
    // MRR - Calcular corretamente
    try {
        // Primeiro tentar somar valores reais dos planos associados
        $stmt = $pdo->query("
            SELECT COALESCE(SUM(p.price), 0) as mrr 
            FROM clients c 
            LEFT JOIN plans p ON c.plan_id = p.id 
            WHERE c.status = 'active' AND p.price IS NOT NULL
        ");
        $clientes['mrr'] = floatval($stmt->fetch()['mrr']);
        
        // Se não tiver planos, verificar se há manutenção
        if ($clientes['mrr'] == 0) {
            // Tentar buscar valor de manutenção dos projetos
            $stmt = $pdo->query("
                SELECT COALESCE(SUM(CASE 
                    WHEN maintenance_plan = 'plus' THEN 99.90
                    WHEN maintenance_plan = 'premium' THEN 139.90
                    WHEN maintenance_plan = 'enterprise' THEN 199.90
                    WHEN maintenance_plan = 'basic' THEN 59.90
                    ELSE 0
                END), 0) as mrr
                FROM projects 
                WHERE status = 'active'
            ");
            $mrrProjetos = floatval($stmt->fetch()['mrr']);
            if ($mrrProjetos > 0) {
                $clientes['mrr'] = $mrrProjetos;
            }
        }
    } catch (Exception $e) {
        // Fallback: estimativa baseada em clientes ativos
        $clientes['mrr'] = $clientes['ativos'] * 29.90;
    }
    
    // 3. TAREFAS
    $tarefas = [
        'total' => $pdo->query("SELECT COUNT(*) FROM project_tasks")->fetchColumn(),
        'pendentes' => $pdo->query("SELECT COUNT(*) FROM project_tasks WHERE status = 'not_started'")->fetchColumn(),
        'em_progresso' => $pdo->query("SELECT COUNT(*) FROM project_tasks WHERE status = 'in_progress'")->fetchColumn(),
        'em_teste' => 0,
        'concluidas_mes' => $pdo->query("SELECT COUNT(*) FROM project_tasks WHERE status = 'completed' AND MONTH(created_at) = MONTH(CURRENT_DATE)")->fetchColumn(),
        'atrasadas' => 0
    ];
    
    // Verificar se existe coluna de teste
    try {
        $tarefas['em_teste'] = $pdo->query("SELECT COUNT(*) FROM project_tasks WHERE status = 'testing'")->fetchColumn();
    } catch (Exception $e) {}
    
    // Tarefas atrasadas (vencidas e não concluídas)
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM project_tasks WHERE due_date < CURDATE() AND status NOT IN ('completed', 'done')");
        $tarefas['atrasadas'] = $stmt->fetchColumn();
    } catch (Exception $e) {}
    
    // 4. PROJETOS
    $projetos = [
        'total' => 0,
        'ativos' => 0,
        'pausados' => 0,
        'concluidos' => 0,
        'sem_atividade' => 0
    ];
    
    try {
        $projetos['total'] = $pdo->query("SELECT COUNT(*) FROM projects WHERE deleted_at IS NULL")->fetchColumn();
        $projetos['ativos'] = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'active' AND deleted_at IS NULL")->fetchColumn();
        $projetos['pausados'] = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'paused' AND deleted_at IS NULL")->fetchColumn();
        $projetos['concluidos'] = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'completed' AND deleted_at IS NULL")->fetchColumn();
        
        // Projetos sem atividade (7+ dias sem tarefas atualizadas)
        $stmt = $pdo->query("
            SELECT COUNT(DISTINCT p.id) 
            FROM projects p 
            LEFT JOIN project_tasks t ON p.id = t.project_id 
            WHERE p.status = 'active' 
            AND (t.updated_at IS NULL OR t.updated_at < DATE_SUB(NOW(), INTERVAL 7 DAY))
        ");
        $projetos['sem_atividade'] = $stmt->fetchColumn();
    } catch (Exception $e) {
        // Tabela projects pode não existir
    }
    
    // 5. PROJETOS EM ANDAMENTO (para coluna 1)
    // Usa lifecycle_status para filtrar projetos que NÃO estão concluídos/cancelados
    // Restrição "ver só alocados": só projetos em que o usuário está em
    // project_members. Sem nenhum projeto alocado, a coluna fica vazia.
    $projetosAtivos = [];
    if (!$scopedToAllocated || !empty($allocatedProjectIds)) {
        try {
            $sql = "
                SELECT p.id, p.name, c.name as client_name, p.lifecycle_status
                FROM projects p
                LEFT JOIN clients c ON p.client_id = c.id
                WHERE p.deleted_at IS NULL
                AND (p.lifecycle_status IS NULL
                   OR p.lifecycle_status NOT IN ('COMPLETED', 'CANCELED'))
            ";
            $paramsProj = [];
            if ($scopedToAllocated) {
                $sql .= " AND p.id IN (" . implode(',', array_fill(0, count($allocatedProjectIds), '?')) . ")";
                $paramsProj = $allocatedProjectIds;
            }
            $sql .= " ORDER BY p.updated_at DESC LIMIT 10";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($paramsProj);
            $projetosAtivos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}
    }

    // 6. TAREFAS ABERTAS (para coluna 2)
    // Restrição "ver só alocados": só tarefas de projetos alocados (tarefa sem
    // projeto não conta, já que não dá pra confirmar a alocação).
    $tarefasAbertas = [];
    if (!$scopedToAllocated || !empty($allocatedProjectIds)) {
        try {
            $sql = "
                SELECT t.id, t.title, t.priority, t.due_date, p.name as project_name
                FROM project_tasks t
                LEFT JOIN projects p ON t.project_id = p.id
                WHERE t.status IN ('not_started', 'in_progress', 'pending')
                AND (p.id IS NULL OR p.deleted_at IS NULL)
            ";
            $paramsTask = [];
            if ($scopedToAllocated) {
                $sql .= " AND t.project_id IN (" . implode(',', array_fill(0, count($allocatedProjectIds), '?')) . ")";
                $paramsTask = $allocatedProjectIds;
            }
            $sql .= "
                ORDER BY
                    CASE t.priority
                        WHEN 'urgent' THEN 1
                        WHEN 'high' THEN 2
                        WHEN 'medium' THEN 3
                        ELSE 4
                    END,
                    t.due_date ASC
                LIMIT 10
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($paramsTask);
            $tarefasAbertas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}
    }

    // 7. CHAMADOS ABERTOS (para coluna 3)
    // Restrição "ver só alocados": só chamados de projetos alocados (mesma
    // regra de 'chamados_apenas_alocados' em api_tickets.php).
    $chamadosAbertos = [];
    if (!$scopedToAllocated || !empty($allocatedProjectIds)) {
        try {
            $sql = "
                SELECT s.id, s.subject, s.priority, c.name as client_name
                FROM support_tickets s
                LEFT JOIN clients c ON s.client_id = c.id
                WHERE s.status IN ('open', 'pending', 'in_progress')
            ";
            $paramsTick = [];
            if ($scopedToAllocated) {
                $sql .= " AND s.project_id IN (" . implode(',', array_fill(0, count($allocatedProjectIds), '?')) . ")";
                $paramsTick = $allocatedProjectIds;
            }
            $sql .= "
                ORDER BY
                    CASE s.priority
                        WHEN 'urgent' THEN 1
                        WHEN 'high' THEN 2
                        WHEN 'medium' THEN 3
                        ELSE 4
                    END,
                    s.created_at DESC
                LIMIT 10
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($paramsTick);
            $chamadosAbertos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            // Tabela support_tickets pode não existir
        }
    }

    // 8. SUPORTE/TICKETS (estatísticas)
    $suporte = [
        'abertos' => 0,
        'pendentes' => 0,
        'resolvidos_mes' => 0
    ];
    
    try {
        $suporte['abertos'] = $pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status = 'open'")->fetchColumn();
        $suporte['pendentes'] = $pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status = 'pending'")->fetchColumn();
        $suporte['resolvidos_mes'] = $pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status = 'closed' AND MONTH(updated_at) = MONTH(CURRENT_DATE)")->fetchColumn();
    } catch (Exception $e) {
        // Tabela support pode não existir
    }
    
    // 9. ATIVIDADES RECENTES (Timeline)
    $atividades = [];
    
    // Clientes novos (últimos 5)
    try {
        $stmt = $pdo->query("SELECT name, created_at FROM clients ORDER BY created_at DESC LIMIT 5");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $atividades[] = [
                'tipo' => 'cliente',
                'icone' => 'fa-user-plus',
                'cor' => 'blue',
                'texto' => "Cliente \"{$row['name']}\" criado",
                'tempo' => $row['created_at']
            ];
        }
    } catch (Exception $e) {}
    
    // Tarefas concluídas (últimas 5)
    try {
        $stmt = $pdo->query("SELECT title, updated_at FROM project_tasks WHERE status = 'completed' ORDER BY updated_at DESC LIMIT 5");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $atividades[] = [
                'tipo' => 'tarefa',
                'icone' => 'fa-check-circle',
                'cor' => 'green',
                'texto' => "Tarefa \"{$row['title']}\" concluída",
                'tempo' => $row['updated_at']
            ];
        }
    } catch (Exception $e) {}
    
    // Projetos criados/atualizados
    try {
        $stmt = $pdo->query("SELECT name, created_at FROM projects WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 3");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $atividades[] = [
                'tipo' => 'projeto',
                'icone' => 'fa-folder-open',
                'cor' => 'indigo',
                'texto' => "Projeto \"{$row['name']}\" criado",
                'tempo' => $row['created_at']
            ];
        }
    } catch (Exception $e) {}
    
    // Ordenar por tempo
    usort($atividades, function($a, $b) {
        return strtotime($b['tempo']) - strtotime($a['tempo']);
    });
    
    // Pegar apenas as 10 mais recentes
    $atividades = array_slice($atividades, 0, 10);
    
    // 10. ALERTAS (removido, substituído pelas 3 colunas)
    $alertas = [];

    // Restrição "ocultar valores financeiros": zera todo número monetário antes
    // de responder — mantém contagens (não são "valor") pra não quebrar os
    // cards que só mostram quantidade.
    if ($hideValues) {
        foreach (['recebido_hoje', 'recebido_mes', 'a_receber_mes', 'vencidos', 'manual_hoje', 'manual_mes'] as $k) {
            $financeiro[$k] = null;
        }
        foreach (($financeiro['clientes_em_atraso_lista'] ?? []) as &$cli) {
            unset($cli['total']);
        }
        unset($cli);
        $clientes['mrr'] = null;
        $graficoFinanceiro['recebido'] = array_fill(0, count($graficoFinanceiro['recebido']), null);
        $graficoFinanceiro['a_receber'] = array_fill(0, count($graficoFinanceiro['a_receber']), null);
    }

    // Resposta
    echo json_encode([
        'success' => true,
        'data' => [
            'financeiro' => $financeiro,
            'clientes' => $clientes,
            'tarefas' => $tarefas,
            'projetos' => $projetos,
            'suporte' => $suporte,
            'projetos_ativos' => $projetosAtivos,
            'tarefas_abertas' => $tarefasAbertas,
            'chamados_abertos' => $chamadosAbertos,
            'atividades' => $atividades,
            'alertas' => $alertas,
            'grafico_financeiro' => $graficoFinanceiro,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao carregar dados do dashboard',
        'error' => $e->getMessage()
    ]);
}
?>

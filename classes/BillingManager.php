<?php

/**
 * BillingManager - Gerenciador Central de Cobrança
 * 
 * Responsável por:
 * - Calcular valor total de cobrança do cliente
 * - Gerenciar assinaturas no Asaas
 * - Registrar logs de alterações
 * 
 * REGRAS:
 * - 1 Cliente = 1 Assinatura no Asaas
 * - Valor da assinatura = soma dos planos de projetos ativos
 * - Meio de pagamento: BOLETO
 * - Asaas é apenas motor de cobrança
 */

class BillingManager {
    
    private $pdo;
    private $asaasApiKey;
    private $asaasBaseUrl;
    private $hasProjectBilling = null;
    
    public function __construct($pdo, $asaasApiKey, $environment = 'production') {
        $this->pdo = $pdo;
        $this->asaasApiKey = $asaasApiKey;
        $this->asaasBaseUrl = $environment === 'production' 
            ? 'https://www.asaas.com/api/v3' 
            : 'https://sandbox.asaas.com/api/v3';
    }

    private function projectBillingExists() {
        if ($this->hasProjectBilling !== null) {
            return $this->hasProjectBilling;
        }
        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'project_billing'");
            $this->hasProjectBilling = (bool)$stmt->fetchColumn();
        } catch (Exception $e) {
            $this->hasProjectBilling = false;
        }
        return $this->hasProjectBilling;
    }
    
    /**
     * FUNÇÃO CENTRAL DE CÁLCULO
     * Calcula o valor total de cobrança do cliente
     * Soma os valores dos planos de todos os projetos ativos
     */
    public function calculateClientTotal($clientId) {
        if ($this->projectBillingExists()) {
            $stmt = $this->pdo->prepare("
                SELECT COALESCE(SUM(
                    CASE 
                        WHEN pb.mode = 'PLAN' THEN COALESCE(pl.monthly_value, pl.price, 0)
                        WHEN pb.mode = 'MANUAL' THEN COALESCE(pb.manual_amount, 0)
                        ELSE 0
                    END
                ), 0) as total
                FROM projects p
                LEFT JOIN project_billing pb ON pb.project_id = p.id AND pb.is_active = 1
                LEFT JOIN plans pl ON COALESCE(pb.plan_id, p.plan_id) = pl.id
                WHERE p.client_id = :client_id
                AND p.status = 'active'
                AND p.deleted_at IS NULL
            ");
        } else {
            $stmt = $this->pdo->prepare("
                SELECT COALESCE(SUM(COALESCE(pl.monthly_value, pl.price, 0)), 0) as total
                FROM projects p
                INNER JOIN plans pl ON p.plan_id = pl.id
                WHERE p.client_id = :client_id
                AND p.status = 'active'
                AND p.deleted_at IS NULL
            ");
        }

        $stmt->execute(['client_id' => $clientId]);
        $result = $stmt->fetch();

        return (float) $result['total'];
    }
    
    /**
     * Criar cliente no Asaas
     */
    private function createCustomerOnAsaas($clientData) {
        $data = [
            'name' => $clientData['name'],
            'cpfCnpj' => $clientData['cpfCnpj'],
            'email' => $clientData['email'] ?? null,
            'phone' => $clientData['phone'] ?? null,
            'mobilePhone' => $clientData['mobilePhone'] ?? null,
            'postalCode' => $clientData['postalCode'] ?? null,
            'address' => $clientData['address'] ?? null,
            'addressNumber' => $clientData['addressNumber'] ?? null,
            'complement' => $clientData['complement'] ?? null,
            'province' => $clientData['province'] ?? null,
            'city' => $clientData['city'] ?? null,
            'state' => $clientData['state'] ?? null,
        ];
        
        // Remover campos nulos
        $data = array_filter($data, function($value) {
            return $value !== null && $value !== '';
        });
        
        $response = $this->makeAsaasRequest('POST', '/customers', $data);
        
        if (!$response['success']) {
            throw new Exception("Erro ao criar cliente no Asaas: " . $response['error']);
        }
        
        return $response['data']['id'];
    }
    
    /**
     * Criar assinatura no Asaas
     * Agora suporta ciclo dinâmico e data de cobrança personalizada
     */
    private function createSubscriptionOnAsaas($customerId, $value, $description = 'Assinatura de Hospedagem', $cycle = 'MONTHLY', $nextDueDate = null) {
        if ($value <= 0) {
            throw new Exception("Valor da assinatura deve ser maior que zero");
        }

        // Salvaguarda anti-duplicidade: isto so e chamado quando o banco local acha
        // que o cliente NAO tem assinatura (asaas_subscription_id vazio). Isso pode
        // acontecer mesmo quando uma assinatura ATIVA de verdade ja existe no Asaas
        // (referencia local perdida por suspensao/edicao manual/bug antigo) - nesse
        // caso, criar direto gera uma SEGUNDA cobranca duplicada pro cliente. Por
        // isso verificamos no Asaas antes de criar, e reaproveitamos se achar uma.
        $existingId = $this->findActiveSubscriptionOnAsaas($customerId);
        if ($existingId) {
            // Reaproveita a assinatura já existente e sincroniza o valor pro que acabou
            // de ser calculado, em vez de deixar o valor antigo desatualizado.
            try {
                $this->updateSubscriptionOnAsaas($existingId, $value);
            } catch (Exception $e) {
                // Não falha a operação inteira só por causa da sincronização do valor —
                // o que importa aqui é ter evitado a duplicata.
                error_log("Aviso: assinatura {$existingId} reaproveitada mas falhou ao sincronizar valor: " . $e->getMessage());
            }
            return $existingId;
        }

        // Mapear ciclos do banco para Asaas
        $cycleMap = [
            'weekly' => 'WEEKLY',
            'biweekly' => 'BIWEEKLY',
            'monthly' => 'MONTHLY',
            'bimonthly' => 'BIMONTHLY',
            'quarterly' => 'QUARTERLY',
            'semiannually' => 'SEMIANNUALLY',
            'yearly' => 'YEARLY',
            'WEEKLY' => 'WEEKLY',
            'BIWEEKLY' => 'BIWEEKLY',
            'MONTHLY' => 'MONTHLY',
            'BIMONTHLY' => 'BIMONTHLY',
            'QUARTERLY' => 'QUARTERLY',
            'SEMIANNUALLY' => 'SEMIANNUALLY',
            'YEARLY' => 'YEARLY'
        ];
        
        $asaasCycle = $cycleMap[strtoupper($cycle)] ?? 'MONTHLY';
        
        // Se não foi passada data, calcular baseado no ciclo
        if (!$nextDueDate) {
            switch ($asaasCycle) {
                case 'WEEKLY':
                    $nextDueDate = date('Y-m-d', strtotime('+7 days'));
                    break;
                case 'BIWEEKLY':
                    $nextDueDate = date('Y-m-d', strtotime('+14 days'));
                    break;
                case 'QUARTERLY':
                    $nextDueDate = date('Y-m-d', strtotime('+3 months'));
                    break;
                case 'SEMIANNUALLY':
                    $nextDueDate = date('Y-m-d', strtotime('+6 months'));
                    break;
                case 'YEARLY':
                    $nextDueDate = date('Y-m-d', strtotime('+1 year'));
                    break;
                case 'MONTHLY':
                default:
                    $nextDueDate = date('Y-m-d', strtotime('+1 month'));
                    break;
            }
        }
        
        $data = [
            'customer' => $customerId,
            'billingType' => 'BOLETO',
            'cycle' => $asaasCycle,
            'value' => $value,
            'description' => $description,
            'nextDueDate' => $nextDueDate,
        ];
        
        $response = $this->makeAsaasRequest('POST', '/subscriptions', $data);

        if (!$response['success']) {
            throw new Exception("Erro ao criar assinatura no Asaas: " . $response['error']);
        }

        return $response['data']['id'];
    }

    /**
     * Verifica no Asaas se o cliente ja tem uma assinatura ATIVA, mesmo que o banco
     * local nao tenha o id salvo. Usado por createSubscriptionOnAsaas() para nao
     * criar uma assinatura duplicada. Retorna o id da assinatura encontrada ou null.
     *
     * Propositalmente FALHA (lanca excecao) se a consulta ao Asaas der erro, em vez
     * de assumir "nao existe" e seguir criando - preferimos travar a acao a arriscar
     * cobrar o cliente duas vezes.
     */
    private function findActiveSubscriptionOnAsaas($customerId) {
        if (empty($customerId)) {
            return null;
        }

        $response = $this->makeAsaasRequest('GET', '/subscriptions?customer=' . urlencode($customerId) . '&status=ACTIVE&limit=5');

        if (!$response['success']) {
            throw new Exception("Nao foi possivel verificar assinaturas existentes no Asaas antes de criar uma nova: " . ($response['error'] ?? 'erro desconhecido'));
        }

        $items = $response['data']['data'] ?? [];
        return $items[0]['id'] ?? null;
    }

    /**
     * Atualizar valor da assinatura no Asaas
     */
    private function updateSubscriptionOnAsaas($subscriptionId, $value) {
        if ($value < 0) {
            throw new Exception("Valor da assinatura não pode ser negativo");
        }
        
        // Se valor for zero, cancelar assinatura
        if ($value == 0) {
            return $this->cancelSubscriptionOnAsaas($subscriptionId);
        }
        
        $data = [
            'value' => $value,
            'updatePendingPayments' => false // Não alterar cobranças já geradas
        ];
        
        $response = $this->makeAsaasRequest('POST', "/subscriptions/{$subscriptionId}", $data);
        
        if (!$response['success']) {
            throw new Exception("Erro ao atualizar assinatura no Asaas: " . $response['error']);
        }
        
        return true;
    }
    
    /**
     * Cancelar assinatura no Asaas
     */
    private function cancelSubscriptionOnAsaas($subscriptionId) {
        $response = $this->makeAsaasRequest('DELETE', "/subscriptions/{$subscriptionId}");
        
        if (!$response['success']) {
            throw new Exception("Erro ao cancelar assinatura no Asaas: " . $response['error']);
        }
        
        return true;
    }
    
    /**
     * Gerar descrição da assinatura com lista de projetos ativos
     */
    private function generateSubscriptionDescription($clientId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT name 
                FROM projects 
                WHERE client_id = :client_id 
                AND status = 'active' 
                AND deleted_at IS NULL
                ORDER BY name ASC
            ");
            $stmt->execute(['client_id' => $clientId]);
            $projects = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (empty($projects)) {
                return 'Assinatura de Hospedagem';
            }
            
            // Limitar a descrição a 500 caracteres (limite Asaas)
            $description = 'Projetos: ' . implode(', ', $projects);
            if (strlen($description) > 500) {
                $description = substr($description, 0, 497) . '...';
            }
            
            return $description;
        } catch (Exception $e) {
            return 'Assinatura de Hospedagem';
        }
    }
    
    /**
     * Registrar log de alteração de cobrança
     */
    private function logBillingChange($clientId, $oldValue, $newValue, $reason, $projectId = null, $createdBy = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO billing_logs (client_id, old_value, new_value, reason, project_id, created_by)
            VALUES (:client_id, :old_value, :new_value, :reason, :project_id, :created_by)
        ");
        
        $stmt->execute([
            'client_id' => $clientId,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'reason' => $reason,
            'project_id' => $projectId,
            'created_by' => $createdBy
        ]);
    }
    
    /**
     * FLUXO 1: Criar primeiro projeto
     * Cria customer e subscription no Asaas
     */
    public function createFirstProject($clientId, $projectData, $createdBy = null) {
        $this->pdo->beginTransaction();
        
        try {
            // Buscar dados do cliente
            $stmt = $this->pdo->prepare("SELECT * FROM clients WHERE id = :id");
            $stmt->execute(['id' => $clientId]);
            $client = $stmt->fetch();
            
            if (!$client) {
                throw new Exception("Cliente não encontrado");
            }
            
            // Criar customer no Asaas se não existir
            if (empty($client['asaas_customer_id'])) {
                $asaasCustomerId = $this->createCustomerOnAsaas([
                    'name' => $client['name'],
                    'cpfCnpj' => $client['cpf_cnpj'],
                    'email' => $client['email'],
                    'phone' => $client['phone'],
                    'mobilePhone' => $client['mobile_phone'],
                    'postalCode' => $client['postal_code'],
                    'address' => $client['address'],
                    'addressNumber' => $client['address_number'],
                    'complement' => $client['complement'],
                    'province' => $client['province'],
                    'city' => $client['city'],
                    'state' => $client['state'],
                ]);
                
                // Salvar customer_id
                $stmt = $this->pdo->prepare("
                    UPDATE clients SET asaas_customer_id = :customer_id WHERE id = :id
                ");
                $stmt->execute([
                    'customer_id' => $asaasCustomerId,
                    'id' => $clientId
                ]);
            } else {
                $asaasCustomerId = $client['asaas_customer_id'];
            }
            
            $billingMode = strtoupper($projectData['billing_mode'] ?? 'PLAN');
            $planId = $projectData['plan_id'] ?? null;
            $manualAmount = $projectData['manual_amount'] ?? null;
            $billingCycle = $projectData['billing_cycle'] ?? null;
            if ($billingCycle !== null) {
                $billingCycle = strtoupper($billingCycle);
            }
            $nextBillingDate = $projectData['next_billing_date'] ?? null;
            $gracePeriodDays = isset($projectData['grace_period_days']) ? (int)$projectData['grace_period_days'] : 0;
            $billingActive = isset($projectData['billing_active']) ? (int)$projectData['billing_active'] : 1;

            if (!in_array($billingMode, ['PLAN', 'MANUAL', 'NONE', 'PIX'], true)) {
                throw new Exception("Modo de cobranca invalido");
            }
            if ($billingMode === 'PLAN') {
                if (empty($planId)) {
                    throw new Exception("plan_id obrigatorio para modo PLAN");
                }
                $manualAmount = null;
                $billingCycle = null;
                if (empty($nextBillingDate)) {
                    $nextBillingDate = date('Y-m-d', strtotime('+1 month'));
                }
            } elseif ($billingMode === 'MANUAL') {
                if ($manualAmount === null || $manualAmount < 0) {
                    throw new Exception("manual_amount invalido");
                }
                if (empty($billingCycle)) {
                    throw new Exception("billing_cycle obrigatorio para modo MANUAL");
                }
                $planId = null;
                if ($billingCycle !== 'ONE_TIME' && empty($nextBillingDate)) {
                    $nextBillingDate = date('Y-m-d', strtotime('+1 month'));
                }
            } else {
                $planId = null;
                $manualAmount = null;
                $billingCycle = null;
                $nextBillingDate = null;
            }

            // Criar projeto
            $stmt = $this->pdo->prepare("
                INSERT INTO projects (
                    client_id, plan_id, name, project_type, description, domain, status,
                    start_date, due_date, lifecycle_status, main_url, environment_urls,
                    repository_url, maintenance_plan_type, sla_priority, maintenance_window,
                    whm_account_ref, whm_server_id, whm_plan
                )
                VALUES (
                    :client_id, :plan_id, :name, :project_type, :description, :domain, 'active',
                    :start_date, :due_date, :lifecycle_status, :main_url, :environment_urls,
                    :repository_url, :maintenance_plan_type, :sla_priority, :maintenance_window,
                    :whm_account_ref, :whm_server_id, :whm_plan
                )
            ");

            $stmt->execute([
                'client_id' => $clientId,
                'plan_id' => $planId,
                'name' => $projectData['name'],
                'project_type' => $projectData['project_type'] ?? 'WEBSITE',
                'description' => $projectData['description'] ?? null,
                'domain' => $projectData['domain'] ?? null,
                'start_date' => $projectData['start_date'] ?? null,
                'due_date' => $projectData['due_date'] ?? null,
                'lifecycle_status' => $projectData['lifecycle_status'] ?? 'IN_PROGRESS',
                'main_url' => $projectData['main_url'] ?? null,
                'environment_urls' => $projectData['environment_urls'] ?? null,
                'repository_url' => $projectData['repository_url'] ?? null,
                'maintenance_plan_type' => $projectData['maintenance_plan_type'] ?? 'NONE',
                'sla_priority' => $projectData['sla_priority'] ?? 'P3',
                'maintenance_window' => $projectData['maintenance_window'] ?? null,
                'whm_account_ref' => $projectData['whm_account_ref'] ?? null,
                'whm_server_id' => $projectData['whm_server_id'] ?? null,
                'whm_plan' => $projectData['whm_plan'] ?? null
            ]);
            
            $projectId = $this->pdo->lastInsertId();

            if ($this->projectBillingExists()) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO project_billing (
                        project_id, mode, plan_id, manual_amount, currency, billing_cycle,
                        next_billing_date, grace_period_days, is_active
                    ) VALUES (:project_id, :mode, :plan_id, :manual_amount, 'BRL', :billing_cycle, :next_billing_date, :grace_period_days, :is_active)
                    ON DUPLICATE KEY UPDATE mode = VALUES(mode), plan_id = VALUES(plan_id), manual_amount = VALUES(manual_amount),
                        billing_cycle = VALUES(billing_cycle), next_billing_date = VALUES(next_billing_date),
                        grace_period_days = VALUES(grace_period_days), is_active = VALUES(is_active)
                ");
                $stmt->execute([
                    'project_id' => $projectId,
                    'mode' => $billingMode,
                    'plan_id' => $planId,
                    'manual_amount' => $manualAmount,
                    'billing_cycle' => $billingCycle,
                    'next_billing_date' => $nextBillingDate,
                    'grace_period_days' => $gracePeriodDays,
                    'is_active' => $billingActive
                ]);
            }
            
            // Calcular total
            $total = $this->calculateClientTotal($clientId);
            
            // Criar ou atualizar assinatura
            if ($total > 0 && empty($client['asaas_subscription_id'])) {
                // Buscar informações do ciclo do plano para usar na assinatura
                $cycle = 'MONTHLY'; // Padrão
                $nextDue = $nextBillingDate; // Data personalizada do projeto
                
                if ($billingMode === 'PLAN' && $planId) {
                    $stmt = $this->pdo->prepare("SELECT billing_cycle FROM plans WHERE id = :id");
                    $stmt->execute(['id' => $planId]);
                    $plan = $stmt->fetch();
                    if ($plan && !empty($plan['billing_cycle'])) {
                        $cycle = $plan['billing_cycle'];
                    }
                } elseif ($billingMode === 'MANUAL' && $billingCycle) {
                    $cycle = $billingCycle;
                }
                
                // Gerar descrição com lista de projetos
                $description = $this->generateSubscriptionDescription($clientId);
                
                // Criar nova assinatura
                $subscriptionId = $this->createSubscriptionOnAsaas(
                    $asaasCustomerId,
                    $total,
                    $description,
                    $cycle,
                    $nextDue
                );
                
                // Salvar subscription_id
                $stmt = $this->pdo->prepare("
                    UPDATE clients 
                    SET asaas_subscription_id = :subscription_id,
                        current_subscription_value = :value
                    WHERE id = :id
                ");
                $stmt->execute([
                    'subscription_id' => $subscriptionId,
                    'value' => $total,
                    'id' => $clientId
                ]);
            } elseif (!empty($client['asaas_subscription_id'])) {
                // Atualizar assinatura existente
                if ($total > 0) {
                    try {
                        $this->updateSubscriptionOnAsaas($client['asaas_subscription_id'], $total);
                    } catch (Exception $e) {
                        // Assinatura nao existe mais / foi deletada / invalida no Asaas (ex: cliente
                        // com asaas_subscription_id desatualizado apontando para assinatura ja cancelada).
                        // Mesma logica de autocorrecao usada em recalculateClientSubscription(): limpa o
                        // ID local e cria uma assinatura nova, em vez de abortar a criacao do projeto.
                        $msg = $e->getMessage();
                        if (stripos($msg, 'não pode ser atualizada') !== false || stripos($msg, 'nao pode ser atualizada') !== false
                            || stripos($msg, 'não encontrada') !== false || stripos($msg, 'nao encontrada') !== false
                            || stripos($msg, 'deleted') !== false) {
                            $cycle = 'MONTHLY';
                            $nextDue = $nextBillingDate;
                            if ($billingMode === 'PLAN' && $planId) {
                                $stmt = $this->pdo->prepare("SELECT billing_cycle FROM plans WHERE id = :id");
                                $stmt->execute(['id' => $planId]);
                                $plan = $stmt->fetch();
                                if ($plan && !empty($plan['billing_cycle'])) {
                                    $cycle = $plan['billing_cycle'];
                                }
                            } elseif ($billingMode === 'MANUAL' && $billingCycle) {
                                $cycle = $billingCycle;
                            }
                            $description = $this->generateSubscriptionDescription($clientId);
                            try {
                                $subscriptionId = $this->createSubscriptionOnAsaas($asaasCustomerId, $total, $description, $cycle, $nextDue);
                            } catch (Exception $e2) {
                                // O cliente no Asaas tambem foi removido/excluido (nao so a assinatura) -
                                // ex: "Nao e possivel criar uma cobranca para um cliente removido".
                                // Recria o cliente no Asaas antes de tentar a assinatura novamente.
                                $msg2 = $e2->getMessage();
                                if (stripos($msg2, 'removido') !== false || stripos($msg2, 'removed') !== false
                                    || stripos($msg2, 'excluído') !== false || stripos($msg2, 'excluido') !== false
                                    || stripos($msg2, 'deleted') !== false) {
                                    $asaasCustomerId = $this->createCustomerOnAsaas([
                                        'name' => $client['name'],
                                        'cpfCnpj' => $client['cpf_cnpj'],
                                        'email' => $client['email'],
                                        'phone' => $client['phone'],
                                        'mobilePhone' => $client['mobile_phone'],
                                        'postalCode' => $client['postal_code'],
                                        'address' => $client['address'],
                                        'addressNumber' => $client['address_number'],
                                        'complement' => $client['complement'],
                                        'province' => $client['province'],
                                        'city' => $client['city'],
                                        'state' => $client['state'],
                                    ]);
                                    $stmt = $this->pdo->prepare("UPDATE clients SET asaas_customer_id = :customer_id WHERE id = :id");
                                    $stmt->execute(['customer_id' => $asaasCustomerId, 'id' => $clientId]);
                                    $subscriptionId = $this->createSubscriptionOnAsaas($asaasCustomerId, $total, $description, $cycle, $nextDue);
                                } else {
                                    throw $e2;
                                }
                            }
                            $stmt = $this->pdo->prepare("UPDATE clients SET asaas_subscription_id = :subscription_id WHERE id = :id");
                            $stmt->execute(['subscription_id' => $subscriptionId, 'id' => $clientId]);
                        } else {
                            throw $e;
                        }
                    }
                } else {
                    $this->cancelSubscriptionOnAsaas($client['asaas_subscription_id']);
                    $stmt = $this->pdo->prepare("UPDATE clients SET asaas_subscription_id = NULL WHERE id = :id");
                    $stmt->execute(['id' => $clientId]);
                }
                
                $stmt = $this->pdo->prepare("
                    UPDATE clients SET current_subscription_value = :value WHERE id = :id
                ");
                $stmt->execute(['value' => $total, 'id' => $clientId]);
            } else {
                $stmt = $this->pdo->prepare("
                    UPDATE clients SET current_subscription_value = :value WHERE id = :id
                ");
                $stmt->execute(['value' => $total, 'id' => $clientId]);
            }
            
            // Log
            $this->logBillingChange(
                $clientId,
                $client['current_subscription_value'] ?? 0,
                $total,
                "Novo projeto criado: {$projectData['name']}",
                $projectId,
                $createdBy
            );
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'project_id' => $projectId,
                'new_total' => $total
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    /**
     * FLUXO 2: Adicionar novo projeto
     * Atualiza valor da assinatura existente
     */
    public function addProject($clientId, $projectData, $createdBy = null) {
        return $this->createFirstProject($clientId, $projectData, $createdBy);
    }
    
    /**
     * FLUXO 3: Alterar plano de um projeto
     */
    public function changeProjectPlan($projectId, $newPlanId, $createdBy = null) {
        $this->pdo->beginTransaction();
        
        try {
            // Buscar projeto
            $stmt = $this->pdo->prepare("SELECT * FROM projects WHERE id = :id");
            $stmt->execute(['id' => $projectId]);
            $project = $stmt->fetch();
            
            if (!$project) {
                throw new Exception("Projeto não encontrado");
            }
            
            $clientId = $project['client_id'];
            
            // Buscar cliente
            $stmt = $this->pdo->prepare("SELECT * FROM clients WHERE id = :id");
            $stmt->execute(['id' => $clientId]);
            $client = $stmt->fetch();
            
            $oldTotal = $client['current_subscription_value'];
            
            // Atualizar plano do projeto
            $stmt = $this->pdo->prepare("
                UPDATE projects SET plan_id = :plan_id WHERE id = :id
            ");
            $stmt->execute([
                'plan_id' => $newPlanId,
                'id' => $projectId
            ]);

            if ($this->projectBillingExists()) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO project_billing (
                        project_id, mode, plan_id, manual_amount, currency, billing_cycle,
                        next_billing_date, grace_period_days, is_active
                    ) VALUES (:project_id, 'PLAN', :plan_id, NULL, 'BRL', 'MONTHLY', :next_billing_date, 0, 1)
                    ON DUPLICATE KEY UPDATE mode = 'PLAN', plan_id = VALUES(plan_id), manual_amount = NULL, is_active = 1
                ");
                $stmt->execute([
                    'project_id' => $projectId,
                    'plan_id' => $newPlanId,
                    'next_billing_date' => date('Y-m-d', strtotime('+1 month'))
                ]);
            }
            
            // Calcular novo total
            $newTotal = $this->calculateClientTotal($clientId);
            
            // Atualizar assinatura no Asaas
            if (!empty($client['asaas_subscription_id'])) {
                if ($newTotal > 0) {
                    $this->updateSubscriptionOnAsaas($client['asaas_subscription_id'], $newTotal);
                } else {
                    $this->cancelSubscriptionOnAsaas($client['asaas_subscription_id']);
                    $stmt = $this->pdo->prepare("UPDATE clients SET asaas_subscription_id = NULL WHERE id = :id");
                    $stmt->execute(['id' => $clientId]);
                }
            } elseif ($newTotal > 0) {
                // Se não há assinatura e o novo total > 0, cria
                $cycle = 'MONTHLY';
                $nextDue = null;
                
                if ($this->projectBillingExists()) {
                    $stmt = $this->pdo->prepare("
                        SELECT pb.billing_cycle, pb.next_billing_date, p.plan_id
                        FROM projects p
                        LEFT JOIN project_billing pb ON pb.project_id = p.id
                        WHERE p.id = :id
                    ");
                    $stmt->execute(['id' => $projectId]);
                    $projectBilling = $stmt->fetch();
                    
                    if ($projectBilling && $projectBilling['billing_cycle']) {
                        $cycle = $projectBilling['billing_cycle'];
                    } elseif ($projectBilling && $projectBilling['plan_id']) {
                        $stmt = $this->pdo->prepare("SELECT billing_cycle FROM plans WHERE id = :id");
                        $stmt->execute(['id' => $projectBilling['plan_id']]);
                        $plan = $stmt->fetch();
                        if ($plan && !empty($plan['billing_cycle'])) {
                            $cycle = $plan['billing_cycle'];
                        }
                    }
                    
                    if ($projectBilling && $projectBilling['next_billing_date']) {
                        $nextDue = $projectBilling['next_billing_date'];
                    }
                } elseif ($newPlanId) {
                    $stmt = $this->pdo->prepare("SELECT billing_cycle FROM plans WHERE id = :id");
                    $stmt->execute(['id' => $newPlanId]);
                    $plan = $stmt->fetch();
                    if ($plan && !empty($plan['billing_cycle'])) {
                        $cycle = $plan['billing_cycle'];
                    }
                }
                
                $description = $this->generateSubscriptionDescription($clientId);
                $subscriptionId = $this->createSubscriptionOnAsaas(
                    $client['asaas_customer_id'],
                    $newTotal,
                    $description,
                    $cycle,
                    $nextDue
                );
                
                $stmt = $this->pdo->prepare("UPDATE clients SET asaas_subscription_id = :subscription_id WHERE id = :id");
                $stmt->execute(['subscription_id' => $subscriptionId, 'id' => $clientId]);
            }
            
            // Atualizar valor no cliente
            $stmt = $this->pdo->prepare("
                UPDATE clients SET current_subscription_value = :value WHERE id = :id
            ");
            $stmt->execute(['value' => $newTotal, 'id' => $clientId]);
            
            // Log
            $this->logBillingChange(
                $clientId,
                $oldTotal,
                $newTotal,
                "Alteração de plano do projeto: {$project['name']}",
                $projectId,
                $createdBy
            );
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'old_total' => $oldTotal,
                'new_total' => $newTotal
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Marca o projeto como "Sem Plano" (avulso): zera a cobrança recorrente dele
     * (project_billing.mode = 'NONE') sem alterar o status do projeto nem cancelar
     * a assinatura no Asaas caso outros projetos do cliente ainda tenham cobrança.
     * O plan_id do projeto é mantido (é NOT NULL/FK obrigatória em `projects`) só
     * para referência de qual foi o último plano — quem decide o valor cobrado é
     * project_billing.mode, e 'NONE' sempre contribui R$ 0 no total do cliente.
     */
    public function setProjectNoPlan($projectId, $createdBy = null) {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("SELECT * FROM projects WHERE id = :id");
            $stmt->execute(['id' => $projectId]);
            $project = $stmt->fetch();

            if (!$project) {
                throw new Exception("Projeto não encontrado");
            }

            $clientId = $project['client_id'];

            $stmt = $this->pdo->prepare("SELECT * FROM clients WHERE id = :id");
            $stmt->execute(['id' => $clientId]);
            $client = $stmt->fetch();

            $oldTotal = $client['current_subscription_value'] ?? 0;

            if ($this->projectBillingExists()) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO project_billing (
                        project_id, mode, plan_id, manual_amount, currency, billing_cycle,
                        next_billing_date, grace_period_days, is_active
                    ) VALUES (:project_id, 'NONE', NULL, NULL, 'BRL', 'MONTHLY', NULL, 0, 1)
                    ON DUPLICATE KEY UPDATE mode = 'NONE', manual_amount = NULL, is_active = 1
                ");
                $stmt->execute(['project_id' => $projectId]);
            }

            $newTotal = $this->calculateClientTotal($clientId);

            // Atualizar assinatura no Asaas (mesma lógica de changeProjectPlan)
            if (!empty($client['asaas_subscription_id'])) {
                if ($newTotal > 0) {
                    $this->updateSubscriptionOnAsaas($client['asaas_subscription_id'], $newTotal);
                } else {
                    $this->cancelSubscriptionOnAsaas($client['asaas_subscription_id']);
                    $stmt = $this->pdo->prepare("UPDATE clients SET asaas_subscription_id = NULL WHERE id = :id");
                    $stmt->execute(['id' => $clientId]);
                }
            }

            $stmt = $this->pdo->prepare("
                UPDATE clients SET current_subscription_value = :value WHERE id = :id
            ");
            $stmt->execute(['value' => $newTotal, 'id' => $clientId]);

            $this->logBillingChange(
                $clientId,
                $oldTotal,
                $newTotal,
                "Projeto marcado como avulso (sem plano): {$project['name']}",
                $projectId,
                $createdBy
            );

            $this->pdo->commit();

            return [
                'success' => true,
                'old_total' => $oldTotal,
                'new_total' => $newTotal
            ];

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * FLUXO 4: Desativar projeto
     */
    public function deactivateProject($projectId, $createdBy = null) {
        $this->pdo->beginTransaction();
        
        try {
            // Buscar projeto
            $stmt = $this->pdo->prepare("SELECT * FROM projects WHERE id = :id");
            $stmt->execute(['id' => $projectId]);
            $project = $stmt->fetch();
            
            if (!$project) {
                throw new Exception("Projeto não encontrado");
            }
            
            $clientId = $project['client_id'];
            
            // Buscar cliente
            $stmt = $this->pdo->prepare("SELECT * FROM clients WHERE id = :id");
            $stmt->execute(['id' => $clientId]);
            $client = $stmt->fetch();
            
            $oldTotal = $client['current_subscription_value'];
            
            // Desativar projeto
            $stmt = $this->pdo->prepare("
                UPDATE projects SET status = 'inactive' WHERE id = :id
            ");
            $stmt->execute(['id' => $projectId]);
            
            // Calcular novo total
            $newTotal = $this->calculateClientTotal($clientId);
            
            // Atualizar assinatura no Asaas
            if (!empty($client['asaas_subscription_id'])) {
                try {
                    if ($newTotal > 0) {
                        $this->updateSubscriptionOnAsaas($client['asaas_subscription_id'], $newTotal);
                    } else {
                        // Se não há mais projetos ativos, cancelar assinatura
                        $this->cancelSubscriptionOnAsaas($client['asaas_subscription_id']);
                        
                        // Limpar subscription_id
                        $stmt = $this->pdo->prepare("
                            UPDATE clients SET asaas_subscription_id = NULL WHERE id = :id
                        ");
                        $stmt->execute(['id' => $clientId]);
                    }
                } catch (Exception $asaasError) {
                    // Log do erro mas continua a desativação no painel (evita erro persistente se deletado no Asaas)
                    if (isset($this->logger)) {
                        $this->logger->warning('asaas', "Falha ao sincronizar cancelamento no Asaas para cliente #{$clientId}: " . $asaasError->getMessage());
                    }
                }
            }
            
            // Atualizar valor no cliente
            $stmt = $this->pdo->prepare("
                UPDATE clients SET current_subscription_value = :value WHERE id = :id
            ");
            $stmt->execute(['value' => $newTotal, 'id' => $clientId]);
            
            // Log
            $this->logBillingChange(
                $clientId,
                $oldTotal,
                $newTotal,
                "Projeto desativado: {$project['name']}",
                $projectId,
                $createdBy
            );
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'old_total' => $oldTotal,
                'new_total' => $newTotal
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    /**
     * Reativar projeto
     */
    public function reactivateProject($projectId, $createdBy = null) {
        $this->pdo->beginTransaction();
        
        try {
            // Buscar projeto
            $stmt = $this->pdo->prepare("SELECT * FROM projects WHERE id = :id");
            $stmt->execute(['id' => $projectId]);
            $project = $stmt->fetch();
            
            if (!$project) {
                throw new Exception("Projeto não encontrado");
            }
            
            $clientId = $project['client_id'];
            
            // Buscar cliente
            $stmt = $this->pdo->prepare("SELECT * FROM clients WHERE id = :id");
            $stmt->execute(['id' => $clientId]);
            $client = $stmt->fetch();
            
            $oldTotal = $client['current_subscription_value'];
            
            // Reativar projeto
            $stmt = $this->pdo->prepare("
                UPDATE projects SET status = 'active' WHERE id = :id
            ");
            $stmt->execute(['id' => $projectId]);
            
            // Calcular novo total
            $newTotal = $this->calculateClientTotal($clientId);
            
            // Se não há assinatura, criar uma
            if (empty($client['asaas_subscription_id'])) {
                // Buscar informações do projeto para obter ciclo e data
                $cycle = 'MONTHLY';
                $nextDue = null;
                
                if ($this->projectBillingExists()) {
                    $stmt = $this->pdo->prepare("
                        SELECT pb.billing_cycle, pb.next_billing_date, p.plan_id
                        FROM projects p
                        LEFT JOIN project_billing pb ON pb.project_id = p.id
                        WHERE p.id = :id
                    ");
                    $stmt->execute(['id' => $projectId]);
                    $projectBilling = $stmt->fetch();
                    
                    if ($projectBilling['billing_cycle']) {
                        $cycle = $projectBilling['billing_cycle'];
                    } elseif ($projectBilling['plan_id']) {
                        $stmt = $this->pdo->prepare("SELECT billing_cycle FROM plans WHERE id = :id");
                        $stmt->execute(['id' => $projectBilling['plan_id']]);
                        $plan = $stmt->fetch();
                        if ($plan && !empty($plan['billing_cycle'])) {
                            $cycle = $plan['billing_cycle'];
                        }
                    }
                    
                    if ($projectBilling['next_billing_date']) {
                        $nextDue = $projectBilling['next_billing_date'];
                    }
                } elseif ($project['plan_id']) {
                    $stmt = $this->pdo->prepare("SELECT billing_cycle FROM plans WHERE id = :id");
                    $stmt->execute(['id' => $project['plan_id']]);
                    $plan = $stmt->fetch();
                    if ($plan && !empty($plan['billing_cycle'])) {
                        $cycle = $plan['billing_cycle'];
                    }
                }
                
                // Gerar descrição com lista de projetos
                $description = $this->generateSubscriptionDescription($clientId);
                
                $subscriptionId = $this->createSubscriptionOnAsaas(
                    $client['asaas_customer_id'],
                    $newTotal,
                    $description,
                    $cycle,
                    $nextDue
                );
                
                $stmt = $this->pdo->prepare("
                    UPDATE clients SET asaas_subscription_id = :subscription_id WHERE id = :id
                ");
                $stmt->execute([
                    'subscription_id' => $subscriptionId,
                    'id' => $clientId
                ]);
            } else {
                // Atualizar assinatura existente
                $this->updateSubscriptionOnAsaas($client['asaas_subscription_id'], $newTotal);
            }
            
            // Atualizar valor no cliente
            $stmt = $this->pdo->prepare("
                UPDATE clients SET current_subscription_value = :value WHERE id = :id
            ");
            $stmt->execute(['value' => $newTotal, 'id' => $clientId]);
            
            // Log
            $this->logBillingChange(
                $clientId,
                $oldTotal,
                $newTotal,
                "Projeto reativado: {$project['name']}",
                $projectId,
                $createdBy
            );
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'old_total' => $oldTotal,
                'new_total' => $newTotal
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    private $whmService = null;

    public function setWhmService($whmService) {
        $this->whmService = $whmService;
    }

    /**
     * Suspender todos os projetos do cliente (webhook: payment_overdue)
     */
    public function suspendClientProjects($clientId) {
        $this->pdo->beginTransaction();
        
        try {
            // WHM Logic: Suspend Active Accounts
            if ($this->whmService) {
                $stmt = $this->pdo->prepare("SELECT id, name, whm_account_ref FROM projects WHERE client_id = :client_id AND status = 'active' AND whm_account_ref IS NOT NULL AND whm_account_ref != ''");
                $stmt->execute(['client_id' => $clientId]);
                $projectsToSuspend = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($projectsToSuspend as $proj) {
                    try {
                        $this->whmService->suspendAccount($proj['whm_account_ref'], 'Suspensão Automática - Fatura em Atraso');
                    } catch (Exception $e) {
                        // Logar erro mas continuar
                        error_log("Falha ao suspender WHM para projeto {$proj['id']}: " . $e->getMessage());
                    }
                }
            }

            // Atualizar status do cliente
            $stmt = $this->pdo->prepare("
                UPDATE clients SET status = 'suspended' WHERE id = :id
            ");
            $stmt->execute(['id' => $clientId]);
            
            // Suspender todos os projetos ativos
            $stmt = $this->pdo->prepare("
                UPDATE projects 
                SET status = 'suspended' 
                WHERE client_id = :client_id 
                AND status = 'active'
            ");
            $stmt->execute(['client_id' => $clientId]);
            
            $this->pdo->commit();
            
            return ['success' => true];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    /**
     * Reativar todos os projetos do cliente (webhook: payment_confirmed)
     */
    public function reactivateClientProjects($clientId) {
        $this->pdo->beginTransaction();
        
        try {
            // WHM Logic: Unsuspend Accounts
            if ($this->whmService) {
                // Busca projetos suspensos ou ativos (pra garantir)
                $stmt = $this->pdo->prepare("SELECT id, name, whm_account_ref FROM projects WHERE client_id = :client_id AND whm_account_ref IS NOT NULL AND whm_account_ref != ''");
                $stmt->execute(['client_id' => $clientId]);
                $projectsToReactivate = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($projectsToReactivate as $proj) {
                    try {
                        $this->whmService->unsuspendAccount($proj['whm_account_ref']);
                    } catch (Exception $e) {
                        error_log("Falha ao reativar WHM para projeto {$proj['id']}: " . $e->getMessage());
                    }
                }
            }

            // Atualizar status do cliente
            $stmt = $this->pdo->prepare("
                UPDATE clients SET status = 'active' WHERE id = :id
            ");
            $stmt->execute(['id' => $clientId]);
            
            // Reativar todos os projetos suspensos
            $stmt = $this->pdo->prepare("
                UPDATE projects 
                SET status = 'active' 
                WHERE client_id = :client_id 
                AND status = 'suspended'
            ");
            $stmt->execute(['client_id' => $clientId]);
            
            $this->pdo->commit();
            
            return ['success' => true];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function recalculateClientSubscription($clientId, $reason = 'Recalculo de cobranca', $projectId = null, $createdBy = null) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM clients WHERE id = :id");
            $stmt->execute(['id' => $clientId]);
            $client = $stmt->fetch();

            if (!$client) {
                throw new Exception("Cliente não encontrado");
            }

            $oldTotal = $client['current_subscription_value'] ?? 0;
            $newTotal = $this->calculateClientTotal($clientId);

            if (!empty($client['asaas_subscription_id'])) {
                if ($newTotal > 0) {
                    try {
                        $this->updateSubscriptionOnAsaas($client['asaas_subscription_id'], $newTotal);
                    } catch (Exception $e) {
                        // Se o erro for "não pode ser atualizada" ou "não encontrada" ou 404
                        // Significa que a assinatura no Asaas não existe mais ou está inválida
                        // Removemos o ID local para forçar a criação de uma nova
                        $msg = $e->getMessage();
                        if (stripos($msg, 'não pode ser atualizada') !== false || stripos($msg, 'não encontrada') !== false || stripos($msg, 'deleted') !== false) {
                            $client['asaas_subscription_id'] = null; // Marca como nulo para cair no if de criação abaixo
                            $stmt = $this->pdo->prepare("UPDATE clients SET asaas_subscription_id = NULL WHERE id = :id");
                            $stmt->execute(['id' => $clientId]);
                        } else {
                            throw $e; // Outro erro, repassa
                        }
                    }
                } else {
                    try {
                        $this->cancelSubscriptionOnAsaas($client['asaas_subscription_id']);
                    } catch (Exception $e) {
                        // Se falhar ao cancelar (ex: já deletada), apenas ignora e remove do banco
                    }
                    $stmt = $this->pdo->prepare("UPDATE clients SET asaas_subscription_id = NULL WHERE id = :id");
                    $stmt->execute(['id' => $clientId]);
                    $client['asaas_subscription_id'] = null;
                }
            } 
            
            // Se não tem assinatura (ou foi limpa acima) e tem valor > 0, cria nova
            if (empty($client['asaas_subscription_id']) && $newTotal > 0 && !empty($client['asaas_customer_id'])) {
                // Gerar descrição com lista de projetos
                $description = $this->generateSubscriptionDescription($clientId);
                
                $subscriptionId = $this->createSubscriptionOnAsaas(
                    $client['asaas_customer_id'],
                    $newTotal,
                    $description
                );
                $stmt = $this->pdo->prepare("UPDATE clients SET asaas_subscription_id = :sub_id WHERE id = :id");
                $stmt->execute(['sub_id' => $subscriptionId, 'id' => $clientId]);
            }

            $stmt = $this->pdo->prepare("UPDATE clients SET current_subscription_value = :value WHERE id = :id");
            $stmt->execute(['value' => $newTotal, 'id' => $clientId]);

            $this->logBillingChange($clientId, $oldTotal, $newTotal, $reason, $projectId, $createdBy);

            $this->pdo->commit();
            return ['success' => true, 'old_total' => $oldTotal, 'new_total' => $newTotal];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    /**
     * Fazer requisição para API do Asaas
     */
    private function makeAsaasRequest($method, $endpoint, $data = null) {
        $url = $this->asaasBaseUrl . $endpoint;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'access_token: ' . $this->asaasApiKey
        ]);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        } elseif ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        } elseif ($method === 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Log da requisição
        error_log("Asaas Request: {$method} {$endpoint} - HTTP {$httpCode}");
        error_log("Asaas Response: " . $response);
        
        if ($error) {
            return [
                'success' => false,
                'error' => $error
            ];
        }
        
        $responseData = json_decode($response, true);
        
        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'success' => true,
                'data' => $responseData
            ];
        } else {
            return [
                'success' => false,
                'error' => $responseData['errors'][0]['description'] ?? 'Erro desconhecido',
                'data' => $responseData
            ];
        }
    }

    /**
     * Criar cobrança avulsa no Asaas
     */
    public function createOneTimeCharge($projectId, $value, $description = 'Cobrança Avulsa') {
        if ($value <= 0) {
            throw new Exception("Valor da cobrança deve ser maior que zero");
        }
        
        // Buscar dados do cliente
        $stmt = $this->pdo->prepare("
            SELECT c.* 
            FROM clients c
            INNER JOIN projects p ON p.client_id = c.id
            WHERE p.id = :project_id
        ");
        $stmt->execute(['project_id' => $projectId]);
        $client = $stmt->fetch();
        
        if (!$client || empty($client['asaas_customer_id'])) {
            throw new Exception("Cliente não encontrado ou sem ID no Asaas");
        }
        
        $data = [
            'customer' => $client['asaas_customer_id'],
            'billingType' => 'UNDEFINED', // Deixa cliente escolher
            'value' => $value,
            'dueDate' => date('Y-m-d'), // Vencimento hoje
            'description' => $description,
        ];
        
        $response = $this->makeAsaasRequest('POST', '/payments', $data);
        
        if (!$response['success']) {
            throw new Exception("Erro ao criar cobrança no Asaas: " . $response['error']);
        }
        
        return $response['data'];
    }

    /**
     * Download da nota fiscal (PDF) diretamente do Asaas.
     */
    public function downloadAsaasInvoice($invoiceId) {
        $response = $this->makeAsaasRequest('GET', "/invoices/{$invoiceId}");
        if ($response['success'] && !empty($response['data']['pdfUrl'])) {
            $pdfUrl = $response['data']['pdfUrl'];
            return [
                'success' => true,
                'pdfUrl' => $pdfUrl
            ];
        }
        return [
            'success' => false,
            'message' => 'Nota fiscal não encontrada no Asaas ou URL de PDF indisponível.',
            'response' => $response
        ];
    }

    /**
     * PAGAMENTOS MANUAIS (PARCELAS)
     */
    public function addProjectPayment($projectId, $amount, $description, $paymentDate = null) {
        if (!$paymentDate) $paymentDate = date('Y-m-d');
        $stmt = $this->pdo->prepare("INSERT INTO project_payments (project_id, amount, description, payment_date) VALUES (?, ?, ?, ?)");
        $stmt->execute([$projectId, (float)$amount, $description, $paymentDate]);
        
        return $this->pdo->lastInsertId();
    }

    public function deleteProjectPayment($paymentId) {
        $stmt = $this->pdo->prepare("SELECT project_id FROM project_payments WHERE id = ?");
        $stmt->execute([$paymentId]);
        $p = $stmt->fetch();
        if ($p) {
            $projectId = $p['project_id'];
            $this->pdo->prepare("DELETE FROM project_payments WHERE id = ?")->execute([$paymentId]);
            return true;
        }
        return false;
    }

    public function getProjectPayments($projectId) {
        $stmt = $this->pdo->prepare("SELECT * FROM project_payments WHERE project_id = ? ORDER BY payment_date DESC, id DESC");
        $stmt->execute([$projectId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Sincroniza as datas de vencimento dos projetos com o Asaas
     */
    public function syncSubscriptionDates($clientId) {
        try {
            $stmt = $this->pdo->prepare("SELECT asaas_customer_id, asaas_subscription_id FROM clients WHERE id = :id");
            $stmt->execute(['id' => $clientId]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$client || (empty($client['asaas_subscription_id']) && empty($client['asaas_customer_id']))) return false;
            
            $nextDueDate = null;
            $customerId = $client['asaas_customer_id'];
            $subscriptionId = $client['asaas_subscription_id'];

            // 1. Tentar buscar a cobrança pendente mais próxima no Asaas
            $payResponse = $this->makeAsaasRequest('GET', "/payments?customer={$customerId}&status=PENDING&limit=1&order=asc");
            if ($payResponse['success'] && !empty($payResponse['data']['data'])) {
                $nextDueDate = $payResponse['data']['data'][0]['dueDate'];
            }

            // 2. Se não houver pendente, usar a data da assinatura
            if (!$nextDueDate && $subscriptionId) {
                $subResponse = $this->makeAsaasRequest('GET', "/subscriptions/{$subscriptionId}");
                if ($subResponse['success'] && isset($subResponse['data']['nextDueDate'])) {
                    $nextDueDate = $subResponse['data']['nextDueDate'];
                }
            }
            
            if ($nextDueDate) {
                // Atualizar todos os projetos vinculados a este cliente
                $stmt = $this->pdo->prepare("
                    UPDATE project_billing pb
                    JOIN projects p ON p.id = pb.project_id
                    SET pb.next_billing_date = :next_date
                    WHERE p.client_id = :client_id
                    AND pb.is_active = 1
                ");
                $stmt->execute([
                    'next_date' => $nextDueDate,
                    'client_id' => $clientId
                ]);
                
                return true;
            }
        } catch (Exception $e) {
            error_log("Erro ao sincronizar datas Asaas para cliente #{$clientId}: " . $e->getMessage());
        }
        return false;
    }

}

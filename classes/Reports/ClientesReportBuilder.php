<?php

class ClientesReportBuilder implements ReportBuilderInterface {
    private PDO $pdo;
    private array $cityCache = [
        '10072' => 'Belo Horizonte',
        '10354' => 'Ipatinga',
        '11642' => 'Rio de Janeiro',
        '10087' => 'Contagem',
        '12518' => 'Barueri',
        '11591' => 'Petrópolis',
        '10047' => 'Araguari',
        '10034' => 'Além Paraíba'
    ];

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    private function getAsaasApiKey(): string {
        $envPaths = [
            __DIR__ . '/../../.env',
            __DIR__ . '/../.env',
            __DIR__ . '/.env'
        ];
        foreach ($envPaths as $envFile) {
            if (file_exists($envFile)) {
                $content = file_get_contents($envFile);
                if (preg_match('/ASAAS_API_KEY\s*=\s*(.*)/', $content, $matches)) {
                    $key = trim($matches[1]);
                    return trim($key, '"\'');
                }
            }
        }
        return '';
    }

    /**
     * EXISTS SQL que indica se algum projeto do cliente já teve cobrança recorrente
     * real configurada (project_billing.mode PLAN/MANUAL na config mais recente, ou
     * nenhuma linha em project_billing — que por padrão do sistema conta como PLAN,
     * ver api_projects.php) — usado para distinguir Assinatura Cancelada de Avulso
     * quando current_subscription_value está zerado hoje.
     *
     * NÃO usa billing_logs: a suspensão automática (cron_suspension.php ->
     * BillingManager::suspendClientProjects()) zera o valor do cliente sem nunca
     * gravar um log, então old_value>0 em billing_logs não é confiável aqui.
     *
     * Mantenha em sincronia com helpers/client_situacao_helper.php::fetchClientsWithBillingHistory().
     */
    private function hadBillingHistorySql(string $alias = 'c'): string {
        return "
            EXISTS (
                SELECT 1 FROM projects p2
                LEFT JOIN (
                    SELECT project_id, MAX(id) AS max_id FROM project_billing GROUP BY project_id
                ) pbx2 ON pbx2.project_id = p2.id
                LEFT JOIN project_billing pb2 ON pb2.id = pbx2.max_id
                WHERE p2.client_id = {$alias}.id
                  AND (pb2.id IS NULL OR pb2.mode IN ('PLAN', 'MANUAL'))
            )
        ";
    }

    /**
     * CASE SQL que resolve o rótulo (em pt-BR) da situação do cliente. current_subscription_value
     * é a soma ao vivo do valor mensal dos projetos ativos do cliente (mantida por
     * BillingManager::recalculateClientSubscription()) — não a tabela avulsa `subscriptions`.
     * Ver prioridade completa em helpers/client_situacao_helper.php::resolveClientSituacao().
     */
    private function situacaoCaseSql(string $alias = 'c'): string {
        $hadHistory = $this->hadBillingHistorySql($alias);
        return "
            CASE
                WHEN LOWER({$alias}.status) = 'suspended' THEN 'Suspenso'
                WHEN LOWER({$alias}.status) = 'overdue' THEN 'Inadimplente'
                WHEN {$alias}.current_subscription_value > 0 THEN 'Assinatura Ativa'
                WHEN {$hadHistory} THEN 'Assinatura Cancelada'
                ELSE 'Avulso'
            END
        ";
    }

    private function resolveCityName(?string $cityVal): string {
        if (empty($cityVal) || $cityVal === '-') return '-';
        if (!is_numeric($cityVal)) return $cityVal;
        
        if (isset($this->cityCache[$cityVal])) {
            return $this->cityCache[$cityVal];
        }

        // Buscar nome da cidade via API Asaas se necessário
        $apiKey = $this->getAsaasApiKey();
        if (!empty($apiKey)) {
            $ch = curl_init("https://www.asaas.com/api/v3/cities/{$cityVal}");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'access_token: ' . $apiKey,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code === 200) {
                $data = json_decode($res, true);
                if (!empty($data['name'])) {
                    $this->cityCache[$cityVal] = $data['name'];
                    return $data['name'];
                }
            }
        }

        return $cityVal;
    }

    public function fetch(array $filters): ReportResult {
        [$whereSql, $params] = $this->buildWhere($filters);

        $dtIni = ($filters['data_inicial'] ?? date('Y-m-01')) . ' 00:00:00';
        $dtFim = ($filters['data_final'] ?? date('Y-m-t')) . ' 23:59:59';

        // KPIs — baseados na "situação" do cliente (Assinatura Ativa/Cancelada, Avulso, Suspenso, Inadimplente).
        // Ver prioridade completa em helpers/client_situacao_helper.php::resolveClientSituacao().
        $hadHistory = $this->hadBillingHistorySql('c');
        $kpiSql = "
            SELECT
                SUM(CASE WHEN LOWER(c.status) NOT IN ('suspended', 'overdue') AND c.current_subscription_value > 0 THEN 1 ELSE 0 END) AS clientes_ativos,
                SUM(CASE WHEN c.created_at BETWEEN '{$dtIni}' AND '{$dtFim}' THEN 1 ELSE 0 END) AS novos_periodo,
                SUM(CASE WHEN LOWER(c.status) NOT IN ('suspended', 'overdue') AND COALESCE(c.current_subscription_value, 0) <= 0 AND {$hadHistory} THEN 1 ELSE 0 END) AS clientes_cancelados,
                SUM(CASE WHEN LOWER(c.status) IN ('suspended', 'overdue') THEN 1 ELSE 0 END) AS clientes_problema
            FROM clients c
            {$whereSql}
        ";
        $stmt = $this->pdo->prepare($kpiSql);
        $stmt->execute($params);
        $kpiRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $ativos = (int) ($kpiRow['clientes_ativos'] ?? 0);
        $novos = (int) ($kpiRow['novos_periodo'] ?? 0);
        $cancelados = (int) ($kpiRow['clientes_cancelados'] ?? 0);
        $problema = (int) ($kpiRow['clientes_problema'] ?? 0);

        $kpis = [
            ['id' => 'clientes_ativos', 'label' => 'Assinatura Ativa', 'value' => $ativos, 'format' => 'number', 'color' => 'green'],
            ['id' => 'novos_periodo', 'label' => 'Novos no Período', 'value' => $novos, 'format' => 'number', 'color' => 'blue'],
            ['id' => 'clientes_cancelados', 'label' => 'Assinatura Cancelada', 'value' => $cancelados, 'format' => 'number', 'color' => 'purple'],
            ['id' => 'clientes_problema', 'label' => 'Suspensos / Inadimplentes', 'value' => $problema, 'format' => 'number', 'color' => 'red'],
        ];

        // Tabela - CNPJ não formatado tem 14 dígitos (>= 14 é PJ, < 14 é PF)
        $tableSql = "
            SELECT
                c.name AS nome,
                c.email,
                IF(CHAR_LENGTH(COALESCE(c.cpf_cnpj, '')) >= 14, 'PJ', 'PF') AS tipo,
                {$this->situacaoCaseSql('c')} AS status,
                COALESCE(c.city, '-') AS cidade_code,
                COALESCE(c.state, '-') AS estado,
                c.created_at AS data_cadastro
            FROM clients c
            {$whereSql}
            ORDER BY c.created_at DESC
            LIMIT 500
        ";
        $stmt = $this->pdo->prepare($tableSql);
        $stmt->execute($params);
        $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $rows = [];
        foreach ($rawRows as $r) {
            $r['cidade'] = $this->resolveCityName($r['cidade_code']);
            unset($r['cidade_code']);
            $rows[] = $r;
        }

        $meta = [
            'type' => 'clientes',
            'period' => [
                'start' => $filters['data_inicial'] ?? null,
                'end' => $filters['data_final'] ?? null,
                'preset' => $filters['preset'] ?? 'custom',
            ],
            'filters_applied' => $filters,
        ];

        $table = [
            'columns' => ['nome', 'email', 'tipo', 'status', 'cidade', 'estado', 'data_cadastro'],
            'rows' => $rows,
            'pagination' => ['page' => 1, 'page_size' => 500, 'total' => count($rows)]
        ];

        // Gráficos
        
        // 1. Status Dist (situação: Assinatura Ativa/Cancelada, Avulso, Suspenso, Inadimplente)
        $statusSql = "
            SELECT
                {$this->situacaoCaseSql('c')} AS label,
                COUNT(*) AS value
            FROM clients c
            {$whereSql}
            GROUP BY label
        ";
        $stmt = $this->pdo->prepare($statusSql);
        $stmt->execute($params);
        $statusRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Type Dist (PF/PJ)
        $typeSql = "
            SELECT IF(CHAR_LENGTH(COALESCE(cpf_cnpj, '')) >= 14, 'Pessoa Jurídica (PJ)', 'Pessoa Física (PF)') AS label, COUNT(*) AS value
            FROM clients c
            {$whereSql}
            GROUP BY label
        ";
        $stmt = $this->pdo->prepare($typeSql);
        $stmt->execute($params);
        $typeRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Timeline
        $timelineSql = "
            SELECT 
                DATE_FORMAT(c.created_at, '%Y-%m-%d') AS dia,
                COUNT(*) AS value
            FROM clients c
            {$whereSql}
            GROUP BY dia
            ORDER BY dia
            LIMIT 30
        ";
        $stmt = $this->pdo->prepare($timelineSql);
        $stmt->execute($params);
        $timelineRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $charts = [
            [
                'id' => 'status_dist',
                'type' => 'doughnut',
                'series' => ['value'],
                'data' => $statusRows
            ],
            [
                'id' => 'type_dist',
                'type' => 'pie',
                'series' => ['value'],
                'data' => $typeRows
            ],
            [
                'id' => 'evolution',
                'type' => 'line',
                'series' => ['value'],
                'data' => $timelineRows
            ]
        ];

        return new ReportResult($meta, $kpis, $table, $charts);
    }

    private function buildWhere(array $filters): array {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['cliente_id'])) {
            $where[] = "c.id = ?";
            $params[] = $filters['cliente_id'];
        }
        if (!empty($filters['status'])) {
            // Filtro pela "situação" do cliente — ver prioridade completa em
            // helpers/client_situacao_helper.php::resolveClientSituacao().
            $hadHistory = $this->hadBillingHistorySql('c');
            $statusVal = strtolower($filters['status']);
            switch ($statusVal) {
                case 'suspended':
                case 'suspenso':
                    $where[] = "LOWER(c.status) = 'suspended'";
                    break;
                case 'overdue':
                case 'inadimplente':
                    $where[] = "LOWER(c.status) = 'overdue'";
                    break;
                case 'subscription_active':
                    $where[] = "LOWER(c.status) NOT IN ('suspended', 'overdue') AND c.current_subscription_value > 0";
                    break;
                case 'subscription_cancelled':
                    $where[] = "LOWER(c.status) NOT IN ('suspended', 'overdue') AND COALESCE(c.current_subscription_value, 0) <= 0 AND {$hadHistory}";
                    break;
                case 'avulso':
                    $where[] = "LOWER(c.status) NOT IN ('suspended', 'overdue') AND COALESCE(c.current_subscription_value, 0) <= 0 AND NOT {$hadHistory}";
                    break;
                default:
                    // Compatibilidade com valores antigos/desconhecidos: filtra pelo status bruto.
                    $where[] = "c.status = ?";
                    $params[] = $filters['status'];
            }
        }
        if (!empty($filters['cidade'])) {
            $where[] = "c.city LIKE ?";
            $params[] = '%' . $filters['cidade'] . '%';
        }
        $whereSql = "WHERE " . implode(' AND ', $where);
        return [$whereSql, $params];
    }
}

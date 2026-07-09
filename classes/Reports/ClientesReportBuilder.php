<?php

class ClientesReportBuilder implements ReportBuilderInterface {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function fetch(array $filters): ReportResult {
        [$whereSql, $params] = $this->buildWhere($filters);

        // KPIs
        $kpiSql = "
            SELECT
                SUM(CASE WHEN c.status = 'ativo' THEN 1 ELSE 0 END) AS clientes_ativos,
                SUM(CASE WHEN c.created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS novos_periodo,
                SUM(CASE WHEN c.status = 'cancelado' THEN 1 ELSE 0 END) AS clientes_cancelados
            FROM clients c
            {$whereSql}
        ";
        $kpiParams = $params;
        array_splice($kpiParams, 2, 0, [$filters['data_inicial'] . ' 00:00:00', $filters['data_final'] . ' 23:59:59']);
        $stmt = $this->pdo->prepare($kpiSql);
        $stmt->execute($kpiParams);
        $kpiRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $ativos = (int) ($kpiRow['clientes_ativos'] ?? 0);
        $novos = (int) ($kpiRow['novos_periodo'] ?? 0);
        $cancelados = (int) ($kpiRow['clientes_cancelados'] ?? 0);

        $kpis = [
            ['id' => 'clientes_ativos', 'label' => 'Clientes ativos', 'value' => $ativos],
            ['id' => 'novos_periodo', 'label' => 'Novos no período', 'value' => $novos],
            ['id' => 'clientes_cancelados', 'label' => 'Cancelados', 'value' => $cancelados],
            ['id' => 'taxa_churn', 'label' => 'Churn (%)', 'value' => $ativos > 0 ? ($cancelados / max(1, $ativos)) * 100 : 0, 'unit' => '%'],
        ];

        // Tabela
        $tableSql = "
            SELECT
                c.name AS nome,
                c.email,
                c.type AS tipo,
                c.status,
                p.name AS plano,
                c.city AS cidade,
                c.state AS estado,
                c.created_at AS data_cadastro
            FROM clients c
            LEFT JOIN plans p ON p.id = c.plan_id
            {$whereSql}
            ORDER BY c.created_at DESC
            LIMIT 500
        ";
        $stmt = $this->pdo->prepare($tableSql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
            'columns' => ['nome', 'email', 'tipo', 'status', 'plano', 'cidade', 'estado', 'data_cadastro'],
            'rows' => $rows,
            'pagination' => ['page' => 1, 'page_size' => 500, 'total' => count($rows)]
        ];

        // Gráficos
        
        // 1. Status Dist
        $statusSql = "
            SELECT status AS label, COUNT(*) AS value
            FROM clients c
            {$whereSql}
            GROUP BY status
        ";
        $stmt = $this->pdo->prepare($statusSql);
        $stmt->execute($params);
        $statusRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Type Dist (PF/PJ)
        $typeSql = "
            SELECT type AS label, COUNT(*) AS value
            FROM clients c
            {$whereSql}
            GROUP BY type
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
        $where = ["c.created_at BETWEEN ? AND ?"];
        $params = [
            ($filters['data_inicial'] ?? date('Y-m-01')) . ' 00:00:00',
            ($filters['data_final'] ?? date('Y-m-t')) . ' 23:59:59',
        ];

        if (!empty($filters['cliente_id'])) {
            $where[] = "c.id = ?";
            $params[] = $filters['cliente_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = "c.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['tipo'])) {
            $where[] = "c.type = ?";
            $params[] = $filters['tipo'];
        }
        if (isset($filters['assinatura_ativa'])) {
            $where[] = "c.has_subscription = ?";
            $params[] = (int) $filters['assinatura_ativa'];
        }
        if (isset($filters['hospedagem_ativa'])) {
            $where[] = "c.has_hosting = ?";
            $params[] = (int) $filters['hospedagem_ativa'];
        }
        if (!empty($filters['plano_id'])) {
            $where[] = "c.plan_id = ?";
            $params[] = $filters['plano_id'];
        }
        if (!empty($filters['cidade'])) {
            $where[] = "c.city = ?";
            $params[] = $filters['cidade'];
        }
        if (!empty($filters['estado'])) {
            $where[] = "c.state = ?";
            $params[] = $filters['estado'];
        }
        if (!empty($filters['data_cadastro_ini'])) {
            $where[] = "c.created_at >= ?";
            $params[] = $filters['data_cadastro_ini'] . ' 00:00:00';
        }
        if (!empty($filters['data_cadastro_fim'])) {
            $where[] = "c.created_at <= ?";
            $params[] = $filters['data_cadastro_fim'] . ' 23:59:59';
        }

        $whereSql = "WHERE " . implode(' AND ', $where);
        return [$whereSql, $params];
    }
}

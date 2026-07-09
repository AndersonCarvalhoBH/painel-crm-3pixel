<?php

class AssinaturasReportBuilder implements ReportBuilderInterface {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function fetch(array $filters): ReportResult {
        [$whereSql, $params] = $this->buildWhere($filters);

        $kpiSql = "
            SELECT
                SUM(CASE WHEN s.status = 'ativa' THEN s.amount ELSE 0 END) AS mrr,
                COUNT(CASE WHEN s.status = 'ativa' THEN 1 END) AS assinaturas_ativas,
                COUNT(DISTINCT CASE WHEN s.status = 'ativa' THEN s.client_id END) AS clientes_ativos,
                COUNT(CASE WHEN s.status = 'cancelada' THEN 1 END) AS canceladas
            FROM subscriptions s
            {$whereSql}
        ";
        $stmt = $this->pdo->prepare($kpiSql);
        $stmt->execute($params);
        $kpiRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $mrr = (float) ($kpiRow['mrr'] ?? 0);
        $ativas = (int) ($kpiRow['assinaturas_ativas'] ?? 0);
        $canceladas = (int) ($kpiRow['canceladas'] ?? 0);
        $clientesAtivos = (int) ($kpiRow['clientes_ativos'] ?? 0);

        $kpis = [
            ['id' => 'mrr', 'label' => 'MRR', 'value' => $mrr, 'currency' => 'BRL'],
            ['id' => 'churn_rate', 'label' => 'Churn rate', 'value' => $ativas > 0 ? ($canceladas / max(1, $ativas)) * 100 : 0, 'unit' => '%'],
            ['id' => 'arpu', 'label' => 'ARPU', 'value' => $clientesAtivos > 0 ? $mrr / $clientesAtivos : 0, 'currency' => 'BRL'],
            ['id' => 'assinaturas_ativas', 'label' => 'Assinaturas ativas', 'value' => $ativas],
        ];

        $tableSql = "
            SELECT
                c.name AS cliente,
                p.name AS plano,
                s.status,
                s.payment_method AS forma_pagamento,
                s.next_billing_date AS proxima_cobranca,
                s.amount AS valor,
                s.start_date AS data_inicio
            FROM subscriptions s
            LEFT JOIN clients c ON c.id = s.client_id
            LEFT JOIN plans p ON p.id = s.plan_id
            {$whereSql}
            ORDER BY s.created_at DESC
            LIMIT 500
        ";
        $stmt = $this->pdo->prepare($tableSql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $meta = [
            'type' => 'assinaturas',
            'period' => [
                'start' => $filters['data_inicial'] ?? null,
                'end' => $filters['data_final'] ?? null,
                'preset' => $filters['preset'] ?? 'custom',
            ],
            'filters_applied' => $filters,
        ];

        $table = [
            'columns' => ['cliente', 'plano', 'status', 'forma_pagamento', 'proxima_cobranca', 'valor', 'data_inicio'],
            'rows' => $rows,
            'pagination' => ['page' => 1, 'page_size' => 500, 'total' => count($rows)]
        ];

        // Gráficos
        
        // 1. Status Dist
        $statusSql = "
            SELECT status AS label, COUNT(*) AS value
            FROM subscriptions s
            {$whereSql}
            GROUP BY status
        ";
        $stmt = $this->pdo->prepare($statusSql);
        $stmt->execute($params);
        $statusRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Timeline
        $timelineSql = "
            SELECT 
                DATE_FORMAT(s.created_at, '%Y-%m-%d') AS dia,
                COUNT(*) AS novas,
                SUM(CASE WHEN s.status = 'cancelada' THEN 1 ELSE 0 END) AS canceladas
            FROM subscriptions s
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
                'id' => 'evolution',
                'type' => 'line',
                'series' => ['novas', 'canceladas'],
                'data' => $timelineRows
            ]
        ];

        return new ReportResult($meta, $kpis, $table, $charts);
    }

    private function buildWhere(array $filters): array {
        $where = ["s.created_at BETWEEN ? AND ?"];
        $params = [
            ($filters['data_inicial'] ?? date('Y-m-01')) . ' 00:00:00',
            ($filters['data_final'] ?? date('Y-m-t')) . ' 23:59:59',
        ];

        if (!empty($filters['cliente_id'])) {
            $where[] = "s.client_id = ?";
            $params[] = $filters['cliente_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = "s.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['plano_id'])) {
            $where[] = "s.plan_id = ?";
            $params[] = $filters['plano_id'];
        }
        if (!empty($filters['forma_pagamento'])) {
            $where[] = "s.payment_method = ?";
            $params[] = $filters['forma_pagamento'];
        }
        if (!empty($filters['renovacao_ini'])) {
            $where[] = "s.next_billing_date >= ?";
            $params[] = $filters['renovacao_ini'];
        }
        if (!empty($filters['renovacao_fim'])) {
            $where[] = "s.next_billing_date <= ?";
            $params[] = $filters['renovacao_fim'];
        }

        $whereSql = "WHERE " . implode(' AND ', $where);
        return [$whereSql, $params];
    }
}

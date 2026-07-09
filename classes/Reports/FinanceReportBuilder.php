<?php

class FinanceReportBuilder implements ReportBuilderInterface {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function fetch(array $filters): ReportResult {
        [$whereSql, $params] = $this->buildWhere($filters);

        // KPIs
        $kpiSql = "
            SELECT
                SUM(CASE WHEN be.type = 'receita' AND be.status = 'paid' THEN be.amount ELSE 0 END) AS total_receitas,
                SUM(CASE WHEN be.type = 'despesa' AND be.status = 'paid' THEN be.amount ELSE 0 END) AS total_despesas,
                SUM(CASE WHEN be.status IN ('pending','overdue') THEN be.amount ELSE 0 END) AS valor_em_aberto,
                SUM(CASE WHEN be.status = 'overdue' THEN be.amount ELSE 0 END) AS valor_overdue,
                COUNT(CASE WHEN be.type = 'receita' AND be.status = 'paid' THEN be.id END) AS qtd_receitas_pag
            FROM billing_events be
            {$whereSql}
        ";
        $stmt = $this->pdo->prepare($kpiSql);
        $stmt->execute($params);
        $kpiRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $totalReceitas = (float) ($kpiRow['total_receitas'] ?? 0);
        $totalDespesas = (float) ($kpiRow['total_despesas'] ?? 0);
        $valorEmAberto = (float) ($kpiRow['valor_em_aberto'] ?? 0);
        $valorOverdue = (float) ($kpiRow['valor_overdue'] ?? 0);
        $qtdReceitasPagas = (int) ($kpiRow['qtd_receitas_pag'] ?? 0);

        $kpis = [
            ['id' => 'total_receitas', 'label' => 'Total de receitas', 'value' => $totalReceitas, 'currency' => 'BRL'],
            ['id' => 'total_despesas', 'label' => 'Total de despesas', 'value' => $totalDespesas, 'currency' => 'BRL'],
            ['id' => 'saldo_liquido', 'label' => 'Saldo líquido', 'value' => $totalReceitas - $totalDespesas, 'currency' => 'BRL'],
            ['id' => 'ticket_medio', 'label' => 'Ticket médio', 'value' => $qtdReceitasPagas > 0 ? $totalReceitas / $qtdReceitasPagas : 0, 'currency' => 'BRL'],
            ['id' => 'valor_em_aberto', 'label' => 'Valor em aberto', 'value' => $valorEmAberto, 'currency' => 'BRL'],
            ['id' => 'inadimplencia', 'label' => 'Inadimplência', 'value' => ($valorRecebivel = ($totalReceitas + $valorOverdue)) > 0 ? ($valorOverdue / $valorRecebivel) * 100 : 0, 'unit' => '%'],
        ];

        // Tabela detalhada
        $tableSql = "
            SELECT
                DATE_FORMAT(be.created_at, '%Y-%m-%d') AS data,
                be.type AS tipo,
                COALESCE(cat.name, 'Geral') AS categoria,
                be.payment_method AS forma_pagamento,
                be.status,
                c.name AS cliente,
                pl.name AS plano,
                be.amount AS valor
            FROM billing_events be
            LEFT JOIN clients c ON c.id = be.client_id
            LEFT JOIN expense_categories cat ON cat.id = be.category_id
            LEFT JOIN plans pl ON pl.id = be.plan_id
            {$whereSql}
            ORDER BY be.created_at DESC
            LIMIT 500
        ";
        try {
            $stmt = $this->pdo->prepare($tableSql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
             throw new Exception("Erro na Query Table: " . $e->getMessage() . " SQL: " . $tableSql);
        }

        // Gráfico simples: série por dia
        $chartSql = "
            SELECT
                DATE_FORMAT(be.created_at, '%Y-%m-%d') AS dia,
                SUM(CASE WHEN be.type = 'receita' THEN be.amount ELSE 0 END) AS receita,
                SUM(CASE WHEN be.type = 'despesa' THEN be.amount ELSE 0 END) AS despesa
            FROM billing_events be
            {$whereSql}
            GROUP BY dia
            ORDER BY dia
        ";
        $stmt = $this->pdo->prepare($chartSql);
        $stmt->execute($params);
        $chartRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $meta = [
            'type' => 'financeiro',
            'period' => [
                'start' => $filters['data_inicial'] ?? null,
                'end' => $filters['data_final'] ?? null,
                'preset' => $filters['preset'] ?? 'custom',
            ],
            'filters_applied' => $filters,
        ];

        $table = [
            'columns' => ['data', 'tipo', 'categoria', 'forma_pagamento', 'status', 'cliente', 'valor'],
            'rows' => $rows,
            'pagination' => ['page' => 1, 'page_size' => 500, 'total' => count($rows)]
        ];

        $charts = [
            [
                'id' => 'fluxo_dia',
                'type' => 'line',
                'series' => ['receita', 'despesa'],
                'data' => $chartRows
            ]
        ];

        return new ReportResult($meta, $kpis, $table, $charts);
    }

    private function buildWhere(array $filters): array {
        $where = ["be.created_at BETWEEN ? AND ?"];
        $params = [
            ($filters['data_inicial'] ?? date('Y-m-01')) . ' 00:00:00',
            ($filters['data_final'] ?? date('Y-m-t')) . ' 23:59:59',
        ];

        if (!empty($filters['cliente_id'])) {
            $where[] = "be.client_id = ?";
            $params[] = $filters['cliente_id'];
        }

        if (!empty($filters['tipo_mov'])) {
            $where[] = "be.type = ?";
            $params[] = $filters['tipo_mov'];
        }

        if (!empty($filters['categoria_id'])) {
            $where[] = "be.category_id = ?";
            $params[] = $filters['categoria_id'];
        }

        if (!empty($filters['forma_pagamento'])) {
            $where[] = "be.payment_method = ?";
            $params[] = $filters['forma_pagamento'];
        }

        if (!empty($filters['status'])) {
            $where[] = "be.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['plano_id'])) {
            $where[] = "be.plan_id = ?";
            $params[] = $filters['plano_id'];
        }

        $whereSql = "WHERE " . implode(' AND ', $where);
        return [$whereSql, $params];
    }
}

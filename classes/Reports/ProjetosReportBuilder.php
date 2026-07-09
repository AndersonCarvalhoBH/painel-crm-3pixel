<?php

class ProjetosReportBuilder implements ReportBuilderInterface {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function fetch(array $filters): ReportResult {
        [$whereSql, $params] = $this->buildWhere($filters);

        $kpiSql = "
            SELECT
                SUM(CASE WHEN p.status IN ('em_andamento','pausado') THEN 1 ELSE 0 END) AS projetos_ativos,
                SUM(CASE WHEN p.status = 'concluido' THEN 1 ELSE 0 END) AS projetos_concluidos,
                SUM(CASE WHEN p.deadline < NOW() AND p.status <> 'concluido' THEN 1 ELSE 0 END) AS projetos_atrasados,
                AVG(CASE WHEN p.status = 'concluido' AND p.end_date IS NOT NULL AND p.start_date IS NOT NULL
                    THEN DATEDIFF(p.end_date, p.start_date) END) AS tempo_medio_execucao
            FROM projects p
            {$whereSql}
        ";
        $stmt = $this->pdo->prepare($kpiSql);
        $stmt->execute($params);
        $kpiRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $kpis = [
            ['id' => 'projetos_ativos', 'label' => 'Projetos ativos', 'value' => (int) ($kpiRow['projetos_ativos'] ?? 0)],
            ['id' => 'projetos_concluidos', 'label' => 'Concluídos', 'value' => (int) ($kpiRow['projetos_concluidos'] ?? 0)],
            ['id' => 'projetos_atrasados', 'label' => 'Atrasados', 'value' => (int) ($kpiRow['projetos_atrasados'] ?? 0)],
            ['id' => 'tempo_medio_execucao', 'label' => 'Tempo médio (dias)', 'value' => round((float) ($kpiRow['tempo_medio_execucao'] ?? 0), 1)]
        ];

        $tableSql = "
            SELECT
                p.name AS nome,
                c.name AS cliente,
                u.name AS responsavel,
                p.status,
                p.deadline AS prazo,
                CASE WHEN p.deadline < NOW() AND p.status <> 'concluido' THEN 'atrasado' ELSE 'no_prazo' END AS situacao_prazo,
                p.start_date AS data_inicio,
                p.end_date AS data_conclusao
            FROM projects p
            LEFT JOIN clients c ON c.id = p.client_id
            LEFT JOIN users u ON u.id = p.owner_user_id
            {$whereSql}
            ORDER BY p.created_at DESC
            LIMIT 500
        ";
        $stmt = $this->pdo->prepare($tableSql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $meta = [
            'type' => 'projetos',
            'period' => [
                'start' => $filters['data_inicial'] ?? null,
                'end' => $filters['data_final'] ?? null,
                'preset' => $filters['preset'] ?? 'custom',
            ],
            'filters_applied' => $filters,
        ];

        $table = [
            'columns' => ['nome', 'cliente', 'responsavel', 'status', 'prazo', 'situacao_prazo', 'data_inicio', 'data_conclusao'],
            'rows' => $rows,
            'pagination' => ['page' => 1, 'page_size' => 500, 'total' => count($rows)]
        ];

        // Gráficos
        
        // 1. Status Distribution
        $statusSql = "
            SELECT status AS label, COUNT(*) AS value
            FROM projects p
            {$whereSql}
            GROUP BY status
        ";
        $stmt = $this->pdo->prepare($statusSql);
        $stmt->execute($params);
        $statusRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Timeline
        $timelineSql = "
            SELECT 
                DATE_FORMAT(p.created_at, '%Y-%m-%d') AS dia,
                COUNT(*) AS novos,
                SUM(CASE WHEN p.status = 'concluido' THEN 1 ELSE 0 END) AS concluidos
            FROM projects p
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
                'series' => ['novos', 'concluidos'],
                'data' => $timelineRows
            ]
        ];

        return new ReportResult($meta, $kpis, $table, $charts);
    }

    private function buildWhere(array $filters): array {
        $where = ["p.created_at BETWEEN ? AND ?"];
        $params = [
            ($filters['data_inicial'] ?? date('Y-m-01')) . ' 00:00:00',
            ($filters['data_final'] ?? date('Y-m-t')) . ' 23:59:59',
        ];

        if (!empty($filters['cliente_id'])) {
            $where[] = "p.client_id = ?";
            $params[] = $filters['cliente_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = "p.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['tipo_projeto'])) {
            $where[] = "p.type = ?";
            $params[] = $filters['tipo_projeto'];
        }
        if (!empty($filters['responsavel_id'])) {
            $where[] = "p.owner_user_id = ?";
            $params[] = $filters['responsavel_id'];
        }
        if (!empty($filters['prazo'])) {
            if ($filters['prazo'] === 'atrasado') {
                $where[] = "p.deadline < NOW() AND p.status <> 'concluido'";
            } elseif ($filters['prazo'] === 'no_prazo') {
                $where[] = "(p.deadline >= NOW() OR p.deadline IS NULL)";
            }
        }
        if (!empty($filters['inicio_ini'])) {
            $where[] = "p.start_date >= ?";
            $params[] = $filters['inicio_ini'];
        }
        if (!empty($filters['inicio_fim'])) {
            $where[] = "p.start_date <= ?";
            $params[] = $filters['inicio_fim'];
        }
        if (!empty($filters['conclusao_ini'])) {
            $where[] = "p.end_date >= ?";
            $params[] = $filters['conclusao_ini'];
        }
        if (!empty($filters['conclusao_fim'])) {
            $where[] = "p.end_date <= ?";
            $params[] = $filters['conclusao_fim'];
        }

        $whereSql = "WHERE " . implode(' AND ', $where);
        return [$whereSql, $params];
    }
}

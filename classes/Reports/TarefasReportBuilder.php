<?php

class TarefasReportBuilder implements ReportBuilderInterface {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function fetch(array $filters): ReportResult {
        [$whereSql, $params] = $this->buildWhere($filters);

        $kpiSql = "
            SELECT
                SUM(CASE WHEN t.status = 'concluida' THEN 1 ELSE 0 END) AS tarefas_concluidas,
                SUM(CASE WHEN t.due_date < NOW() AND t.status <> 'concluida' THEN 1 ELSE 0 END) AS tarefas_atrasadas
            FROM project_tasks t
            {$whereSql}
        ";
        $stmt = $this->pdo->prepare($kpiSql);
        $stmt->execute($params);
        $kpiRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        // Produtividade por responsável: count concluídas / responsável
        $prodSql = "
            SELECT u.name AS responsavel, COUNT(*) AS concluidas
            FROM project_tasks t
            LEFT JOIN users u ON u.id = t.assigned_to
            WHERE t.status = 'concluida' AND t.created_at BETWEEN ? AND ?
            GROUP BY t.assigned_to
            ORDER BY concluidas DESC
            LIMIT 5
        ";
        $stmt = $this->pdo->prepare($prodSql);
        $stmt->execute([
            ($filters['data_inicial'] ?? date('Y-m-01')) . ' 00:00:00',
            ($filters['data_final'] ?? date('Y-m-t')) . ' 23:59:59',
        ]);
        $prodRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $kpis = [
            ['id' => 'tarefas_concluidas', 'label' => 'Tarefas concluídas', 'value' => (int) ($kpiRow['tarefas_concluidas'] ?? 0)],
            ['id' => 'tarefas_atrasadas', 'label' => 'Tarefas atrasadas', 'value' => (int) ($kpiRow['tarefas_atrasadas'] ?? 0)],
            ['id' => 'produtividade_responsavel', 'label' => 'Top responsáveis (concluídas)', 'value' => json_encode($prodRows)]
        ];

        $tableSql = "
            SELECT
                t.title AS titulo,
                p.name AS projeto,
                u.name AS responsavel,
                t.status,
                t.priority AS prioridade,
                t.due_date AS vencimento,
                t.created_at AS data_criacao
            FROM project_tasks t
            LEFT JOIN projects p ON p.id = t.project_id
            LEFT JOIN users u ON u.id = t.assigned_to
            {$whereSql}
            ORDER BY t.created_at DESC
            LIMIT 500
        ";
        $stmt = $this->pdo->prepare($tableSql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $meta = [
            'type' => 'tarefas',
            'period' => [
                'start' => $filters['data_inicial'] ?? null,
                'end' => $filters['data_final'] ?? null,
                'preset' => $filters['preset'] ?? 'custom',
            ],
            'filters_applied' => $filters,
        ];

        $table = [
            'columns' => ['titulo', 'projeto', 'responsavel', 'status', 'prioridade', 'vencimento', 'data_criacao'],
            'rows' => $rows,
            'pagination' => ['page' => 1, 'page_size' => 500, 'total' => count($rows)]
        ];

        // Gráficos
        
        // 1. Status Dist
        $statusSql = "
            SELECT status AS label, COUNT(*) AS value
            FROM project_tasks t
            {$whereSql}
            GROUP BY status
        ";
        $stmt = $this->pdo->prepare($statusSql);
        $stmt->execute($params);
        $statusRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Priority Dist
        $prioritySql = "
             SELECT priority AS label, COUNT(*) AS value
             FROM project_tasks t
             {$whereSql}
             GROUP BY priority
        ";
        $stmt = $this->pdo->prepare($prioritySql);
        $stmt->execute($params);
        $priorityRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $charts = [
            [
                'id' => 'status_dist',
                'type' => 'doughnut',
                'series' => ['value'],
                'data' => $statusRows
            ],
            [
                'id' => 'prioridade_dist',
                'type' => 'bar',
                'series' => ['value'],
                'data' => $priorityRows
            ]
        ];

        return new ReportResult($meta, $kpis, $table, $charts);
    }

    private function buildWhere(array $filters): array {
        $where = ["t.created_at BETWEEN ? AND ?"];
        $params = [
            ($filters['data_inicial'] ?? date('Y-m-01')) . ' 00:00:00',
            ($filters['data_final'] ?? date('Y-m-t')) . ' 23:59:59',
        ];

        if (!empty($filters['status'])) {
            $where[] = "t.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['prioridade'])) {
            $where[] = "t.priority = ?";
            $params[] = $filters['prioridade'];
        }
        if (!empty($filters['responsavel_id'])) {
            $where[] = "t.assigned_to = ?";
            $params[] = $filters['responsavel_id'];
        }
        if (!empty($filters['projeto_id'])) {
            $where[] = "t.project_id = ?";
            $params[] = $filters['projeto_id'];
        }
        if (!empty($filters['tipo_tarefa'])) {
            $where[] = "t.task_type = ?";
            $params[] = $filters['tipo_tarefa'];
        }
        if (!empty($filters['vencimento_ini'])) {
            $where[] = "t.due_date >= ?";
            $params[] = $filters['vencimento_ini'];
        }
        if (!empty($filters['vencimento_fim'])) {
            $where[] = "t.due_date <= ?";
            $params[] = $filters['vencimento_fim'];
        }

        $whereSql = "WHERE " . implode(' AND ', $where);
        return [$whereSql, $params];
    }
}

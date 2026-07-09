<?php

class ChamadosReportBuilder implements ReportBuilderInterface {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function fetch(array $filters): ReportResult {
        [$whereSql, $params] = $this->buildWhere($filters);

        $kpiSql = "
            SELECT
                AVG(TIMESTAMPDIFF(MINUTE, t.created_at, t.first_response_at)) AS tmr_resposta,
                AVG(TIMESTAMPDIFF(MINUTE, t.created_at, t.closed_at)) AS tmr_resolucao,
                SUM(CASE WHEN t.sla_status = 'ok' THEN 1 ELSE 0 END) AS sla_ok,
                COUNT(*) AS total
            FROM support_tickets t
            {$whereSql}
        ";
        $stmt = $this->pdo->prepare($kpiSql);
        $stmt->execute($params);
        $kpiRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $kpis = [
            ['id' => 'tmr_resposta', 'label' => 'TMR Resposta (min)', 'value' => round((float) ($kpiRow['tmr_resposta'] ?? 0), 1)],
            ['id' => 'tmr_resolucao', 'label' => 'TMR Resolução (min)', 'value' => round((float) ($kpiRow['tmr_resolucao'] ?? 0), 1)],
            ['id' => 'sla_ok_percent', 'label' => '% dentro do SLA', 'value' => ($kpiRow['total'] ?? 0) > 0 ? (($kpiRow['sla_ok'] ?? 0) / $kpiRow['total']) * 100 : 0, 'unit' => '%'],
        ];

        // chamados por cliente (top 5)
        $byClientSql = "
            SELECT c.name AS cliente, COUNT(*) AS chamados
            FROM support_tickets t
            LEFT JOIN clients c ON c.id = t.client_id
            {$whereSql}
            GROUP BY t.client_id
            ORDER BY chamados DESC
            LIMIT 5
        ";
        $stmt = $this->pdo->prepare($byClientSql);
        $stmt->execute($params);
        $byClient = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $kpis[] = ['id' => 'chamados_por_cliente', 'label' => 'Top clientes', 'value' => json_encode($byClient)];

        $tableSql = "
            SELECT
                t.subject AS assunto,
                c.name AS cliente,
                u.name AS responsavel,
                t.status,
                t.priority AS prioridade,
                t.category AS categoria,
                CASE WHEN t.sla_status = 'ok' THEN 'dentro' ELSE 'estourado' END AS sla,
                t.created_at AS data_abertura,
                t.updated_at AS ultima_atualizacao
            FROM support_tickets t
            LEFT JOIN clients c ON c.id = t.client_id
            LEFT JOIN users u ON u.id = t.assigned_user_id
            {$whereSql}
            ORDER BY t.created_at DESC
            LIMIT 500
        ";
        $stmt = $this->pdo->prepare($tableSql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $meta = [
            'type' => 'chamados',
            'period' => [
                'start' => $filters['data_inicial'] ?? null,
                'end' => $filters['data_final'] ?? null,
                'preset' => $filters['preset'] ?? 'custom',
            ],
            'filters_applied' => $filters,
        ];

        $table = [
            'columns' => ['assunto', 'cliente', 'responsavel', 'status', 'prioridade', 'categoria', 'sla', 'data_abertura', 'ultima_atualizacao'],
            'rows' => $rows,
            'pagination' => ['page' => 1, 'page_size' => 500, 'total' => count($rows)]
        ];

        // Gráficos
        
        // 1. Status Distribution (Pie/Doughnut)
        $statusSql = "
            SELECT status AS label, COUNT(*) AS value
            FROM support_tickets t
            {$whereSql}
            GROUP BY status
        ";
        $stmt = $this->pdo->prepare($statusSql);
        $stmt->execute($params);
        $statusRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Tickets over time (Line)
        $timelineSql = "
            SELECT 
                DATE_FORMAT(t.created_at, '%Y-%m-%d') AS dia,
                COUNT(*) AS total,
                SUM(CASE WHEN t.status = 'resolved' THEN 1 ELSE 0 END) AS resolvidos
            FROM support_tickets t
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
                'series' => ['total', 'resolvidos'],
                'data' => $timelineRows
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

        if (!empty($filters['cliente_id'])) {
            $where[] = "t.client_id = ?";
            $params[] = $filters['cliente_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = "t.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['prioridade'])) {
            $where[] = "t.priority = ?";
            $params[] = $filters['prioridade'];
        }
        if (!empty($filters['categoria'])) {
            $where[] = "t.category = ?";
            $params[] = $filters['categoria'];
        }
        if (!empty($filters['responsavel_id'])) {
            $where[] = "t.assigned_user_id = ?";
            $params[] = $filters['responsavel_id'];
        }
        if (!empty($filters['sla'])) {
            if ($filters['sla'] === 'dentro') {
                $where[] = "t.sla_status = 'ok'";
            } elseif ($filters['sla'] === 'estourado') {
                $where[] = "t.sla_status <> 'ok'";
            }
        }

        $whereSql = "WHERE " . implode(' AND ', $where);
        return [$whereSql, $params];
    }
}

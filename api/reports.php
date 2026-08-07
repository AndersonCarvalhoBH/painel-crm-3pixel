<?php
// DEBUG - Remover em produção
ini_set('display_errors', 0);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/permissions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

// Esta API não tinha NENHUMA checagem de permissão de módulo — qualquer
// usuário logado (inclusive um cliente no próprio portal) conseguia puxar
// relatório completo da empresa (financeiro, clientes, assinaturas etc.)
// direto pela URL, sem passar pela tela relatorios.php nem pela permissão
// 'relatorios' que a protege.
if (!userHasPermission('relatorios')) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

require_once __DIR__ . '/../classes/Reports/ReportResult.php';
require_once __DIR__ . '/../classes/Reports/ReportBuilderInterface.php';
require_once __DIR__ . '/../classes/Reports/FilterValidator.php';
require_once __DIR__ . '/../classes/Reports/ReportExporter.php';
require_once __DIR__ . '/../classes/Reports/FinanceReportBuilder.php';
require_once __DIR__ . '/../classes/Reports/ClientesReportBuilder.php';
require_once __DIR__ . '/../classes/Reports/ProjetosReportBuilder.php';
require_once __DIR__ . '/../classes/Reports/TarefasReportBuilder.php';
require_once __DIR__ . '/../classes/Reports/ChamadosReportBuilder.php';
require_once __DIR__ . '/../classes/Reports/AssinaturasReportBuilder.php';
require_once __DIR__ . '/../classes/Reports/HospedagemReportBuilder.php';

$pdo = Database::getInstance()->getConnection();

require_once __DIR__ . '/../config/reports_manifest.php';
$manifest = getReportManifest();

$type = $_GET['type'] ?? $_GET['tipo'] ?? '';
$format = strtolower($_GET['format'] ?? $_GET['formato'] ?? 'json');

if (!$type || !isset($manifest[$type])) {
    http_response_code(400);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => 'Tipo de relatório inválido']);
    exit;
}

try {
    $filters = $_GET;
    
    // Mapear datas corretamente do frontend
    if (isset($filters['data_inicio'])) $filters['data_inicial'] = $filters['data_inicio'];
    if (isset($filters['data_fim'])) $filters['data_final'] = $filters['data_fim'];

    // Decodificar filtros específicos passados como string JSON (no GET)
    if (!empty($filters['filtros']) && is_string($filters['filtros'])) {
        $specifics = json_decode($filters['filtros'], true);
        if (is_array($specifics)) {
            $filters = array_merge($filters, $specifics);
        }
    }

    $validator = new FilterValidator();
    $filters = $validator->normalizeDates($filters);
    $filters = $validator->validateInt($filters, 'cliente_id');
    $filters = $validator->validateInt($filters, 'plano_id');
    $filters = $validator->validateInt($filters, 'categoria_id');
    $filters = $validator->validateInt($filters, 'whm_server_id');

    // Valida enums básicos por tipo
    if ($type === 'financeiro') {
        $filters = $validator->validateEnum($filters, 'status', ['paid', 'pending', 'overdue', 'canceled']);
        $filters = $validator->validateEnum($filters, 'tipo_mov', ['receita', 'despesa']);
    } elseif ($type === 'clientes') {
        // "Situação" do cliente (ver helpers/client_situacao_helper.php): combina clients.status
        // (suspended/overdue) com a assinatura de manutenção mais recente (subscriptions.status).
        $filters = $validator->validateEnum($filters, 'status', [
            'subscription_active', 'subscription_cancelled', 'avulso', 'suspended', 'overdue'
        ]);
        $filters = $validator->validateEnum($filters, 'tipo', ['pf', 'pj']);
        $filters = $validator->validateBool($filters, 'assinatura_ativa');
        $filters = $validator->validateBool($filters, 'hospedagem_ativa');
    } elseif ($type === 'projetos') {
        $filters = $validator->validateEnum($filters, 'status', ['em_andamento', 'pausado', 'concluido', 'cancelado']);
        $filters = $validator->validateEnum($filters, 'prazo', ['no_prazo', 'atrasado']);
    } elseif ($type === 'tarefas') {
        $filters = $validator->validateEnum($filters, 'status', ['pendente', 'em_andamento', 'concluida']);
        $filters = $validator->validateEnum($filters, 'prioridade', ['baixa', 'media', 'alta']);
    } elseif ($type === 'chamados') {
        $filters = $validator->validateEnum($filters, 'status', ['aberto', 'em_atendimento', 'resolvido']);
        $filters = $validator->validateEnum($filters, 'sla', ['dentro', 'estourado']);
    } elseif ($type === 'assinaturas') {
        $filters = $validator->validateEnum($filters, 'status', ['ativa', 'suspensa', 'cancelada']);
    } elseif ($type === 'hospedagem') {
        $filters = $validator->validateEnum($filters, 'status', ['ativa', 'suspensa']);
    }

    $builder = resolveBuilder($type, $pdo);
    $report = $builder->fetch($filters);

    if ($format === 'pdf') {
        $exporter = new ReportExporter($manifest);
        $exporter->toPdf($report);
    } elseif ($format === 'excel' || $format === 'xlsx' || $format === 'xls' || $format === 'csv') {
        $exporter = new ReportExporter($manifest);
        $exporter->toXlsx($report);
    } else {
        header('Content-Type: application/json; charset=UTF-8');
        $dataArr = method_exists($report, 'toArray') ? $report->toArray() : [
            'meta' => $report->meta ?? [],
            'kpis' => $report->kpis ?? [],
            'table' => $report->table ?? [],
            'charts' => $report->charts ?? []
        ];
        echo json_encode([
            'success' => true,
            'data' => $dataArr
        ]);
    }
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => 'Erro ao processar relatório: ' . $e->getMessage()]);
}

function resolveBuilder(string $type, PDO $pdo): ReportBuilderInterface {
    switch ($type) {
        case 'financeiro': return new FinanceReportBuilder($pdo);
        case 'clientes': return new ClientesReportBuilder($pdo);
        case 'projetos': return new ProjetosReportBuilder($pdo);
        case 'tarefas': return new TarefasReportBuilder($pdo);
        case 'chamados': return new ChamadosReportBuilder($pdo);
        case 'assinaturas': return new AssinaturasReportBuilder($pdo);
        case 'hospedagem': return new HospedagemReportBuilder($pdo);
        default: throw new InvalidArgumentException("Tipo de relatório não suportado: {$type}");
    }
}

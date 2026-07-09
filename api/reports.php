<?php
header('Content-Type: application/json; charset=UTF-8');
// DEBUG - Remover em produção
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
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

$pdo = Database::getInstance()->getConnection();

// Carrega manifesto
$manifestPath = __DIR__ . '/../config/reports_manifest.json';
$manifest = file_exists($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : [];

$type = $_GET['type'] ?? $_GET['tipo'] ?? '';
$format = $_GET['format'] ?? $_GET['formato'] ?? 'json';

if (!$type || !isset($manifest[$type])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tipo de relatório inválido']);
    exit;
}

try {
    $filters = $_GET;
    
    // Mapear datas corretamente do frontend (data_inicio -> data_inicial)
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

    // valida enums básicos por tipo
    if ($type === 'financeiro') {
        $filters = $validator->validateEnum($filters, 'status', ['paid', 'pending', 'overdue', 'canceled']);
        $filters = $validator->validateEnum($filters, 'tipo_mov', ['receita', 'despesa']);
    } elseif ($type === 'clientes') {
        $filters = $validator->validateEnum($filters, 'status', ['ativo', 'inativo', 'cancelado']);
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
    }

    $builder = resolveBuilder($type, $pdo);
    $report = $builder->fetch($filters);

    if ($format === 'pdf') {
        $exporter = new ReportExporter($manifest);
        $exporter->toPdf($report);
    } elseif ($format === 'excel' || $format === 'xlsx' || $format === 'xls') {
        $exporter = new ReportExporter($manifest);
        $exporter->toXlsx($report);
    } else {
        echo json_encode([
            'success' => true,
            'data' => [
                'meta' => $report->meta,
                'kpis' => $report->kpis,
                'table' => $report->table,
                'charts' => $report->charts,
                'generated_at' => date('c')
            ]
        ]);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
}

function resolveBuilder(string $type, PDO $pdo): ReportBuilderInterface {
    switch ($type) {
        case 'financeiro':
            return new FinanceReportBuilder($pdo);
        case 'clientes':
            return new ClientesReportBuilder($pdo);
        case 'projetos':
            return new ProjetosReportBuilder($pdo);
        case 'tarefas':
            return new TarefasReportBuilder($pdo);
        case 'chamados':
            return new ChamadosReportBuilder($pdo);
        case 'assinaturas':
            return new AssinaturasReportBuilder($pdo);
        default:
            throw new Exception("Builder não implementado para {$type}");
    }
}

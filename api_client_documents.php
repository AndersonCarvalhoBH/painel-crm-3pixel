<?php
// API Unificada para Documentos de Clientes (Contratos e Propostas)
session_start();
header('Content-Type: application/json; charset=utf-8');

// Autenticação básica
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getInstance()->getConnection();

    // 1. Listar Documentos
    if ($action === 'list' && $method === 'GET') {
        $clientId = $_GET['client_id'] ?? 0;
        $projectId = $_GET['project_id'] ?? 0;
        
        if (!$clientId && !$projectId) throw new Exception("Cliente ou Projeto não especificado");

        // Se veio projeto mas não cliente, descobre o cliente (opcional, mas bom pra consistência)
        if ($projectId && !$clientId) {
            $stmt = $pdo->prepare("SELECT client_id FROM projects WHERE id = ?");
            $stmt->execute([$projectId]);
            $clientId = $stmt->fetchColumn();
        }

        $params = [];
        $whereClauseContract = "";
        $whereClauseProposal = "";
        $whereClauseChecklist = "";

        if ($projectId) {
            $whereClauseContract = "WHERE c.project_id = ?";
            $whereClauseProposal = "WHERE pr.project_id = ?";
            $whereClauseChecklist = "WHERE cl.project_id = ?";
            $params[] = $projectId;
        } else {
            $whereClauseContract = "WHERE p.client_id = ?";
            $whereClauseProposal = "WHERE p.client_id = ?";
            $whereClauseChecklist = "WHERE p.client_id = ?";
            $params[] = $clientId;
        }

        // Buscar Contratos
        $sqlContracts = "
            SELECT 
                c.id, 'CONTRACT' as type, c.title, c.status, c.created_at, c.hash, 
                p.name as project_name
            FROM project_contracts c
            INNER JOIN projects p ON c.project_id = p.id
            $whereClauseContract
            ORDER BY c.created_at DESC
        ";
        $stmt = $pdo->prepare($sqlContracts);
        $stmt->execute($params);
        $contracts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Buscar Propostas
        $sqlProposals = "
            SELECT 
                pr.id, 'PROPOSAL' as type, pr.title, pr.status, pr.created_at, pr.hash,
                p.name as project_name
            FROM project_proposals pr
            INNER JOIN projects p ON pr.project_id = p.id
            $whereClauseProposal
            ORDER BY pr.created_at DESC
        ";
        $stmt = $pdo->prepare($sqlProposals);
        $stmt->execute($params);
        $proposals = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Buscar Checklists
        $sqlChecklists = "
            SELECT 
                cl.id, 'CHECKLIST' as type, cl.title, cl.status, cl.created_at, cl.hash,
                p.name as project_name
            FROM project_checklists cl
            INNER JOIN projects p ON cl.project_id = p.id
            $whereClauseChecklist
            ORDER BY cl.created_at DESC
        ";
        $stmt = $pdo->prepare($sqlChecklists);
        $stmt->execute($params);
        $checklists = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Unificar e formatar
        $documents = array_merge($contracts, $proposals, $checklists);
        
        // Ordenar unificado por data decrescente
        usort($documents, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        // Formatação final
        foreach ($documents as &$doc) {
            $doc['created_at_formatted'] = date('d/m/Y', strtotime($doc['created_at']));
            $doc['status_label'] = translateStatus($doc['status']);
        }

        echo json_encode(['success' => true, 'documents' => $documents]);
        exit;
    }

    // 2. Criar Documento
    if ($action === 'create' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $clientId = $input['client_id'] ?? 0;
        $templateId = $input['template_id'] ?? 0;
        $title = trim($input['title'] ?? '');
        $type = $input['type'] ?? ''; 
        $userAmount = $input['amount'] ?? null;
        $userValidUntil = $input['valid_until'] ?? null;
        $projectId = $input['project_id'] ?? null; // Poderia vir do frontend

        if (!$clientId || !$templateId || !$title) throw new Exception("Dados incompletos (cliente, template ou título)");

        // Buscar Template
        $stmt = $pdo->prepare("SELECT * FROM document_templates WHERE id = ?");
        $stmt->execute([$templateId]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$template) throw new Exception("Template não encontrado");

        // Buscar Cliente
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$client) throw new Exception("Cliente não encontrado");

        // Buscar ou Definir Projeto (Fallback intelihente)
        if (!$projectId) {
            // Pega o último projeto ativo do cliente
            $stmt = $pdo->prepare("SELECT id, name FROM projects WHERE client_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$clientId]);
            $project = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$project) {
                // Tenta qualquer projeto
                $stmt = $pdo->prepare("SELECT id, name FROM projects WHERE client_id = ? ORDER BY created_at DESC LIMIT 1");
                $stmt->execute([$clientId]);
                $project = $stmt->fetch(PDO::FETCH_ASSOC);
            }

            if (!$project) throw new Exception("Este cliente não possui projetos. Crie um projeto primeiro para vincular o documento.");
            
            $projectId = $project['id'];
            $projectName = $project['name'];
        } else {
            // Busca nome do projeto informado
            $stmt = $pdo->prepare("SELECT name FROM projects WHERE id = ?");
            $stmt->execute([$projectId]);
            $projectName = $stmt->fetchColumn(); 
        }

        // Processamento de Variáveis
        $html = $template['content'];
        
        // Fetch Company Settings
        $companySettings = [];
        try {
            $stmtSet = $pdo->query("SELECT `key`, `value` FROM app_settings");
            while($row = $stmtSet->fetch(PDO::FETCH_ASSOC)){
                 $companySettings[$row['key']] = $row['value'];
            }
        } catch(Exception $e){}

        $vars = [
            '{{client_name}}' => $client['name'],
            '{{client_document}}' => $client['cpf_cnpj'] ?? '',
            '{{client_email}}' => $client['email'] ?? '',
            '{{client_address}}' => $client['address'] ?? '',
            '{{project_name}}' => $projectName,
            '{{total_value}}' => $userAmount ? number_format((float)$userAmount, 2, ',', '.') : '0,00',
            '{{current_date}}' => date('d/m/Y'),
            '{{valid_until}}' => $userValidUntil ? date('d/m/Y', strtotime($userValidUntil)) : 'N/A',
            // Company Shortcodes
            '{{company_name}}' => $companySettings['company_name'] ?? 'HostManager',
            '{{company_email}}' => $companySettings['company_email'] ?? '',
            '{{company_cnpj}}' => $companySettings['company_cnpj'] ?? '',
            '{{company_address}}' => $companySettings['company_address'] ?? '',
            '{{company_phone}}' => $companySettings['company_phone'] ?? '',
            '{{company_website}}' => $companySettings['company_website'] ?? '',
            '{{company_logo}}' => $companySettings['company_logo'] ?? '',
            '{{company_footer_text}}' => $companySettings['company_footer_text'] ?? ''
        ];

        foreach ($vars as $key => $val) {
            $html = str_replace($key, $val, $html);
        }

        // Gerar Hash Único
        $hash = bin2hex(random_bytes(32));

        // Inserir no Banco
        if ($template['type'] === 'CONTRACT') {
            $stmt = $pdo->prepare("
                INSERT INTO project_contracts 
                (project_id, title, status, content_html, hash, amount, created_at)
                VALUES (?, ?, 'DRAFT', ?, ?, ?, NOW())
            ");
            $stmt->execute([$projectId, $title, $html, $hash, $userAmount]);
        } elseif ($template['type'] === 'PROPOSAL') {
            $stmt = $pdo->prepare("
                INSERT INTO project_proposals
                (project_id, title, status, content_html, hash, amount, valid_until, created_at)
                VALUES (?, ?, 'DRAFT', ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$projectId, $title, $html, $hash, $userAmount, $userValidUntil]);
        } elseif ($template['type'] === 'CHECKLIST') {
            $stmt = $pdo->prepare("
                INSERT INTO project_checklists
                (project_id, title, status, content_html, amount, valid_until, hash, created_at)
                VALUES (?, ?, 'DRAFT', ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$projectId, $title, $html, $userAmount, $userValidUntil, $hash]);
        }

        echo json_encode(['success' => true, 'message' => 'Documento criado com sucesso', 'hash' => $hash]);
        exit;
    }

    // 3. Excluir Documento
    if ($action === 'delete' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? 0;
        $type = $input['type'] ?? '';

        if (!$id || !$type) throw new Exception("Dados insuficientes para exclusão");

        if ($type === 'CONTRACT') {
            $stmt = $pdo->prepare("DELETE FROM project_contracts WHERE id = ?");
        } elseif ($type === 'PROPOSAL') {
            $stmt = $pdo->prepare("DELETE FROM project_proposals WHERE id = ?");
        } else {
            $stmt = $pdo->prepare("DELETE FROM project_checklists WHERE id = ?");
        }
        
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Documento excluído com sucesso']);
        exit;
    }

    // 4. Buscar Documento Único
    if ($action === 'get' && $method === 'GET') {
        $id = $_GET['id'] ?? 0;
        $type = $_GET['type'] ?? '';

        if (!$id || !$type) throw new Exception("Dados insuficientes");

        if ($type === 'CONTRACT') {
            $stmt = $pdo->prepare("SELECT * FROM project_contracts WHERE id = ?");
        } elseif ($type === 'PROPOSAL') {
            $stmt = $pdo->prepare("SELECT * FROM project_proposals WHERE id = ?");
        } else {
            $stmt = $pdo->prepare("SELECT * FROM project_checklists WHERE id = ?");
        }
        
        $stmt->execute([$id]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$doc) throw new Exception("Documento não encontrado");

        echo json_encode(['success' => true, 'document' => $doc]);
        exit;
    }

    // 5. Atualizar Documento
    if ($action === 'update' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? 0;
        $type = $input['type'] ?? '';
        $title = $input['title'] ?? '';
        $content = $input['content_html'] ?? '';
        $amount = $input['amount'] ?? 0;
        $status = $input['status'] ?? 'DRAFT';
        $validUntil = $input['valid_until'] ?? null;

        if (!$id || !$type) throw new Exception("Dados insuficientes");

        if ($type === 'CONTRACT') {
            $stmt = $pdo->prepare("
                UPDATE project_contracts 
                SET title = ?, content_html = ?, amount = ?, status = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$title, $content, $amount, $status, $id]);
        } elseif ($type === 'PROPOSAL') {
            $stmt = $pdo->prepare("
                UPDATE project_proposals 
                SET title = ?, content_html = ?, amount = ?, status = ?, valid_until = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$title, $content, $amount, $status, $validUntil, $id]);
        } else {
            $checkData = $input['check_data'] ?? null;
            $stmt = $pdo->prepare("
                UPDATE project_checklists 
                SET title = ?, content_html = ?, check_data = ?, amount = ?, valid_until = ?, status = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$title, $content, $checkData, $amount, $validUntil, $status, $id]);
        }

        echo json_encode(['success' => true, 'message' => 'Documento atualizado com sucesso']);
        exit;
    }

    throw new Exception("Ação inválida");

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function translateStatus($status) {
    $map = [
        'DRAFT' => 'Rascunho',
        'SENT' => 'Enviado',
        'SIGNED' => 'Assinado',
        'ACCEPTED' => 'Aceito',
        'REJECTED' => 'Recusado',
        'CANCELED' => 'Cancelado',
        'EXPIRED' => 'Expirado'
    ];
    return $map[$status] ?? $status;
}

<?php
// API - Project Invoices (Notas Fiscais)
// Date: 2026-01-30
session_start();
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? '';
$action = $_GET['action'] ?? '';

try {
    $pdo = Database::getInstance()->getConnection();
    
    switch ($action) {
        case 'list':
            $projectId = $_GET['project_id'] ?? 0;
            
            // Verificar permissão
            if ($userRole === 'client') {
                // Cliente só pode ver notas fiscais de seus próprios projetos
                $stmt = $pdo->prepare("
                    SELECT p.id FROM projects p
                    INNER JOIN clients c ON p.client_id = c.id
                    WHERE p.id = ? AND c.user_id = ?
                ");
                $stmt->execute([$projectId, $userId]);
                if (!$stmt->fetch()) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                    exit;
                }
            }
            
            // Buscar notas fiscais
            $stmt = $pdo->prepare("
                SELECT 
                    pi.*,
                    u.name as uploaded_by_name
                FROM project_invoices pi
                LEFT JOIN users u ON pi.uploaded_by = u.id
                WHERE pi.project_id = ?
                ORDER BY pi.upload_date DESC
            ");
            $stmt->execute([$projectId]);
            $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'invoices' => $invoices
            ]);
            break;
            
        case 'list_mine':
            // Cliente: lista todas as notas fiscais de todos os seus projetos (atalho no Financeiro)
            if ($userRole !== 'client') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }

            $stmt = $pdo->prepare("
                SELECT
                    pi.*,
                    p.name as project_name
                FROM project_invoices pi
                INNER JOIN projects p ON pi.project_id = p.id
                INNER JOIN clients c ON p.client_id = c.id
                WHERE c.user_id = ?
                ORDER BY COALESCE(pi.issue_date, pi.upload_date) DESC
            ");
            $stmt->execute([$userId]);
            $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'invoices' => $invoices
            ]);
            break;

        case 'list_all':
            if ($userRole !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
            
            $startDate = $_GET['start_date'] ?? date('Y-m-01');
            $endDate = $_GET['end_date'] ?? date('Y-m-t');
            $clientId = $_GET['client_id'] ?? '';

            $clientFilter = '';
            $params = [$startDate, $endDate, $startDate, $endDate];

            if ($clientId) {
                $clientFilter = " AND c.id = ? ";
                $params[] = $clientId;
            }

            $stmt = $pdo->prepare("
                SELECT 
                    pi.*,
                    p.name as project_name,
                    c.name as client_name,
                    u.name as uploaded_by_name
                FROM project_invoices pi
                LEFT JOIN projects p ON pi.project_id = p.id
                LEFT JOIN clients c ON p.client_id = c.id
                LEFT JOIN users u ON pi.uploaded_by = u.id
                WHERE ((pi.issue_date >= ? AND pi.issue_date <= ?) OR (pi.issue_date IS NULL AND DATE(pi.upload_date) >= ? AND DATE(pi.upload_date) <= ?))
                {$clientFilter}
                ORDER BY COALESCE(pi.issue_date, pi.upload_date) ASC
            ");
            
            $stmt->execute($params);
            $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $totalAmount = 0;
            foreach ($invoices as $inv) {
                $totalAmount += floatval($inv['amount'] ?? 0);
            }
            
            echo json_encode([
                'success' => true,
                'summary' => [
                    'total_invoices' => count($invoices),
                    'total_amount' => $totalAmount
                ],
                'invoices' => $invoices
            ]);
            break;
            
        case 'export_csv':
            if ($userRole !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
            
            $startDate = $_GET['start_date'] ?? date('Y-m-01');
            $endDate = $_GET['end_date'] ?? date('Y-m-t');
            $clientId = $_GET['client_id'] ?? '';

            $clientFilter = '';
            $params = [$startDate, $endDate, $startDate, $endDate];

            if ($clientId) {
                $clientFilter = " AND c.id = ? ";
                $params[] = $clientId;
            }

            $stmt = $pdo->prepare("
                SELECT 
                    pi.invoice_number,
                    pi.issue_date,
                    pi.amount,
                    p.name as project_name,
                    c.name as client_name,
                    pi.upload_date,
                    pi.notes
                FROM project_invoices pi
                LEFT JOIN projects p ON pi.project_id = p.id
                LEFT JOIN clients c ON p.client_id = c.id
                WHERE ((pi.issue_date >= ? AND pi.issue_date <= ?) OR (pi.issue_date IS NULL AND DATE(pi.upload_date) >= ? AND DATE(pi.upload_date) <= ?))
                {$clientFilter}
                ORDER BY COALESCE(pi.issue_date, pi.upload_date) DESC
            ");
            
            $stmt->execute($params);
            $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=notas_fiscais_' . date('Y_m_d_His') . '.csv');
            
            $output = fopen('php://output', 'w');
            // Write BOM for UTF-8 compatibility in Excel
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            fputcsv($output, ['Nº da Nota', 'Cliente', 'Projeto', 'Emissão', 'Upload', 'Valor', 'Observações']);
            
            foreach ($invoices as $inv) {
                // Ensure date formatting is clean
                $issueDate = $inv['issue_date'] ? date('d/m/Y', strtotime($inv['issue_date'])) : '-';
                $uploadDate = $inv['upload_date'] ? date('d/m/Y', strtotime($inv['upload_date'])) : '-';
                $clientName = $inv['client_name'] ?? 'Sem Cliente/Removido';
                $projectName = $inv['project_name'] ?? ('ID: ' . $inv['project_id']);
                
                fputcsv($output, [
                    $inv['invoice_number'],
                    $clientName,
                    $projectName,
                    $issueDate,
                    $uploadDate,
                    number_format((float)$inv['amount'], 2, ',', ''),
                    $inv['notes']
                ]);
            }
            fclose($output);
            exit;
            
        case 'export_pdf':
            if ($userRole !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
            
            require_once __DIR__ . '/vendor/autoload.php';

            $startDate = $_GET['start_date'] ?? date('Y-m-01');
            $endDate = $_GET['end_date'] ?? date('Y-m-t');
            $clientId = $_GET['client_id'] ?? '';

            $clientFilter = '';
            $params = [$startDate, $endDate, $startDate, $endDate];

            if ($clientId) {
                $clientFilter = " AND c.id = ? ";
                $params[] = $clientId;
            }

            $stmt = $pdo->prepare("
                SELECT 
                    pi.invoice_number,
                    pi.issue_date,
                    pi.amount,
                    p.name as project_name,
                    c.name as client_name,
                    pi.upload_date,
                    pi.notes
                FROM project_invoices pi
                LEFT JOIN projects p ON pi.project_id = p.id
                LEFT JOIN clients c ON p.client_id = c.id
                WHERE ((pi.issue_date >= ? AND pi.issue_date <= ?) OR (pi.issue_date IS NULL AND DATE(pi.upload_date) >= ? AND DATE(pi.upload_date) <= ?))
                {$clientFilter}
                ORDER BY COALESCE(pi.issue_date, pi.upload_date) DESC
            ");
            
            $stmt->execute($params);
            $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch filters text
            $clientNameFilter = 'Todos';
            if ($clientId) {
                $stmtC = $pdo->prepare("SELECT name FROM clients WHERE id = ?");
                $stmtC->execute([$clientId]);
                $c = $stmtC->fetch();
                if ($c) $clientNameFilter = $c['name'];
            }
            
            $html = '
            <style>
                body { font-family: sans-serif; font-size: 12px; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f4f4f4; color: #333; }
                h2 { text-align: center; color: #333; margin-bottom: 5px; }
                .amount { text-align: right; }
                .total { font-weight: bold; font-size: 14px; }
                .notes { font-size: 10px; color: #666; }
                .subtitle { text-align: center; font-size: 11px; color: #555; }
            </style>
            <h2>Relatório de Notas Fiscais</h2>
            <div class="subtitle">
                <strong>Período:</strong> ' . date('d/m/Y', strtotime($startDate)) . ' até ' . date('d/m/Y', strtotime($endDate)) . ' &nbsp;|&nbsp; 
                <strong>Cliente:</strong> ' . htmlspecialchars($clientNameFilter) . '
            </div>
            <table>
                <thead>
                    <tr>
                        <th width="15%">Nº da Nota</th>
                        <th width="35%">Cliente / Projeto</th>
                        <th width="12%">Emissão</th>
                        <th width="12%">Upload</th>
                        <th width="12%" class="amount">Valor</th>
                        <th width="14%">Observações</th>
                    </tr>
                </thead>
                <tbody>';

            $total = 0;
            if (count($invoices) > 0) {
                foreach ($invoices as $inv) {
                    $issueDate = $inv['issue_date'] ? date('d/m/Y', strtotime($inv['issue_date'])) : '-';
                    $uploadDate = $inv['upload_date'] ? date('d/m/Y', strtotime($inv['upload_date'])) : '-';
                    $clientName = $inv['client_name'] ?? 'Sem Cliente/Removido';
                    $projectName = $inv['project_name'] ?? ('ID: ' . $inv['project_id']);
                    $val = floatval($inv['amount']);
                    $total += $val;
                    
                    $html .= '<tr>
                        <td>' . htmlspecialchars($inv['invoice_number']) . '</td>
                        <td><strong>' . htmlspecialchars($clientName) . '</strong><br><span class="notes">' . htmlspecialchars($projectName) . '</span></td>
                        <td>' . $issueDate . '</td>
                        <td>' . $uploadDate . '</td>
                        <td class="amount">R$ ' . number_format($val, 2, ',', '.') . '</td>
                        <td class="notes">' . htmlspecialchars($inv['notes'] ?? '') . '</td>
                    </tr>';
                }
            } else {
                $html .= '<tr><td colspan="6" style="text-align:center; padding: 20px;">Nenhuma nota fiscal encontrada neste período.</td></tr>';
            }

            $html .= '</tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" style="text-align:right; font-size: 14px;">TOTAL DO PERÍODO:</th>
                        <th class="amount total">R$ ' . number_format($total, 2, ',', '.') . '</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>';

            $mpdf = new \Mpdf\Mpdf(['format' => 'A4-L']);
            $mpdf->SetTitle('Relatório de Notas Fiscais');
            $mpdf->WriteHTML($html);
            $mpdf->Output('Relatorio_Notas_Fiscais_' . date('Ymd_His') . '.pdf', \Mpdf\Output\Destination::INLINE);
            exit;
            
        case 'upload':
            // Apenas admin pode fazer upload
            if ($userRole !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
            
            $projectId = $_POST['project_id'] ?? 0;
            $invoiceNumber = $_POST['invoice_number'] ?? '';
            $notes = $_POST['notes'] ?? '';
            $issueDate = $_POST['issue_date'] ?? null;
            $amount = $_POST['amount'] ?? null;
            
            // Validar projeto
            $stmt = $pdo->prepare("SELECT id FROM projects WHERE id = ?");
            $stmt->execute([$projectId]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Projeto não encontrado']);
                exit;
            }
            
            // Processar upload
            if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'Erro no upload do arquivo']);
                exit;
            }
            
            $file = $_FILES['file'];
            $fileName = $file['name'];
            $fileSize = $file['size'];
            $fileTmp = $file['tmp_name'];
            
            // Validar tipo de arquivo (apenas PDF)
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if ($fileExt !== 'pdf') {
                echo json_encode(['success' => false, 'message' => 'Apenas arquivos PDF são permitidos']);
                exit;
            }
            
            // Validar tamanho (max 10MB)
            if ($fileSize > 10 * 1024 * 1024) {
                echo json_encode(['success' => false, 'message' => 'Arquivo muito grande (máx 10MB)']);
                exit;
            }
            
            // Criar diretório se não existir
            $uploadDir = __DIR__ . '/uploads/invoices/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Gerar nome único
            $uniqueName = 'invoice_' . $projectId . '_' . time() . '_' . uniqid() . '.pdf';
            $filePath = $uploadDir . $uniqueName;
            
            // Mover arquivo
            if (!move_uploaded_file($fileTmp, $filePath)) {
                echo json_encode(['success' => false, 'message' => 'Erro ao salvar arquivo']);
                exit;
            }
            
            // Salvar no banco
            $stmt = $pdo->prepare("
                INSERT INTO project_invoices 
                (project_id, invoice_number, file_path, file_name, file_size, uploaded_by, notes, issue_date, amount)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $relativePath = 'uploads/invoices/' . $uniqueName;
            $stmt->execute([
                $projectId,
                $invoiceNumber,
                $relativePath,
                $fileName,
                $fileSize,
                $userId,
                $notes,
                $issueDate,
                $amount
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Nota fiscal enviada com sucesso',
                'invoice_id' => $pdo->lastInsertId()
            ]);
            break;
            
        case 'delete':
            // Apenas admin pode deletar
            if ($userRole !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
            
            $invoiceId = $_POST['id'] ?? 0;
            
            // Buscar arquivo
            $stmt = $pdo->prepare("SELECT file_path FROM project_invoices WHERE id = ?");
            $stmt->execute([$invoiceId]);
            $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$invoice) {
                echo json_encode(['success' => false, 'message' => 'Nota fiscal não encontrada']);
                exit;
            }
            
            // Deletar arquivo físico
            $fullPath = __DIR__ . '/' . $invoice['file_path'];
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
            
            // Deletar do banco
            $stmt = $pdo->prepare("DELETE FROM project_invoices WHERE id = ?");
            $stmt->execute([$invoiceId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Nota fiscal removida com sucesso'
            ]);
            break;
            
        case 'update':
            // Apenas admin pode atualizar
            if ($userRole !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
            
            $invoiceId = $_POST['id'] ?? 0;
            $invoiceNumber = $_POST['invoice_number'] ?? '';
            $notes = $_POST['notes'] ?? '';
            $issueDate = $_POST['issue_date'] ?? null;
            $amount = $_POST['amount'] ?? null;
            
            // Verificar nota fiscal
            $stmt = $pdo->prepare("SELECT id, project_id, file_path FROM project_invoices WHERE id = ?");
            $stmt->execute([$invoiceId]);
            $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$invoice) {
                echo json_encode(['success' => false, 'message' => 'Nota fiscal não encontrada']);
                exit;
            }
            
            $projectId = $invoice['project_id'];
            $fileUpdateSql = "";
            $params = [
                $invoiceNumber,
                $notes,
                $issueDate,
                $amount
            ];

            // Se for enviado um novo arquivo
            if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['file'];
                $fileName = $file['name'];
                $fileSize = $file['size'];
                $fileTmp = $file['tmp_name'];
                
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                if ($fileExt !== 'pdf') {
                    echo json_encode(['success' => false, 'message' => 'Apenas arquivos PDF são permitidos']);
                    exit;
                }
                
                if ($fileSize > 10 * 1024 * 1024) {
                    echo json_encode(['success' => false, 'message' => 'Arquivo muito grande (máx 10MB)']);
                    exit;
                }
                
                $uploadDir = __DIR__ . '/uploads/invoices/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $uniqueName = 'invoice_' . $projectId . '_' . time() . '_' . uniqid() . '.pdf';
                $filePath = $uploadDir . $uniqueName;
                
                if (!move_uploaded_file($fileTmp, $filePath)) {
                    echo json_encode(['success' => false, 'message' => 'Erro ao salvar novo arquivo']);
                    exit;
                }
                
                // Remover arquivo antigo
                $oldPath = __DIR__ . '/' . $invoice['file_path'];
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }

                $relativePath = 'uploads/invoices/' . $uniqueName;
                
                $fileUpdateSql = ", file_path = ?, file_name = ?, file_size = ?";
                $params[] = $relativePath;
                $params[] = $fileName;
                $params[] = $fileSize;
            }

            $params[] = $invoiceId;

            $stmt = $pdo->prepare("
                UPDATE project_invoices
                SET invoice_number = ?, notes = ?, issue_date = ?, amount = ?
                {$fileUpdateSql}
                WHERE id = ?
            ");
            $stmt->execute($params);

            echo json_encode([
                'success' => true,
                'message' => 'Nota fiscal atualizada com sucesso'
            ]);
            break;

        case 'parse_pdf':
            if ($userRole !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }

            if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'Nenhum arquivo enviado']);
                exit;
            }

            $file = $_FILES['file'];
            $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if ($fileExt !== 'pdf') {
                echo json_encode(['success' => false, 'message' => 'Apenas arquivos PDF são permitidos']);
                exit;
            }

            $pdfPath = $file['tmp_name'];
            $data = parseInvoicePdfDocument($pdfPath, $pdo, $file['name'] ?? '');

            echo json_encode([
                'success' => true,
                'data' => $data
            ]);
            break;
            
        case 'download':
            $invoiceId = $_GET['id'] ?? 0;
            
            // Buscar nota fiscal
            $stmt = $pdo->prepare("
                SELECT pi.*, p.client_id 
                FROM project_invoices pi
                LEFT JOIN projects p ON pi.project_id = p.id
                WHERE pi.id = ?
            ");
            $stmt->execute([$invoiceId]);
            $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$invoice) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Nota fiscal não encontrada']);
                exit;
            }
            
            // Verificar permissão
            if ($userRole === 'client') {
                $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = ? AND user_id = ?");
                $stmt->execute([$invoice['client_id'], $userId]);
                if (!$stmt->fetch()) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                    exit;
                }
            }
            
            // Download do arquivo
            if (filter_var($invoice['file_path'], FILTER_VALIDATE_URL)) {
                header("Location: " . $invoice['file_path']);
                exit;
            }

            $fullPath = __DIR__ . '/' . $invoice['file_path'];
            if (!file_exists($fullPath)) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Arquivo não encontrado']);
                exit;
            }
            
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $invoice['file_name'] . '"');
            header('Content-Length: ' . filesize($fullPath));
            readfile($fullPath);
            exit;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Ação inválida']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no servidor: ' . $e->getMessage()
    ]);
}
/**
 * Funções Auxiliares para Leitura e Extração de Dados de Notas Fiscais em PDF
 */
function parseInvoicePdfDocument($filePath, $pdo, $originalFileName = '') {
    $geminiKey = null;
    $openaiKey = null;

    try {
        $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('gemini_api_key', 'gemini.api_key', 'openai_api_key', 'openai.api_key') AND setting_value IS NOT NULL AND setting_value != ''");
        $stmt->execute();
        $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $geminiKey = $configs['gemini_api_key'] ?? $configs['gemini.api_key'] ?? null;
        $openaiKey = $configs['openai_api_key'] ?? $configs['openai.api_key'] ?? null;
    } catch (Exception $e) {
        try {
            $stmt = $pdo->prepare("SELECT config_key, config_value FROM system_config WHERE config_key IN ('gemini_api_key', 'openai_api_key') AND config_value IS NOT NULL AND config_value != ''");
            $stmt->execute();
            $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            $geminiKey = $configs['gemini_api_key'] ?? null;
            $openaiKey = $configs['openai_api_key'] ?? null;
        } catch (Exception $e2) {}
    }

    $aiResult = null;
    if ($geminiKey) {
        $aiResult = parseInvoicePdfWithGemini($filePath, $geminiKey);
    } elseif ($openaiKey) {
        $aiResult = parseInvoicePdfWithOpenAI($filePath, $openaiKey);
    }

    $rawText = extractRawTextFromPdfFile($filePath);
    $regexData = parseInvoiceTextWithRegex($rawText, $originalFileName);

    if (is_array($aiResult)) {
        if (!empty($regexData['invoice_number']) && strlen($regexData['invoice_number']) >= 44) {
            $aiResult['invoice_number'] = $regexData['invoice_number'];
        } elseif (empty($aiResult['invoice_number']) && !empty($regexData['invoice_number'])) {
            $aiResult['invoice_number'] = $regexData['invoice_number'];
        }

        if (empty($aiResult['issue_date']) && !empty($regexData['issue_date'])) {
            $aiResult['issue_date'] = $regexData['issue_date'];
        }
        if (empty($aiResult['amount']) && !empty($regexData['amount'])) {
            $aiResult['amount'] = $regexData['amount'];
        }
        if (empty($aiResult['notes']) && !empty($regexData['notes'])) {
            $aiResult['notes'] = $regexData['notes'];
        }
        return $aiResult;
    }

    return $regexData;
}



function parseInvoicePdfWithGemini($filePath, $apiKey) {
    $fileData = base64_encode(file_get_contents($filePath));
    if (!$fileData) return null;

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $apiKey;
    
    $prompt = "Analise esta Nota Fiscal e retorne APENAS um objeto JSON válido (sem texto adicional e sem blocos ```json) contendo os seguintes campos:
- \"invoice_number\": número da nota fiscal (string ou número)
- \"issue_date\": data de emissão no formato YYYY-MM-DD
- \"amount\": valor total líquido/bruto da nota fiscal como número decimal ex: 1250.00
- \"notes\": breve descrição ou discriminação dos serviços prestados (máximo 200 caracteres)";

    $payload = [
        'contents' => [
            [
                'parts' => [
                    [
                        'inline_data' => [
                            'mime_type' => 'application/pdf',
                            'data' => $fileData
                        ]
                    ],
                    [
                        'text' => $prompt
                    ]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.1,
            'response_mime_type' => 'application/json'
        ]
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 20
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $resObj = json_decode($response, true);
        $text = $resObj['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $text = trim(preg_replace('/^```json|```$/m', '', $text));
        $parsed = json_decode($text, true);
        if (is_array($parsed)) {
            return [
                'invoice_number' => strval($parsed['invoice_number'] ?? ''),
                'issue_date' => strval($parsed['issue_date'] ?? ''),
                'amount' => !empty($parsed['amount']) ? number_format((float)$parsed['amount'], 2, '.', '') : '',
                'notes' => strval($parsed['notes'] ?? '')
            ];
        }
    }

    return null;
}

function parseInvoicePdfWithOpenAI($filePath, $apiKey) {
    $rawText = extractRawTextFromPdfFile($filePath);
    if (empty(trim($rawText))) return null;

    $url = "https://api.openai.com/v1/chat/completions";
    $payload = [
        'model' => 'gpt-4o-mini',
        'messages' => [
            ['role' => 'system', 'content' => 'Você é um extrator de dados de Notas Fiscais. Responda apenas com JSON.'],
            ['role' => 'user', 'content' => "Extraia das informações da Nota Fiscal os campos: invoice_number, issue_date (YYYY-MM-DD), amount (float), notes.\nTexto da nota:\n" . mb_substr($rawText, 0, 4000)]
        ],
        'response_format' => ['type' => 'json_object'],
        'temperature' => 0.1
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ],
        CURLOPT_TIMEOUT => 15
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $resObj = json_decode($response, true);
        $content = $resObj['choices'][0]['message']['content'] ?? '';
        $parsed = json_decode($content, true);
        if (is_array($parsed)) {
            return [
                'invoice_number' => strval($parsed['invoice_number'] ?? ''),
                'issue_date' => strval($parsed['issue_date'] ?? ''),
                'amount' => !empty($parsed['amount']) ? number_format((float)$parsed['amount'], 2, '.', '') : '',
                'notes' => strval($parsed['notes'] ?? '')
            ];
        }
    }
    return null;
}

function decodePdfTextString($str) {
    if (empty($str)) return '';

    // 1. Converter escapes octais de PDF (\ddd => caractere real ex: \063 => '3')
    $str = preg_replace_callback('/\\\\([0-7]{1,3})/', function($m) {
        return chr(octdec($m[1]));
    }, $str);

    // 2. Converter escapes padrão de PDF (\(, \), \\, \r, \n, \t)
    $str = str_replace(['\\(', '\\)', '\\\\', '\\r', '\\n', '\\t'], ['(', ')', '\\', "\r", "\n", "\t"], $str);

    // 3. Se contiver UTF-16BE (bytes nulos 0x00)
    if (strpos($str, "\x00") !== false) {
        $decoded = @mb_convert_encoding($str, 'UTF-8', 'UTF-16BE');
        if (!empty($decoded)) return $decoded;
    }

    return $str;
}

function decodePdfHexString($hex) {
    $hex = preg_replace('/[^0-9A-Fa-f]/', '', $hex);
    if (empty($hex)) return '';

    if (strlen($hex) % 2 !== 0) {
        $hex .= '0';
    }

    $binary = @pack("H*", $hex);
    if (!$binary) return '';

    if (strpos($binary, "\x00") !== false) {
        $decoded = @mb_convert_encoding($binary, 'UTF-8', 'UTF-16BE');
        if (!empty($decoded)) return $decoded;
    }

    return @mb_convert_encoding($binary, 'UTF-8', 'ISO-8859-1');
}

function extractRawTextFromPdfFile($filename) {
    if (!file_exists($filename)) return '';
    $content = file_get_contents($filename);
    if (!$content) return '';

    $text = '';
    preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $matches);
    foreach ($matches[1] as $stream) {
        $decompressed = @gzuncompress($stream);
        if (!$decompressed) {
            $decompressed = @gzinflate($stream);
        }
        if (!$decompressed) {
            $decompressed = @gzinflate(substr($stream, 2));
        }
        if (!$decompressed) {
            $decompressed = @zlib_decode($stream);
        }
        if (!$decompressed) {
            $decompressed = $stream;
        }

        // A) Extrair parênteses em Tj ou TJ com decodificação octal (\ddd)
        if (preg_match_all('/\((.*?)\)/s', $decompressed, $pMatches)) {
            foreach ($pMatches[1] as $t) {
                $decoded = decodePdfTextString($t);
                if (!empty($decoded)) {
                    $text .= ' ' . $decoded;
                }
            }
        }

        // B) Extrair blocos hexadecimais
        if (preg_match_all('/<([0-9A-Fa-f\s]{2,})>/s', $decompressed, $hexMatches)) {
            foreach ($hexMatches[1] as $hex) {
                $decoded = decodePdfHexString($hex);
                if (!empty($decoded)) {
                    $text .= ' ' . $decoded;
                }
            }
        }
    }

    // Direct extraction on raw content if uncompressed stream or raw text
    preg_match_all('/\((.*?)\)/s', $content, $rawParenMatches);
    foreach ($rawParenMatches[1] as $t) {
        $decoded = decodePdfTextString($t);
        if (strlen(trim($decoded)) > 1) {
            $text .= ' ' . $decoded;
        }
    }

    if (preg_match_all('/<([0-9A-Fa-f\s]{8,})>/s', $content, $rawHexMatches)) {
        foreach ($rawHexMatches[1] as $hex) {
            $decoded = decodePdfHexString($hex);
            if (!empty($decoded)) {
                $text .= ' ' . $decoded;
            }
        }
    }

    $text .= ' ' . preg_replace('/[^\x20-\x7E\x0A\x0D\xC0-\xFF]/', ' ', $content);

    return $text;
}

function parseInvoiceTextWithRegex($text, $originalFileName = '') {
    $data = [
        'invoice_number' => '',
        'issue_date' => '',
        'amount' => '',
        'notes' => ''
    ];

    $cleanText = preg_replace('/\s+/', ' ', $text);

    // ==========================================
    // 1. CHAVE DE ACESSO OU NÚMERO DA NOTA FISCAL
    // ==========================================

    // Prioridade 1: Rótulo "Chave de Acesso" seguido de 40 a 65 caracteres com números e espaços (DANFSe v1.0 e v2.0)
    if (preg_match('/(?:Chave\s*de\s*Acesso[^\d]{0,40}?)([0-9\s]{40,65})/i', $cleanText, $mKey)) {
        $keyClean = preg_replace('/\s+/', '', $mKey[1]);
        if (strlen($keyClean) >= 44 && strlen($keyClean) <= 55) {
            $data['invoice_number'] = $keyClean;
        }
    }

    // Prioridade 2: Sequência numérica contínua de 44 a 52 dígitos
    if (empty($data['invoice_number'])) {
        if (preg_match('/([0-9]{44,52})/', $cleanText, $mKey)) {
            $data['invoice_number'] = $mKey[1];
        }
    }

    // Prioridade 3: Se não houver chave de 44-52 dígitos, busca o número da NFS-e (1 a 8 dígitos)
    if (empty($data['invoice_number'])) {
        if (preg_match('/Número\s*da\s*NFS-e[^\d]{0,80}?([1-9][0-9]{0,6})\b/i', $cleanText, $m)) {
            $val = trim($m[1]);
            if (!preg_match('/^(?:202[0-9]|203[0-9])$/', $val)) {
                $data['invoice_number'] = $val;
            }
        }
    }

    if (empty($data['invoice_number'])) {
        $patterns = [
            '/(?:NFS-e\s*N[ºo]?\.?|N[ºo]\.?\s*da\s*NFS-e)\s*[:\.]?\s*([1-9][0-9]{0,6})\b/i',
            '/(?:N[ºo]\.?\s*da\s*Nota|Número\s*(?:da\s*)?Nota|Nota\s*Fiscal\s*(?:N[ºo]\.?)?)\s*[:\.]?\s*([1-9][0-9]{0,6})\b/i',
            '/(?:Número\s*da\s*DPS|DPS\s*N[ºo]?\.?)\s*[:\.]?\s*([1-9][0-9]{0,6})\b/i',
            '/(?:N[ºo]\.?|Número)\s*[:\.]?\s*([1-9][0-9]{0,6})\b/i'
        ];

        foreach ($patterns as $p) {
            if (preg_match($p, $cleanText, $m)) {
                $val = trim($m[1]);
                if (!preg_match('/^(?:202[0-9]|203[0-9])$/', $val)) {
                    $data['invoice_number'] = $val;
                    break;
                }
            }
        }
    }

    // Fallback pelo nome do arquivo (ex: "114_nota.pdf", "nota_152.pdf")
    if (empty($data['invoice_number']) && !empty($originalFileName)) {
        if (preg_match('/(?:NF|Nota|NFS-e|NFE)[_\s-]*([0-9]{3,8})/i', $originalFileName, $m)) {
            $data['invoice_number'] = $m[1];
        } elseif (preg_match('/^([0-9]{3,6})\s*[_-\s]/', $originalFileName, $m)) {
            $val = ltrim($m[1], '0');
            if (!empty($val)) $data['invoice_number'] = $val;
        }
    }

    // ==========================================
    // 2. DATA DE EMISSÃO DA NFS-E (HIERARQUIA EXATA)
    // ==========================================
    
    // Nível 1: Data e Hora da Emissão DA NFS-E (Exclusivo da NFS-e, ignorando DPS)
    if (preg_match('/Data\s*e\s*Hora\s*(?:da\s*)?emiss[aã]o\s*da\s*NFS-e\s*[:\.]?\s*([0-3][0-9][\/\.-][0-1][0-9][\/\.-]20[0-9]{2})/i', $cleanText, $m)) {
        $d = preg_replace('/[\.-]/', '/', $m[1]);
        $parts = explode('/', $d);
        if (count($parts) === 3) {
            $data['issue_date'] = $parts[2] . '-' . sprintf('%02d', $parts[1]) . '-' . sprintf('%02d', $parts[0]);
        }
    }

    // Nível 2: Competência da NFS-e (Ex: 01/05/2026)
    if (empty($data['issue_date'])) {
        if (preg_match('/Compet[êe]ncia\s*(?:da\s*NFS-e)?\s*[:\.]?\s*([0-3][0-9][\/\.-][0-1][0-9][\/\.-]20[0-9]{2})/i', $cleanText, $m)) {
            $d = preg_replace('/[\.-]/', '/', $m[1]);
            $parts = explode('/', $d);
            if (count($parts) === 3) {
                $data['issue_date'] = $parts[2] . '-' . sprintf('%02d', $parts[1]) . '-' . sprintf('%02d', $parts[0]);
            }
        }
    }

    // Nível 3: Data e Hora de Emissão Geral / DPS / Fallback
    if (empty($data['issue_date'])) {
        if (preg_match('/(?:Data\s*e\s*Hora\s*(?:da\s*)?emiss[aã]o\s*(?:da\s*NFS-e)?|Data\s*(?:e\s*Hora\s*)?(?:de\s*)?Emiss[aã]o|Emiss[aã]o)\s*[:\.]?\s*([0-3][0-9][\/\.-][0-1][0-9][\/\.-]20[0-9]{2})/i', $cleanText, $m)) {
            $d = preg_replace('/[\.-]/', '/', $m[1]);
            $parts = explode('/', $d);
            if (count($parts) === 3) {
                $data['issue_date'] = $parts[2] . '-' . sprintf('%02d', $parts[1]) . '-' . sprintf('%02d', $parts[0]);
            }
        } elseif (preg_match('/([0-3][0-9][\/][0-1][0-9][\/]20[0-9]{2})/', $cleanText, $m)) {
            $parts = explode('/', $m[1]);
            if (count($parts) === 3) {
                $data['issue_date'] = $parts[2] . '-' . sprintf('%02d', $parts[1]) . '-' . sprintf('%02d', $parts[0]);
            }
        }
    }

    // ==========================================
    // 3. VALOR TOTAL (R$) - DANFSe v1.0 & v2.0
    // ==========================================
    $amountPatterns = [
        '/(?:VALOR\s*DA\s*OPERA[ÇC][ÃA]O\s*\/\s*SERVI[ÇC]O|VALOR\s*L[ÍI]QUIDO\s*DA\s*NFS-e(?![\s\+]*IBS)|Valor\s*do\s*Servi[cç]o|VALOR\s*TOTAL\s*(?:DA\s*NFS-e|DA\s*NOTA|DOS\s*SERVI[CÇ]OS)?|VALOR\s*LIQUIDO|VALOR\s*NOTA)\s*[:\.]?\s*(?:R\$\s*)?([0-9]{1,3}(?:\.[0-9]{3})*,[0-9]{2})/i',
        '/R\$\s*([1-9][0-9]{0,2}(?:\.[0-9]{3})*,[0-9]{2})/i',
        '/R\$\s*([0-9]{1,3}(?:\.[0-9]{3})*,[0-9]{2})/i'
    ];

    foreach ($amountPatterns as $ap) {
        if (preg_match($ap, $cleanText, $m)) {
            $val = str_replace('.', '', $m[1]);
            $val = str_replace(',', '.', $val);
            $parsedFloat = (float)$val;
            if ($parsedFloat > 0 || empty($data['amount'])) {
                $data['amount'] = number_format($parsedFloat, 2, '.', '');
                if ($parsedFloat > 0) break;
            }
        }
    }

    // ==========================================
    // 4. OBSERVAÇÕES / DESCRIÇÃO DOS SERVIÇOS
    // ==========================================
    $notePatterns = [
        '/(?:Descri[cç][aã]o\s*(?:dos?\s*)?Servi[cç]os?|Discrimina[cç][aã]o\s*dos?\s*Servi[cç]os?|SERVI[ÇC]O\s*PRESTADO|Observa[cç][oõ]es)\s*[:\.]?\s*(.{1,300})/i',
        '/(?:Servi[cç]os?\s*prestados?|Prestação\s*de\s*servi[cç]os?)\s*[:\.]?\s*(.{1,300})/i'
    ];

    foreach ($notePatterns as $np) {
        if (preg_match($np, $cleanText, $m)) {
            $notes = trim($m[1]);
            $notes = preg_replace('/^(?:C[óo]digo\s*de\s*Tributa[çc][ãa]o|Local\s*da\s*Presta[çc][ãa]o|Regime|Optante)[^\.]*?\s*/i', '', $notes);
            $cleanNotes = mb_substr(trim($notes), 0, 255);
            if (!empty($cleanNotes)) {
                $data['notes'] = $cleanNotes;
                break;
            }
        }
    }

    return $data;
}

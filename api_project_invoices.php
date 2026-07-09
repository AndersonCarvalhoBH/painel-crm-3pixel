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
                ORDER BY COALESCE(pi.issue_date, pi.upload_date) DESC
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

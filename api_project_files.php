<?php
/**
 * API de Arquivos de Projeto - Acesso do Cliente
 * Permite listar arquivos públicos do projeto e fazer upload
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$method = $_SERVER['REQUEST_METHOD'];
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? 'client';

try {
    $pdo = Database::getInstance()->getConnection();

    // Verificar se o projeto pertence ao cliente
    function verifyProjectAccess($pdo, $projectId, $userId, $userRole) {
        if ($userRole !== 'client') return true;
        $stmt = $pdo->prepare("
            SELECT p.id FROM projects p
            INNER JOIN clients c ON c.id = p.client_id
            INNER JOIN users u ON u.id = c.user_id
            WHERE p.id = ? AND u.id = ?
        ");
        $stmt->execute([$projectId, $userId]);
        return $stmt->fetchColumn() !== false;
    }

    // LISTAR ARQUIVOS
    if ($action === 'list' && $method === 'GET') {
        $projectId = (int)($_GET['project_id'] ?? 0);
        if (!$projectId) {
            echo json_encode(['success' => false, 'message' => 'Projeto não informado']);
            exit;
        }

        if (!verifyProjectAccess($pdo, $projectId, $userId, $userRole)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso negado']);
            exit;
        }

        // Clientes veem apenas arquivos públicos
        if ($userRole === 'client') {
            $stmt = $pdo->prepare("
                SELECT pf.*, u.name as uploaded_by_name
                FROM project_files pf
                LEFT JOIN users u ON u.id = pf.user_id
                WHERE pf.project_id = ? AND pf.is_public = 1
                ORDER BY pf.created_at DESC
            ");
        } else {
            $stmt = $pdo->prepare("
                SELECT pf.*, u.name as uploaded_by_name
                FROM project_files pf
                LEFT JOIN users u ON u.id = pf.user_id
                WHERE pf.project_id = ?
                ORDER BY pf.created_at DESC
            ");
        }
        
        $stmt->execute([$projectId]);
        $files = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format data
        foreach ($files as &$file) {
            $file['size_formatted'] = formatBytes($file['file_size']);
            $file['date_formatted'] = date('d/m/Y', strtotime($file['created_at']));
        }

        echo json_encode(['success' => true, 'files' => $files]);
        exit;
    }

    // UPLOAD DE ARQUIVO (cliente pode enviar)
    if ($action === 'upload' && $method === 'POST') {
        $projectId = (int)($_POST['project_id'] ?? 0);
        
        if (!$projectId) {
            echo json_encode(['success' => false, 'message' => 'Projeto não informado']);
            exit;
        }

        if (!verifyProjectAccess($pdo, $projectId, $userId, $userRole)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso negado']);
            exit;
        }

        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'Nenhum arquivo enviado ou erro no upload']);
            exit;
        }

        $file = $_FILES['file'];
        $description = trim($_POST['description'] ?? '');
        
        // Validações básicas
        $maxSize = 50 * 1024 * 1024; // 50MB
        if ($file['size'] > $maxSize) {
            echo json_encode(['success' => false, 'message' => 'Arquivo muito grande. Máximo 50MB.']);
            exit;
        }

        // Tipos permitidos
        $allowedMimes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf', 'text/plain', 'text/csv',
            'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip', 'application/x-rar-compressed',
            'video/mp4', 'audio/mpeg'
        ];
        
        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, $allowedMimes)) {
            echo json_encode(['success' => false, 'message' => 'Tipo de arquivo não permitido.']);
            exit;
        }

        // Salvar arquivo
        $uploadDir = __DIR__ . '/uploads/project_files/' . $projectId . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $uniqueName = uniqid('file_') . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
        $destPath = $uploadDir . $uniqueName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            echo json_encode(['success' => false, 'message' => 'Erro ao salvar arquivo no servidor']);
            exit;
        }

        $relativePath = 'uploads/project_files/' . $projectId . '/' . $uniqueName;

        $stmt = $pdo->prepare("
            INSERT INTO project_files (project_id, user_id, filename, original_filename, file_path, file_size, mime_type, description, is_public, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->execute([
            $projectId,
            $userId,
            $uniqueName,
            $file['name'],
            $relativePath,
            $file['size'],
            $mime,
            $description
        ]);

        echo json_encode(['success' => true, 'message' => 'Arquivo enviado com sucesso', 'file_id' => $pdo->lastInsertId()]);
        exit;
    }

    // DOWNLOAD DE ARQUIVO
    if ($action === 'download' && $method === 'GET') {
        $fileId = (int)($_GET['id'] ?? 0);
        
        $stmt = $pdo->prepare("SELECT pf.*, p.client_id FROM project_files pf INNER JOIN projects p ON p.id = pf.project_id WHERE pf.id = ?");
        $stmt->execute([$fileId]);
        $file = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$file) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Arquivo não encontrado']);
            exit;
        }

        // Validar acesso por cliente
        if ($userRole === 'client') {
            $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = ? AND user_id = ?");
            $stmt->execute([$file['client_id'], $userId]);
            if (!$stmt->fetchColumn()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
            
            if (!$file['is_public']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Arquivo privado']);
                exit;
            }
        }

        $fullPath = __DIR__ . '/' . $file['file_path'];
        if (!file_exists($fullPath)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Arquivo físico não encontrado']);
            exit;
        }

        header('Content-Type: ' . $file['mime_type']);
        header('Content-Disposition: attachment; filename="' . $file['original_filename'] . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function formatBytes($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
?>

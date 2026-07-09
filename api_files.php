<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getInstance()->getConnection();
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['role'] ?? 'client';

    // Listar arquivos de um projeto
    if ($action === 'list' && $method === 'GET') {
        $projectId = (int)($_GET['project_id'] ?? 0);
        
        // Se for cliente, mostrar apenas arquivos públicos
        if ($userRole === 'client') {
            $stmt = $pdo->prepare("
                SELECT f.*, u.name as uploaded_by_name
                FROM project_files f
                LEFT JOIN users u ON u.id = f.user_id
                WHERE f.project_id = ? AND f.is_public = TRUE
                ORDER BY f.created_at DESC
            ");
        } else {
            // Equipe vê todos os arquivos
            $stmt = $pdo->prepare("
                SELECT f.*, u.name as uploaded_by_name
                FROM project_files f
                LEFT JOIN users u ON u.id = f.user_id
                WHERE f.project_id = ?
                ORDER BY f.created_at DESC
            ");
        }
        
        $stmt->execute([$projectId]);
        $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'files' => $files]);
        exit;
    }

    // Upload de arquivo
    if ($action === 'upload' && $method === 'POST') {
        $projectId = (int)($_POST['project_id'] ?? 0);
        $description = $_POST['description'] ?? '';
        $isPublic = isset($_POST['is_public']) ? (int)$_POST['is_public'] : 1;
        
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Erro no upload do arquivo');
        }
        
        $file = $_FILES['file'];
        $originalFilename = basename($file['name']);
        $fileSize = $file['size'];
        $mimeType = $file['type'];
        
        // Gerar nome único para o arquivo
        $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
        $filename = uniqid('project_' . $projectId . '_') . '.' . $extension;
        
        // Diretório de upload
        $uploadDir = __DIR__ . '/uploads/projects';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $filePath = $uploadDir . '/' . $filename;
        
        // Mover arquivo
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new Exception('Falha ao salvar arquivo');
        }
        
        // Salvar no banco
        $stmt = $pdo->prepare("
            INSERT INTO project_files (project_id, user_id, filename, original_filename, file_path, file_size, mime_type, description, is_public)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $projectId,
            $userId,
            $filename,
            $originalFilename,
            'uploads/projects/' . $filename,
            $fileSize,
            $mimeType,
            $description,
            $isPublic
        ]);
        
        $fileId = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true, 
            'file_id' => $fileId, 
            'filename' => $filename,
            'original_filename' => $originalFilename,
            'message' => 'Arquivo enviado com sucesso'
        ]);
        exit;
    }

    // Deletar arquivo
    if ($action === 'delete' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Buscar arquivo
        $stmt = $pdo->prepare("SELECT * FROM project_files WHERE id = ?");
        $stmt->execute([$data['id']]);
        $file = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$file) {
            throw new Exception('Arquivo não encontrado');
        }
        
        // Apenas o autor ou admin pode deletar
        if ($userRole !== 'admin' && $userRole !== 'manager' && $file['user_id'] != $userId) {
            throw new Exception('Sem permissão para deletar este arquivo');
        }
        
        // Deletar arquivo físico
        $fullPath = __DIR__ . '/' . $file['file_path'];
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
        
        // Deletar do banco
        $stmt = $pdo->prepare("DELETE FROM project_files WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Arquivo deletado com sucesso']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

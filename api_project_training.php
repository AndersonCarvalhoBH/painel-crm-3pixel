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

    // Listar vídeos de treinamento de um projeto
    if ($action === 'list' && $method === 'GET') {
        $projectId = (int)($_GET['project_id'] ?? 0);
        
        if (!$projectId) {
            throw new Exception('ID do projeto não fornecido');
        }
        
        // Verificar acesso ao projeto
        if ($userRole === 'client') {
            $stmt = $pdo->prepare("SELECT client_id FROM projects WHERE id = ?");
            $stmt->execute([$projectId]);
            $project = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$project) {
                throw new Exception('Projeto não encontrado');
            }
            
            // Verificar se o cliente tem acesso a este projeto
            $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = ? AND user_id = ?");
            $stmt->execute([$project['client_id'], $userId]);
            if (!$stmt->fetch()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
        }
        
        $stmt = $pdo->prepare("
            SELECT * FROM project_training_videos 
            WHERE project_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$projectId]);
        $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'videos' => $videos]);
        exit;
    }

    // Criar vídeo (apenas usuários internos/admin)
    if ($action === 'create' && $method === 'POST') {
        if ($userRole !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso negado']);
            exit;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['project_id']) || empty($data['title']) || empty($data['video_url'])) {
            throw new Exception('Dados incompletos');
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO project_training_videos (project_id, title, video_url, description) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['project_id'],
            $data['title'],
            $data['video_url'],
            $data['description'] ?? ''
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Vídeo adicionado com sucesso', 'id' => $pdo->lastInsertId()]);
        exit;
    }

    // Deletar vídeo (apenas usuários internos/admin)
    if ($action === 'delete' && $method === 'POST') {
        if ($userRole !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso negado']);
            exit;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id'])) {
            throw new Exception('ID não fornecido');
        }
        
        $stmt = $pdo->prepare("DELETE FROM project_training_videos WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Vídeo excluído com sucesso']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

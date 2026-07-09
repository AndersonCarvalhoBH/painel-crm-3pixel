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

    // Listar comentários de um projeto
    if ($action === 'list' && $method === 'GET') {
        $projectId = (int)($_GET['project_id'] ?? 0);
        
        // Se for cliente, mostrar apenas comentários não internos
        if ($userRole === 'client') {
            $stmt = $pdo->prepare("
                SELECT c.*, u.name as user_name, u.role as user_role
                FROM project_comments c
                LEFT JOIN users u ON u.id = c.user_id
                WHERE c.project_id = ? AND c.is_internal = FALSE
                ORDER BY c.created_at DESC
            ");
        } else {
            // Equipe vê todos os comentários
            $stmt = $pdo->prepare("
                SELECT c.*, u.name as user_name, u.role as user_role
                FROM project_comments c
                LEFT JOIN users u ON u.id = c.user_id
                WHERE c.project_id = ?
                ORDER BY c.created_at DESC
            ");
        }
        
        $stmt->execute([$projectId]);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'comments' => $comments]);
        exit;
    }

    // Criar novo comentário
    if ($action === 'create' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Clientes não podem criar comentários internos
        $isInternal = ($userRole !== 'client' && ($data['is_internal'] ?? false)) ? 1 : 0;
        
        $stmt = $pdo->prepare("
            INSERT INTO project_comments (project_id, user_id, comment, is_internal)
            VALUES (?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['project_id'],
            $userId,
            $data['comment'],
            $isInternal
        ]);
        
        $commentId = $pdo->lastInsertId();
        
        echo json_encode(['success' => true, 'comment_id' => $commentId, 'message' => 'Comentário adicionado com sucesso']);
        exit;
    }

    // Deletar comentário
    if ($action === 'delete' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Apenas o autor ou admin pode deletar
        if ($userRole === 'admin' || $userRole === 'manager') {
            $stmt = $pdo->prepare("DELETE FROM project_comments WHERE id = ?");
        } else {
            $stmt = $pdo->prepare("DELETE FROM project_comments WHERE id = ? AND user_id = ?");
            $stmt->execute([$data['id'], $userId]);
            echo json_encode(['success' => true, 'message' => 'Comentário deletado com sucesso']);
            exit;
        }
        
        $stmt->execute([$data['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Comentário deletado com sucesso']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

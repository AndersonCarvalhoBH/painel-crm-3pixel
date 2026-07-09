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

    // Listar notas de um projeto
    if ($action === 'list' && $method === 'GET') {
        $projectId = (int)($_GET['project_id'] ?? 0);
        
        $stmt = $pdo->prepare("
            SELECT n.*, u.name as created_by_name
            FROM project_notes n
            LEFT JOIN users u ON u.id = n.created_by
            WHERE n.project_id = ?
            ORDER BY n.created_at DESC
        ");
        $stmt->execute([$projectId]);
        $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'notes' => $notes]);
        exit;
    }

    // Criar nova nota
    if ($action === 'create' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("
            INSERT INTO project_notes (project_id, title, content, created_by)
            VALUES (?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['project_id'],
            $data['title'],
            $data['content'] ?? null,
            $userId
        ]);
        
        $noteId = $pdo->lastInsertId();
        
        echo json_encode(['success' => true, 'note_id' => $noteId, 'message' => 'Nota criada com sucesso']);
        exit;
    }

    // Atualizar nota
    if ($action === 'update' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("
            UPDATE project_notes 
            SET title = ?, content = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['title'],
            $data['content'] ?? null,
            $data['id']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Nota atualizada com sucesso']);
        exit;
    }

    // Deletar nota
    if ($action === 'delete' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("DELETE FROM project_notes WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Nota deletada com sucesso']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

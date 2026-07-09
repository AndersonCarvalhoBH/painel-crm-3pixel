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

    if ($action === 'create' && $method === 'POST') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;
        if (empty($data) && !empty($raw)) {
            parse_str($raw, $data);
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO project_notes (project_id, title, content, created_by)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['project_id'] ?? 0,
            $data['title'] ?? 'Sem título',
            $data['content'] ?? null,
            $userId
        ]);
        $noteId = $pdo->lastInsertId();
        echo json_encode(['success' => true, 'note_id' => $noteId, 'message' => 'Nota criada com sucesso']);
        exit;
    }

    if ($action === 'update' && $method === 'POST') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;
        if (empty($data) && !empty($raw)) {
            parse_str($raw, $data);
        }
        
        $stmt = $pdo->prepare("
            UPDATE project_notes 
            SET title = ?, content = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $data['title'] ?? '',
            $data['content'] ?? null,
            $data['id'] ?? 0
        ]);
        echo json_encode(['success' => true, 'message' => 'Nota atualizada com sucesso']);
        exit;
    }

    if ($action === 'delete' && $method === 'POST') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;
        if (empty($data) && !empty($raw)) {
            parse_str($raw, $data);
        }
        
        $stmt = $pdo->prepare("DELETE FROM project_notes WHERE id = ?");
        $stmt->execute([$data['id'] ?? 0]);
        echo json_encode(['success' => true, 'message' => 'Nota deletada com sucesso']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    $msg = date('[Y-m-d H:i:s] ') . "Erro: " . $e->getMessage() . "\n" . "Payload: " . file_get_contents('php://input') . "\n\n";
    file_put_contents(__DIR__ . '/log_notes.txt', $msg, FILE_APPEND);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

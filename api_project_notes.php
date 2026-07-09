<?php
/**
 * API de Notas de Projeto
 * Suporta acesso do cliente (somente notas públicas) e da equipe (todas)
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

$action   = $_GET['action'] ?? $_POST['action'] ?? 'list';
$method   = $_SERVER['REQUEST_METHOD'];
$userId   = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? 'client';

try {
    $pdo = Database::getInstance()->getConnection();

    // LISTAR NOTAS
    if ($action === 'list' && $method === 'GET') {
        $projectId = (int)($_GET['project_id'] ?? 0);
        $publicOnly = ($_GET['public'] ?? '0') === '1';

        if (!$projectId) {
            echo json_encode(['success' => false, 'message' => 'Projeto não informado']);
            exit;
        }

        // Cliente só vê notas que NÃO sejam "internal"
        if ($userRole === 'client' || $publicOnly) {
            $stmt = $pdo->prepare("
                SELECT * FROM project_notes
                WHERE project_id = ? AND (type IS NULL OR type != 'internal')
                ORDER BY created_at DESC
            ");
        } else {
            $stmt = $pdo->prepare("
                SELECT * FROM project_notes
                WHERE project_id = ?
                ORDER BY created_at DESC
            ");
        }

        $stmt->execute([$projectId]);
        $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'notes' => $notes]);
        exit;
    }

    // CRIAR NOTA (somente equipe)
    if ($action === 'create' && $method === 'POST' && $userRole !== 'client') {
        $data      = json_decode(file_get_contents('php://input'), true);
        $projectId = (int)($data['project_id'] ?? 0);
        $title     = trim($data['title'] ?? '');
        $content   = trim($data['content'] ?? '');
        $type      = $data['type'] ?? 'public';

        if (!$projectId || !$content) {
            echo json_encode(['success' => false, 'message' => 'Dados insuficientes']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO project_notes (project_id, type, title, content, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$projectId, $type, $title, $content, $userId]);

        echo json_encode(['success' => true, 'message' => 'Nota criada com sucesso', 'id' => $pdo->lastInsertId()]);
        exit;
    }

    // DELETAR NOTA (somente equipe / admin)
    if ($action === 'delete' && $method === 'POST' && in_array($userRole, ['admin', 'manager'])) {
        $data = json_decode(file_get_contents('php://input'), true);
        $id   = (int)($data['id'] ?? 0);

        $stmt = $pdo->prepare("DELETE FROM project_notes WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Nota excluída com sucesso']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida ou sem permissão']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

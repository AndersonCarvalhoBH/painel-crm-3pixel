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

    // Buscar uma tarefa específica
    if ($action === 'get' && $method === 'GET') {
        $taskId = (int)($_GET['id'] ?? 0);
        
        $stmt = $pdo->prepare("
            SELECT t.*, 
                   u.name as assigned_name,
                   p.name as project_name,
                   c.id as client_id,
                   c.name as client_name,
                   creator.name as created_by_name
            FROM project_tasks t
            LEFT JOIN users u ON u.id = t.assigned_to
            LEFT JOIN users creator ON creator.id = t.created_by
            LEFT JOIN projects p ON p.id = t.project_id
            LEFT JOIN clients c ON c.id = p.client_id
            WHERE t.id = ?
        ");
        $stmt->execute([$taskId]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$task) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Tarefa não encontrada']);
            exit;
        }
        
        echo json_encode(['success' => true, 'task' => $task]);
        exit;
    }
    
    // Listar tarefas de um projeto
    if ($action === 'list' && $method === 'GET') {
        $projectId = (int)($_GET['project_id'] ?? 0);
        
        $stmt = $pdo->prepare("
            SELECT t.*, u.name as assigned_name
            FROM project_tasks t
            LEFT JOIN users u ON u.id = t.assigned_to
            WHERE t.project_id = ?
            ORDER BY t.position ASC, t.created_at DESC
        ");
        $stmt->execute([$projectId]);
        $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'tasks' => $tasks]);
        exit;
    }

    // Criar nova tarefa
    if ($action === 'create' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Tratar project_id vazio como null
        $projectId = !empty($data['project_id']) ? (int)$data['project_id'] : null;
        
        $stmt = $pdo->prepare("
            INSERT INTO project_tasks (
                project_id, title, description, status, priority, assigned_to, 
                due_date, time_tracked, created_by, attachments
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $projectId,
            $data['title'],
            $data['description'] ?? null,
            $data['status'] ?? 'not_started',
            $data['priority'] ?? 'medium',
            !empty($data['assigned_to']) ? (int)$data['assigned_to'] : null,
            $data['due_date'] ?? null,
            $data['time_tracked'] ?? 0,
            $userId,
            $data['attachments'] ?? null
        ]);
        
        $taskId = $pdo->lastInsertId();
        
        echo json_encode(['success' => true, 'task_id' => $taskId, 'message' => 'Tarefa criada com sucesso']);
        exit;
    }

    // Atualizar tarefa
    if ($action === 'update' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("
            UPDATE project_tasks 
            SET title = ?, 
                description = ?, 
                priority = ?, 
                assigned_to = ?, 
                due_date = ?, 
                status = ?, 
                project_id = ?,
                is_billable = ?,
                hourly_rate = ?,
                estimated_hours = ?,
                checklist = ?,
                tags = ?,
                attachments = ?,
                time_tracked = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['title'],
            $data['description'] ?? null,
            $data['priority'] ?? 'medium',
            $data['assigned_to'] ?? null,
            $data['due_date'] ?? null,
            $data['status'] ?? 'not_started',
            $data['project_id'] ?? null,
            // Novos campos
            $data['is_billable'] ?? 0,
            $data['hourly_rate'] ?? 0.00,
            $data['estimated_hours'] ?? 0.00,
            $data['checklist'] ?? null,
            $data['tags'] ?? null,
            $data['attachments'] ?? null,
            $data['time_tracked'] ?? 0,
            $data['id']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Tarefa atualizada com sucesso']);
        exit;
    }

    // Mover tarefa (mudar status/coluna)
    if ($action === 'move' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("
            UPDATE project_tasks 
            SET status = ?, position = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['status'],
            $data['position'] ?? 0,
            $data['id']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Tarefa movida com sucesso']);
        exit;
    }

    // Atualizar apenas o status (para drag-and-drop do Kanban)
    if ($action === 'update_status' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['id']) || !isset($data['status'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID e status são obrigatórios']);
            exit;
        }
        
        $stmt = $pdo->prepare("
            UPDATE project_tasks 
            SET status = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['status'],
            $data['id']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Status atualizado com sucesso']);
        exit;
    }

    // Atualizar tempo trabalhado (timer)
    if ($action === 'update_time' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("
            UPDATE project_tasks 
            SET time_tracked = time_tracked + ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['seconds'] ?? 0,
            $data['id']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Tempo atualizado com sucesso']);
        exit;
    }

    // Deletar tarefa
    if ($action === 'delete' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("DELETE FROM project_tasks WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Tarefa deletada com sucesso']);
        exit;
    }
    
    // Listar todas as tarefas do sistema (para página de tarefas)
    if ($action === 'list_all' && $method === 'GET') {
        $stmt = $pdo->prepare("
            SELECT t.*, 
                   u.name as assigned_name,
                   p.name as project_name,
                   c.name as client_name
            FROM project_tasks t
            LEFT JOIN users u ON u.id = t.assigned_to
            LEFT JOIN projects p ON p.id = t.project_id
            LEFT JOIN clients c ON c.id = p.client_id
            ORDER BY t.created_at DESC
            LIMIT 500
        ");
        $stmt->execute();
        $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'tasks' => $tasks]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

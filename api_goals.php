<?php

// API para gerenciar metas personalizadas
header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexão']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        createGoal();
        break;
    case 'update':
        updateGoal();
        break;
    case 'delete':
        deleteGoal();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function createGoal() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['client_id']) || !isset($data['title']) || !isset($data['target_value'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO client_goals (client_id, title, description, target_value, target_date, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, 'active', NOW(), NOW())
        ");
        $stmt->execute([
            $data['client_id'],
            $data['title'],
            $data['description'] ?? null,
            $data['target_value'],
            $data['target_date'] ?? null
        ]);
        
        $goalId = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => 'Meta criada com sucesso',
            'goal_id' => $goalId
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao criar meta: ' . $e->getMessage()]);
    }
}

function updateGoal() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['goal_id']) || !isset($data['current_value'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE client_goals 
            SET current_value = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$data['current_value'], $data['goal_id']]);
        
        echo json_encode(['success' => true, 'message' => 'Meta atualizada']);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar meta']);
    }
}

function deleteGoal() {
    global $pdo;
    
    $goalId = $_GET['id'] ?? null;
    
    if (!$goalId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID da meta não informado']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM client_goals WHERE id = ?");
        $stmt->execute([$goalId]);
        
        echo json_encode(['success' => true, 'message' => 'Meta excluída']);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao excluir meta']);
    }
}
?>

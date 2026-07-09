<?php

// API para gerenciar contatos adicionais dos clientes
header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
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
        createContact();
        break;
    case 'delete':
        deleteContact();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function createContact() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['client_id']) || !isset($data['name']) || !isset($data['phone'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO client_contacts (client_id, name, phone, email, role, is_primary, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $data['client_id'],
            $data['name'],
            $data['phone'],
            $data['email'] ?? null,
            $data['role'] ?? null,
            $data['is_primary'] ?? 0
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Contato adicionado']);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao adicionar contato']);
    }
}

function deleteContact() {
    global $pdo;
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID não informado']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM client_contacts WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Contato excluído']);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao excluir contato']);
    }
}
?>

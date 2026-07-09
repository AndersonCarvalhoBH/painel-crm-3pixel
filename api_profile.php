<?php

// API para gerenciar perfil do cliente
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
    case 'change_password':
        changePassword();
        break;
    case 'get_details':
        getDetails();
        break;
    case 'update_details':
        updateDetails();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function getDetails() {
    global $pdo;
    try {
        // Fetch User and Client Data
        $stmt = $pdo->prepare("
            SELECT 
                u.name as user_name, 
                u.email as user_email,
                c.id as client_id,
                c.name as client_name,
                c.email as client_email,
                c.phone as client_phone,
                c.cpf_cnpj as client_document,
                c.address as address,
                c.address_number,
                c.complement,
                c.neighborhood,
                c.city as city,
                c.state as state,
                c.postal_code as zip,
                m.name as manager_name,
                m.email as manager_email,
                m.phone as manager_phone,
                m.whatsapp as manager_whatsapp,
                m.avatar_url as manager_avatar
            FROM users u
            LEFT JOIN clients c ON c.user_id = u.id
            LEFT JOIN users m ON c.manager_id = m.id
            WHERE u.id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($data) {
            echo json_encode(['success' => true, 'profile' => $data]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Perfil não encontrado']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao buscar perfil: ' . $e->getMessage()]);
    }
}

function updateDetails() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        $pdo->beginTransaction();

        // Update User (Name only, email usually restricted but can be updated if logic allows)
        if (!empty($data['user_name'])) {
            $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->execute([$data['user_name'], $_SESSION['user_id']]);
        }

        // Update Client
        if (!empty($data['client_id'])) {
            $fields = [];
            $params = [];
            
            if (isset($data['client_phone'])) { $fields[] = "phone = ?"; $params[] = $data['client_phone']; }
            if (isset($data['client_address'])) { $fields[] = "address = ?"; $params[] = $data['client_address']; }
            if (isset($data['client_address_number'])) { $fields[] = "address_number = ?"; $params[] = $data['client_address_number']; }
            if (isset($data['client_complement'])) { $fields[] = "complement = ?"; $params[] = $data['client_complement']; }
            if (isset($data['client_neighborhood'])) { $fields[] = "neighborhood = ?"; $params[] = $data['client_neighborhood']; }
            if (isset($data['client_city'])) { $fields[] = "city = ?"; $params[] = $data['client_city']; }
            if (isset($data['client_state'])) { $fields[] = "state = ?"; $params[] = $data['client_state']; }
            if (isset($data['client_zip'])) { $fields[] = "postal_code = ?"; $params[] = $data['client_zip']; }
            // Note: Document and Email usually read-only or require special validation
            
            if (!empty($fields)) {
                $params[] = $data['client_id']; // Add ID for WHERE clause
                $sql = "UPDATE clients SET " . implode(', ', $fields) . " WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }
        }
        
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Perfil atualizado com sucesso']);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar perfil']);
    }
}

function changePassword() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['current_password']) || !isset($data['new_password'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }
    
    try {
        // Verificar senha atual
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!password_verify($data['current_password'], $user['password'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Senha atual incorreta']);
            exit;
        }
        
        // Validar nova senha
        if (strlen($data['new_password']) < 6) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'A nova senha deve ter no mínimo 6 caracteres']);
            exit;
        }
        
        // Atualizar senha
        $hashedPassword = password_hash($data['new_password'], PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("
            UPDATE users 
            SET password = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$hashedPassword, $_SESSION['user_id']]);
        
        echo json_encode(['success' => true, 'message' => 'Senha alterada com sucesso']);
        exit;
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao alterar senha']);
        exit;
    }
}
?>

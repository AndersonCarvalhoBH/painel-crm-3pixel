<?php
// API usuarios internos - Versão limpa sem outputs antes do JSON
ob_start(); // Capturar qualquer output indesejado

session_start();

// Limpar qualquer output buffer anterior
ob_clean();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexão com o banco']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        listUsers();
        break;
    case 'create':
        createUser();
        break;
    case 'update':
        updateUser();
        break;
    case 'toggle_status':
        toggleStatus();
        break;
    case 'reset_password':
        resetPassword();
        break;
    case 'delete':
        deleteUser();
        break;
    case 'list_types':
        listTypes();
        break;
    case 'save_type':
        saveType();
        break;
    case 'delete_type':
        deleteType();
        break;
    case 'upload_avatar':
        uploadAvatar();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function jsonInput() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $data = $_POST;
    }
    return $data;
}

function listUsers() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT 
                u.id, 
                u.name, 
                u.email, 
                u.signature_html, 
                u.role, 
                u.status, 
                u.user_type_id, 
                u.created_at, 
                u.updated_at,
                t.name as type_name, 
                t.slug as type_slug,
                c.id as client_id, 
                c.name as client_name
            FROM users u
            LEFT JOIN user_types t ON t.id = u.user_type_id
            LEFT JOIN clients c ON c.user_id = u.id
            ORDER BY u.created_at DESC
        ");
        
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Garantir que retorna array mesmo vazio
        if (!$rows) {
            $rows = [];
        }
        
        echo json_encode([
            'success' => true, 
            'users' => $rows,
            'total' => count($rows)
        ], JSON_UNESCAPED_UNICODE);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false, 
            'message' => 'Erro ao listar usuários: ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }
}

function createUser() {
    global $pdo;
    $data = jsonInput();
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $role = $data['role'] ?? 'client';
    $userTypeId = !empty($data['user_type_id']) ? (int)$data['user_type_id'] : null;
    $status = !empty($data['status']) ? $data['status'] : 'active';
    $signatureHtml = $data['signature_html'] ?? null;

    if ($name === '' || $email === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nome e email são obrigatórios']);
        return;
    }

    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email já cadastrado']);
            return;
        }

        $hashedPassword = !empty($password) ? password_hash($password, PASSWORD_DEFAULT) : null;
        
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, user_type_id, status, signature_html, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$name, $email, $hashedPassword, $role, $userTypeId, $status, $signatureHtml]);
        
        $userId = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Usuário criado com sucesso',
            'user_id' => $userId
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao criar usuário: ' . $e->getMessage()]);
    }
}

function updateUser() {
    global $pdo;
    $data = jsonInput();
    $userId = (int)($data['id'] ?? 0);
    
    if (!$userId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do usuário não fornecido']);
        return;
    }

    try {
        $fields = [];
        $values = [];
        
        if (isset($data['name'])) {
            $fields[] = "name = ?";
            $values[] = trim($data['name']);
        }
        if (isset($data['email'])) {
            $fields[] = "email = ?";
            $values[] = trim($data['email']);
        }
        if (isset($data['role'])) {
            $fields[] = "role = ?";
            $values[] = $data['role'];
        }
        if (isset($data['user_type_id'])) {
            $fields[] = "user_type_id = ?";
            $values[] = $data['user_type_id'] ?: null;
        }
        if (isset($data['status'])) {
            $fields[] = "status = ?";
            $values[] = $data['status'];
        }
        if (isset($data['signature_html'])) {
            $fields[] = "signature_html = ?";
            $values[] = $data['signature_html'];
        }
        if (!empty($data['password'])) {
            $fields[] = "password = ?";
            $values[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        
        if (empty($fields)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nenhum campo para atualizar']);
            return;
        }
        
        $fields[] = "updated_at = NOW()";
        $values[] = $userId;
        
        $sql = "UPDATE users SET " . implode(", ", $fields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
        echo json_encode(['success' => true, 'message' => 'Usuário atualizado com sucesso']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar usuário: ' . $e->getMessage()]);
    }
}

function toggleStatus() {
    global $pdo;
    $data = jsonInput();
    $userId = (int)($data['id'] ?? 0);
    
    if (!$userId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID não fornecido']);
        return;
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active'), updated_at = NOW() WHERE id = ?");
        $stmt->execute([$userId]);
        
        echo json_encode(['success' => true, 'message' => 'Status atualizado']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
}

function resetPassword() {
    global $pdo;
    $data = jsonInput();
    $userId = (int)($data['id'] ?? 0);
    $newPassword = $data['password'] ?? '';
    
    if (!$userId || empty($newPassword)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }

    try {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$hashedPassword, $userId]);
        
        echo json_encode(['success' => true, 'message' => 'Senha redefinida']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
}

function deleteUser() {
    global $pdo;
    $data = jsonInput();
    $userId = (int)($data['id'] ?? 0);
    
    if (!$userId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID não fornecido']);
        return;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        
        echo json_encode(['success' => true, 'message' => 'Usuário excluído']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
}

function listTypes() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT id, name, slug, description, permissions_json, is_active FROM user_types ORDER BY name");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'types' => $rows]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
}

function saveType() {
    global $pdo;
    $data = jsonInput();
    
    try {
        if (!empty($data['id'])) {
            // Update
            $stmt = $pdo->prepare("UPDATE user_types SET name = ?, slug = ?, description = ?, permissions_json = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([
                $data['name'],
                $data['slug'],
                $data['description'] ?? '',
                $data['permissions_json'] ?? '{}',
                $data['is_active'] ?? 1,
                $data['id']
            ]);
            $message = 'Tipo atualizado';
        } else {
            // Insert
            $stmt = $pdo->prepare("INSERT INTO user_types (name, slug, description, permissions_json, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt->execute([
                $data['name'],
                $data['slug'],
                $data['description'] ?? '',
                $data['permissions_json'] ?? '{}',
                $data['is_active'] ?? 1
            ]);
            $message = 'Tipo criado';
        }
        
        echo json_encode(['success' => true, 'message' => $message]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
}

function deleteType() {
    global $pdo;
    $data = jsonInput();
    $typeId = (int)($data['id'] ?? 0);
    
    if (!$typeId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID não fornecido']);
        return;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM user_types WHERE id = ?");
        $stmt->execute([$typeId]);
        
        echo json_encode(['success' => true, 'message' => 'Tipo excluído']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
}

function uploadAvatar() {
    global $pdo;
    $userId = $_POST['user_id'] ?? null;
    
    if (!$userId || empty($_FILES['avatar'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }
    
    try {
        $file = $_FILES['avatar'];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Erro no upload');
        }
        
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception('Arquivo muito grande (máx 2MB)');
        }
        
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        
        if (!in_array($mime, $allowed)) {
            throw new Exception('Formato não permitido');
        }
        
        $uploadDir = __DIR__ . '/uploads/users';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'user_' . $userId . '_' . time() . '.' . $ext;
        $filepath = $uploadDir . '/' . $filename;
        
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception('Falha ao salvar arquivo');
        }
        
        $relativePath = '/uploads/users/' . $filename;
        
        echo json_encode([
            'success' => true, 
            'message' => 'Avatar enviado com sucesso',
            'path' => $relativePath
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>

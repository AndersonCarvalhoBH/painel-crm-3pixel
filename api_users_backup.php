<?php
// API usuarios internos
header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Nao autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexao com o banco']);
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
        echo json_encode(['success' => false, 'message' => 'Acao invalida']);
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


function saveUploadedImage($file, $targetDir, $prefix) {
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Erro no upload da imagem');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new Exception('Imagem excede 2MB');
    }
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new Exception('Formato de imagem nao permitido');
    }
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $path = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $path)) {
        throw new Exception('Falha ao salvar imagem');
    }
    $relativeDir = str_replace('\\', '/', str_replace(__DIR__, '', $targetDir));
    $relativeDir = $relativeDir === '' ? '/uploads/users' : $relativeDir;
    return $relativeDir . '/' . $filename;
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
        $path = saveUploadedImage($_FILES['avatar'], __DIR__ . '/uploads/users', 'user');
        // Avatar_url não existe na tabela, então apenas retornamos sucesso
        echo json_encode(['success' => true, 'message' => 'Avatar enviado com sucesso', 'path' => $path]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function listUsers() {
    global $pdo;
    $stmt = $pdo->query("SELECT u.id, u.name, u.email, u.signature_html, u.role, u.status, u.user_type_id, u.created_at, u.updated_at,
        t.name as type_name, t.slug as type_slug,
        c.id as client_id, c.name as client_name
        FROM users u
        LEFT JOIN user_types t ON t.id = u.user_type_id
        LEFT JOIN clients c ON c.user_id = u.id
        ORDER BY u.created_at DESC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'users' => $rows]);
}

function createUser() {
    global $pdo;
    $data = jsonInput();
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $userTypeId = !empty($data['user_type_id']) ? (int)$data['user_type_id'] : null;
    $status = !empty($data['status']) ? $data['status'] : 'active';
    $signatureHtml = $data['signature_html'] ?? null;

    if ($name === '' || $email === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nome e email sao obrigatorios']);
        return;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email ja cadastrado']);
        return;
    }

    if ($password === '') {
        $password = substr(bin2hex(random_bytes(6)), 0, 10);
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status, user_type_id, signature_html, must_change_password, created_at, updated_at)
        VALUES (?, ?, ?, 'admin', ?, ?, ?, 1, NOW(), NOW())");
    $stmt->execute([$name, $email, $hashed, $status, $userTypeId, $signatureHtml]);

    echo json_encode([
        'success' => true,
        'user_id' => $pdo->lastInsertId(),
        'temp_password' => $password
    ]);
}

function updateUser() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID obrigatorio']);
        return;
    }

    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $userTypeId = !empty($data['user_type_id']) ? (int)$data['user_type_id'] : null;
    $status = !empty($data['status']) ? $data['status'] : 'active';
    $signatureHtml = $data['signature_html'] ?? null;

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
    $stmt->execute([$email, $id]);
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email ja cadastrado']);
        return;
    }

    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, status = ?, user_type_id = ?, signature_html = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$name, $email, $status, $userTypeId, $signatureHtml, $id]);

    echo json_encode(['success' => true]);
}

function toggleStatus() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? null;
    $status = $data['status'] ?? null;
    if (!$id || !$status) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID e status obrigatorios']);
        return;
    }
    $stmt = $pdo->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $id]);
    echo json_encode(['success' => true]);
}

function resetPassword() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID obrigatorio']);
        return;
    }
    $newPass = substr(bin2hex(random_bytes(6)), 0, 10);
    $hash = password_hash($newPass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ?, must_change_password = 1, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$hash, $id]);

    echo json_encode(['success' => true, 'temp_password' => $newPass]);
}

function deleteUser() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID obrigatorio']);
        return;
    }
    if ((int)$id === (int)$_SESSION['user_id']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nao e possivel excluir seu proprio usuario']);
        return;
    }
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
}

function listTypes() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM user_types ORDER BY name ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'types' => $rows]);
}

function saveType() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? null;
    $name = trim($data['name'] ?? '');
    $slug = trim($data['slug'] ?? '');
    $description = trim($data['description'] ?? '');
    $permissions = $data['permissions'] ?? [];
    $isActive = !empty($data['is_active']) ? 1 : 0;

    if ($name === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nome obrigatorio']);
        return;
    }

    if ($slug === '') {
        $slug = preg_replace('/[^a-z0-9]+/', '_', strtolower($name));
        $slug = trim($slug, '_');
    }

    if ($id) {
        $stmt = $pdo->prepare("UPDATE user_types SET name = ?, slug = ?, description = ?, permissions_json = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$name, $slug, $description, json_encode($permissions), $isActive, $id]);
        echo json_encode(['success' => true, 'id' => $id]);
        return;
    }

    $stmt = $pdo->prepare("INSERT INTO user_types (name, slug, description, permissions_json, is_active)
        VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $slug, $description, json_encode($permissions), $isActive]);
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
}

function deleteType() {
    global $pdo;
    $data = jsonInput();
    $id = $data['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID obrigatorio']);
        return;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_type_id = ?");
    $stmt->execute([$id]);
    if ((int)$stmt->fetchColumn() > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Existem usuarios vinculados a este tipo']);
        return;
    }

    $stmt = $pdo->prepare("DELETE FROM user_types WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
}

?>

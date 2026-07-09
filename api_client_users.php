<?php
header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Nao autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

function columnExists(PDO $pdo, $table, $column) {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return false;
    }
    $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '{$column}'");
    if (!$stmt) {
        return false;
    }
    return (bool) $stmt->fetchColumn();
}

try {
    $pdo = Database::getInstance()->getConnection();
    $hasAvatarColumn = columnExists($pdo, 'client_users', 'avatar_url');
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexao com o banco']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        listarUsuarios();
        break;
    case 'create':
        criarUsuario();
        break;
    case 'update':
        atualizarUsuario();
        break;
    case 'delete':
        excluirUsuario();
        break;
    case 'reset_password':
        resetarSenha();
        break;
    case 'toggle_status':
        alternarStatus();
        break;
    case 'update_avatar':
        atualizarAvatar();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acao invalida']);
        break;
}

function listarUsuarios() {
    global $pdo, $hasAvatarColumn;

    $clientId = $_GET['client_id'] ?? null;
    if (!$clientId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do cliente nao informado']);
        return;
    }

    try {
        $selectColumns = "id, name, email, phone, mobile_phone, role, is_primary, is_active, last_login, created_at";
        if ($hasAvatarColumn) {
            $selectColumns .= ", avatar_url";
        }
        $stmt = $pdo->prepare("
            SELECT {$selectColumns}
            FROM client_users
            WHERE client_id = ?
            ORDER BY is_primary DESC, name ASC
        ");
        $stmt->execute([$clientId]);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'users' => $users]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao listar usuarios: ' . $e->getMessage()]);
    }
}

function criarUsuario() {
    global $pdo, $hasAvatarColumn;

    $isMultipart = !empty($_FILES) || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'multipart/form-data') !== false);
    if ($isMultipart) {
        $data = $_POST;
    } else {
        $data = json_decode(file_get_contents('php://input'), true);
    }

    if (!$data || !isset($data['client_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }

    $required = ['name', 'email', 'role'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Campo obrigatorio: $field"]);
            return;
        }
    }

    try {
        $stmt = $pdo->prepare("SELECT id FROM client_users WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'E-mail ja cadastrado']);
            return;
        }

        $avatarUrl = null;
        if ($hasAvatarColumn && isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $avatarUrl = saveUploadedImage($_FILES['avatar'], __DIR__ . '/uploads/users', 'user');
        }

        $defaultPassword = bin2hex(random_bytes(4));
        $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);

        if ($hasAvatarColumn) {
            $stmt = $pdo->prepare("
                INSERT INTO client_users (
                    client_id, name, email, phone, mobile_phone, avatar_url, password,
                    role, is_primary, is_active, must_change_password,
                    created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 1, 1, NOW(), NOW())
            ");

            $stmt->execute([
                $data['client_id'],
                $data['name'],
                $data['email'],
                $data['phone'] ?? null,
                $data['mobile_phone'] ?? null,
                $avatarUrl,
                $hashedPassword,
                $data['role']
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO client_users (
                    client_id, name, email, phone, mobile_phone, password,
                    role, is_primary, is_active, must_change_password,
                    created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1, 1, NOW(), NOW())
            ");

            $stmt->execute([
                $data['client_id'],
                $data['name'],
                $data['email'],
                $data['phone'] ?? null,
                $data['mobile_phone'] ?? null,
                $hashedPassword,
                $data['role']
            ]);
        }

        $userId = $pdo->lastInsertId();

        echo json_encode([
            'success' => true,
            'message' => 'Usuario criado com sucesso',
            'user_id' => $userId,
            'default_password' => $defaultPassword,
            'avatar_url' => $avatarUrl
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao criar usuario: ' . $e->getMessage()]);
    }
}

function atualizarUsuario() {
    global $pdo;

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do usuario nao informado']);
        return;
    }

    try {
        $stmt = $pdo->prepare("
            UPDATE client_users
            SET name = ?, email = ?, phone = ?, mobile_phone = ?, role = ?,
                is_active = ?, updated_at = NOW()
            WHERE id = ?
        ");

        $stmt->execute([
            $data['name'],
            $data['email'],
            $data['phone'] ?? null,
            $data['mobile_phone'] ?? null,
            $data['role'],
            $data['is_active'] ?? 1,
            $data['id']
        ]);

        echo json_encode(['success' => true, 'message' => 'Usuario atualizado com sucesso']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar usuario: ' . $e->getMessage()]);
    }
}

function excluirUsuario() {
    global $pdo;

    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do usuario nao informado']);
        return;
    }

    try {
        $stmt = $pdo->prepare("SELECT is_primary FROM client_users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && $user['is_primary']) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nao e possivel excluir o usuario principal']);
            return;
        }

        $stmt = $pdo->prepare("DELETE FROM client_users WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Usuario excluido com sucesso']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao excluir usuario: ' . $e->getMessage()]);
    }
}

function resetarSenha() {
    global $pdo;

    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? ($_GET['id'] ?? null);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do usuario nao informado']);
        return;
    }

    try {
        $newPassword = bin2hex(random_bytes(4));
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            UPDATE client_users
            SET password = ?, must_change_password = 1, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$hashedPassword, $id]);

        echo json_encode([
            'success' => true,
            'message' => 'Senha resetada com sucesso',
            'new_password' => $newPassword
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao resetar senha: ' . $e->getMessage()]);
    }
}

function alternarStatus() {
    global $pdo;

    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? ($_GET['id'] ?? null);
    $isActive = $data['is_active'] ?? null;

    if (!$id || $isActive === null) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
        return;
    }

    try {
        $stmt = $pdo->prepare("
            UPDATE client_users
            SET is_active = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([(int)$isActive, $id]);

        echo json_encode(['success' => true, 'message' => 'Status atualizado com sucesso']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar status: ' . $e->getMessage()]);
    }
}

function atualizarAvatar() {
    global $pdo, $hasAvatarColumn;

    if (!$hasAvatarColumn) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Coluna avatar_url nao existe']);
        return;
    }

    $id = $_POST['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do usuario nao informado']);
        return;
    }

    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] === UPLOAD_ERR_NO_FILE) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Arquivo de imagem nao enviado']);
        return;
    }

    try {
        $avatarUrl = saveUploadedImage($_FILES['avatar'], __DIR__ . '/uploads/users', 'user');

        $stmt = $pdo->prepare("UPDATE client_users SET avatar_url = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$avatarUrl, $id]);

        echo json_encode([
            'success' => true,
            'message' => 'Foto atualizada',
            'avatar_url' => $avatarUrl
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar foto: ' . $e->getMessage()]);
    }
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
    $relativeDir = $relativeDir === '' ? '/uploads' : $relativeDir;
    return $relativeDir . '/' . $filename;
}
?>

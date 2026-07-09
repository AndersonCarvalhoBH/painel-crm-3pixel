<?php
// api_upload.php - Handle file uploads
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

$uploadDir = __DIR__ . '/uploads/tasks/';

// Create directory if not exists
if (!file_exists($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        echo json_encode(['success' => false, 'message' => 'Falha ao criar diretório de upload']);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    
    // Validations
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Erro no upload: ' . $file['error']]);
        exit;
    }
    
    // Max size 10MB
    if ($file['size'] > 10 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Arquivo muito grande (Max 10MB)']);
        exit;
    }
    
    // Allowed types
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip', 'rar'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Tipo de arquivo não permitido']);
        exit;
    }
    
    // Unique name
    $filename = uniqid('task_') . '_' . time() . '.' . $ext;
    $targetPath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Return relative path
        $url = 'uploads/tasks/' . $filename;
        echo json_encode([
            'success' => true, 
            'url' => $url, 
            'name' => $file['name'],
            'message' => 'Upload realizado'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Falha ao mover arquivo']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Nenhum arquivo enviado']);
?>

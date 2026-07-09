<?php
header('Content-Type: application/json; charset=UTF-8');
session_start();

if (!isset($_SESSION['user_id']) || (($_SESSION['role'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

$projectId = (int)($_POST['project_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($projectId <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de projeto inválido']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();

    if ($action === 'update_visible_tabs') {
        $tabsJson = $_POST['tabs'] ?? '[]';
        
        // Validar se é JSON válido
        $decoded = json_decode($tabsJson);
        if ($decoded === null) {
            throw new Exception("Dados inválidos de tabs");
        }
        
        // Atualizar
        $stmt = $pdo->prepare("UPDATE projects SET visible_tabs = :tabs WHERE id = :id");
        $stmt->execute([
            'tabs' => $tabsJson,
            'id' => $projectId
        ]);
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'Ação desconhecida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

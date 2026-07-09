<?php
// API para Gerenciamento de Templates de Documentos (Contratos e Propostas)
session_start();
header('Content-Type: application/json; charset=utf-8');

// Autenticação básica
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

    // 1. Listar Templates
    if ($action === 'list' && $method === 'GET') {
        $type = $_GET['type'] ?? ''; // CONTRACT ou PROPOSAL (opcional)
        $sql = "SELECT id, type, name, description, is_active FROM document_templates";
        $params = [];
        
        if ($type) {
            $sql .= " WHERE type = ?";
            $params[] = strtoupper($type);
        }
        
        $sql .= " ORDER BY type, name";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'templates' => $templates]);
        exit;
    }

    // 2. Obter Template Único (com conteúdo completo)
    if ($action === 'get' && $method === 'GET') {
        $id = $_GET['id'] ?? 0;
        if (!$id) throw new Exception("ID inválido");

        $stmt = $pdo->prepare("SELECT * FROM document_templates WHERE id = ?");
        $stmt->execute([$id]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$template) throw new Exception("Template não encontrado");

        echo json_encode(['success' => true, 'template' => $template]);
        exit;
    }

    // 3. Salvar Template (Criar ou Editar)
    if ($action === 'save' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $id = $input['id'] ?? null;
        $type = strtoupper($input['type'] ?? 'CONTRACT');
        $name = trim($input['name'] ?? '');
        $content = $input['content'] ?? ''; // HTML do editor
        $description = $input['description'] ?? '';
        
        if (!$name) throw new Exception("Nome é obrigatório");
        if (!in_array($type, ['CONTRACT', 'PROPOSAL', 'CHECKLIST'])) throw new Exception("Tipo inválido");

        if ($id) {
            // Update
            $sql = "UPDATE document_templates SET name=?, content=?, description=?, type=?, is_active=1, updated_at=NOW() WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $content, $description, $type, $id]);
            $msg = "Template atualizado com sucesso";
        } else {
            // Insert
            $sql = "INSERT INTO document_templates (type, name, content, description, is_active) VALUES (?, ?, ?, ?, 1)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$type, $name, $content, $description]);
            $id = $pdo->lastInsertId();
            $msg = "Template criado com sucesso";
        }

        echo json_encode(['success' => true, 'message' => $msg, 'id' => $id]);
        exit;
    }

    // 4. Excluir Template
    if ($action === 'delete' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? 0;
        
        if (!$id) throw new Exception("ID obrigatório");

        $stmt = $pdo->prepare("DELETE FROM document_templates WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Template removido']);
        exit;
    }

    throw new Exception("Ação inválida");

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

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
    
    // Verificar permissões (apenas usuários internos podem gerenciar templates)
    $userRole = $_SESSION['role'] ?? 'client';
    $allowedRoles = ['admin', 'atendimento', 'vendedor'];
    
    if (!in_array($userRole, $allowedRoles)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acesso negado. Apenas usuários internos podem gerenciar templates.']);
        exit;
    }

    // Listar templates
    if ($action === 'list' && $method === 'GET') {
        $activeOnly = isset($_GET['active_only']) && $_GET['active_only'] === 'true';
        
        $sql = "
            SELECT t.*, 
                   COUNT(f.id) as field_count,
                   (SELECT COUNT(*) FROM briefings WHERE template_id = t.id) as usage_count
            FROM briefing_templates t
            LEFT JOIN briefing_template_fields f ON f.template_id = t.id
        ";
        
        if ($activeOnly) {
            $sql .= " WHERE t.is_active = 1";
        }
        
        $sql .= " GROUP BY t.id ORDER BY t.title ASC";
        
        $stmt = $pdo->query($sql);
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'templates' => $templates]);
        exit;
    }

    // Obter template específico com campos
    if ($action === 'get' && $method === 'GET') {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            throw new Exception('ID do template não fornecido');
        }
        
        // Buscar template
        $stmt = $pdo->prepare("SELECT * FROM briefing_templates WHERE id = ?");
        $stmt->execute([$id]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$template) {
            throw new Exception('Template não encontrado');
        }
        
        // Buscar campos
        $stmt = $pdo->prepare("
            SELECT * FROM briefing_template_fields 
            WHERE template_id = ? 
            ORDER BY order_index ASC
        ");
        $stmt->execute([$id]);
        $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Decodificar JSON options
        foreach ($fields as &$field) {
            if ($field['options']) {
                $field['options'] = json_decode($field['options'], true);
            }
        }
        
        $template['fields'] = $fields;
        
        echo json_encode(['success' => true, 'template' => $template]);
        exit;
    }

    // Criar template
    if ($action === 'create' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['name']) || empty($data['slug'])) {
            throw new Exception('Nome e slug são obrigatórios');
        }
        
        // Verificar se slug já existe
        $stmt = $pdo->prepare("SELECT id FROM briefing_templates WHERE slug = ?");
        $stmt->execute([$data['slug']]);
        if ($stmt->fetch()) {
            throw new Exception('Slug já existe. Escolha outro identificador.');
        }
        
        $pdo->beginTransaction();
        
        try {
            // Inserir template
            $stmt = $pdo->prepare("
                INSERT INTO briefing_templates (title, slug, description, is_active, structure_json)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            // Garantir que structure_json seja um JSON válido
            $structureJson = !empty($data['fields']) ? json_encode($data['fields']) : '[]';

            $stmt->execute([
                $data['name'],
                $data['slug'],
                $data['description'] ?? null,
                $data['is_active'] ?? true,
                $structureJson
            ]);
            
            $templateId = $pdo->lastInsertId();
            
            // Inserir campos se fornecidos
            if (!empty($data['fields']) && is_array($data['fields'])) {
                $stmt = $pdo->prepare("
                    INSERT INTO briefing_template_fields 
                    (template_id, field_key, label, type, required, placeholder, options, order_index)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                foreach ($data['fields'] as $index => $field) {
                    $options = null;
                    if (!empty($field['options'])) {
                        $options = is_string($field['options']) ? $field['options'] : json_encode($field['options']);
                    }
                    
                    $stmt->execute([
                        $templateId,
                        $field['field_key'],
                        $field['label'],
                        $field['type'],
                        $field['required'] ?? false,
                        $field['placeholder'] ?? null,
                        $options,
                        $field['order_index'] ?? $index
                    ]);
                }
            }
            
            $pdo->commit();
            
            echo json_encode([
                'success' => true, 
                'template_id' => $templateId,
                'message' => 'Template criado com sucesso'
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
        exit;
    }

    // Atualizar template
    if ($action === 'update' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id'])) {
            throw new Exception('ID do template não fornecido');
        }
        
        $pdo->beginTransaction();
        
        try {
            // Atualizar template
            $stmt = $pdo->prepare("
                UPDATE briefing_templates 
                SET title = ?, slug = ?, description = ?, is_active = ?, structure_json = ?
                WHERE id = ?
            ");
            
            // Garantir que structure_json seja um JSON válido
            $structureJson = !empty($data['fields']) ? json_encode($data['fields']) : '[]';

            $stmt->execute([
                $data['name'],
                $data['slug'],
                $data['description'] ?? null,
                $data['is_active'] ?? true,
                $structureJson,
                $data['id']
            ]);
            
            // Se campos foram fornecidos, atualizar
            if (isset($data['fields']) && is_array($data['fields'])) {
                // Remover campos antigos
                $stmt = $pdo->prepare("DELETE FROM briefing_template_fields WHERE template_id = ?");
                $stmt->execute([$data['id']]);
                
                // Inserir novos campos
                $stmt = $pdo->prepare("
                    INSERT INTO briefing_template_fields 
                    (template_id, field_key, label, type, required, placeholder, options, order_index)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                foreach ($data['fields'] as $index => $field) {
                    $options = null;
                    if (!empty($field['options'])) {
                        $options = is_string($field['options']) ? $field['options'] : json_encode($field['options']);
                    }
                    
                    $stmt->execute([
                        $data['id'],
                        $field['field_key'],
                        $field['label'],
                        $field['type'],
                        $field['required'] ?? false,
                        $field['placeholder'] ?? null,
                        $options,
                        $field['order_index'] ?? $index
                    ]);
                }
            }
            
            $pdo->commit();
            
            echo json_encode(['success' => true, 'message' => 'Template atualizado com sucesso']);
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
        exit;
    }

    // Alternar status do template
    if ($action === 'toggle_status' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("UPDATE briefing_templates SET is_active = ? WHERE id = ?");
        $stmt->execute([$data['is_active'], $data['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Status atualizado']);
        exit;
    }

    // Deletar template
    if ($action === 'delete' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $force = $data['force'] ?? false;
        
        if (!$force) {
            // Verificar se há briefings usando este template (tabela briefings antiga/geral)
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM briefings WHERE template_id = ?");
            $stmt->execute([$data['id']]);
            $count = $stmt->fetchColumn();
            
            // Verificar se há briefings de clientes usando este template (tabela client_briefings)
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM client_briefings WHERE template_id = ?");
            $stmt->execute([$data['id']]);
            $countClient = $stmt->fetchColumn();
            
            if ($count > 0 || $countClient > 0) {
                 echo json_encode([
                    'success' => false, 
                    'require_force' => true,
                    'message' => "Este template possui vínculos ($count gerais, $countClient de clientes). Deseja excluir tudo permanentemente?"
                 ]);
                 exit;
            }
        }
        
        $pdo->beginTransaction();
        try {
            // Se forçado, deletar dependências
            if ($force) {
                // Deletar respostas de clientes
                $stmt = $pdo->prepare("DELETE FROM client_briefings WHERE template_id = ?");
                $stmt->execute([$data['id']]);

                // Deletar briefings gerais antigos
                $stmt = $pdo->prepare("DELETE FROM briefings WHERE template_id = ?");
                $stmt->execute([$data['id']]);
            }

            // Deletar campos (caso não tenha cascade)
            $stmt = $pdo->prepare("DELETE FROM briefing_template_fields WHERE template_id = ?");
            $stmt->execute([$data['id']]);

            // Deletar template
            $stmt = $pdo->prepare("DELETE FROM briefing_templates WHERE id = ?");
            $stmt->execute([$data['id']]);
            
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Template excluído com sucesso']);
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() == '23000') {
                 throw new Exception("Erro de integridade: Ainda existem registros vinculados. (" . $e->getMessage() . ")");
            }
            throw $e;
        }
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

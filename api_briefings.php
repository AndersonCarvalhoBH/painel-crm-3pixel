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
    $userRole = $_SESSION['role'] ?? 'client';

    // Listar briefings de um projeto
    if ($action === 'list' && $method === 'GET') {
        $projectId = (int)($_GET['project_id'] ?? 0);
        
        if (!$projectId) {
            throw new Exception('ID do projeto não fornecido');
        }
        
        // Verificar acesso ao projeto
        if ($userRole === 'client') {
            $stmt = $pdo->prepare("SELECT client_id FROM projects WHERE id = ?");
            $stmt->execute([$projectId]);
            $project = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$project) {
                throw new Exception('Projeto não encontrado');
            }
            
            // Verificar se o cliente tem acesso a este projeto
            $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = ? AND user_id = ?");
            $stmt->execute([$project['client_id'], $userId]);
            if (!$stmt->fetch()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
        }
        
        $stmt = $pdo->prepare("
            SELECT b.*, 
                   t.title as template_name,
                   t.slug as template_slug,
                   u.name as created_by_name
            FROM briefings b
            LEFT JOIN briefing_templates t ON t.id = b.template_id
            LEFT JOIN users u ON u.id = b.created_by_user_id
            WHERE b.project_id = ?
            ORDER BY b.created_at DESC
        ");
        $stmt->execute([$projectId]);
        $briefings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Decodificar template_snapshot
        foreach ($briefings as &$briefing) {
            $briefing['template_snapshot'] = json_decode($briefing['template_snapshot'], true);
        }
        
        echo json_encode(['success' => true, 'briefings' => $briefings]);
        exit;
    }

    // Obter briefing específico com respostas
    if ($action === 'get' && $method === 'GET') {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            throw new Exception('ID do briefing não fornecido');
        }
        
        // Buscar briefing
        $stmt = $pdo->prepare("
            SELECT b.*, 
                   t.title as template_name,
                   u.name as created_by_name,
                   p.name as project_name
            FROM briefings b
            LEFT JOIN briefing_templates t ON t.id = b.template_id
            LEFT JOIN users u ON u.id = b.created_by_user_id
            LEFT JOIN projects p ON p.id = b.project_id
            WHERE b.id = ?
        ");
        $stmt->execute([$id]);
        $briefing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$briefing) {
            throw new Exception('Briefing não encontrado');
        }
        
        // Verificar permissão de acesso
        if ($userRole === 'client') {
            $stmt = $pdo->prepare("
                SELECT c.id FROM clients c
                JOIN projects p ON p.client_id = c.id
                WHERE p.id = ? AND c.user_id = ?
            ");
            $stmt->execute([$briefing['project_id'], $userId]);
            if (!$stmt->fetch()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
        }
        
        // Buscar respostas
        $answersMap = [];
        // CHECK if answers_json exists and is populated
        if (!empty($briefing['answers_json'])) {
            $answersMap = json_decode($briefing['answers_json'], true) ?? [];
        } 
        
        // If answers_json is empty OR we want to merge, check briefing_answers (Optional, prefer json source)
        if (empty($answersMap)) {
            $stmt = $pdo->prepare("SELECT * FROM briefing_answers WHERE briefing_id = ?");
            $stmt->execute([$id]);
            $answers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($answers as $answer) {
                // Decode if likely json (arrays)
                $val = $answer['value'];
                $decoded = json_decode($val, true);
                if (json_last_error() === JSON_ERROR_NONE) $val = $decoded;
                $answersMap[$answer['field_key']] = $val;
            }
        }
        
        $briefing['template_snapshot'] = json_decode($briefing['template_snapshot'], true);
        $briefing['answers'] = $answersMap;
        
        echo json_encode(['success' => true, 'briefing' => $briefing]);
        exit;
    }

    // Criar briefing (apenas usuários internos)
    if ($action === 'create' && $method === 'POST') {
        if ($userRole === 'client') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Clientes não podem criar briefings']);
            exit;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['project_id']) || empty($data['template_id'])) {
            throw new Exception('project_id e template_id são obrigatórios');
        }
        
        // Buscar template com campos
        // Make sure we use briefing_templates table correctly (structure_json vs fields table)
        // api_briefing.php uses structure_json. api_briefings.php usually used briefing_template_fields table?
        // Let's assume structure_json is the source of truth now.
        $stmt = $pdo->prepare("SELECT * FROM briefing_templates WHERE id = ? AND is_active = 1");
        $stmt->execute([$data['template_id']]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$template) {
            throw new Exception('Template não encontrado ou inativo');
        }
        
        // Parse fields from structure_json if available, else fetch from table
        if (!empty($template['structure_json'])) {
            $fields = json_decode($template['structure_json'], true);
        } else {
             // Fallback
             $stmt = $pdo->prepare("SELECT * FROM briefing_template_fields WHERE template_id = ? ORDER BY order_index ASC");
             $stmt->execute([$data['template_id']]);
             $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Criar snapshot
        $snapshot = [
            'template_id' => $template['id'],
            'template_name' => $template['title'] ?? $template['name'], // Handle title/name variations
            'template_slug' => $template['slug'],
            'fields' => $fields
        ];
        
        $pdo->beginTransaction();
        
        try {
            $uniqueToken = bin2hex(random_bytes(32));
            $answersJson = !empty($data['answers']) ? json_encode($data['answers'], JSON_UNESCAPED_UNICODE) : null;
            
            $stmt = $pdo->prepare("
                INSERT INTO briefings (project_id, template_id, created_by_user_id, template_snapshot, status, unique_token, answers_json, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $data['project_id'],
                $data['template_id'],
                $userId,
                json_encode($snapshot),
                $data['status'] ?? 'sent', 
                $uniqueToken,
                $answersJson
            ]);
            
            $briefingId = $pdo->lastInsertId();
            
            // Sync to briefing_answers (Legacy/EAV Support)
            if (!empty($data['answers']) && is_array($data['answers'])) {
                $stmt = $pdo->prepare("INSERT INTO briefing_answers (briefing_id, field_key, value) VALUES (?, ?, ?)");
                foreach ($data['answers'] as $fieldKey => $value) {
                    if ($value !== null && $value !== '') {
                        $valueToStore = is_array($value) ? json_encode($value) : $value;
                        $stmt->execute([$briefingId, $fieldKey, $valueToStore]);
                    }
                }
            }
            
            $pdo->commit();
            
            echo json_encode([
                'success' => true, 
                'briefing_id' => $briefingId,
                'message' => 'Briefing criado com sucesso'
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
        exit;
    }

    // Atualizar briefing (apenas usuários internos)
    if ($action === 'update' && $method === 'POST') {
        if ($userRole === 'client') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Clientes não podem editar briefings']);
            exit;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id'])) {
            throw new Exception('ID do briefing não fornecido');
        }
        
        $pdo->beginTransaction();
        
        try {
            $updateSql = "UPDATE briefings SET status = ?";
            $params = [$data['status'] ?? 'draft'];
            
            if (isset($data['answers'])) {
                $answersJson = !empty($data['answers']) ? json_encode($data['answers'], JSON_UNESCAPED_UNICODE) : null;
                $updateSql .= ", answers_json = ?";
                $params[] = $answersJson;
            }
            
            if (isset($data['template_snapshot'])) {
                $updateSql .= ", template_snapshot = ?";
                $params[] = $data['template_snapshot']; 
            }
            
            $updateSql .= " WHERE id = ?";
            $params[] = $data['id'];

            $stmt = $pdo->prepare($updateSql);
            $stmt->execute($params);
            
            // Atualizar briefing_answers (Legacy/EAV Support)
            if (isset($data['answers'])) {
                $stmt = $pdo->prepare("DELETE FROM briefing_answers WHERE briefing_id = ?");
                $stmt->execute([$data['id']]);
                
                $stmt = $pdo->prepare("INSERT INTO briefing_answers (briefing_id, field_key, value) VALUES (?, ?, ?)");
                foreach ($data['answers'] as $fieldKey => $value) {
                    if ($value !== null && $value !== '') {
                        $valueToStore = is_array($value) ? json_encode($value) : $value;
                        $stmt->execute([$data['id'], $fieldKey, $valueToStore]);
                    }
                }
            }
            
            $pdo->commit();
            
            echo json_encode(['success' => true, 'message' => 'Briefing atualizado com sucesso']);
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        exit;
    }

    // Deletar briefing (apenas usuários internos)
    if ($action === 'delete' && $method === 'POST') {
        if ($userRole === 'client') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Clientes não podem excluir briefings']);
            exit;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("DELETE FROM briefings WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Briefing excluído com sucesso']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

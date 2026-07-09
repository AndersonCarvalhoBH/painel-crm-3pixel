<?php
// API - Departments Management
// Date: 2026-01-31
session_start();
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

// Only admin can manage, clients can only list
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$action = $_GET['action'] ?? '';

try {
    $pdo = Database::getInstance()->getConnection();

    switch ($action) {
        case 'list':
            $stmt = $pdo->query("SELECT * FROM support_departments WHERE is_active = 1 ORDER BY name ASC");
            $depts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'departments' => $depts]);
            break;

        case 'create':
        case 'update':
            if (!$isAdmin) {
                throw new Exception('Acesso negado');
            }
            $data = $_POST;
            $name = trim($data['name'] ?? '');
            $email = trim($data['email'] ?? '');
            $phone = trim($data['phone'] ?? ''); // Optional
            
            if (empty($name) || empty($email)) {
                throw new Exception('Nome e Email são obrigatórios');
            }

            if ($action === 'create') {
                $stmt = $pdo->prepare("INSERT INTO support_departments (name, email, phone, is_active) VALUES (?, ?, ?, 1)");
                $stmt->execute([$name, $email, $phone]);
                echo json_encode(['success' => true, 'message' => 'Departamento criado com sucesso']);
            } else {
                $id = (int)($data['id'] ?? 0);
                if (!$id) throw new Exception('ID inválido');
                
                $stmt = $pdo->prepare("UPDATE support_departments SET name = ?, email = ?, phone = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $id]);
                echo json_encode(['success' => true, 'message' => 'Departamento atualizado com sucesso']);
            }
            break;

        case 'delete':
            if (!$isAdmin) {
                throw new Exception('Acesso negado');
            }
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) throw new Exception('ID inválido');

            // Soft delete
            $stmt = $pdo->prepare("UPDATE support_departments SET is_active = 0 WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Departamento removido com sucesso']);
            break;

        default:
            throw new Exception('Ação inválida');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

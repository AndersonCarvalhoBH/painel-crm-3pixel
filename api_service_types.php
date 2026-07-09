<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection error']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        listServiceTypes();
        break;
    case 'create':
        createServiceType();
        break;
    case 'update':
        updateServiceType();
        break;
    case 'delete':
        deleteServiceType();
        break;
    case 'toggle_status':
        toggleStatus();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function listServiceTypes() {
    global $pdo;
    $onlyActive = $_GET['active'] ?? false;
    
    $sql = "SELECT id, name, description, default_price, active FROM service_types WHERE 1=1";
    if ($onlyActive) {
        $sql .= " AND active = 1";
    }
    $sql .= " ORDER BY name ASC";
    
    $stmt = $pdo->query($sql);
    $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $types]);
}

function createServiceType() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['name'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Name is required']);
        return;
    }
    
    // Handle floating point value
    $price = 0.00;
    if (isset($data['default_price'])) {
        $price = $data['default_price'];
        if (is_string($price)) {
            $price = str_replace(['.', ','], ['', '.'], $price); // Clean R$ format? Input logic handles this.
            // Wait, front sends normalized float usually. Or string with dot.
            // Let's rely on JSON parse or explicit cast
            $price = (float)$price;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO service_types (name, description, default_price, active) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $data['name'],
        $data['description'] ?? null,
        $price,
        isset($data['active']) ? $data['active'] : 1
    ]);
    
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Service type created']);
}

function updateServiceType() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required']);
        return;
    }

    $price = 0.00;
    if (isset($data['default_price'])) {
        $price = (float)$data['default_price'];
    }
    
    $stmt = $pdo->prepare("UPDATE service_types SET name = ?, description = ?, default_price = ?, active = ? WHERE id = ?");
    $stmt->execute([
        $data['name'],
        $data['description'] ?? null,
        $price,
        isset($data['active']) ? $data['active'] : 1,
        $id
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Service type updated']);
}

function deleteServiceType() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    // Check if in use
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE service_type_id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Cannot delete: Type is in use by Leads']);
        return;
    }
    
    $stmt = $pdo->prepare("DELETE FROM service_types WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Service type deleted']);
}

function toggleStatus() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    $stmt = $pdo->prepare("UPDATE service_types SET active = NOT active WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Status toggled']);
}

<?php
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

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$graceDays = isset($data['grace_days']) ? (int)$data['grace_days'] : null;
if ($graceDays === null || $graceDays < 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Valor invalido']);
    exit;
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (\n        setting_key VARCHAR(191) PRIMARY KEY,\n        category VARCHAR(50) NULL,\n        setting_value TEXT NULL,\n        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmt = $pdo->prepare("INSERT INTO app_settings (setting_key, category, setting_value) VALUES (:k, 'billing', :v)\n        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute(['k' => 'billing.grace_days_default', 'v' => (string)$graceDays]);

    echo json_encode(['success' => true, 'message' => 'Configuracao salva']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao salvar: ' . $e->getMessage()]);
}

?>

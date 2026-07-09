<?php
header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Nao autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/whm.php';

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

$baseUrl = trim($data['base_url'] ?? '');
$apiUser = trim($data['api_user'] ?? '');
$apiToken = trim($data['api_token'] ?? '');

if ($baseUrl === '' || $apiUser === '' || $apiToken === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
    exit;
}

// Normalizar base URL
$baseUrl = preg_replace('#/cpsess[^/]+/\?login=1.*$#i', '', $baseUrl);
$baseUrl = preg_replace('#/+$#', '', $baseUrl);

$config = require __DIR__ . '/config/config.php';
$secret = $config['app']['secret'] ?? '';
$tokenToStore = whmEncrypt($apiToken, $secret);

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (\n        `setting_key` VARCHAR(190) PRIMARY KEY,\n        `setting_value` TEXT NULL,\n        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmt = $pdo->prepare("INSERT INTO app_settings (`setting_key`, `setting_value`) VALUES (:k, :v)\n        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

    $settings = [
        'whm.base_url' => $baseUrl,
        'whm.api_user' => $apiUser,
        'whm.api_token' => $tokenToStore
    ];

    foreach ($settings as $key => $value) {
        $stmt->execute(['k' => $key, 'v' => $value]);
    }

    echo json_encode(['success' => true, 'message' => 'Credenciais WHM salvas com sucesso']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao salvar: ' . $e->getMessage()]);
}

?>

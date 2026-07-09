<?php
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$conn = Database::getInstance()->getConnection();

// Function to update or insert a setting
function saveSetting($conn, $key, $value) {
    if ($value === null) return;
    $stmt = $conn->prepare("INSERT INTO app_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()");
    $stmt->execute([$key, $value, $value]);
}

$action = $_GET['action'] ?? 'get';

if ($action === 'get') {
    try {
        $stmt = $conn->query("SELECT setting_key, setting_value FROM app_settings");
        $settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        $defaults = [
            'company_name' => 'Minha Empresa',
            'company_cnpj' => '',
            'company_email' => '',
            'company_phone' => '',
            'company_address' => '',
            'company_city' => '',
            'company_state' => '',
            'company_zip' => '',
            'company_logo' => '',
            'whm_config' => '{"base_url":"","api_user":"","api_token":""}',
            'asaas_api_key' => ''
        ];
        
        $response = array_merge($defaults, $settings);
        echo json_encode(['success' => true, 'settings' => $response]);
    } catch (Exception $e) {
        echo json_encode(['success' => true, 'settings' => []]);
    }
} elseif ($action === 'save') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid method']);
        exit;
    }

    try {
        $conn->beginTransaction();

        $fields = [
            'company_name', 'company_cnpj', 'company_email', 'company_phone', 
            'company_address', 'company_city', 'company_state', 'company_zip',
            'company_website', 'company_footer_text'
        ];

        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                saveSetting($conn, $field, $_POST[$field]);
            }
        }

        if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/company/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileInfo = pathinfo($_FILES['company_logo']['name']);
            $ext = strtolower($fileInfo['extension']);
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'svg', 'webp'])) {
                $fileName = 'logo_' . time() . '.' . $ext;
                $targetPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['company_logo']['tmp_name'], $targetPath)) {
                    $logoUrl = 'uploads/company/' . $fileName;
                    saveSetting($conn, 'company_logo', $logoUrl);
                }
            }
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Configurações salvas com sucesso!']);
    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erro ao salvar: ' . $e->getMessage()]);
    }
} elseif ($action === 'save_whm') {
    // Nova lógica para salvar WHM
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid method']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
        exit;
    }

    try {
        $whmConfig = [
            'base_url' => rtrim($input['base_url'] ?? '', '/'),
            'api_user' => trim($input['api_user'] ?? ''),
            'api_token' => $input['api_token'] ?? '' // Se for vazio, assume que o usuario nao quis alterar senha?
        ];

        if (!empty($whmConfig['api_user']) && filter_var($whmConfig['api_user'], FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'O usuário do WHM não pode ser um endereço de e-mail.']);
            exit;
        }

        // Se nova senha vier vazia, tentar recuperar a antiga do banco, senão busca do .env
        if (empty($whmConfig['api_token'])) {
             $stmt = $conn->query("SELECT setting_value FROM app_settings WHERE setting_key = 'whm_config'");
             if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                 $old = json_decode($row['setting_value'], true);
                 if ($old && !empty($old['api_token'])) {
                     $whmConfig['api_token'] = $old['api_token'];
                 }
             }
             if (empty($whmConfig['api_token'])) {
                 $configEnv = require __DIR__ . '/config/config.php';
                 $whmConfig['api_token'] = $configEnv['whm']['api_token'] ?? '';
             }
        }

        saveSetting($conn, 'whm_config', json_encode($whmConfig));
        echo json_encode(['success' => true, 'message' => 'Configurações WHM salvas!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro ao salvar WHM: ' . $e->getMessage()]);
    }

} elseif ($action === 'test_whm') {
    // Nova lógica para testar WHM
    try {
        $stmt = $conn->query("SELECT setting_value FROM app_settings WHERE setting_key = 'whm_config'");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $config = $row ? json_decode($row['setting_value'], true) : null;
        
        $configEnv = require __DIR__ . '/config/config.php';
        
        $baseUrl = $config['base_url'] ?? '';
        $apiUser = $config['api_user'] ?? '';
        $apiToken = $config['api_token'] ?? '';
        
        // Se o usuário WHM do banco for vazio ou for um e-mail (autofill incorreto), usamos os valores do .env
        if (empty($apiUser) || filter_var($apiUser, FILTER_VALIDATE_EMAIL) || empty($baseUrl) || empty($apiToken)) {
            $baseUrl = !empty($configEnv['whm']['base_url']) ? $configEnv['whm']['base_url'] : $baseUrl;
            $apiUser = !empty($configEnv['whm']['api_user']) ? $configEnv['whm']['api_user'] : $apiUser;
            $apiToken = !empty($configEnv['whm']['api_token']) ? $configEnv['whm']['api_token'] : $apiToken;
        }

        if (empty($baseUrl) || empty($apiUser) || empty($apiToken)) {
            throw new Exception('Configuração incompleta.');
        }

        $whmUrl = $config['base_url'] . '/json-api/applist?api.version=1';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $whmUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: whm ' . $config['api_user'] . ':' . $config['api_token']
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        
        $response = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err) throw new Exception("Erro cURL: $err");
        if ($code !== 200) throw new Exception("Erro HTTP $code: " . substr($response, 0, 100));

        $json = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) throw new Exception("Erro ao decodificar JSON do WHM");

        // Verifica erro da API do WHM
        if (isset($json['metadata']['result']) && $json['metadata']['result'] === 0) {
            throw new Exception("Erro API WHM: " . ($json['metadata']['reason'] ?? 'Desconhecido'));
        }

        echo json_encode(['success' => true, 'message' => 'Conexão WHM bem sucedida!']);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'list_departments') {
    try {
        $stmt = $conn->query("SELECT * FROM departments ORDER BY name");
        echo json_encode(['success' => true, 'departments' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'save_department') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') die(json_encode(['success' => false]));
    
    $input = json_decode(file_get_contents('php://input'), true);
    $name = $input['name'] ?? '';
    $email = $input['email'] ?? null;
    
    if (!$name) {
        echo json_encode(['success' => false, 'message' => 'Nome obrigatório']);
        exit;
    }
    
    try {
        $stmt = $conn->prepare("INSERT INTO departments (name, email) VALUES (?, ?)");
        $stmt->execute([$name, $email]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'delete_department') {
    $id = $_GET['id'] ?? 0;
    try {
        $conn->prepare("DELETE FROM departments WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'save_google_creds') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid method']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
        exit;
    }

    try {
        $googleConfig = [
            'client_id' => trim($input['client_id'] ?? ''),
            'client_secret' => trim($input['client_secret'] ?? '')
        ];

        if (!empty($googleConfig['client_id']) && filter_var($googleConfig['client_id'], FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'O Client ID do Google não pode ser um endereço de e-mail.']);
            exit;
        }

        // Se o secret vier vazio, tenta manter o antigo caso exista, senão busca do .env
        if (empty($googleConfig['client_secret'])) {
            $stmt = $conn->query("SELECT setting_value FROM app_settings WHERE setting_key = 'google_creds'");
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $old = json_decode($row['setting_value'], true);
                if ($old && !empty($old['client_secret'])) {
                    $googleConfig['client_secret'] = $old['client_secret'];
                }
            }
            if (empty($googleConfig['client_secret'])) {
                $configEnv = require __DIR__ . '/config/config.php';
                $googleConfig['client_secret'] = $configEnv['google']['client_secret'] ?? '';
            }
        }

        saveSetting($conn, 'google_creds', json_encode($googleConfig));
        echo json_encode(['success' => true, 'message' => 'Credenciais Google salvas!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro ao salvar credenciais: ' . $e->getMessage()]);
    }

} elseif ($action === 'disconnect_google') {
    try {
        $stmt = $conn->prepare("DELETE FROM google_auth_tokens WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        echo json_encode(['success' => true, 'message' => 'Conta Google desconectada.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

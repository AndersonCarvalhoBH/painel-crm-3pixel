<?php
// API Status System - Check Integrations (V2)
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

$status = [
    'database' => ['status' => 'unknown', 'message' => ''],
    'whm_env' => ['status' => 'unknown', 'message' => ''],
    'whm_db' => ['status' => 'unknown', 'message' => ''],
    'asaas' => ['status' => 'unknown', 'message' => ''],
    'smtp' => ['status' => 'unknown', 'message' => '']
];

try {
    // 1. CONFIG & DB
    if (!file_exists(__DIR__ . '/config/config.php')) {
        throw new Exception("File config/config.php not found");
    }
    $config = require __DIR__ . '/config/config.php';
    
    // Test DB From Config
    try {
        require_once __DIR__ . '/config/database.php';
        $pdo = Database::getInstance()->getConnection();
        $status['database'] = ['status' => 'ok', 'message' => 'Connected'];
    } catch (Throwable $e) {
        $status['database'] = ['status' => 'error', 'message' => $e->getMessage()];
    }

    // 2. ASAAS CHECK (From Config)
    $asaasKey = $config['asaas']['api_key'] ?? '';
    // Mask key for debug
    $status['debug']['asaas_key_preview'] = substr($asaasKey, 0, 5) . '...';
    $status['debug']['whm_url'] = $config['whm']['base_url'] ?? 'N/A';
    
    if (empty($asaasKey)) {
        $status['asaas'] = ['status' => 'missing', 'message' => 'API Key empty in config'];
    } else {
        $status['asaas']['status'] = 'configured';
        $status['asaas']['message'] = 'Key found. Testing connection... ';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, ($config['asaas']['base_url'] ?? "https://www.asaas.com/api/v3") . "/customers?limit=1");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "access_token: " . $asaasKey,
            "User-Agent: 3PixelPanel"
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($httpCode == 200) {
            $status['asaas']['status'] = 'ok';
            $status['asaas']['message'] .= 'Success (HTTP 200).';
        } else {
            $status['asaas']['status'] = 'error';
            $status['asaas']['message'] .= "Refused (HTTP $httpCode). " . ($curlErr ?: substr($response, 0, 100));
        }
    }

    // 3. WHM CHECK (ENV)
    $whmUrl = $config['whm']['base_url'] ?? '';
    $whmUser = $config['whm']['api_user'] ?? '';
    $whmToken = $config['whm']['api_token'] ?? '';
    
    if ($whmUrl && $whmUser && $whmToken) {
         // TEST ENV CONNECTION
         $ch = curl_init();
         // listaccts is a standard cheap call
         $url = rtrim($whmUrl, '/') . '/json-api/listaccts?api.version=1';
         curl_setopt($ch, CURLOPT_URL, $url);
         curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
         curl_setopt($ch, CURLOPT_TIMEOUT, 10);
         curl_setopt($ch, CURLOPT_HTTPHEADER, [
             "Authorization: whm $whmUser:$whmToken"
         ]);
         $response = curl_exec($ch);
         $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
         $curlErr = curl_error($ch);
         curl_close($ch);

         if ($httpCode >= 200 && $httpCode < 300) {
             $data = json_decode($response, true);
             if (isset($data['metadata']['result']) && $data['metadata']['result'] == 1) {
                $status['whm_env'] = ['status' => 'ok', 'message' => 'Connection OK.'];
             } else {
                $reason = $data['metadata']['reason'] ?? 'Unknown error';
                $status['whm_env'] = ['status' => 'error', 'message' => "API Error: $reason"];
             }
         } else {
             $status['whm_env'] = ['status' => 'error', 'message' => "HTTP $httpCode. $curlErr"];
         }
    } else {
        $status['whm_env'] = ['status' => 'inactive', 'message' => 'Not configured in .env'];
    }

    // 4. WHM CHECK (DB)
    if (isset($pdo)) {
        try {
            $stmt = $pdo->query("SELECT count(*) FROM whm_servers WHERE is_active = 1");
            $ct = $stmt->fetchColumn();
            $status['whm_db']['message'] = "$ct active servers in DB.";
            $status['whm_db']['status'] = ($ct > 0) ? 'configured' : 'inactive';
        } catch (Throwable $e) {
            $status['whm_db'] = ['status' => 'error', 'message' => 'Table whm_servers error: ' . $e->getMessage()];
        }
    }

} catch (Throwable $e) {
    $status['fatal'] = $e->getMessage();
}

echo json_encode($status, JSON_PRETTY_PRINT);


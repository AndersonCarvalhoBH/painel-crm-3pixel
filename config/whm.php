<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/config.php';

if (!function_exists('whmEncrypt')) {
    function whmEncrypt($value, $secret) {
        if ($secret === '') {
            return $value;
        }
        $iv = random_bytes(16);
        $ciphertext = openssl_encrypt($value, 'AES-256-CBC', $secret, OPENSSL_RAW_DATA, $iv);
        if ($ciphertext === false) {
            return $value;
        }
        return base64_encode($iv . $ciphertext);
    }
}

if (!function_exists('whmDecrypt')) {
    function whmDecrypt($value, $secret) {
        if ($secret === '') {
            return $value;
        }
        $decoded = base64_decode($value, true);
        if ($decoded === false || strlen($decoded) < 17) {
            return $value;
        }
        $iv = substr($decoded, 0, 16);
        $ciphertext = substr($decoded, 16);
        $plain = openssl_decrypt($ciphertext, 'AES-256-CBC', $secret, OPENSSL_RAW_DATA, $iv);
        return $plain !== false ? $plain : $value;
    }
}

if (!function_exists('loadWhmConfig')) {
    function loadWhmConfig() {
        $config = require __DIR__ . '/config.php';
        $secret = $config['app']['secret'] ?? '';

        $baseUrl = $config['whm']['base_url'] ?? '';
        $apiUser = $config['whm']['api_user'] ?? '';
        $apiToken = $config['whm']['api_token'] ?? '';

        // Se vier com autofill incorreto de e-mail do .env, limpamos
        if (filter_var($apiUser, FILTER_VALIDATE_EMAIL)) {
            $baseUrl = '';
            $apiUser = '';
            $apiToken = '';
        }

        if ($baseUrl === '' || $apiUser === '' || $apiToken === '') {
            try {
                $pdo = Database::getInstance()->getConnection();
                
                // 1. Tentar ler do JSON whm_config usando novas colunas
                $stmt = $pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = ?");
                $stmt->execute(['whm_config']);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $dbConfig = json_decode($row['setting_value'], true);
                    if ($dbConfig) {
                        $dbUser = $dbConfig['api_user'] ?? '';
                        // Só usa do banco se não for autofill incorreto (email)
                        if (!empty($dbUser) && !filter_var($dbUser, FILTER_VALIDATE_EMAIL)) {
                            $baseUrl = $dbConfig['base_url'] ?? $baseUrl;
                            $apiUser = $dbUser;
                            $apiToken = $dbConfig['api_token'] ?? $apiToken;
                        }
                    }
                }
                
                // 2. Fallback para chaves individuais usando novas colunas
                if ($baseUrl === '' || $apiUser === '') {
                    $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('whm.base_url','whm.api_user','whm.api_token')");
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $dbBaseUrl = '';
                    $dbApiUser = '';
                    $dbApiToken = '';
                    foreach ($rows as $row) {
                        if ($row['setting_key'] === 'whm.base_url' && $row['setting_value']) {
                            $dbBaseUrl = $row['setting_value'];
                        }
                        if ($row['setting_key'] === 'whm.api_user' && $row['setting_value']) {
                            $dbApiUser = $row['setting_value'];
                        }
                        if ($row['setting_key'] === 'whm.api_token' && $row['setting_value']) {
                            $dbApiToken = whmDecrypt($row['setting_value'], $secret);
                        }
                    }
                    if ($dbApiUser && !filter_var($dbApiUser, FILTER_VALIDATE_EMAIL)) {
                        $baseUrl = $dbBaseUrl ? $dbBaseUrl : $baseUrl;
                        $apiUser = $dbApiUser;
                        $apiToken = $dbApiToken ? $dbApiToken : $apiToken;
                    }
                }
            } catch (Throwable $e) {
                // ignore
            }
        }

        // Se ainda assim for vazio ou for email, usa a do .env como garantia final
        if (empty($apiUser) || filter_var($apiUser, FILTER_VALIDATE_EMAIL) || empty($baseUrl)) {
            $baseUrl = $config['whm']['base_url'] ?? '';
            $apiUser = $config['whm']['api_user'] ?? '';
            $apiToken = $config['whm']['api_token'] ?? '';
        }

        $baseUrl = rtrim($baseUrl, '/');
        return [
            'base_url' => $baseUrl,
            'api_user' => $apiUser,
            'api_token' => $apiToken,
            'secret' => $secret,
        ];
    }
}

?>

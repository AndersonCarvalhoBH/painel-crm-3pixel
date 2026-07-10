<?php
ini_set('default_charset', 'UTF-8');
mb_internal_encoding('UTF-8');

if (!function_exists('loadEnv')) {
    function loadEnv($path) {
        if (!file_exists($path)) {
            throw new Exception('.env file not found');
        }
        
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }
            
            if (strpos($line, '=') === false) {
                continue; // Skip malformed lines
            }
            
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            // Remove BOM caso o arquivo .env tenha sido salvo com UTF-8 BOM
            $name = preg_replace('/^\xEF\xBB\xBF/', '', $name);
            $value = trim($value);

            $shouldOverride = false;
            if ($name === '' || $value === '') {
                $shouldOverride = false;
            } elseif (strpos($name, 'DB_') === 0) {
                $shouldOverride = true;
            } elseif (strpos($name, 'ASAAS_') === 0) {
                $shouldOverride = true;
            } elseif (strpos($name, 'RECAPTCHA_') === 0) {
                $shouldOverride = true;
            } elseif (strpos($name, 'APP_') === 0) {
                $shouldOverride = true;
            } elseif (strpos($name, 'SESSION_') === 0) {
                $shouldOverride = true;
            } elseif (strpos($name, 'WHM_') === 0) {
                $shouldOverride = true;
            } elseif (strpos($name, 'GOOGLE_') === 0) {
                $shouldOverride = true;
            } elseif (strpos($name, 'FTP_') === 0) {
                $shouldOverride = true;
            }

            if ($shouldOverride || !array_key_exists($name, $_ENV)) {
                $_ENV[$name] = $value;
                putenv("$name=$value");
            }
        }
    }
}

// Sempre carregar .env para garantir que as credenciais corretas sejam usadas
loadEnv(__DIR__ . '/../.env');

if (!function_exists('envValue')) {
    function envValue($key, $default = '') {
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }
        $value = getenv($key);
        return $value !== false ? $value : $default;
    }
}

return [
    'db' => [
        'host' => envValue('DB_HOST'),
        'port' => envValue('DB_PORT'),
        'name' => envValue('DB_NAME'),
        'user' => envValue('DB_USER'),
        'pass' => envValue('DB_PASS'),
        'charset' => envValue('DB_CHARSET', 'utf8mb4'),
    ],
    'asaas' => [
        'api_key' => envValue('ASAAS_API_KEY'),
        'env' => envValue('ASAAS_ENV', 'production'),
        'base_url' => envValue('ASAAS_BASE_URL', 'https://www.asaas.com/api/v3'),
        'webhook_token' => envValue('ASAAS_WEBHOOK_TOKEN', ''),
    ],
    'app' => [
        'url' => envValue('APP_URL'),
        'env' => envValue('APP_ENV', 'production'),
        'debug' => envValue('APP_DEBUG') === 'true',
        'secret' => envValue('APP_SECRET', ''),
    ],
    'whm' => [
        'base_url' => envValue('WHM_API_BASE_URL', ''),
        'api_user' => envValue('WHM_API_USER', ''),
        'api_token' => envValue('WHM_API_TOKEN', ''),
    ],
    'session' => [
        'lifetime' => (int)envValue('SESSION_LIFETIME', '7200'),
    ],
    'recaptcha' => [
        'site_key' => envValue('RECAPTCHA_SITE_KEY', ''),
        'secret_key' => envValue('RECAPTCHA_SECRET_KEY', ''),
        'version' => envValue('RECAPTCHA_VERSION', 'v3'),
    ],
    'google' => [
        'client_id' => envValue('GOOGLE_CLIENT_ID', ''),
        'client_secret' => envValue('GOOGLE_CLIENT_SECRET', ''),
        'redirect_uri' => envValue('APP_URL') . '/google_callback.php',
    ],
    'ftp' => [
        'host' => envValue('FTP_HOST', ''),
        'port' => (int)envValue('FTP_PORT', '21'),
        'user' => envValue('FTP_USER', ''),
        'pass' => envValue('FTP_PASSWORD', ''),
    ],
];

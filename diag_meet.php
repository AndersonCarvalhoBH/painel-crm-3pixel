<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain');
echo "--- DIAGNÓSTICO GOOGLE MEET ---\n";

echo "1. Verificando classes/GoogleMeetService.php: ";
if (file_exists('classes/GoogleMeetService.php')) {
    echo "OK\n";
} else {
    echo "FALHA (Arquivo não existe)\n";
}

echo "2. Verificando vendor/autoload.php: ";
if (file_exists('vendor/autoload.php')) {
    echo "OK\n";
    require_once 'vendor/autoload.php';
} else {
    echo "FALHA (Vendor não existe. Execute composer install no servidor ou faça upload da pasta vendor)\n";
}

echo "3. Verificando Google Client Library: ";
if (class_exists('Google\Client')) {
    echo "OK\n";
} else {
    echo "FALHA (Biblioteca Google não encontrada no autoload)\n";
}

echo "4. Verificando Configurações: ";
$config = require 'config/config.php';
$clientId = $config['google']['client_id'] ?? '';
$clientSecret = $config['google']['client_secret'] ?? '';

// Check DB as well
try {
    require_once 'config/database.php';
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'google_creds'");
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $dbCreds = json_decode($row['setting_value'], true);
        if ($dbCreds) {
            $clientId = !empty($dbCreds['client_id']) ? $dbCreds['client_id'] : $clientId;
            $clientSecret = !empty($dbCreds['client_secret']) ? $dbCreds['client_secret'] : $clientSecret;
            echo "(Lido do Banco de Dados) ";
        }
    }
} catch (Exception $e) {}

if (!empty($clientId)) {
    echo "OK\n";
    echo "   - Client ID: " . $clientId . "\n";
    echo "   - Client Secret: " . (!empty($clientSecret) ? "Preenchido" : "VAZIO") . "\n";
    echo "   - Redirect URI: " . ($config['google']['redirect_uri'] ?? 'N/A') . "\n";
} else {
    echo "FALHA (Credenciais não encontradas no .env nem no Banco de Dados)\n";
}

echo "5. Verificando Banco de Dados: ";
try {
    require_once 'config/database.php';
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SHOW TABLES LIKE 'google_auth_tokens'");
    if ($stmt->fetch()) {
        echo "OK (Tabela google_auth_tokens existe)\n";
    } else {
        echo "FALHA (Tabela google_auth_tokens não existe)\n";
    }
} catch (Exception $e) {
    echo "ERRO DB: " . $e->getMessage() . "\n";
}

echo "\n--- FIM DO DIAGNÓSTICO ---\n";

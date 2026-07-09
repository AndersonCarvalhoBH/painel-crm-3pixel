<?php
// Save SMTP configuration
header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
error_reporting(E_ALL);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/smtp.php';

function logSmtp($message, $data = null) {
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    $logFile = $logDir . '/smtp.log';
    $timestamp = date('Y-m-d H:i:s');
    $dataStr = $data ? json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
    file_put_contents($logFile, "[$timestamp] $message " . $dataStr . "\n", FILE_APPEND);
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acesso nao autorizado']);
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    try {
        $pdoAuth = Database::getInstance()->getConnection();
        $stmtAuth = $pdoAuth->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
        $stmtAuth->execute([$_SESSION['user_id']]);
        $roleFromDb = (string)($stmtAuth->fetchColumn() ?: '');
        $roleNorm = strtolower(trim($roleFromDb));
        $isAdminRole = $roleNorm === 'admin'
            || $roleNorm === 'administrador'
            || $roleNorm === 'administrator'
            || str_contains($roleNorm, 'admin');
        if ($isAdminRole) {
            $_SESSION['role'] = 'admin';
        } else {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso nao autorizado']);
            exit;
        }
    } catch (Throwable $e) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acesso nao autorizado']);
        exit;
    }
}

$rawInput = file_get_contents('php://input');
$data = null;

if ($rawInput !== false && trim($rawInput) !== '') {
    $data = json_decode($rawInput, true);
    if (!is_array($data)) {
        $formData = [];
        parse_str($rawInput, $formData);
        if (!empty($formData)) {
            $data = $formData;
        }
    }
}

if (!is_array($data) || empty($data)) {
    if (!empty($_POST)) {
        $data = $_POST;
    }
}

if (!is_array($data) || empty($data)) {
    if (!empty($_REQUEST)) {
        $data = $_REQUEST;
    }
}

if (!is_array($data) || empty($data)) {
    echo json_encode(['success' => false, 'message' => 'Dados invalidos']);
    exit;
}

$host = trim($data['host'] ?? '');
$port = trim((string)($data['port'] ?? ''));
$user = trim($data['user'] ?? '');
$pass = trim($data['pass'] ?? '');
$secure = trim($data['secure'] ?? '');
$fromEmail = trim($data['from_email'] ?? '');
$fromName = trim($data['from_name'] ?? '');
$replyTo = trim($data['reply_to'] ?? '');
$keepPass = !empty($data['keep_pass']) && in_array((string)$data['keep_pass'], ['1','true','on','yes'], true);
$extraWarnings = [];

$hostLower = strtolower($host);
if ($hostLower !== '' && strpos($hostLower, 'resend.com') !== false) {
    if ($user === '' || strtolower($user) !== 'resend') {
        $user = 'resend';
        $extraWarnings[] = 'Usuario ajustado automaticamente para resend';
    }
    if ($secure === '') {
        $secure = 'tls';
    }
}

if ($keepPass && $pass === '') {
    $current = loadSmtpConfig();
    if (!empty($current['pass'])) {
        $pass = $current['pass'];
    }
}

if ($host === '' || $user === '' || $fromEmail === '' || $pass === '') {
    echo json_encode(['success' => false, 'message' => 'Host, usuario, senha e email de envio sao obrigatorios']);
    exit;
}

if ($port === '' || !is_numeric($port)) {
    $port = 587;
}
$port = (int)$port;
if ($port <= 0) {
    $port = 587;
}

$secure = strtolower($secure);
$allowedSecure = ['tls', 'ssl', 'none', ''];
if (!in_array($secure, $allowedSecure, true)) {
    echo json_encode(['success' => false, 'message' => 'Opcao de seguranca invalida']);
    exit;
}
if ($secure === 'none') {
    $secure = '';
}

// 1) Try save to .env
$envFile = __DIR__ . '/.env';
$savedEnv = false;
$envError = null;

try {
    $envContent = file_exists($envFile) ? file_get_contents($envFile) : '';
    if ($envContent === false) {
        throw new Exception('Nao foi possivel ler .env');
    }

    $lines = preg_split("/\r\n|\n|\r/", $envContent);
    $newLines = [];
    foreach ($lines as $line) {
        if (strpos($line, 'SMTP_') === 0) {
            continue;
        }
        $newLines[] = $line;
    }

    $newLines[] = 'SMTP_HOST=' . $host;
    $newLines[] = 'SMTP_PORT=' . $port;
    $newLines[] = 'SMTP_USER=' . $user;
    $newLines[] = 'SMTP_PASS=' . $pass;
    $newLines[] = 'SMTP_SECURE=' . $secure;
    $newLines[] = 'SMTP_FROM_EMAIL=' . $fromEmail;
    $newLines[] = 'SMTP_FROM_NAME=' . $fromName;
    $newLines[] = 'SMTP_REPLY_TO=' . $replyTo;

    $newEnvContent = implode("\n", $newLines);

    $canWriteEnv = (file_exists($envFile) && is_writable($envFile)) || (!file_exists($envFile) && is_writable(__DIR__));
    if ($canWriteEnv) {
        $bytes = file_put_contents($envFile, $newEnvContent);
        if ($bytes === false) {
            throw new Exception('Falha ao escrever no .env');
        }
        $savedEnv = true;
    } else {
        $envError = 'Sem permissao para escrever no .env';
    }
} catch (Throwable $e) {
    $envError = $e->getMessage();
}

// 2) Save to database (app_settings)
$savedDb = false;
$dbError = null;

try {
    $config = require __DIR__ . '/config/config.php';
    $secret = $config['app']['secret'] ?? '';

    $pdo = Database::getInstance()->getConnection();

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
            `setting_key` VARCHAR(191) NOT NULL PRIMARY KEY,
            `setting_value` TEXT NOT NULL,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {
        $dbError = $e->getMessage();
    }

    $stmt = $pdo->prepare("INSERT INTO app_settings (`setting_key`, `setting_value`) VALUES (:k, :v)
        ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)");

    $stmt->execute([':k' => 'smtp.host', ':v' => $host]);
    $stmt->execute([':k' => 'smtp.port', ':v' => (string)$port]);
    $stmt->execute([':k' => 'smtp.user', ':v' => $user]);
    $stmt->execute([':k' => 'smtp.pass', ':v' => smtpEncrypt($pass, $secret)]);
    $stmt->execute([':k' => 'smtp.secure', ':v' => $secure]);
    $stmt->execute([':k' => 'smtp.from_email', ':v' => $fromEmail]);
    $stmt->execute([':k' => 'smtp.from_name', ':v' => $fromName]);
    $stmt->execute([':k' => 'smtp.reply_to', ':v' => $replyTo]);

    $savedDb = true;
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

// 3) Fallback: file config/smtp.json
$savedFile = false;
$fileError = null;

if (!$savedEnv && !$savedDb) {
    try {
        $smtpFile = __DIR__ . '/config/smtp.json';
        $smtpDir = dirname($smtpFile);

        if (!is_dir($smtpDir)) {
            mkdir($smtpDir, 0755, true);
        }

        $canWriteFile = (file_exists($smtpFile) && is_writable($smtpFile)) || (!file_exists($smtpFile) && is_writable($smtpDir));
        if (!$canWriteFile) {
            throw new Exception('Sem permissao para escrever em ' . $smtpFile);
        }

        $payload = json_encode([
            'host' => $host,
            'port' => $port,
            'user' => $user,
            'pass' => $pass,
            'secure' => $secure,
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'reply_to' => $replyTo,
            'updated_at' => date('c'),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $bytes = file_put_contents($smtpFile, $payload);
        if ($bytes === false) {
            throw new Exception('Falha ao escrever arquivo de configuracao');
        }

        $savedFile = true;
    } catch (Throwable $e) {
        $fileError = $e->getMessage();
    }
}

if ($savedEnv || $savedDb || $savedFile) {
    logSmtp('SMTP salvo', ['env' => $savedEnv, 'db' => $savedDb, 'file' => $savedFile]);
    echo json_encode([
        'success' => true,
        'message' => 'Configuracao SMTP salva com sucesso!',
        'saved' => [
            'env' => $savedEnv,
            'db' => $savedDb,
            'file' => $savedFile,
        ],
        'warnings' => array_values(array_filter(array_merge(
            $extraWarnings,
            [
                $savedEnv ? null : ($envError ?: 'Nao foi possivel salvar no .env'),
                $savedDb ? null : ($dbError ?: 'Nao foi possivel salvar no banco'),
                $savedFile ? null : ($fileError ?: 'Nao foi possivel salvar no arquivo'),
            ]
        ))),
    ]);
    exit;
}

echo json_encode([
    'success' => false,
    'message' => 'Falha ao salvar configuracao SMTP',
    'errors' => [
        'env' => $envError,
        'db' => $dbError,
        'file' => $fileError,
    ],
]);
?>

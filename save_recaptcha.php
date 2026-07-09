<?php
// Salvar configuração do reCAPTCHA
header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
error_reporting(E_ALL);

session_start();

require_once __DIR__ . '/config/database.php';


function logRecaptcha($message, $data = null) {
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    $logFile = $logDir . '/recaptcha.log';
    $timestamp = date('Y-m-d H:i:s');
    $dataStr = $data ? json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
    file_put_contents($logFile, "[$timestamp] $message " . $dataStr . "
", FILE_APPEND);
}

// Verificar se usuário está logado e é admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acesso não autorizado']);
    exit;
}

// Obter dados do POST (aceita JSON e form-encoded)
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
    $debug = [
        'method' => $_SERVER['REQUEST_METHOD'] ?? '',
        'content_type' => $_SERVER['CONTENT_TYPE'] ?? '',
        'raw_length' => isset($rawInput) ? strlen($rawInput) : 0,
        'post_keys' => array_keys($_POST ?? []),
        'get_keys' => array_keys($_GET ?? []),
    ];
    logRecaptcha('Dados invalidos', $debug);
    echo json_encode(['success' => false, 'message' => 'Dados invalidos', 'debug' => $debug]);
    exit;
}


$version = $data['version'] ?? '';
$siteKey = $data['site_key'] ?? '';
$secretKey = $data['secret_key'] ?? '';

// Validar campos
if (empty($version) || empty($siteKey) || empty($secretKey)) {
    echo json_encode(['success' => false, 'message' => 'Todos os campos são obrigatórios']);
    exit;
}

// Validação leve (evita bloquear chaves reais por tamanho/regex divergentes)
$allowedVersions = ['v2', 'v2-invisible', 'v3'];
if (!in_array($version, $allowedVersions, true)) {
    echo json_encode(['success' => false, 'message' => 'Versão inválida']);
    exit;
}

$siteKey = trim($siteKey);
$secretKey = trim($secretKey);

if (strlen($siteKey) < 10 || strlen($secretKey) < 10) {
    echo json_encode(['success' => false, 'message' => 'Chaves inválidas (muito curtas)']);
    exit;
}

// 1) Tentar salvar no arquivo .env (se permitido)
$envFile = __DIR__ . '/.env';
$savedEnv = false;
$envError = null;

try {
    $envContent = file_exists($envFile) ? file_get_contents($envFile) : '';
    if ($envContent === false) {
        throw new Exception('Não foi possível ler o arquivo .env');
    }

    $lines = preg_split("/\r\n|\n|\r/", $envContent);
    $newLines = [];
    foreach ($lines as $line) {
        if (strpos($line, 'RECAPTCHA_') === 0) {
            continue;
        }
        $newLines[] = $line;
    }

    $newLines[] = "RECAPTCHA_VERSION=" . $version;
    $newLines[] = "RECAPTCHA_SITE_KEY=" . $siteKey;
    $newLines[] = "RECAPTCHA_SECRET_KEY=" . $secretKey;

    $newEnvContent = implode("\n", $newLines);

    // Se o arquivo existir, precisa ser gravável. Se não existir, precisa permitir criar.
    $canWriteEnv = (file_exists($envFile) && is_writable($envFile)) || (!file_exists($envFile) && is_writable(__DIR__));
    if ($canWriteEnv) {
        $bytes = file_put_contents($envFile, $newEnvContent);
        if ($bytes === false) {
            throw new Exception('Falha ao escrever no .env');
        }
        $savedEnv = true;
    } else {
        $envError = 'Sem permissão para escrever no .env';
    }
} catch (Throwable $e) {
    $envError = $e->getMessage();
}

// 2) Fallback: salvar no banco
$savedDb = false;
$dbError = null;

try {
    $pdo = Database::getInstance()->getConnection();

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
            `setting_key` VARCHAR(191) NOT NULL PRIMARY KEY,
            `setting_value` TEXT NOT NULL,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {
        // pode falhar por permissao, mas ainda podemos tentar inserir
        $dbError = $e->getMessage();
    }

    $stmt = $pdo->prepare("INSERT INTO app_settings (`setting_key`, `setting_value`) VALUES (:k, :v)
        ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)");

    $stmt->execute([':k' => 'recaptcha.version', ':v' => $version]);
    $stmt->execute([':k' => 'recaptcha.site_key', ':v' => $siteKey]);
    $stmt->execute([':k' => 'recaptcha.secret_key', ':v' => $secretKey]);

    $savedDb = true;
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$savedFile = false;
$fileError = null;

// 3) Fallback final: salvar em arquivo JSON (config/recaptcha.json)
if (!$savedEnv && !$savedDb) {
    try {
        $recaptchaFile = __DIR__ . '/config/recaptcha.json';
        $recaptchaDir = dirname($recaptchaFile);

        if (!is_dir($recaptchaDir)) {
            mkdir($recaptchaDir, 0755, true);
        }

        $canWriteFile = (file_exists($recaptchaFile) && is_writable($recaptchaFile)) || (!file_exists($recaptchaFile) && is_writable($recaptchaDir));
        if (!$canWriteFile) {
            throw new Exception('Sem permissao para escrever em ' . $recaptchaFile);
        }

        $payload = json_encode([
            'version' => $version,
            'site_key' => $siteKey,
            'secret_key' => $secretKey,
            'updated_at' => date('c'),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $bytes = file_put_contents($recaptchaFile, $payload);
        if ($bytes === false) {
            throw new Exception('Falha ao escrever arquivo de configuracao');
        }

        $savedFile = true;
    } catch (Throwable $e) {
        $fileError = $e->getMessage();
    }
}

if ($savedEnv || $savedDb || $savedFile) {
    logRecaptcha('Salvo reCAPTCHA', ['env' => $savedEnv, 'db' => $savedDb, 'file' => $savedFile]);
    echo json_encode([
        'success' => true,
        'message' => 'Configuração do reCAPTCHA salva com sucesso!',
        'saved' => [
            'env' => $savedEnv,
            'db' => $savedDb,
            'file' => $savedFile,
        ],
        'warnings' => array_values(array_filter([
            $savedEnv ? null : ($envError ?: 'Não foi possível salvar no .env'),
            $savedDb ? null : ($dbError ?: 'Não foi possível salvar no banco'),
            $savedFile ? null : ($fileError ?: 'Nao foi possivel salvar no arquivo'),
        ])),
    ]);
    exit;
}

echo json_encode([
    'success' => false,
    'message' => 'Falha ao salvar configuração do reCAPTCHA',
    'errors' => [
        'env' => $envError,
        'db' => $dbError,
        'file' => $fileError,
    ],
]);
?>

<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');

require_once __DIR__ . '/config.php';

if (!function_exists('smtpEncrypt')) {
    function smtpEncrypt($value, $secret) {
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

if (!function_exists('smtpDecrypt')) {
    function smtpDecrypt($value, $secret) {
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

if (!function_exists('loadSmtpConfig')) {
    function loadSmtpConfig() {
        $config = require __DIR__ . '/config.php';
        $secret = $config['app']['secret'] ?? '';

        $normalize = static function ($value) {
            $value = trim((string)$value);
            // Strip simple surrounding quotes and inline comments.
            if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
                $quote = $value[0];
                if (substr($value, -1) === $quote) {
                    $value = substr($value, 1, -1);
                }
            }
            // Remove trailing inline comments like: value # comment
            $hashPos = strpos($value, ' #');
            if ($hashPos !== false) {
                $value = substr($value, 0, $hashPos);
            }
            return trim($value);
        };

        $host = '';
        $port = '';
        $user = '';
        $pass = '';
        $secure = '';
        $fromEmail = '';
        $fromName = '';
        $replyTo = '';

        // 1. Banco de dados (app_settings, salvo pela tela Configurações > E-mail Mkt) —
        // é a fonte que o admin realmente edita, então tem que vencer o .env.
        try {
            require_once __DIR__ . '/database.php';
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->query("SELECT setting_key AS `key`, setting_value AS `value` FROM app_settings WHERE setting_key IN (
                'smtp.host','smtp.port','smtp.user','smtp.pass','smtp.secure','smtp.from_email','smtp.from_name','smtp.reply_to'
            )");
            $rows = $stmt->fetchAll();
            foreach ($rows as $row) {
                if (!isset($row['key'])) {
                    continue;
                }
                $key = $row['key'];
                $value = $row['value'] ?? '';
                if ($key === 'smtp.host' && $value) {
                    $host = $value;
                } elseif ($key === 'smtp.port' && $value) {
                    $port = $value;
                } elseif ($key === 'smtp.user' && $value) {
                    $user = $value;
                } elseif ($key === 'smtp.pass' && $value) {
                    $pass = smtpDecrypt($value, $secret);
                } elseif ($key === 'smtp.secure' && $value !== '') {
                    $secure = $value;
                } elseif ($key === 'smtp.from_email' && $value) {
                    $fromEmail = $value;
                } elseif ($key === 'smtp.from_name' && $value) {
                    $fromName = $value;
                } elseif ($key === 'smtp.reply_to' && $value !== '') {
                    $replyTo = $value;
                }
            }
        } catch (Throwable $e) {
            // ignore
        }

        // 2. Variáveis de ambiente (só preenche o que faltou do banco)
        if ($host === '') $host = $normalize(getenv('SMTP_HOST') ?: '');
        if ($port === '') $port = $normalize(getenv('SMTP_PORT') ?: '');
        if ($user === '') $user = $normalize(getenv('SMTP_USER') ?: '');
        if ($pass === '') $pass = $normalize(getenv('SMTP_PASS') ?: '');
        if ($secure === '') $secure = strtolower($normalize(getenv('SMTP_SECURE') ?: ''));
        if ($fromEmail === '') $fromEmail = $normalize(getenv('SMTP_FROM_EMAIL') ?: '');
        if ($fromName === '') $fromName = $normalize(getenv('SMTP_FROM_NAME') ?: '');
        if ($replyTo === '') $replyTo = $normalize(getenv('SMTP_REPLY_TO') ?: '');

        // 3. Fallback: ler .env diretamente
        if ($host === '' || $user === '' || $pass === '') {
            $envFile = __DIR__ . '/../.env';
            if (file_exists($envFile)) {
                $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    if (strpos(trim($line), '#') === 0) {
                        continue;
                    }
                    if (strpos($line, 'SMTP_') !== 0) {
                        continue;
                    }
                    $parts = explode('=', $line, 2);
                    if (count($parts) !== 2) {
                        continue;
                    }
                    $key = trim($parts[0]);
                    $value = $normalize($parts[1]);
                    switch ($key) {
                        case 'SMTP_HOST':
                            $host = $host ?: $value;
                            break;
                        case 'SMTP_PORT':
                            $port = $port ?: $value;
                            break;
                        case 'SMTP_USER':
                            $user = $user ?: $value;
                            break;
                        case 'SMTP_PASS':
                            $pass = $pass ?: $value;
                            break;
                        case 'SMTP_SECURE':
                            $secure = $secure ?: strtolower($value);
                            break;
                        case 'SMTP_FROM_EMAIL':
                            $fromEmail = $fromEmail ?: $value;
                            break;
                        case 'SMTP_FROM_NAME':
                            $fromName = $fromName ?: $value;
                            break;
                        case 'SMTP_REPLY_TO':
                            $replyTo = $replyTo ?: $value;
                            break;
                    }
                }
            }
        }

        // Fallback: file
        if ($host === '' || $user === '' || $pass === '') {
            $smtpFile = __DIR__ . '/smtp.json';
            if (file_exists($smtpFile)) {
                $data = json_decode(file_get_contents($smtpFile), true);
                if (is_array($data)) {
                    $host = $host ?: ($data['host'] ?? '');
                    $port = $port ?: ($data['port'] ?? '');
                    $user = $user ?: ($data['user'] ?? '');
                    $pass = $pass ?: ($data['pass'] ?? '');
                    $secure = $secure ?: ($data['secure'] ?? '');
                    $fromEmail = $fromEmail ?: ($data['from_email'] ?? '');
                    $fromName = $fromName ?: ($data['from_name'] ?? '');
                    $replyTo = $replyTo ?: ($data['reply_to'] ?? '');
                }
            }
        }

        $host = $host ?: 'smtp.resend.com';
        $port = $port ?: 587;
        $secure = $secure !== '' ? $secure : 'tls';
        $fromName = $fromName ?: 'CRM';

        return [
            'host' => $host,
            'port' => $port,
            'user' => $user,
            'pass' => $pass,
            'secure' => $secure,
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'reply_to' => $replyTo,
        ];
    }
}

?>

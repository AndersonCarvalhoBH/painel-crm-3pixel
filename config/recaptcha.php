<?php

if (!function_exists('loadRecaptchaConfig')) {
    function loadRecaptchaConfig() {
        $version = getenv('RECAPTCHA_VERSION') ?: '';
        $siteKey = getenv('RECAPTCHA_SITE_KEY') ?: '';
        $secretKey = getenv('RECAPTCHA_SECRET_KEY') ?: '';

        // Fallback: database
        if ($siteKey === '' || $secretKey === '') {
            try {
                require_once __DIR__ . '/database.php';
                $pdo = Database::getInstance()->getConnection();
                $stmt = $pdo->query("SELECT `key`, `value` FROM app_settings WHERE `key` IN ('recaptcha.version','recaptcha.site_key','recaptcha.secret_key')");
                $rows = $stmt->fetchAll();
                foreach ($rows as $row) {
                    if ($row['key'] === 'recaptcha.version' && $row['value']) {
                        $version = $row['value'];
                    }
                    if ($row['key'] === 'recaptcha.site_key' && $row['value']) {
                        $siteKey = $row['value'];
                    }
                    if ($row['key'] === 'recaptcha.secret_key' && $row['value']) {
                        $secretKey = $row['value'];
                    }
                }
            } catch (Throwable $e) {
                // ignore
            }
        }

        // Fallback: file
        if ($siteKey === '' || $secretKey === '') {
            $recaptchaFile = __DIR__ . '/recaptcha.json';
            if (file_exists($recaptchaFile)) {
                $data = json_decode(file_get_contents($recaptchaFile), true);
                if (is_array($data)) {
                    if (!empty($data['version'])) {
                        $version = $data['version'];
                    }
                    if (!empty($data['site_key'])) {
                        $siteKey = $data['site_key'];
                    }
                    if (!empty($data['secret_key'])) {
                        $secretKey = $data['secret_key'];
                    }
                }
            }
        }

        $version = $version ?: 'v3';
        return [
            'version' => $version,
            'site_key' => $siteKey,
            'secret_key' => $secretKey,
            'min_score' => (float)(getenv('RECAPTCHA_MIN_SCORE') ?: 0.5),
        ];
    }
}

if (!function_exists('verifyRecaptcha')) {
    function verifyRecaptcha($token, $secretKey, $remoteIp = null) {
        if ($token === '' || $secretKey === '') {
            return ['success' => false, 'error' => 'missing_token'];
        }

        $postData = http_build_query([
            'secret' => $secretKey,
            'response' => $token,
            'remoteip' => $remoteIp,
        ]);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $postData,
                'timeout' => 10,
            ]
        ]);

        $response = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context);
        if ($response === false) {
            return ['success' => false, 'error' => 'request_failed'];
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            return ['success' => false, 'error' => 'invalid_response'];
        }

        return $data;
    }
}

if (!function_exists('validateRecaptcha')) {
    function validateRecaptcha($config, $token, $expectedAction = null) {
        $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;
        $result = verifyRecaptcha($token, $config['secret_key'], $remoteIp);
        if (empty($result['success'])) {
            return ['ok' => false, 'result' => $result];
        }

        // v3 checks
        if (($config['version'] ?? 'v3') === 'v3') {
            if ($expectedAction && isset($result['action']) && $result['action'] !== $expectedAction) {
                return ['ok' => false, 'result' => ['error' => 'action_mismatch']];
            }
            $score = isset($result['score']) ? (float)$result['score'] : 0.0;
            if ($score < ($config['min_score'] ?? 0.5)) {
                return ['ok' => false, 'result' => ['error' => 'low_score', 'score' => $score]];
            }
        }

        return ['ok' => true, 'result' => $result];
    }
}

?>

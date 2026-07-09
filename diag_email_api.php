<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Diagnóstico v2 - API de E-mails
 * Testa a API real via HTTP + queries diretas
 */
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

require_once __DIR__ . '/config/database.php';

echo "<pre style='font-family:monospace;background:#1a1a2e;color:#e0e0e0;padding:24px;border-radius:12px;max-width:1000px;margin:20px auto;overflow-x:auto;'>";
echo "DIAGNÓSTICO v2 - API E-MAILS (" . date('Y-m-d H:i:s') . ")\n";
echo str_repeat('=', 60) . "\n\n";

// ---- PARTE 1: Testar DB diretamente ----
echo "<span style='color:#00d4ff;font-weight:bold;'>PARTE 1: TESTES DIRETOS NO BANCO</span>\n\n";

try {
    $pdo = Database::getInstance()->getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<span style='color:#4ade80;'>OK</span> Conexao DB\n";
} catch (Exception $e) {
    echo "<span style='color:#f87171;'>FALHA</span> DB: " . $e->getMessage() . "\n";
    echo "</pre>";
    exit;
}

// Testar tabela email_templates
echo "\n<span style='color:#fbbf24;'>-- email_templates --</span>\n";
try {
    $cols = $pdo->query("SHOW COLUMNS FROM email_templates")->fetchAll(PDO::FETCH_COLUMN);
    echo "Colunas: " . implode(', ', $cols) . "\n";
    
    $count = $pdo->query("SELECT COUNT(*) FROM email_templates")->fetchColumn();
    echo "Total registros: $count\n";
    
    // Query EXATA usada pela API v3.1
    $stmt = $pdo->query("SELECT id, template_key, name, subject, body_html, category, status, updated_at FROM email_templates ORDER BY category, name");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<span style='color:#4ade80;'>OK</span> Query list_templates retornou " . count($rows) . " rows\n";
    
    if (count($rows) > 0) {
        echo "Amostra (primeiro registro):\n";
        $sample = $rows[0];
        foreach ($sample as $k => $v) {
            $display = ($k === 'body_html') ? substr($v ?? '', 0, 80) . '...' : $v;
            echo "  $k = $display\n";
        }
    }
    
    // Testar json_encode
    foreach ($rows as &$row) {
        $row['content'] = $row['body_html'] ?? '';
    }
    unset($row);
    $json = json_encode(['success' => true, 'templates' => $rows], JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        echo "<span style='color:#f87171;'>FALHA</span> json_encode: " . json_last_error_msg() . "\n";
    } else {
        echo "<span style='color:#4ade80;'>OK</span> json_encode: " . strlen($json) . " bytes\n";
    }
    
} catch (Exception $e) {
    echo "<span style='color:#f87171;'>FALHA</span> " . $e->getMessage() . "\n";
}

// Testar tabelas auxiliares
foreach (['email_layouts', 'email_events', 'email_automations', 'email_queue', 'email_logs', 'app_settings', 'notifications'] as $table) {
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        echo "<span style='color:#4ade80;'>OK</span> $table: $count registros\n";
    } catch (Exception $e) {
        echo "<span style='color:#f87171;'>FALHA</span> $table: " . $e->getMessage() . "\n";
    }
}

// SMTP config
echo "\n<span style='color:#fbbf24;'>-- SMTP Config --</span>\n";
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key LIKE 'smtp.%'");
    $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    if (empty($rows)) {
        echo "Nenhuma config SMTP salva\n";
    } else {
        foreach ($rows as $k => $v) {
            echo "  $k = " . (strpos($k, 'pass') !== false ? '****' : $v) . "\n";
        }
    }
} catch (Exception $e) {
    echo "<span style='color:#f87171;'>FALHA</span> " . $e->getMessage() . "\n";
}

// ---- PARTE 2: Testar API via HTTP ----
echo "\n" . str_repeat('=', 60) . "\n";
echo "<span style='color:#00d4ff;font-weight:bold;'>PARTE 2: TESTE HTTP DA API (com sessao)</span>\n\n";

$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$cookieHeader = 'Cookie: PHPSESSID=' . session_id();

$endpoints = [
    'list_templates' => 'GET',
    'stats' => 'GET',
    'get_smtp' => 'GET',
    'list_automations' => 'GET',
    'list_logs' => 'GET',
    'version' => 'GET',
];

foreach ($endpoints as $action => $method) {
    $url = $baseUrl . '/api_comms.php?action=' . $action;
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => [$cookieHeader],
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        echo "<span style='color:#f87171;'>CURL ERR</span> $action: $curlError\n";
        continue;
    }
    
    $isJson = false;
    $decoded = json_decode($response, true);
    if ($decoded !== null) $isJson = true;
    
    $statusColor = ($httpCode === 200 && $isJson && ($decoded['success'] ?? false)) ? '#4ade80' : '#f87171';
    $statusIcon = ($statusColor === '#4ade80') ? 'OK' : 'FAIL';
    
    echo "<span style='color:$statusColor;'>$statusIcon</span> $action (HTTP $httpCode)";
    
    if (!$isJson) {
        // Mostrar primeiros 300 chars da resposta raw
        echo " - <span style='color:#f87171;'>NAO E JSON!</span>\n";
        echo "  Resposta raw (primeiros 300 chars):\n";
        echo "  " . htmlspecialchars(substr($response, 0, 300)) . "\n";
    } else {
        if ($decoded['success'] ?? false) {
            // Resumo do conteudo
            if (isset($decoded['templates'])) echo " - " . count($decoded['templates']) . " templates";
            if (isset($decoded['automations'])) echo " - " . count($decoded['automations']) . " automacoes";
            if (isset($decoded['logs'])) echo " - " . count($decoded['logs']) . " logs";
            if (isset($decoded['stats'])) echo " - " . json_encode($decoded['stats']);
            if (isset($decoded['config'])) echo " - config keys: " . implode(',', array_keys($decoded['config']));
            if (isset($decoded['version'])) echo " - v" . $decoded['version'];
            echo "\n";
        } else {
            echo " - msg: " . ($decoded['message'] ?? 'sem mensagem') . "\n";
        }
    }
}

// ---- PARTE 3: Verificar arquivo api_comms.php no servidor ----
echo "\n" . str_repeat('=', 60) . "\n";
echo "<span style='color:#00d4ff;font-weight:bold;'>PARTE 3: VERIFICACAO DO ARQUIVO api_comms.php</span>\n\n";

$apiFile = __DIR__ . '/api_comms.php';
if (file_exists($apiFile)) {
    $content = file_get_contents($apiFile);
    $size = strlen($content);
    $lines = substr_count($content, "\n") + 1;
    echo "Arquivo: $apiFile\n";
    echo "Tamanho: $size bytes, $lines linhas\n";
    
    // Verificar versao
    if (preg_match('/v(\d+\.\d+\.\d+)/', $content, $m)) {
        echo "Versao no codigo: v" . $m[1] . "\n";
    }
    
    // Verificar se ensureTables ainda esta sendo chamada antes da definicao
    $ensureCallPos = strpos($content, 'ensureTables($pdo)');
    $ensureDefPos = strpos($content, 'function ensureTables');
    if ($ensureCallPos !== false) {
        echo "<span style='color:#fbbf24;'>AVISO</span> ensureTables encontrada na posicao $ensureCallPos\n";
        if ($ensureDefPos !== false) {
            echo "  Definicao na posicao $ensureDefPos\n";
            if ($ensureCallPos < $ensureDefPos) {
                echo "  <span style='color:#f87171;'>PROBLEMA: Chamada ANTES da definicao!</span>\n";
            }
        }
    } else {
        echo "<span style='color:#4ade80;'>OK</span> ensureTables nao e chamada no boot\n";
    }
    
    // Verificar se o switch/router existe
    if (strpos($content, "switch (\$action)") !== false) {
        echo "<span style='color:#4ade80;'>OK</span> Router switch encontrado\n";
    } else {
        echo "<span style='color:#f87171;'>FALHA</span> Router switch NAO encontrado!\n";
    }
    
    // Verificar se body_html esta na query de listTemplates
    if (strpos($content, "body_html") !== false) {
        echo "<span style='color:#4ade80;'>OK</span> body_html referenciado no codigo\n";
    } else {
        echo "<span style='color:#f87171;'>FALHA</span> body_html NAO encontrado no codigo!\n";
    }
    
    // Primeiras 5 linhas
    echo "\nPrimeiras 5 linhas do arquivo:\n";
    $fileLines = explode("\n", $content);
    for ($i = 0; $i < min(5, count($fileLines)); $i++) {
        echo "  " . ($i+1) . ": " . htmlspecialchars($fileLines[$i]) . "\n";
    }
    
} else {
    echo "<span style='color:#f87171;'>FALHA</span> Arquivo api_comms.php NAO encontrado!\n";
}

// ---- PARTE 4: Verificar .htaccess ----
echo "\n" . str_repeat('=', 60) . "\n";
echo "<span style='color:#00d4ff;font-weight:bold;'>PARTE 4: .htaccess</span>\n\n";

$htaccessFile = __DIR__ . '/.htaccess';
if (file_exists($htaccessFile)) {
    $htContent = file_get_contents($htaccessFile);
    echo "Arquivo: $htaccessFile (" . strlen($htContent) . " bytes)\n";
    echo "Conteudo:\n";
    echo htmlspecialchars($htContent) . "\n";
} else {
    echo "Nenhum .htaccess encontrado em " . __DIR__ . "\n";
    // Verificar diretorio pai
    $parentHt = dirname(__DIR__) . '/.htaccess';
    if (file_exists($parentHt)) {
        $htContent = file_get_contents($parentHt);
        echo "Encontrado em diretorio pai: $parentHt (" . strlen($htContent) . " bytes)\n";
        echo "Conteudo:\n";
        echo htmlspecialchars($htContent) . "\n";
    } else {
        echo "Nenhum .htaccess no diretorio pai tambem\n";
    }
}

// Testar fetch direto sem .php
echo "\n<span style='color:#00d4ff;font-weight:bold;'>PARTE 5: Teste URLs sem .php</span>\n\n";
$testUrls = [
    $baseUrl . '/api_comms.php?action=version',
    $baseUrl . '/api_comms?action=version',
];
foreach ($testUrls as $url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => [$cookieHeader],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    
    echo "URL: $url\n";
    echo "  HTTP: $httpCode";
    if ($redirectUrl) echo " -> Redirect: $redirectUrl";
    echo "\n";
    echo "  Body (100 chars): " . htmlspecialchars(substr($response, 0, 100)) . "\n\n";
}

// Testar com CURLOPT_FOLLOWLOCATION
echo "<span style='color:#fbbf24;'>Teste com follow redirects:</span>\n";
$ch = curl_init($baseUrl . '/api_comms.php?action=version');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTPHEADER => [$cookieHeader],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_FOLLOWLOCATION => true,
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
curl_close($ch);
echo "  Effective URL: $effectiveUrl\n";
echo "  HTTP: $httpCode\n";
echo "  Body: " . htmlspecialchars(substr($response, 0, 200)) . "\n";

echo "\n<span style='color:#4ade80;font-weight:bold;'>DIAGNOSTICO CONCLUIDO</span>\n";
echo "</pre>";
?>

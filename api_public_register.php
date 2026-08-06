<?php

// API Publica para Registro de Clientes
header('Content-Type: application/json; charset=utf-8');

// Allow CORS if needed, or stick to same origin
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . '/config/database.php';
// Debugging (Production Mode: Log errors only)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// ini_set('error_log', __DIR__ . '/error_log'); // Use server default or configure if needed

$config = require __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/ClientService.php';
require_once __DIR__ . '/classes/MailSender.php';
require_once __DIR__ . '/helpers/notification_helper.php';
require_once __DIR__ . '/helpers/automation_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    exit;
}

// 1. Verify reCAPTCHA
$recaptchaToken = $data['recaptcha_token'] ?? '';
$secretKey = $config['recaptcha']['secret_key'] ?? '';

if (!empty($secretKey) && !empty($recaptchaToken)) {
    $verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';
    $postData = http_build_query([
        'secret' => $secretKey,
        'response' => $recaptchaToken,
        'remoteip' => $_SERVER['REMOTE_ADDR']
    ]);

    $opts = [
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-type: application/x-www-form-urlencoded',
            'content' => $postData
        ]
    ];
    $context  = stream_context_create($opts);
    $response = file_get_contents($verifyUrl, false, $context);
    $result = json_decode($response, true);
    
    error_log("ReCAPTCHA Verify Result: " . print_r($result, true));

    if (!$result['success'] || ($result['score'] ?? 0) < 0.5) {
        error_log("ReCAPTCHA Failed: Score " . ($result['score'] ?? 'N/A'));
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Falha na verificação de segurança (reCAPTCHA)']);
        exit;
    }
} elseif (!empty($secretKey)) {
    // Se tem chave configurada mas nao veio token
    error_log("ReCAPTCHA Token Missing but Secret Key Set");
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Token de segurança obrigatório']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    $clientService = new ClientService($pdo, $config);
    $result = $clientService->createClient($data);
    
    // Log success only
    error_log("Public Register: New Client Created. ID: " . ($result['client_id'] ?? 'unknown'));

    // Send Welcome Email (tenta automação configurada antes do e-mail padrão)
    // Nunca enviamos a senha por e-mail — o cliente define a própria senha pelo link
    // de "Boas-vindas" abaixo, usando o mesmo mecanismo de token de
    // forgot_password_cliente.php/reset_password_cliente.php.
    try {
        $baseUrl = rtrim($config['app']['url'] ?? '', '/');
        $setPasswordLink = $baseUrl . '/login_cliente.php';

        try {
            $pdoUser = Database::getInstance()->getConnection();
            $stmtUser = $pdoUser->prepare("SELECT id FROM users WHERE email = ? AND role = 'client' LIMIT 1");
            $stmtUser->execute([$data['email']]);
            $newUserId = $stmtUser->fetchColumn();

            if ($newUserId) {
                $resetToken = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
                $pdoUser->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?")
                    ->execute([$resetToken, $expires, $newUserId]);
                $setPasswordLink = $baseUrl . '/reset_password_cliente.php?token=' . $resetToken;
            }
        } catch (Throwable $e) {
            error_log("Falha ao gerar link de definicao de senha: " . $e->getMessage());
        }

        $welcomeCtx = [
            'client' => ['id' => $result['client_id'], 'name' => $data['name'], 'email' => $data['email']],
            'email' => $data['email'],
            'set_password_link' => $setPasswordLink,
            'login_url' => $baseUrl . '/login_cliente.php'
        ];
        $welcomeTriggered = function_exists('triggerAutomation') ? triggerAutomation('client.welcome', $welcomeCtx) : false;
        if (!$welcomeTriggered) {
            sendWelcomeEmail($data['name'], $data['email'], $setPasswordLink);
        }
        error_log("Welcome email sent.");
    } catch(Exception $e) {
        error_log("Failed to send welcome email: " . $e->getMessage());
    }

    // Send Admin Notification (tenta automação configurada antes do e-mail padrão)
    try {
        $registeredTriggered = function_exists('triggerAutomation')
            ? triggerAutomation('client.registered', [
                'client' => ['id' => $result['client_id'], 'name' => $data['name'], 'email' => $data['email']]
            ])
            : false;
        if (!$registeredTriggered) {
            sendAdminNotification($data['name'], $data['email'], $result['client_id']);
        }
        error_log("Admin notification sent.");
    } catch(Exception $e) {
        error_log("Failed to send admin notification: " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => 'Cadastro realizado com sucesso! Verifique seu email.',
        'client_id' => $result['client_id']
    ]);

} catch (Exception $e) {
    error_log("FATAL ERROR in Public Register: " . $e->getMessage());
    error_log("Stack Trace: " . $e->getTraceAsString());
    http_response_code(400); 
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function sendWelcomeEmail($name, $email, $setPasswordLink) {
    global $config;
    $mailSender = new MailSender();

    $loginUrl = ($config['app']['url'] ?? '') . '/login_cliente.php';
    $setPasswordLink = $setPasswordLink ?: $loginUrl;
    $companyName = '3 Pixel Design';

    $subject = "Bem-vindo à $companyName!";

    $html = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #2563eb;'>Bem-vindo, $name!</h2>
        <p>Seu cadastro foi realizado com sucesso em nossa plataforma.</p>
        <p>Seu login é o e-mail <strong>$email</strong>. Clique no botão abaixo pra definir sua senha e acessar o painel:</p>
        <p style='text-align: center;'>
            <a href='$setPasswordLink' style='background-color: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold;'>Definir minha senha</a>
        </p>
        <p style='margin-top: 30px; font-size: 12px; color: #9ca3af;'>Se você não realizou este cadastro, entre em contato conosco imediatamente.</p>
    </div>
    ";

    $mailSender->send([
        'to' => [$email],
        'subject' => $subject,
        'html' => $html
    ]);
}

function sendAdminNotification($clientName, $clientEmail, $clientId) {
    global $pdo; // Need PDO to find admins
    
    try {
        $stmt = $pdo->query("SELECT email, id FROM users WHERE role = 'admin' AND status = 'active'");
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $adminEmails = array_column($admins, 'email');
        
        if (empty($adminEmails)) return;

        $mailSender = new MailSender();
        $subject = "Novo Cliente Cadastrado: $clientName";
        
        $html = "
        <div style='font-family: Arial, sans-serif;'>
            <h3>Novo Cadastro no Site</h3>
            <p>Um novo cliente se cadastrou pela área pública.</p>
            <ul>
                <li><strong>Nome:</strong> $clientName</li>
                <li><strong>Email:</strong> $clientEmail</li>
                <li><strong>ID:</strong> $clientId</li>
                <li><strong>Data:</strong> " . date('d/m/Y H:i') . "</li>
            </ul>
        </div>
        ";

        $mailSender->send([
            'to' => $adminEmails,
            'subject' => $subject,
            'html' => $html
        ]);

        // Também enviar notificação interna no painel
        foreach ($admins as $admin) {
            sendNotification($admin['id'], 'Novo Cliente', "$clientName se cadastrou.", 'info');
        }

    } catch (Exception $e) {
        error_log("Failed to notify admins: " . $e->getMessage());
    }
}

?>

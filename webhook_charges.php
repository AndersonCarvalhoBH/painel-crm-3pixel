<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Webhook para Cobranças Avulsas - Asaas
 * Recebe notificações de mudança de status
 */

// Log de requisições
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/webhook_charges.log');

require_once __DIR__ . '/config/database.php';

// Capturar dados do webhook
$rawData = file_get_contents('php://input');
$data = json_decode($rawData, true);

// Log da requisição
error_log("Webhook Charges recebido: " . $rawData);

if (!$data || !isset($data['event'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payload']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    $event = $data['event'];
    $payment = $data['payment'] ?? [];
    
    if (empty($payment['id'])) {
        throw new Exception('Payment ID não encontrado');
    }
    
    $asaasPaymentId = $payment['id'];
    
    // Buscar cobrança no banco
    $stmt = $pdo->prepare("SELECT id, status FROM one_time_charges WHERE asaas_payment_id = ?");
    $stmt->execute([$asaasPaymentId]);
    $charge = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$charge) {
        error_log("Cobrança não encontrada para payment_id: $asaasPaymentId");
        http_response_code(404);
        echo json_encode(['error' => 'Charge not found']);
        exit;
    }
    
    $chargeId = $charge['id'];
    $currentStatus = $charge['status'];
    
    // Mapear eventos do Asaas para status do sistema
    $statusMap = [
        'PAYMENT_RECEIVED' => 'paid',
        'PAYMENT_CONFIRMED' => 'paid',
        'PAYMENT_OVERDUE' => 'overdue',
        'PAYMENT_DELETED' => 'cancelled',
        'PAYMENT_RESTORED' => 'pending'
    ];
    
    $newStatus = $statusMap[$event] ?? null;
    
    if (!$newStatus) {
        error_log("Evento não mapeado: $event");
        http_response_code(200);
        echo json_encode(['message' => 'Event ignored']);
        exit;
    }
    
    // Atualizar status da cobrança
    if ($newStatus === 'paid') {
        $stmt = $pdo->prepare("
            UPDATE one_time_charges 
            SET status = ?, 
                paid_at = NOW(), 
                paid_value = ?,
                payment_method = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $newStatus,
            $payment['value'] ?? 0,
            $payment['billingType'] ?? 'UNDEFINED',
            $chargeId
        ]);
        
        // Enviar e-mail de confirmação
        sendPaymentConfirmationEmail($pdo, $chargeId);
        
    } else {
        $stmt = $pdo->prepare("UPDATE one_time_charges SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $chargeId]);
    }
    
    error_log("Cobrança #$chargeId atualizada: $currentStatus -> $newStatus");
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'charge_id' => $chargeId,
        'old_status' => $currentStatus,
        'new_status' => $newStatus
    ]);
    
} catch (Exception $e) {
    error_log("Erro no webhook: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * Enviar e-mail de confirmação de pagamento
 */
function sendPaymentConfirmationEmail($pdo, $chargeId) {
    try {
        // Buscar dados da cobrança
        $stmt = $pdo->prepare("SELECT * FROM charges_view WHERE id = ?");
        $stmt->execute([$chargeId]);
        $charge = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$charge) return;
        
        // Buscar configurações
        $stmt = $pdo->query("SELECT `key`, `value` FROM app_settings");
        $settings = [];
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
            $settings[$row['key']] = $row['value'];
        }
        
        $companyName = $settings['company_name'] ?? '3 Pixel Design';
        $companyEmail = $settings['company_email'] ?? 'contato@3pixeldesign.com.br';
        
        // Preparar e-mail
        $to = $charge['customer_email'];
        $subject = "Pagamento Confirmado - $companyName";
        
        $message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #667eea; color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 20px; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
                .button { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; }
                .amount { font-size: 32px; font-weight: bold; color: #10b981; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✅ Pagamento Confirmado!</h1>
                </div>
                <div class='content'>
                    <p>Olá <strong>{$charge['customer_name']}</strong>,</p>
                    
                    <p>Confirmamos o recebimento do seu pagamento!</p>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <div class='amount'>R$ " . number_format($charge['paid_value'] ?? $charge['total_amount'], 2, ',', '.') . "</div>
                        <p style='color: #666;'>Pago em " . date('d/m/Y', strtotime($charge['paid_at'])) . "</p>
                    </div>
                    
                    <h3>Detalhes da Cobrança:</h3>
                    <p><strong>Descrição:</strong> {$charge['description']}</p>
                    <p><strong>Número da Fatura:</strong> {$charge['asaas_invoice_number']}</p>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='{$charge['asaas_invoice_url']}' class='button'>Ver Comprovante</a>
                    </div>
                    
                    <p>Obrigado pela sua preferência!</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " $companyName. Todos os direitos reservados.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $companyName . ' <' . $companyEmail . '>',
            'Reply-To: ' . $companyEmail
        ];
        
        mail($to, $subject, $message, implode("\r\n", $headers));
        
        error_log("E-mail de confirmação enviado para: $to");
        
    } catch (Exception $e) {
        error_log("Erro ao enviar e-mail: " . $e->getMessage());
    }
}
?>

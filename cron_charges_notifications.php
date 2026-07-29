<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Cron Job - Notificações de Cobranças
 * Envia lembretes de vencimento
 * Executar diariamente: 0 9 * * * php cron_charges_notifications.php
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/automation_helper.php';

echo "🔔 CRON - NOTIFICAÇÕES DE COBRANÇAS\n";
echo str_repeat('=', 60) . "\n\n";

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Buscar configurações
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings");
    $settings = [];
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $companyName = $settings['company_name'] ?? '3 Pixel Design';
    $companyEmail = $settings['company_email'] ?? 'contato@3pixeldesign.com.br';
    
    // 1. Cobranças vencendo em 3 dias
    echo "📅 Buscando cobranças vencendo em 3 dias...\n";
    $stmt = $pdo->query("
        SELECT * FROM charges_view 
        WHERE status = 'pending' 
        AND DATEDIFF(due_date, CURDATE()) = 3
    ");
    $charges3Days = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "   Encontradas: " . count($charges3Days) . "\n\n";
    
    foreach ($charges3Days as $charge) {
        sendReminderEmail($charge, 3, $companyName, $companyEmail);
    }
    
    // 2. Cobranças vencendo amanhã
    echo "⚠️  Buscando cobranças vencendo amanhã...\n";
    $stmt = $pdo->query("
        SELECT * FROM charges_view 
        WHERE status = 'pending' 
        AND DATEDIFF(due_date, CURDATE()) = 1
    ");
    $charges1Day = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "   Encontradas: " . count($charges1Day) . "\n\n";
    
    foreach ($charges1Day as $charge) {
        sendReminderEmail($charge, 1, $companyName, $companyEmail);
    }
    
    // 3. Cobranças vencidas hoje
    echo "🚨 Buscando cobranças vencidas hoje...\n";
    $stmt = $pdo->query("
        SELECT * FROM charges_view 
        WHERE status = 'pending' 
        AND DATE(due_date) = CURDATE()
    ");
    $chargesOverdue = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "   Encontradas: " . count($chargesOverdue) . "\n\n";
    
    foreach ($chargesOverdue as $charge) {
        // Atualizar status para overdue
        $stmtUpdate = $pdo->prepare("UPDATE one_time_charges SET status = 'overdue' WHERE id = ?");
        $stmtUpdate->execute([$charge['id']]);

        sendOverdueEmail($charge, $companyName, $companyEmail);

        if (function_exists('triggerAutomation') && !empty($charge['customer_email'])) {
            triggerAutomation('invoice.overdue', [
                'client' => ['id' => $charge['client_id'], 'name' => $charge['customer_name'], 'email' => $charge['customer_email']],
                'invoice' => [
                    'amount' => number_format($charge['total_amount'], 2, ',', '.'),
                    'due_date' => date('d/m/Y', strtotime($charge['due_date'])),
                    'description' => $charge['description'],
                    'url' => $charge['asaas_invoice_url'] ?? ''
                ],
                'email' => $charge['customer_email']
            ]);
        }
    }
    
    echo "\n" . str_repeat('=', 60) . "\n";
    echo "✅ Notificações enviadas com sucesso!\n";
    echo "   • 3 dias: " . count($charges3Days) . " e-mails\n";
    echo "   • 1 dia: " . count($charges1Day) . " e-mails\n";
    echo "   • Vencidas: " . count($chargesOverdue) . " e-mails\n";
    
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}

/**
 * Enviar e-mail de lembrete
 */
function sendReminderEmail($charge, $daysUntilDue, $companyName, $companyEmail) {
    $to = $charge['customer_email'];
    $subject = "Lembrete: Cobrança vence em $daysUntilDue " . ($daysUntilDue > 1 ? 'dias' : 'dia');
    
    $urgencyClass = $daysUntilDue === 1 ? 'warning' : 'info';
    $urgencyColor = $daysUntilDue === 1 ? '#f59e0b' : '#3b82f6';
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: $urgencyColor; color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            .button { display: inline-block; padding: 12px 24px; background: $urgencyColor; color: white; text-decoration: none; border-radius: 5px; }
            .amount { font-size: 28px; font-weight: bold; color: #1f2937; }
            .alert { background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>⏰ Lembrete de Pagamento</h1>
            </div>
            <div class='content'>
                <p>Olá <strong>{$charge['customer_name']}</strong>,</p>
                
                <div class='alert'>
                    <strong>⚠️ Sua cobrança vence em $daysUntilDue " . ($daysUntilDue > 1 ? 'dias' : 'dia') . "!</strong>
                </div>
                
                <p>Este é um lembrete amigável sobre sua cobrança pendente:</p>
                
                <h3>Detalhes da Cobrança:</h3>
                <p><strong>Descrição:</strong> {$charge['description']}</p>
                <p><strong>Vencimento:</strong> " . date('d/m/Y', strtotime($charge['due_date'])) . "</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <div class='amount'>R$ " . number_format($charge['total_amount'], 2, ',', '.') . "</div>
                </div>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='https://painel.3pixeldesign.com.br/pagar.php?id={$charge['id']}' class='button'>Pagar Agora</a>
                </div>
                
                <p>Evite multas e juros pagando antes do vencimento!</p>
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
    
    if (mail($to, $subject, $message, implode("\r\n", $headers))) {
        echo "   ✅ E-mail enviado: $to (vence em $daysUntilDue dias)\n";
    } else {
        echo "   ❌ Erro ao enviar: $to\n";
    }
}

/**
 * Enviar e-mail de cobrança vencida
 */
function sendOverdueEmail($charge, $companyName, $companyEmail) {
    $to = $charge['customer_email'];
    $subject = "URGENTE: Cobrança Vencida - $companyName";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #dc2626; color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            .button { display: inline-block; padding: 12px 24px; background: #dc2626; color: white; text-decoration: none; border-radius: 5px; }
            .amount { font-size: 28px; font-weight: bold; color: #dc2626; }
            .alert { background: #fee2e2; border-left: 4px solid #dc2626; padding: 15px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🚨 Cobrança Vencida</h1>
            </div>
            <div class='content'>
                <p>Olá <strong>{$charge['customer_name']}</strong>,</p>
                
                <div class='alert'>
                    <strong>⚠️ Sua cobrança está vencida!</strong><br>
                    Vencimento: " . date('d/m/Y', strtotime($charge['due_date'])) . "
                </div>
                
                <p>Identificamos que sua cobrança está em atraso. Para evitar multas e juros adicionais, regularize sua situação o quanto antes.</p>
                
                <h3>Detalhes da Cobrança:</h3>
                <p><strong>Descrição:</strong> {$charge['description']}</p>
                <p><strong>Vencimento:</strong> " . date('d/m/Y', strtotime($charge['due_date'])) . "</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <div class='amount'>R$ " . number_format($charge['total_amount'], 2, ',', '.') . "</div>
                </div>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='https://painel.3pixeldesign.com.br/pagar.php?id={$charge['id']}' class='button'>Pagar Agora</a>
                </div>
                
                <p>Em caso de dúvidas, entre em contato conosco.</p>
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
    
    if (mail($to, $subject, $message, implode("\r\n", $headers))) {
        echo "   ✅ E-mail de vencimento enviado: $to\n";
    } else {
        echo "   ❌ Erro ao enviar: $to\n";
    }
}
?>

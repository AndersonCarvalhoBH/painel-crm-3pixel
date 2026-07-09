<?php
// track_email.php - Rastreia abertura de emails
header('Content-Type: image/gif');

// Imagem 1x1 transparente
$pixel = base64_decode('R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==');

if (isset($_GET['id'])) {
    $logId = $_GET['id'];
    
    // Validar ID numerico para segurança
    if (is_numeric($logId)) {
        require_once __DIR__ . '/config/database.php';
        require_once __DIR__ . '/classes/NotificationSystem.php';
        
        try {
            $pdo = Database::getInstance()->getConnection();
            
            // Verificar se ja foi aberto para evitar spam de logs, mas atualizamos o timestamp
            // Na verdade, queremos saber a PRIMEIRA abertura, ou atualizar o 'opened_at' se for null
            
            $stmt = $pdo->prepare("SELECT * FROM email_logs WHERE id = ?");
            $stmt->execute([$logId]);
            $log = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($log && $log['opened_at'] === null) {
                // Atualizar log
                $pdo->prepare("UPDATE email_logs SET opened_at = NOW() WHERE id = ?")->execute([$logId]);
                
                // Opcional: Notificar Admins
                // NotificationSystem::notifyAdmins('E-mail Lido', "O email enviado para {$log['to_emails']} (Assunto: {$log['subject']}) foi aberto.", 'info');
                // (Comentado para não inundar o painel, mas disponível se quiser)
            }
            
        } catch (Exception $e) {
            // Silencioso
            error_log('Erro no tracking de email: ' . $e->getMessage());
        }
    }
}

echo $pixel;
exit;

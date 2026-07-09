<?php
// helpers/notification_helper.php
require_once __DIR__ . '/../config/database.php';

if (!function_exists('sendNotification')) {
    /**
     * Envia uma notificação para um usuário
     * 
     * @param int $userId ID do usuário (users.id)
     * @param string $title Título da notificação
     * @param string $message Mensagem
     * @param string $type Tipo: info, success, warning, critical
     * @return bool
     */
    function sendNotification($userId, $title, $message, $type = 'info') {
        try {
            // Garante conexão
            $pdo = Database::getInstance()->getConnection();
            
            // Valida dados básicos
            if (!$userId || !$title || !$message) return false;

            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, is_read, created_at) 
                VALUES (:uid, :title, :msg, :type, 0, NOW())
            ");
            
            $stmt->execute([
                'uid' => $userId,
                'title' => $title,
                'msg' => $message,
                'type' => $type
            ]);
            
            return true;
        } catch (Exception $e) {
            // Log silencioso para não quebrar o fluxo principal
            if (function_exists('error_log')) {
                error_log("Failed to send notification to User $userId: " . $e->getMessage());
            }
            return false;
        }
    }
}

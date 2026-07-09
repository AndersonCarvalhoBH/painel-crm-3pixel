<?php
/**
 * Sistema de Rate Limiting para proteger contra spam e ataques
 */

class RateLimiter {
    private $pdo;
    private $tableName = 'rate_limits';
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->createTableIfNotExists();
    }
    
    /**
     * Criar tabela de rate limiting se não existir
     */
    private function createTableIfNotExists() {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS rate_limits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                identifier VARCHAR(255) NOT NULL,
                action VARCHAR(100) NOT NULL,
                attempts INT DEFAULT 1,
                last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                blocked_until TIMESTAMP NULL,
                INDEX idx_identifier_action (identifier, action),
                INDEX idx_blocked_until (blocked_until)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
    
    /**
     * Verificar se o IP/identificador está bloqueado
     * 
     * @param string $identifier IP ou identificador único
     * @param string $action Ação sendo executada (ex: 'checkout_submit')
     * @param int $maxAttempts Máximo de tentativas permitidas
     * @param int $windowMinutes Janela de tempo em minutos
     * @param int $blockMinutes Tempo de bloqueio em minutos
     * @return array ['allowed' => bool, 'remaining' => int, 'reset_at' => timestamp]
     */
    public function check($identifier, $action, $maxAttempts = 3, $windowMinutes = 60, $blockMinutes = 60) {
        // Limpar registros antigos
        $this->cleanup($windowMinutes);
        
        // Verificar se está bloqueado
        $stmt = $this->pdo->prepare("
            SELECT blocked_until, attempts 
            FROM rate_limits 
            WHERE identifier = ? AND action = ? AND blocked_until > NOW()
        ");
        $stmt->execute([$identifier, $action]);
        $blocked = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($blocked) {
            return [
                'allowed' => false,
                'remaining' => 0,
                'reset_at' => strtotime($blocked['blocked_until']),
                'message' => 'Muitas tentativas. Tente novamente em ' . $this->getTimeRemaining($blocked['blocked_until'])
            ];
        }
        
        // Verificar tentativas na janela de tempo
        $stmt = $this->pdo->prepare("
            SELECT attempts, last_attempt 
            FROM rate_limits 
            WHERE identifier = ? AND action = ? 
            AND last_attempt > DATE_SUB(NOW(), INTERVAL ? MINUTE)
        ");
        $stmt->execute([$identifier, $action, $windowMinutes]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$record) {
            // Primeira tentativa
            return [
                'allowed' => true,
                'remaining' => $maxAttempts - 1,
                'reset_at' => time() + ($windowMinutes * 60)
            ];
        }
        
        $attempts = $record['attempts'];
        
        if ($attempts >= $maxAttempts) {
            // Bloquear
            $this->block($identifier, $action, $blockMinutes);
            
            return [
                'allowed' => false,
                'remaining' => 0,
                'reset_at' => time() + ($blockMinutes * 60),
                'message' => "Limite de tentativas excedido. Tente novamente em {$blockMinutes} minutos."
            ];
        }
        
        return [
            'allowed' => true,
            'remaining' => $maxAttempts - $attempts,
            'reset_at' => strtotime($record['last_attempt']) + ($windowMinutes * 60)
        ];
    }
    
    /**
     * Registrar uma tentativa
     */
    public function hit($identifier, $action) {
        $stmt = $this->pdo->prepare("
            INSERT INTO rate_limits (identifier, action, attempts, last_attempt)
            VALUES (?, ?, 1, NOW())
            ON DUPLICATE KEY UPDATE 
                attempts = attempts + 1,
                last_attempt = NOW()
        ");
        $stmt->execute([$identifier, $action]);
    }
    
    /**
     * Bloquear identificador
     */
    private function block($identifier, $action, $minutes) {
        $stmt = $this->pdo->prepare("
            UPDATE rate_limits 
            SET blocked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE)
            WHERE identifier = ? AND action = ?
        ");
        $stmt->execute([$minutes, $identifier, $action]);
    }
    
    /**
     * Resetar contador para um identificador
     */
    public function reset($identifier, $action) {
        $stmt = $this->pdo->prepare("
            DELETE FROM rate_limits 
            WHERE identifier = ? AND action = ?
        ");
        $stmt->execute([$identifier, $action]);
    }
    
    /**
     * Limpar registros antigos
     */
    private function cleanup($windowMinutes) {
        $this->pdo->exec("
            DELETE FROM rate_limits 
            WHERE last_attempt < DATE_SUB(NOW(), INTERVAL {$windowMinutes} MINUTE)
            AND blocked_until IS NULL
        ");
    }
    
    /**
     * Calcular tempo restante até desbloqueio
     */
    private function getTimeRemaining($blockedUntil) {
        $diff = strtotime($blockedUntil) - time();
        
        if ($diff < 60) {
            return $diff . ' segundos';
        }
        
        $minutes = ceil($diff / 60);
        return $minutes . ' minuto' . ($minutes > 1 ? 's' : '');
    }
    
    /**
     * Obter IP do cliente
     */
    public static function getClientIP() {
        $ip = '';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
        
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}
?>

<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');

/**
 * Sistema de Logs Centralizado
 * 
 * Gerencia logs de forma controlada por ambiente
 * Evita vazamento de informações sensíveis em produção
 * 
 * @version 1.0.0
 */

class Logger {
    
    private static $instance = null;
    private $logDir;
    private $environment;
    private $enabled;
    
    private function __construct() {
        $this->logDir = __DIR__ . '/../logs';
        $this->environment = $this->detectEnvironment();
        $this->enabled = $this->environment !== 'production';
        
        // Criar diretório de logs se não existir
        if (!is_dir($this->logDir)) {
            mkdir($this->logDir, 0755, true);
        }
        
        // Criar .htaccess para proteger logs
        $htaccessPath = $this->logDir . '/.htaccess';
        if (!file_exists($htaccessPath)) {
            file_put_contents($htaccessPath, "Deny from all\n");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Detectar ambiente (development, staging, production)
     */
    private function detectEnvironment() {
        // Verificar variável de ambiente
        $env = getenv('APP_ENV');
        if ($env) {
            return $env;
        }
        
        // Detectar por domínio
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        if (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) {
            return 'development';
        }
        
        // Por padrão, considerar produção (mais seguro)
        return 'production';
    }
    
    /**
     * Log de informação
     */
    public function info($message, $context = []) {
        $this->log('INFO', $message, $context);
    }
    
    /**
     * Log de aviso
     */
    public function warning($message, $context = []) {
        $this->log('WARNING', $message, $context);
    }
    
    /**
     * Log de erro
     */
    public function error($message, $context = []) {
        $this->log('ERROR', $message, $context);
    }
    
    /**
     * Log de debug (apenas em desenvolvimento)
     */
    public function debug($message, $context = []) {
        if ($this->environment === 'development') {
            $this->log('DEBUG', $message, $context);
        }
    }
    
    /**
     * Log de requisição AJAX
     */
    public function ajax($endpoint, $method, $data = [], $response = null) {
        if (!$this->enabled) {
            return;
        }
        
        $logData = [
            'endpoint' => $endpoint,
            'method' => $method,
            'data' => $data,
            'response' => $response,
            'user_id' => $_SESSION['user_id'] ?? null,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null
        ];
        
        $this->log('AJAX', "Request to $endpoint", $logData);
    }
    
    /**
     * Método principal de log
     */
    private function log($level, $message, $context = []) {
        if (!$this->enabled && $level !== 'ERROR') {
            return; // Em produção, só loga erros
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $logFile = $this->logDir . '/' . date('Y-m-d') . '.log';
        
        // Formatar contexto
        $contextStr = '';
        if (!empty($context)) {
            $contextStr = ' | Context: ' . json_encode($context, JSON_UNESCAPED_UNICODE);
        }
        
        // Montar linha de log
        $logLine = "[$timestamp] [$level] $message$contextStr\n";
        
        // Escrever no arquivo
        file_put_contents($logFile, $logLine, FILE_APPEND);
        
        // Em desenvolvimento, também logar no error_log do PHP
        if ($this->environment === 'development') {
            error_log("[$level] $message");
        }
    }
    
    /**
     * Limpar logs antigos (manter apenas últimos 30 dias)
     */
    public function cleanOldLogs($days = 30) {
        $files = glob($this->logDir . '/*.log');
        $cutoff = time() - ($days * 24 * 60 * 60);
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoff) {
                unlink($file);
            }
        }
    }
    
    /**
     * Obter ambiente atual
     */
    public function getEnvironment() {
        return $this->environment;
    }
    
    /**
     * Verificar se logs estão habilitados
     */
    public function isEnabled() {
        return $this->enabled;
    }
}

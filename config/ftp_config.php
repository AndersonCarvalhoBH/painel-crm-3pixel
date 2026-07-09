<?php
/**
 * Conexão FTP para deploy. Credenciais vêm exclusivamente do .env (FTP_*) via config.php —
 * não duplicar a senha aqui ou em novos scripts.
 */

class FTPDeploy {
    private $host;
    private $port;
    private $username;
    private $password;
    private $timeout = 30;
    private $passive = true;

    public $connection;

    public function __construct() {
        $config = require __DIR__ . '/config.php';

        $this->host = $config['ftp']['host'];
        $this->port = $config['ftp']['port'];
        $this->username = $config['ftp']['user'];
        $this->password = $config['ftp']['pass'];

        if (!$this->host || !$this->username || !$this->password) {
            throw new Exception('Credenciais de FTP não configuradas (verifique FTP_HOST/FTP_USER/FTP_PASSWORD no .env)');
        }

        $this->connect();
    }

    /**
     * Estabelece conexão FTP
     */
    private function connect() {
        $this->connection = @ftp_connect($this->host, $this->port, $this->timeout);

        if (!$this->connection) {
            throw new Exception('Falha ao conectar ao servidor FTP');
        }

        $login = @ftp_login($this->connection, $this->username, $this->password);

        if (!$login) {
            throw new Exception('Falha no login FTP');
        }

        ftp_pasv($this->connection, $this->passive);
    }

    /**
     * Testa a conexão FTP listando diretórios
     */
    public function testConnection() {
        $currentDir = ftp_pwd($this->connection);
        $files = ftp_nlist($this->connection, '.');

        return [
            'current_dir' => $currentDir,
            'files' => is_array($files) ? $files : [],
        ];
    }

    /**
     * Faz upload de um arquivo. Retorna true/false, nunca imprime credenciais.
     */
    public function uploadFile($localPath, $remotePath) {
        return ftp_put($this->connection, $remotePath, $localPath, FTP_BINARY);
    }

    /**
     * Tamanho do arquivo remoto (-1 se o servidor não suportar o comando SIZE)
     */
    public function remoteSize($remotePath) {
        return ftp_size($this->connection, $remotePath);
    }

    /**
     * Cria diretório remoto se não existir
     */
    public function createDirectory($remotePath) {
        return @ftp_mkdir($this->connection, $remotePath) !== false;
    }

    /**
     * Fecha a conexão FTP
     */
    public function close() {
        if ($this->connection) {
            ftp_close($this->connection);
            $this->connection = null;
        }
    }
}

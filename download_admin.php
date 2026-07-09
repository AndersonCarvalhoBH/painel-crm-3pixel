<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
require_once __DIR__ . '/config/ftp_config.php';
$ftp = new FTPDeploy();
$remote = '/admin.php';
$local = __DIR__ . '/admin_from_server.php';
if (ftp_get($ftp->connection, $local, $remote, FTP_BINARY)) {
    echo "Baixado admin.php\n";
} else {
    echo "Falha ao baixar admin.php\n";
}
$ftp->close();
?>

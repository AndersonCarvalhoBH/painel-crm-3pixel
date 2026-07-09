<?php
/**
 * Deploy de arquivos individuais para produção via FTP.
 *
 * Uso (CLI, a partir da raiz do projeto):
 *   php tools/deploy_files.php caminho/arquivo1.php caminho/arquivo2.php ...
 *
 * - Só recebe uma lista explícita de arquivos (nunca "tudo" ou uma pasta inteira).
 * - Credenciais vêm do .env via config/ftp_config.php — nunca são impressas aqui.
 * - Cada arquivo é validado (precisa existir, estar dentro do projeto, e não ser
 *   um arquivo de configuração/segredo) antes do upload.
 * - Loga cada deploy em tools/deploy_log.txt (data + arquivos + sucesso/falha, sem senhas).
 * - Este script é ferramenta local: nunca deve ser enviado para produção
 *   (tools/ já é bloqueado por tools/.htaccess, mas mesmo assim não inclua no deploy).
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Este script só pode ser executado via linha de comando.');
}

$projectRoot = realpath(__DIR__ . '/..');
require_once $projectRoot . '/config/ftp_config.php';

// Arquivos que nunca podem ser enviados por este script, mesmo se pedidos por engano
$denyList = [
    '.env',
    '.env.server',
];
function isDenied($relativePath, $denyList) {
    $base = basename($relativePath);
    foreach ($denyList as $d) {
        if ($base === $d) return true;
    }
    if (strpos($relativePath, 'config/') === 0 || strpos($relativePath, 'config\\') === 0) {
        return true; // arquivos de configuração/segredos nunca sobem por aqui
    }
    return false;
}

$files = array_slice($argv, 1);
if (empty($files)) {
    fwrite(STDERR, "Uso: php tools/deploy_files.php arquivo1.php arquivo2.php ...\n");
    exit(1);
}

// Valida todos os arquivos antes de conectar em qualquer coisa
$toDeploy = [];
foreach ($files as $relativePath) {
    $relativePath = str_replace('\\', '/', $relativePath);

    if (isDenied($relativePath, $denyList)) {
        fwrite(STDERR, "BLOQUEADO (nunca enviado por este script): {$relativePath}\n");
        exit(1);
    }

    $localPath = realpath($projectRoot . '/' . $relativePath);
    if (!$localPath || strpos($localPath, $projectRoot) !== 0 || !is_file($localPath)) {
        fwrite(STDERR, "Arquivo não encontrado ou fora do projeto: {$relativePath}\n");
        exit(1);
    }

    $toDeploy[] = ['relative' => $relativePath, 'local' => $localPath];
}

echo "Vou enviar " . count($toDeploy) . " arquivo(s):\n";
foreach ($toDeploy as $f) {
    echo "  - {$f['relative']}\n";
}

try {
    $ftp = new FTPDeploy();
} catch (Exception $e) {
    fwrite(STDERR, "Falha na conexão FTP: " . $e->getMessage() . "\n");
    exit(1);
}

$logLines = [];
$hasFailure = false;
$timestamp = date('Y-m-d H:i:s');

foreach ($toDeploy as $f) {
    $remotePath = '/' . $f['relative'];
    $localSize = filesize($f['local']);

    $ok = $ftp->uploadFile($f['local'], $remotePath);
    $remoteSize = $ok ? $ftp->remoteSize($remotePath) : -1;
    $sizeMatches = ($remoteSize === $localSize) || $remoteSize === -1; // -1 = servidor não suporta SIZE

    if ($ok && $sizeMatches) {
        echo "OK   {$f['relative']} ({$localSize} bytes)\n";
        $logLines[] = "{$timestamp} OK   {$f['relative']} ({$localSize} bytes)";
    } elseif ($ok) {
        echo "AVISO {$f['relative']} enviado mas tamanho remoto ({$remoteSize}) difere do local ({$localSize})\n";
        $logLines[] = "{$timestamp} AVISO {$f['relative']} tamanho remoto={$remoteSize} local={$localSize}";
        $hasFailure = true;
    } else {
        echo "FALHA {$f['relative']}\n";
        $logLines[] = "{$timestamp} FALHA {$f['relative']}";
        $hasFailure = true;
    }
}

$ftp->close();

file_put_contents(__DIR__ . '/deploy_log.txt', implode("\n", $logLines) . "\n", FILE_APPEND);

exit($hasFailure ? 1 : 0);

<?php
/**
 * Script para limpar cache OPcache do servidor
 * Acesse: https://painel.3pixeldesign.com.br/clear_opcache.php
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Limpar Cache PHP</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        h1 { color: #333; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🔧 Limpar Cache do Servidor PHP</h1>
    
    <?php
    $cleared = false;
    $message = '';
    
    // Limpar OPcache
    if (function_exists('opcache_reset')) {
        if (opcache_reset()) {
            $cleared = true;
            $message .= "✓ OPcache limpo com sucesso!<br>";
        } else {
            $message .= "✗ Falha ao limpar OPcache<br>";
        }
        
        $status = opcache_get_status();
        if ($status) {
            $message .= "<br><strong>Status do OPcache:</strong><br>";
            $message .= "- Scripts em cache: " . $status['opcache_statistics']['num_cached_scripts'] . "<br>";
            $message .= "- Memória usada: " . round($status['memory_usage']['used_memory'] / 1024 / 1024, 2) . " MB<br>";
            $message .= "- Memória livre: " . round($status['memory_usage']['free_memory'] / 1024 / 1024, 2) . " MB<br>";
        }
    } else {
        $message .= "⚠ OPcache não está ativo neste servidor<br>";
    }
    
    // Limpar cache de realpath
    if (function_exists('clearstatcache')) {
        clearstatcache(true);
        $message .= "✓ Cache de arquivos (realpath) limpo<br>";
    }
    
    if ($cleared) {
        echo "<div class='success'>{$message}</div>";
        echo "<div class='info'><strong>Próximos passos:</strong><br>";
        echo "1. Limpe o cache do navegador (Ctrl+Shift+Delete)<br>";
        echo "2. Recarregue a página do projeto (Ctrl+F5)<br>";
        echo "3. As alterações devem aparecer agora!</div>";
    } else {
        echo "<div class='error'>{$message}</div>";
        echo "<div class='info'><strong>Alternativa:</strong><br>";
        echo "Se o OPcache não está ativo, o problema pode ser:<br>";
        echo "- Cache do navegador (limpe com Ctrl+Shift+Delete)<br>";
        echo "- Cache de proxy/CDN (se houver)<br>";
        echo "- Arquivo não foi enviado corretamente</div>";
    }
    ?>
    
    <hr>
    <p><small>Última execução: <?= date('d/m/Y H:i:s') ?></small></p>
    <p><a href="?" style="color: #007bff;">🔄 Executar novamente</a></p>
</body>
</html>

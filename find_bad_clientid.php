<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
$file = 'i:\Meu Drive\BACKUP NOVO - 18-09-2024\3 PIXEL\MEUS PROJETOS IA\painel CRM 3 pixel\ficha_cliente.php';
$lines = file($file);
foreach ($lines as $i => $line) {
    if (preg_match('/clientid/i', $line)) {
        // Exclude client_id (underscore)
        if (!preg_match('/client_id/i', $line)) {
            echo "LINE " . ($i+1) . ": " . trim($line) . "\n";
        }
    }
}
echo "DONE";

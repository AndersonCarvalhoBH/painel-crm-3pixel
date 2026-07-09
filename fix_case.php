<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
$file = 'i:\Meu Drive\BACKUP NOVO - 18-09-2024\3 PIXEL\MEUS PROJETOS IA\painel CRM 3 pixel\ficha_cliente.php';
$content = file_get_contents($file);

// Case insensitive replacement of JS style variable usage
// This is risky but let's try to find them first
preg_match_all('/\bclientid\b/i', $content, $matches);
foreach ($matches[0] as $m) {
    echo "Found match: $m\n";
}

// We want to change any "clientid" (no underscore) to "clientId" (Capital D)
// ONLY if it's NOT inside a string like 'clientid' (maybe?)
// Actually, let's just be aggressive on the variable name
$newContent = preg_replace('/\bclientid\b/', 'clientId', $content);

if ($newContent !== $content) {
    file_put_contents($file, $newContent);
    echo "SUCCESS: Replaced clientid with clientId\n";
} else {
    echo "NO CHANGES: clientid (lowercase d) not found as a whole word\n";
}

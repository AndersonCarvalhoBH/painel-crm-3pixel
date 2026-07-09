<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();

echo "Colunas de CLIENTS:\n";
$cols = $pdo->query("SHOW COLUMNS FROM clients")->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $col) {
    echo $col['Field'] . " (" . $col['Type'] . ")\n";
}

echo "\n\nColunas de PROJECTS:\n";
$cols = $pdo->query("SHOW COLUMNS FROM projects")->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $col) {
    echo $col['Field'] . " (" . $col['Type'] . ")\n";
}
?>

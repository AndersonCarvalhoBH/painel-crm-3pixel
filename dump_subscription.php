<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();

try {
    $stmt = $pdo->query("SELECT * FROM subscriptions LIMIT 1");
    $sub = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($sub);
    echo "</pre>";
    
    $stmt = $pdo->query("SELECT status, COUNT(*) as c FROM subscriptions GROUP BY status");
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>Status Stats:\n";
    print_r($stats);
    echo "</pre>";
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
?>

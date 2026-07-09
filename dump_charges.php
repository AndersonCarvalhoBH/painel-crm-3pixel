<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();

try {
    echo "<h3>Charges</h3>";
    $stmt = $pdo->query("SELECT status, COUNT(*) as c FROM charges GROUP BY status");
    echo "<pre>";
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
    echo "</pre>";

    echo "<h3>Invoices</h3>";
    $stmt = $pdo->query("SELECT status, COUNT(*) as c FROM invoices GROUP BY status");
    echo "<pre>";
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
    echo "</pre>";
    
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
?>

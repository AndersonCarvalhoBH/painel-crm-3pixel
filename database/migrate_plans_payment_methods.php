<?php
require_once __DIR__ . '/../config/database.php';
$pdo = Database::getInstance()->getConnection();

echo "Verificando/Adicionando colunas de método de pagamento em plans...\n";

$cols = [
    'allow_pix' => 'TINYINT(1) DEFAULT 1',
    'allow_credit_card' => 'TINYINT(1) DEFAULT 1',
    'allow_boleto' => 'TINYINT(1) DEFAULT 1'
];

foreach ($cols as $col => $def) {
    try {
        $pdo->exec("ALTER TABLE plans ADD COLUMN $col $def");
        echo "Coluna $col adicionada com sucesso.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "Coluna $col já existe.\n";
        } else {
            echo "Erro em $col: " . $e->getMessage() . "\n";
        }
    }
}
echo "Concluído.\n";
?>

<?php
require_once __DIR__ . '/config/database.php';

header('Content-Type: text/plain');

try {
    $pdo = Database::getInstance()->getConnection();
    
    echo "Corrigindo constraints da tabela scheduled_meetings...\n";
    
    // 1. Remover a constraint problemática se ela existir
    // Nota: O nome da constraint pode variar dependendo do banco, 
    // mas o erro indicou 'scheduled_meetings_ibfk_3' (client_id)
    try {
        $pdo->exec("ALTER TABLE scheduled_meetings DROP FOREIGN KEY scheduled_meetings_ibfk_3");
        echo "- Foreign Key client_id removida.\n";
    } catch (Exception $e) { echo "- Aviso: " . $e->getMessage() . "\n"; }

    try {
        $pdo->exec("ALTER TABLE scheduled_meetings DROP FOREIGN KEY scheduled_meetings_ibfk_2");
        echo "- Foreign Key lead_id removida.\n";
    } catch (Exception $e) { echo "- Aviso: " . $e->getMessage() . "\n"; }
    
    // 2. Recriar as tabelas ou apenas alterar as colunas para permitir NULL e remover a rigidez
    // O erro acontece porque o MySQL tenta validar o client_id mesmo quando ele é nulo ou 0, se houver lixo nos dados.
    // Vamos garantir que as colunas aceitem NULL.
    
    $pdo->exec("ALTER TABLE scheduled_meetings MODIFY lead_id INT DEFAULT NULL");
    $pdo->exec("ALTER TABLE scheduled_meetings MODIFY client_id INT DEFAULT NULL");
    
    // 3. Adicionar as constraints novamente, mas de forma mais segura (SET NULL no delete se preferir, ou CASCADE)
    // O problema principal é que estamos tentando inserir lead_id E client_id, e um deles é nulo.
    // O MySQL deve aceitar nulo se a constraint permitir.
    
    $pdo->exec("ALTER TABLE scheduled_meetings ADD CONSTRAINT fk_meet_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE");
    $pdo->exec("ALTER TABLE scheduled_meetings ADD CONSTRAINT fk_meet_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE");
    
    echo "✓ Constraints recriadas com sucesso.\n";
    
} catch (Exception $e) {
    echo "✗ Erro: " . $e->getMessage() . "\n";
}

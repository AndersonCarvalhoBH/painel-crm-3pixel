<?php
$file = 'cron_sync_asaas.php';
$content = file_get_contents($file);

if (strpos($content, '--- SINCRONIZANDO SAÍDAS') !== false) {
    die("A alteração já foi aplicada.\n");
}

$marker = 'logMessage("✅ Status dos clientes atualizado");';
$insertion = '

    // ==========================================
    // SINCRONIZAR SAÍDAS (TRANSFERÊNCIAS E PAGAMENTOS)
    // ==========================================
    logMessage("\n--- SINCRONIZANDO SAÍDAS (TRANSF. E PAGAMENTOS) ---");
    
    // Garantir tabela expenses tem asaas_id
    $pdo->exec("CREATE TABLE IF NOT EXISTS expenses (
        id INT AUTO_INCREMENT PRIMARY KEY, 
        asaas_id VARCHAR(50) NULL,
        description VARCHAR(255), 
        amount DECIMAL(10,2), 
        date DATE, 
        category VARCHAR(100), 
        recurring TINYINT(1) DEFAULT 0, 
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_asaas_id (asaas_id)
    )");

    $saidasSincronizadas = 0;

    // A. Transferências
    $ch = curl_init("$asaasBaseUrl/transfers?limit=50");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["access_token: " . $apiKey]);
    $resTransfers = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($resTransfers["data"])) {
        foreach ($resTransfers["data"] as $t) {
            if ($t["status"] !== "DONE" && $t["status"] !== "CONFIRMED") continue;
            $asaasId = $t["id"];
            $stmt = $pdo->prepare("SELECT id FROM expenses WHERE asaas_id = ?");
            $stmt->execute([$asaasId]);
            if ($stmt->fetch()) continue;

            $stmt = $pdo->prepare("INSERT INTO expenses (asaas_id, description, amount, date, category) VALUES (?, ?, ?, ?, \'Asaas\')");
            $stmt->execute([
                $asaasId, 
                "Transferência Asaas: " . ($t["description"] ?? $asaasId), 
                abs($t["value"]), 
                substr($t["transferDate"] ?? $t["dateCreated"], 0, 10)
            ]);
            $saidasSincronizadas++;
        }
    }

    // B. Pagamentos de Contas
    $ch = curl_init("$asaasBaseUrl/billPayments?limit=50");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["access_token: " . $apiKey]);
    $resBills = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($resBills["data"])) {
        foreach ($resBills["data"] as $b) {
            if ($b["status"] !== "PAID") continue;
            $asaasId = $b["id"];
            $stmt = $pdo->prepare("SELECT id FROM expenses WHERE asaas_id = ?");
            $stmt->execute([$asaasId]);
            if ($stmt->fetch()) continue;

            $stmt = $pdo->prepare("INSERT INTO expenses (asaas_id, description, amount, date, category) VALUES (?, ?, ?, ?, \'Asaas\')");
            $stmt->execute([
                $asaasId, 
                "Pagamento de Conta: " . ($b["description"] ?? $asaasId), 
                abs($b["value"]), 
                substr($b["paymentDate"] ?? $b["dateCreated"], 0, 10)
            ]);
            $saidasSincronizadas++;
        }
    }
    logMessage("✅ Saídas sincronizadas: $saidasSincronizadas itens");';

$content = str_replace($marker, $marker . $insertion, $content);
file_put_contents($file, $content);
echo "Arquivo cron_sync_asaas.php atualizado com sucesso.\n";

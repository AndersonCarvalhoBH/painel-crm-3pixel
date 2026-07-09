<?php


/**
 * Script de Sincronização de Saídas (Transferências e Pagamentos) do Asaas
 * Sincroniza transferências e pagamentos de contas para a tabela 'expenses'
 */

require_once __DIR__ . '/config/database.php';

// Ler API Key do Asaas do .env
$envFile = __DIR__ . '/.env';
$apiKey = '';
$asaasBaseUrl = 'https://www.asaas.com/api/v3';

if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (preg_match('/ASAAS_API_KEY=(.*)/', $envContent, $matches)) {
        $apiKey = trim($matches[1]);
    }
    if (preg_match('/ASAAS_ENV=(.*)/', $envContent, $matches)) {
        $envType = trim($matches[1]);
        if ($envType !== 'production') {
            $asaasBaseUrl = 'https://sandbox.asaas.com/api/v3';
        }
    }
}

if (empty($apiKey)) {
    throw new Exception("API Key do Asaas não configurada no .env");
}

if (!function_exists('logMessage')) {
    function logMessage($message) {
        echo "[" . date('Y-m-d H:i:s') . "] $message\n";
    }
}

if (!function_exists('fetchAsaasOutflow')) {
    function fetchAsaasOutflow($endpoint, $apiKey, $baseUrl = 'https://www.asaas.com/api/v3') {
        $ch = curl_init($baseUrl . $endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'access_token: ' . $apiKey
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            return ['error' => true, 'message' => $response, 'httpCode' => $httpCode];
        }
        return json_decode($response, true);
    }
}


try {
    $pdo = Database::getInstance()->getConnection();
    logMessage("✅ Conexão com banco estabelecida");
    
    // Garantir que a tabela expenses tem asaas_id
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

    // 1. Sincronizar Transferências
    logMessage("--- Sincronizando Transferências ---");
    
    // Buscar dos últimos 90 dias para recuperar transferências recentes não sincronizadas
    $outflowDateFrom = date('Y-m-d', strtotime('-90 days'));
    
    $transferOffset = 0;
    $transferLimit = 100;
    $totalTransfers = 0;
    do {
        $transfersRes = fetchAsaasOutflow("/transfers?limit=$transferLimit&offset=$transferOffset&dateCreated[ge]=$outflowDateFrom", $apiKey, $asaasBaseUrl);
        
        $transferHasMore = false;
        if (isset($transfersRes['data'])) {
            $transferHasMore = $transfersRes['hasMore'] ?? false;
            foreach ($transfersRes['data'] as $transfer) {
                // Aceitar: DONE, CONFIRMED (concluídas) e PENDING/BANK_PROCESSING (em andamento)
                $okStatuses = ['DONE', 'CONFIRMED', 'PENDING', 'BANK_PROCESSING'];
                if (!in_array($transfer['status'], $okStatuses)) continue;
                
                $asaasId = $transfer['id'];
                
                // Verificar duplicidade
                $stmt = $pdo->prepare("SELECT id FROM expenses WHERE asaas_id = ?");
                $stmt->execute([$asaasId]);
                if ($stmt->fetch()) continue;
                
                $val = abs($transfer['value']);
                $desc = "Transferência Asaas: " . ($transfer['description'] ?? $asaasId);
                // Usar transferDate > scheduledDate > dateCreated (em ordem de preferência)
                $date = substr($transfer['transferDate'] ?? $transfer['scheduledDate'] ?? $transfer['dateCreated'], 0, 10);
                
                $stmt = $pdo->prepare("INSERT INTO expenses (asaas_id, description, amount, date, category) VALUES (?, ?, ?, ?, 'Asaas')");
                $stmt->execute([$asaasId, $desc, $val, $date]);
                $totalTransfers++;
            }
        } else {
            // Erro na resposta — parar loop
            logMessage("⚠️ Erro ao buscar transferências (offset $transferOffset)");
            break;
        }
        $transferOffset += $transferLimit;
    } while ($transferHasMore);
    
    logMessage("✅ $totalTransfers transferências novas sincronizadas (buscou até offset $transferOffset)");

    // 2. Sincronizar Pagamentos de Contas (Bills)
    logMessage("--- Sincronizando Pagamentos de Contas ---");
    
    $billOffset = 0;
    $billLimit = 100;
    $totalBills = 0;
    do {
        $billsRes = fetchAsaasOutflow("/billPayments?limit=$billLimit&offset=$billOffset&dateCreated[ge]=$outflowDateFrom", $apiKey, $asaasBaseUrl);
        
        $billHasMore = false;
        if (isset($billsRes['data'])) {
            $billHasMore = $billsRes['hasMore'] ?? false;
            foreach ($billsRes['data'] as $bill) {
                if ($bill['status'] !== 'PAID' && $bill['status'] !== 'PENDING') continue;
                
                $asaasId = $bill['id'];
                
                // Verificar duplicidade
                $stmt = $pdo->prepare("SELECT id FROM expenses WHERE asaas_id = ?");
                $stmt->execute([$asaasId]);
                if ($stmt->fetch()) continue;
                
                $val = abs($bill['value']);
                $desc = "Pagamento de Conta: " . ($bill['description'] ?? $asaasId);
                $date = substr($bill['paymentDate'] ?? $bill['scheduledDate'] ?? $bill['dateCreated'], 0, 10);
                
                $stmt = $pdo->prepare("INSERT INTO expenses (asaas_id, description, amount, date, category) VALUES (?, ?, ?, ?, 'Asaas')");
                $stmt->execute([$asaasId, $desc, $val, $date]);
                $totalBills++;
            }
        } else {
            logMessage("⚠️ Erro ao buscar pagamentos de conta (offset $billOffset)");
            break;
        }
        $billOffset += $billLimit;
    } while ($billHasMore);
    
    logMessage("✅ $totalBills pagamentos de conta novos sincronizados");

    logMessage("\n=== Sincronização de Saídas Concluída ===");

} catch (Exception $e) {
    logMessage("❌ ERRO: " . $e->getMessage());
}

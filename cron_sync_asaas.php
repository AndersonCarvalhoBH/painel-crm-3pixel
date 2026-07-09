<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');

/**
 * Script de Sincronização Automática com Asaas
 * Executa a cada 5 minutos via Cron Job
 * Sincroniza clientes e cobranças/faturas
 */

require_once __DIR__ . '/config/database.php';

// Log de execução
$logFile = __DIR__ . '/logs/cron_sync.log';
$logDir = dirname($logFile);
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
    echo "[$timestamp] $message\n";
}

logMessage("=== INÍCIO DA SINCRONIZAÇÃO AUTOMÁTICA ===");

try {
    // Conectar ao banco
    $pdo = Database::getInstance()->getConnection();
    logMessage("✅ Conexão com banco de dados estabelecida");
    
    // Ler API Key do Asaas
    $envFile = __DIR__ . '/.env';
    $apiKey = '';
    if (file_exists($envFile)) {
        $envContent = file_get_contents($envFile);
        if (preg_match('/ASAAS_API_KEY=(.*)/', $envContent, $matches)) {
            $apiKey = trim($matches[1]);
        }
    }
    
    if (empty($apiKey)) {
        logMessage("❌ API Key do Asaas não configurada");
        exit(1);
    }
    
    logMessage("✅ API Key do Asaas carregada");

    // Determinar URL base
    $asaasBaseUrl = 'https://www.asaas.com/api/v3';
    $envType = 'production';
    if (file_exists($envFile)) {
        $envContent = file_get_contents($envFile);
        if (preg_match('/ASAAS_ENV=(.*)/', $envContent, $matches)) {
            $envType = trim($matches[1]);
            if ($envType !== 'production') {
                $asaasBaseUrl = 'https://sandbox.asaas.com/api/v3';
            }
        }
    }
    logMessage("ℹ️ Usando ambiente: " . ($asaasBaseUrl === 'https://www.asaas.com/api/v3' ? 'PRODUCAO' : 'SANDBOX'));
    
    // ==========================================
    // SINCRONIZAR CLIENTES
    // ==========================================
    logMessage("\n--- SINCRONIZANDO CLIENTES ---");
    
    $clientesNovos = 0;
    $clientesAtualizados = 0;
    $offset = 0;
    $limit = 100;
    
    do {
        // Buscar clientes do Asaas
        $ch = curl_init("$asaasBaseUrl/customers?offset=$offset&limit=$limit");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'access_token: ' . $apiKey
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            logMessage("❌ Erro ao buscar clientes do Asaas (HTTP $httpCode)");
            break;
        }
        
        $data = json_decode($response, true);
        $customers = $data['data'] ?? [];
        $hasMore = $data['hasMore'] ?? false;
        
        foreach ($customers as $customer) {
            // Normalizar CPF/CNPJ para busca
            $normalizedDoc = preg_replace('/[^0-9]/', '', $customer['cpfCnpj'] ?? '');
            
            // Verificar se cliente já existe (por Asaas ID ou CPF/CNPJ)
            $stmt = $pdo->prepare("SELECT id, status FROM clients WHERE asaas_id = ? OR asaas_customer_id = ? OR (cpf_cnpj = ? AND cpf_cnpj IS NOT NULL AND cpf_cnpj != '') LIMIT 1");
            $stmt->execute([$customer['id'], $customer['id'], $normalizedDoc]);
            $existingClient = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existingClient) {
                $stmt = $pdo->prepare("
                    UPDATE clients SET
                        asaas_id = ?,
                        asaas_customer_id = ?,
                        name = ?,
                        email = ?,
                        cpf_cnpj = ?,
                        phone = ?,
                        mobile_phone = ?,
                        postal_code = ?,
                        address = ?,
                        city = ?,
                        state = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $customer['id'],
                    $customer['id'],
                    $customer['name'],
                    $customer['email'] ?? null,
                    $normalizedDoc,
                    $customer['phone'] ?? null,
                    $customer['mobilePhone'] ?? null,
                    $customer['postalCode'] ?? null,
                    $customer['address'] ?? null,
                    $customer['city'] ?? null,
                    $customer['state'] ?? null,
                    $existingClient['id']
                ]);
                
                $clientesAtualizados++;
            } else {
                // Inserir novo cliente
                $stmt = $pdo->prepare("
                    INSERT INTO clients (
                        asaas_id, asaas_customer_id, name, email, cpf_cnpj, phone, mobile_phone,
                        postal_code, address, city, state, status, origin,
                        created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 'asaas', NOW(), NOW())
                ");
                
                $stmt->execute([
                    $customer['id'],
                    $customer['id'],
                    $customer['name'],
                    $customer['email'] ?? null,
                    $normalizedDoc,
                    $customer['phone'] ?? null,
                    $customer['mobilePhone'] ?? null,
                    $customer['postalCode'] ?? null,
                    $customer['address'] ?? null,
                    $customer['city'] ?? null,
                    $customer['state'] ?? null
                ]);
                
                $clientesNovos++;
            }
        }
        
        $offset += $limit;
        
    } while ($hasMore);
    
    logMessage("✅ Clientes sincronizados: $clientesNovos novos, $clientesAtualizados atualizados");
    
    // ==========================================
    // SINCRONIZAR COBRANÇAS/FATURAS
    // ==========================================
    logMessage("\n--- SINCRONIZANDO COBRANÇAS ---");
    
    $cobrancasNovas = 0;
    $cobrancasAtualizadas = 0;
    $offset = 0;
    $limit = 100;
    
    // Buscar cobranças dos últimos 30 dias
    $dateFrom = date('Y-m-d', strtotime('-30 days'));
    
    do {
        // Buscar cobranças do Asaas
        $ch = curl_init("$asaasBaseUrl/payments?offset=$offset&limit=$limit&dateCreated[ge]=$dateFrom");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'access_token: ' . $apiKey
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            logMessage("❌ Erro ao buscar cobranças do Asaas (HTTP $httpCode)");
            break;
        }
        
        $data = json_decode($response, true);
        $payments = $data['data'] ?? [];
        $hasMore = $data['hasMore'] ?? false;
        
        foreach ($payments as $payment) {
            // Buscar client_id pelo customer do Asaas
            $clientId = null;
            if (!empty($payment['customer'])) {
                $stmt = $pdo->prepare("SELECT id FROM clients WHERE asaas_id = ?");
                $stmt->execute([$payment['customer']]);
                $client = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($client) {
                    $clientId = $client['id'];
                }
            }
            
            // Verificar se cobrança já existe
            $stmt = $pdo->prepare("SELECT id FROM payments WHERE asaas_id = ?");
            $stmt->execute([$payment['id']]);
            $existingPayment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existingPayment) {
                // Atualizar cobrança existente
                $stmt = $pdo->prepare("
                    UPDATE payments SET
                        client_id = ?,
                        customer_asaas_id = ?,
                        customer_name = ?,
                        value = ?,
                        net_value = ?,
                        description = ?,
                        billing_type = ?,
                        status = ?,
                        due_date = ?,
                        payment_date = ?,
                        invoice_url = ?,
                        bank_slip_url = ?,
                        updated_at = NOW()
                    WHERE asaas_id = ?
                ");
                
                $stmt->execute([
                    $clientId,
                    $payment['customer'] ?? null,
                    $payment['customerName'] ?? null,
                    $payment['value'] ?? 0,
                    $payment['netValue'] ?? 0,
                    $payment['description'] ?? null,
                    $payment['billingType'] ?? null,
                    $payment['status'] ?? null,
                    $payment['dueDate'] ?? null,
                    $payment['paymentDate'] ?? null,
                    $payment['invoiceUrl'] ?? null,
                    $payment['bankSlipUrl'] ?? null,
                    $payment['id']
                ]);
                
                $cobrancasAtualizadas++;
            } else {
                // Inserir nova cobrança
                $stmt = $pdo->prepare("
                    INSERT INTO payments (
                        asaas_id, client_id, customer_asaas_id, customer_name,
                        value, net_value, description, billing_type, status,
                        due_date, payment_date, invoice_url, bank_slip_url,
                        created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");
                
                $stmt->execute([
                    $payment['id'],
                    $clientId,
                    $payment['customer'] ?? null,
                    $payment['customerName'] ?? null,
                    $payment['value'] ?? 0,
                    $payment['netValue'] ?? 0,
                    $payment['description'] ?? null,
                    $payment['billingType'] ?? null,
                    $payment['status'] ?? null,
                    $payment['dueDate'] ?? null,
                    $payment['paymentDate'] ?? null,
                    $payment['invoiceUrl'] ?? null,
                    $payment['bankSlipUrl'] ?? null
                ]);
                
                $cobrancasNovas++;
            }
        }
        
        $offset += $limit;
        
    } while ($hasMore);
    
    logMessage("✅ Cobranças sincronizadas: $cobrancasNovas novas, $cobrancasAtualizadas atualizadas");
    
    // ==========================================
    // ATUALIZAR STATUS DOS CLIENTES
    // ==========================================
    logMessage("\n--- ATUALIZANDO STATUS DOS CLIENTES ---");
    $stmt = $pdo->exec("
        UPDATE clients c
        SET c.status = 'overdue'
        WHERE c.id IN (
            SELECT DISTINCT p.client_id
            FROM payments p
            WHERE p.status = 'OVERDUE'
            AND p.client_id IS NOT NULL
        )
    ");
    logMessage("✅ Status dos clientes atualizado");

    // ==========================================
    // SINCRONIZAR SAÍDAS (TRANSFERÊNCIAS E PAGAMENTOS)
    // ==========================================
    logMessage("\n--- SINCRONIZANDO SAÍDAS (TRANSF. E PAGAMENTOS) ---");
    
    $saidasSincronizadas = 0;
    $outflowDateFrom = date('Y-m-d', strtotime('-90 days'));

    // A. Transferências
    $transferOffset = 0;
    $transferLimit = 100;
    do {
        $ch = curl_init("$asaasBaseUrl/transfers?limit=$transferLimit&offset=$transferOffset&dateCreated[ge]=$outflowDateFrom");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["access_token: " . $apiKey]);
        $resTransfers = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        $transferHasMore = false;
        if (isset($resTransfers["data"])) {
            $transferHasMore = $resTransfers["hasMore"] ?? false;
            foreach ($resTransfers["data"] as $t) {
                $okStatuses = ['DONE', 'CONFIRMED', 'PENDING', 'BANK_PROCESSING'];
                if (!in_array($t["status"], $okStatuses)) continue;
                
                $asaasId = $t["id"];
                $stmt = $pdo->prepare("SELECT id FROM expenses WHERE asaas_id = ?");
                $stmt->execute([$asaasId]);
                if ($stmt->fetch()) {
                    $pdo->prepare("UPDATE expenses SET description=? WHERE asaas_id=?")->execute([
                        "Transferência Asaas: " . ($t["description"] ?? $asaasId),
                        $asaasId
                    ]);
                    continue;
                }

                $stmt = $pdo->prepare("INSERT INTO expenses (asaas_id, description, amount, date, category) VALUES (?, ?, ?, ?, 'Asaas')");
                $stmt->execute([
                    $asaasId, 
                    "Transferência Asaas: " . ($t["description"] ?? $asaasId), 
                    abs($t["value"]), 
                    substr($t["transferDate"] ?? $t["scheduledDate"] ?? $t["dateCreated"], 0, 10)
                ]);
                $saidasSincronizadas++;
            }
        }
        $transferOffset += $transferLimit;
    } while ($transferHasMore);

    // B. Pagamentos de Contas
    $billOffset = 0;
    $billLimit = 100;
    do {
        $ch = curl_init("$asaasBaseUrl/billPayments?limit=$billLimit&offset=$billOffset&dateCreated[ge]=$outflowDateFrom");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["access_token: " . $apiKey]);
        $resBills = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        $billHasMore = false;
        if (isset($resBills["data"])) {
            $billHasMore = $resBills["hasMore"] ?? false;
            foreach ($resBills["data"] as $b) {
                if ($b["status"] !== "PAID" && $b["status"] !== "PENDING") continue;
                $asaasId = $b["id"];
                $stmt = $pdo->prepare("SELECT id FROM expenses WHERE asaas_id = ?");
                $stmt->execute([$asaasId]);
                if ($stmt->fetch()) continue;

                $stmt = $pdo->prepare("INSERT INTO expenses (asaas_id, description, amount, date, category) VALUES (?, ?, ?, ?, 'Asaas')");
                $stmt->execute([
                    $asaasId, 
                    "Pagamento de Conta: " . ($b["description"] ?? $asaasId), 
                    abs($b["value"]), 
                    substr($b["paymentDate"] ?? $b["scheduledDate"] ?? $b["dateCreated"], 0, 10)
                ]);
                $saidasSincronizadas++;
            }
        }
        $billOffset += $billLimit;
    } while ($billHasMore);
    
    logMessage("✅ Saídas sincronizadas: $saidasSincronizadas itens novos");

    // ==========================================
    // SINCRONIZAR DATAS DE VENCIMENTO DOS PROJETOS
    // ==========================================
    logMessage("\n--- SINCRONIZANDO DATAS DE VENCIMENTO DOS PROJETOS ---");
    try {
        require_once __DIR__ . '/classes/BillingManager.php';
        $billingManager = new BillingManager($pdo, $apiKey, $envType);
        
        // Buscar todos os clientes que possuem ID no Asaas
        $stmt = $pdo->query("SELECT id, name FROM clients WHERE asaas_customer_id IS NOT NULL OR asaas_id IS NOT NULL");
        $allClients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $syncCount = 0;
        foreach ($allClients as $c) {
            if ($billingManager->syncSubscriptionDates($c['id'])) {
                $syncCount++;
            }
        }
        logMessage("✅ Datas de vencimento sincronizadas para $syncCount clientes");
    } catch (Exception $e) {
        logMessage("⚠️ Erro ao sincronizar datas de vencimento: " . $e->getMessage());
    }

    logMessage("\n=== SINCRONIZAÇÃO CONCLUÍDA COM SUCESSO ===");
    logMessage("Total: $clientesNovos clientes novos, $clientesAtualizados clientes atualizados");
    logMessage("Total: $cobrancasNovas cobranças novas, $cobrancasAtualizadas cobranças atualizadas\n");
    
} catch (Exception $e) {
    logMessage("❌ ERRO: " . $e->getMessage());
    logMessage("Stack trace: " . $e->getTraceAsString());
    exit(1);
}

exit(0);

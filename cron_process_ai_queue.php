<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Cron Job - Processar Fila de Geração de Documentos IA
 * Executar a cada 5 minutos via crontab:
 * */5 * * * * php /caminho/para/cron_process_ai_queue.php
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/AIService.php';

// Log de início
echo "[" . date('Y-m-d H:i:s') . "] Iniciando processamento da fila de IA...\n";

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Buscar itens pendentes (ordenados por prioridade)
    $stmt = $pdo->query("
        SELECT q.*, b.answers_json, p.name as project_name, c.name as client_name
        FROM ai_processing_queue q
        JOIN briefings b ON q.briefing_id = b.id
        JOIN projects p ON q.project_id = p.id
        JOIN clients c ON p.client_id = c.id
        WHERE q.status = 'pending'
        AND q.attempts < q.max_attempts
        ORDER BY q.priority DESC, q.created_at ASC
        LIMIT 5
    ");
    
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($items)) {
        echo "Nenhum item pendente na fila.\n";
        exit(0);
    }
    
    echo "Encontrados " . count($items) . " itens para processar.\n";
    
    // Inicializar serviço de IA
    $aiService = new AIService();
    
    foreach ($items as $item) {
        echo "\n[Item #{$item['id']}] Processando {$item['document_type']} para projeto #{$item['project_id']}...\n";
        
        // Marcar como processando
        $stmt = $pdo->prepare("
            UPDATE ai_processing_queue 
            SET status = 'processing', started_at = NOW(), attempts = attempts + 1
            WHERE id = ?
        ");
        $stmt->execute([$item['id']]);
        
        try {
            // Preparar dados do briefing
            $briefingData = json_decode($item['answers_json'], true) ?? [];
            $briefingData['project_name'] = $item['project_name'];
            $briefingData['company_name'] = $item['client_name'];
            
            // Gerar documento com IA
            $result = $aiService->generateDocument($item['document_type'], $briefingData);
            
            if ($result['success']) {
                echo "✓ Documento gerado com sucesso usando {$result['model']} ({$result['tokens']} tokens)\n";
                
                // Salvar documento gerado
                $stmt = $pdo->prepare("
                    INSERT INTO ai_generated_documents 
                    (project_id, briefing_id, document_type, content, status, tokens_used, model_used, completed_at)
                    VALUES (?, ?, ?, ?, 'completed', ?, ?, NOW())
                ");
                
                $stmt->execute([
                    $item['project_id'],
                    $item['briefing_id'],
                    $item['document_type'],
                    $result['content'],
                    $result['tokens'],
                    $result['model']
                ]);
                
                $documentId = $pdo->lastInsertId();
                
                // Marcar item como concluído
                $stmt = $pdo->prepare("
                    UPDATE ai_processing_queue 
                    SET status = 'completed', completed_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$item['id']]);
                
                // Se for proposta, criar registro na tabela proposals
                if ($item['document_type'] === 'proposal') {
                    $stmt = $pdo->prepare("
                        INSERT INTO proposals (project_id, document_id, title, content, status)
                        VALUES (?, ?, ?, ?, 'pending')
                    ");
                    $stmt->execute([
                        $item['project_id'],
                        $documentId,
                        "Proposta - {$item['project_name']}",
                        $result['content']
                    ]);
                    
                    echo "✓ Proposta criada automaticamente\n";
                }
                
                // Se for contrato, criar registro na tabela contracts
                if ($item['document_type'] === 'contract') {
                    $contractNumber = 'CONT-' . date('Y') . '-' . str_pad($item['project_id'], 5, '0', STR_PAD_LEFT);
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO contracts (project_id, document_id, contract_number, content, status)
                        VALUES (?, ?, ?, ?, 'pending')
                    ");
                    $stmt->execute([
                        $item['project_id'],
                        $documentId,
                        $contractNumber,
                        $result['content']
                    ]);
                    
                    echo "✓ Contrato criado automaticamente (#{$contractNumber})\n";
                }
                
            } else {
                throw new Exception($result['error']);
            }
            
        } catch (Exception $e) {
            echo "✗ Erro: " . $e->getMessage() . "\n";
            
            // Marcar como falho se atingiu max tentativas
            if ($item['attempts'] + 1 >= $item['max_attempts']) {
                $stmt = $pdo->prepare("
                    UPDATE ai_processing_queue 
                    SET status = 'failed', error_message = ?
                    WHERE id = ?
                ");
                $stmt->execute([$e->getMessage(), $item['id']]);
                
                // Criar documento com status failed
                $stmt = $pdo->prepare("
                    INSERT INTO ai_generated_documents 
                    (project_id, briefing_id, document_type, status, error_message)
                    VALUES (?, ?, ?, 'failed', ?)
                ");
                $stmt->execute([
                    $item['project_id'],
                    $item['briefing_id'],
                    $item['document_type'],
                    $e->getMessage()
                ]);
                
                echo "✗ Item marcado como falho após {$item['max_attempts']} tentativas\n";
                
                // TODO: Notificar admin sobre falha
                
            } else {
                // Voltar para pending para tentar novamente
                $stmt = $pdo->prepare("
                    UPDATE ai_processing_queue 
                    SET status = 'pending', error_message = ?
                    WHERE id = ?
                ");
                $stmt->execute([$e->getMessage(), $item['id']]);
                
                echo "→ Item voltou para fila (tentativa {$item['attempts']}/{$item['max_attempts']})\n";
            }
        }
        
        // Aguardar 2 segundos entre processamentos para não sobrecarregar APIs
        sleep(2);
    }
    
    echo "\n[" . date('Y-m-d H:i:s') . "] Processamento concluído.\n";
    
} catch (Exception $e) {
    echo "ERRO FATAL: " . $e->getMessage() . "\n";
    exit(1);
}

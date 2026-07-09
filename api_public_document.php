<?php
// api_public_document.php - Processamento de Ações Públicas (Aceite/Recusa)
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config/database.php';

$input = json_decode(file_get_contents('php://input'), true);

$hash = $input['hash'] ?? '';
$action = $input['action'] ?? '';
$reason = $input['reason'] ?? null;

if (!$hash || !$action) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();

    // 1. Identificar Documento e Tabela
    $table = '';
    $type = '';
    
    // Check Contracts
    $stmt = $pdo->prepare("SELECT id, status FROM project_contracts WHERE hash = ?");
    $stmt->execute([$hash]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($doc) {
        $table = 'project_contracts';
        $type = 'CONTRACT';
    } else {
        // Check Proposals
        $stmt = $pdo->prepare("SELECT id, status FROM project_proposals WHERE hash = ?");
        $stmt->execute([$hash]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($doc) {
            $table = 'project_proposals';
            $type = 'PROPOSAL';
        }
    }

    if (!$doc) throw new Exception("Documento não encontrado");

    // 2. Validar Status Atual
    if (in_array($doc['status'], ['SIGNED', 'ACCEPTED', 'REJECTED', 'CANCELED'])) {
        throw new Exception("Este documento já foi processado ({$doc['status']}).");
    }

    // 3. Processar Ação
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    if ($action === 'accept') {
        $newStatus = ($type === 'CONTRACT') ? 'SIGNED' : 'ACCEPTED';
        $fieldDate = ($type === 'CONTRACT') ? 'signed_at' : 'accepted_at';

        $sql = "UPDATE $table SET status = ?, $fieldDate = NOW(), ip_address = ?, user_agent = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$newStatus, $ip, $userAgent, $doc['id']]);
        
        $msg = "Agradecemos o seu aceite! O documento foi confirmado.";

    } elseif ($action === 'reject') {
        $newStatus = 'REJECTED';
        
        $sql = "UPDATE $table SET status = ?, rejection_reason = ?, ip_address = ?, user_agent = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$newStatus, $reason, $ip, $userAgent, $doc['id']]);
        
        $msg = "A recusa foi registrada. Nossa equipe entrará em contato.";

    } else {
        throw new Exception("Ação desconhecida");
    }

    echo json_encode(['success' => true, 'message' => $msg]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

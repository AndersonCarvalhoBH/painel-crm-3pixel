<?php
// API RECRIAÇÃO SIMPLIFICADA PARA TESTE (ADMIN)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

try {
    session_start();

    // 1. Verificação de Permissão Admin
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Nao autorizado (Admin)']);
        exit;
    }

    // 2. Conexão Banco de Dados
    if (!file_exists(__DIR__ . '/config/database.php')) {
        throw new Exception('Arquivo de configuração do banco não encontrado');
    }
    require_once __DIR__ . '/config/database.php';

    try {
        $pdo = Database::getInstance()->getConnection();
    } catch (Throwable $dbErr) {
        throw new Exception('Erro de conexão com o banco: ' . $dbErr->getMessage());
    }

    // 3. Captura de Action
    $action = $_GET['action'] ?? 'list';
    
    // Log
    error_log("[API_ADMIN_TEST] Action: $action | User: {$_SESSION['user_id']}");

    // 4. Roteamento Simples
    switch ($action) {
        case 'list':
            // Consulta completa para Admin - COM dados de planos
            $stmt = $pdo->prepare("
                SELECT 
                    p.id, 
                    p.name, 
                    p.description, 
                    p.status, 
                    p.domain,
                    p.main_url,
                    p.plan_id,
                    p.created_at,
                    p.client_id,
                    c.name as client_name,
                    pl.name as plan_name,
                    pl.monthly_value,
                    pl.price as plan_price
                FROM projects p
                LEFT JOIN clients c ON c.id = p.client_id
                LEFT JOIN plans pl ON pl.id = p.plan_id
                WHERE p.deleted_at IS NULL 
                ORDER BY p.created_at DESC
            ");
            $stmt->execute();
            $rawProjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Processamento
            $projects = [];
            foreach ($rawProjects as $p) {
                // Usar valor real do plano ou 0 se não tiver plano
                $p['monthly_value'] = $p['monthly_value'] ?? $p['plan_price'] ?? 0.00;
                $p['plan_name'] = $p['plan_name'] ?? 'Sem plano';
                $p['billing_mode'] = $p['plan_id'] ? 'PLAN' : 'NONE';
                $p['whm_username'] = null;
                $p['server_url'] = null;
                $p['asaas_customer_id'] = null;

                // Tratamento UTF-8
                array_walk_recursive($p, function(&$item) {
                    if (is_string($item) && !mb_check_encoding($item, 'UTF-8')) {
                        $item = utf8_encode($item);
                    }
                });

                $projects[] = $p;
            }

            echo json_encode([
                'success' => true, 
                'projects' => $projects
            ]);
            break;

        default:
             http_response_code(400);
             echo json_encode(['success' => false, 'message' => 'Acao invalida (Admin Test)']);
             break;
    }

} catch (Throwable $e) {
    // Catch-all infalível
    http_response_code(500);
    $errorPayload = [
        'success' => false,
        'message' => 'Erro interno (API Admin Test): ' . $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ];
    echo json_encode($errorPayload);
}

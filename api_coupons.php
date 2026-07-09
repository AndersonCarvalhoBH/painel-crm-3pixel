<?php
/**
 * API para gerenciar cupons de desconto
 */

header('Content-Type: application/json; charset=utf-8');
session_start();

require_once __DIR__ . '/config/database.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getInstance()->getConnection();
    $userId = $_SESSION['user_id'] ?? null;

    // ========== ENDPOINTS PÚBLICOS (para checkout) ==========
    
    // Validar cupom
    if ($action === 'validate' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $code = strtoupper(trim($data['code'] ?? ''));
        $planId = (int)($data['plan_id'] ?? 0);
        $amount = (float)($data['amount'] ?? 0);
        
        if (!$code || !$planId || !$amount) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Código, plano e valor são obrigatórios']);
            exit;
        }
        
        // Buscar cupom
        $stmt = $pdo->prepare("
            SELECT * FROM coupons 
            WHERE code = ? AND is_active = 1
        ");
        $stmt->execute([$code]);
        $coupon = $stmt->fetch();
        
        if (!$coupon) {
            echo json_encode(['success' => false, 'message' => 'Cupom inválido ou inativo']);
            exit;
        }
        
        // Validar data de validade
        $now = date('Y-m-d H:i:s');
        if ($coupon['valid_from'] && $coupon['valid_from'] > $now) {
            echo json_encode(['success' => false, 'message' => 'Cupom ainda não está válido']);
            exit;
        }
        if ($coupon['valid_until'] && $coupon['valid_until'] < $now) {
            echo json_encode(['success' => false, 'message' => 'Cupom expirado']);
            exit;
        }
        
        // Validar limite de usos
        if ($coupon['max_uses'] !== null && $coupon['current_uses'] >= $coupon['max_uses']) {
            echo json_encode(['success' => false, 'message' => 'Cupom esgotado']);
            exit;
        }
        
        // Validar valor mínimo
        if ($coupon['min_purchase_amount'] && $amount < $coupon['min_purchase_amount']) {
            echo json_encode([
                'success' => false, 
                'message' => 'Valor mínimo de compra: R$ ' . number_format($coupon['min_purchase_amount'], 2, ',', '.')
            ]);
            exit;
        }
        
        // Validar planos aplicáveis
        if ($coupon['applicable_plans']) {
            $applicablePlans = array_map('intval', explode(',', $coupon['applicable_plans']));
            if (!in_array($planId, $applicablePlans)) {
                echo json_encode(['success' => false, 'message' => 'Cupom não aplicável a este plano']);
                exit;
            }
        }
        
        // Calcular desconto
        $discountAmount = 0;
        if ($coupon['discount_type'] === 'percentage') {
            $discountAmount = ($amount * $coupon['discount_value']) / 100;
        } else {
            $discountAmount = min($coupon['discount_value'], $amount); // Não pode ser maior que o valor
        }
        
        $finalAmount = max(0, $amount - $discountAmount);
        
        echo json_encode([
            'success' => true,
            'message' => 'Cupom válido',
            'coupon' => [
                'id' => $coupon['id'],
                'code' => $coupon['code'],
                'description' => $coupon['description'],
                'discount_type' => $coupon['discount_type'],
                'discount_value' => (float)$coupon['discount_value']
            ],
            'calculation' => [
                'original_amount' => $amount,
                'discount_amount' => $discountAmount,
                'final_amount' => $finalAmount,
                'discount_percentage' => ($discountAmount / $amount) * 100
            ]
        ]);
        exit;
    }
    
    // Registrar uso de cupom
    if ($action === 'use' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $pdo->beginTransaction();
        
        try {
            // Incrementar contador de uso
            $stmt = $pdo->prepare("UPDATE coupons SET current_uses = current_uses + 1 WHERE id = ?");
            $stmt->execute([$data['coupon_id']]);
            
            // Registrar uso
            $stmt = $pdo->prepare("
                INSERT INTO coupon_usage 
                (coupon_id, client_id, subscription_id, plan_id, original_amount, discount_amount, final_amount, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['coupon_id'],
                $data['client_id'] ?? null,
                $data['subscription_id'] ?? null,
                $data['plan_id'],
                $data['original_amount'],
                $data['discount_amount'],
                $data['final_amount'],
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
            $pdo->commit();
            
            echo json_encode(['success' => true, 'message' => 'Uso registrado']);
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        exit;
    }

    // ========== ENDPOINTS ADMIN (requerem autenticação) ==========
    
    if (!$userId || ($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Não autorizado']);
        exit;
    }
    
    // Listar cupons
    if ($action === 'list' && $method === 'GET') {
        $stmt = $pdo->query("
            SELECT c.*, 
                   u.name as created_by_name,
                   (SELECT COUNT(*) FROM coupon_usage WHERE coupon_id = c.id) as usage_count,
                   (SELECT COALESCE(SUM(discount_amount), 0) FROM coupon_usage WHERE coupon_id = c.id) as total_discount
            FROM coupons c
            LEFT JOIN users u ON c.created_by = u.id
            ORDER BY c.created_at DESC
        ");
        $coupons = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'coupons' => $coupons]);
        exit;
    }
    
    // Criar cupom
    if ($action === 'create' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("
            INSERT INTO coupons 
            (code, description, discount_type, discount_value, valid_from, valid_until, 
             max_uses, max_uses_per_user, min_purchase_amount, applicable_plans, is_active, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            strtoupper(trim($data['code'])),
            $data['description'] ?? null,
            $data['discount_type'],
            $data['discount_value'],
            $data['valid_from'] ?? null,
            $data['valid_until'] ?? null,
            $data['max_uses'] ?? null,
            $data['max_uses_per_user'] ?? 1,
            $data['min_purchase_amount'] ?? null,
            $data['applicable_plans'] ?? null,
            $data['is_active'] ?? 1,
            $userId
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Cupom criado com sucesso', 'id' => $pdo->lastInsertId()]);
        exit;
    }
    
    // Atualizar cupom
    if ($action === 'update' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("
            UPDATE coupons SET
                code = ?,
                description = ?,
                discount_type = ?,
                discount_value = ?,
                valid_from = ?,
                valid_until = ?,
                max_uses = ?,
                max_uses_per_user = ?,
                min_purchase_amount = ?,
                applicable_plans = ?,
                is_active = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            strtoupper(trim($data['code'])),
            $data['description'] ?? null,
            $data['discount_type'],
            $data['discount_value'],
            $data['valid_from'] ?? null,
            $data['valid_until'] ?? null,
            $data['max_uses'] ?? null,
            $data['max_uses_per_user'] ?? 1,
            $data['min_purchase_amount'] ?? null,
            $data['applicable_plans'] ?? null,
            $data['is_active'] ?? 1,
            $data['id']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Cupom atualizado com sucesso']);
        exit;
    }
    
    // Deletar cupom
    if ($action === 'delete' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Cupom deletado com sucesso']);
        exit;
    }
    
    // Estatísticas de cupom
    if ($action === 'stats' && $method === 'GET') {
        $couponId = (int)($_GET['id'] ?? 0);
        
        $stmt = $pdo->prepare("
            SELECT 
                cu.*,
                c.name as client_name,
                p.name as plan_name
            FROM coupon_usage cu
            LEFT JOIN clients c ON cu.client_id = c.id
            LEFT JOIN plans p ON cu.plan_id = p.id
            WHERE cu.coupon_id = ?
            ORDER BY cu.used_at DESC
            LIMIT 100
        ");
        $stmt->execute([$couponId]);
        $usage = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'usage' => $usage]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

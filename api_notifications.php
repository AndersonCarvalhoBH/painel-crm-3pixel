<?php
header('Content-Type: application/json; charset=UTF-8');
session_start();
require_once __DIR__ . '/config/database.php';

// Auth Check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? 'client';
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    $pdo = Database::getInstance()->getConnection();

    // 1. LISTAR NOTIFICAÇÕES (Para o usuário atual)
    if ($action === 'list') {
        // Busca notificacoes não lidas primeiro, depois lidas (ultimas 20)
        $stmt = $pdo->prepare("
            SELECT id, title, message, type, is_read, created_at 
            FROM notifications 
            WHERE user_id = :uid 
            ORDER BY is_read ASC, created_at DESC 
            LIMIT 50
        ");
        $stmt->execute(['uid' => $userId]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Count unread
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
        $stmtCount->execute(['uid' => $userId]);
        $unread = $stmtCount->fetchColumn();
        
        echo json_encode(['success' => true, 'notifications' => $data, 'unread_count' => $unread]);
        exit;
    }

    // 1.1 LISTAR TODAS (Apenas Admin - Histórico de envios)
    if ($action === 'list_all') {
        if ($userRole !== 'admin') {
            http_response_code(403);
            exit;
        }

        $stmt = $pdo->query("
            SELECT n.id, n.title, n.message, n.type, n.created_at, u.name as user_name, u.email as user_email
            FROM notifications n
            JOIN users u ON u.id = n.user_id
            ORDER BY n.created_at DESC
            LIMIT 100
        ");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'notifications' => $data]);
        exit;
    }

    // 2. MARCAR COMO LIDA (Uma ou Todas)
    if ($action === 'mark_read') {
        $notifId = $_POST['id'] ?? null;
        
        if ($notifId === 'all') {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0");
            $stmt->execute(['uid' => $userId]);
        } elseif ($notifId) {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid");
            $stmt->execute(['id' => $notifId, 'uid' => $userId]);
        }
        echo json_encode(['success' => true]);
        exit;
    }

    // 3. ENVIAR NOTIFICAÇÃO (Apenas Admin)
    if ($action === 'send') {
        if ($userRole !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso negado']);
            exit;
        }

        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $targetType = $_POST['target_type'] ?? 'user'; // 'user', 'client', 'all_clients'
        $targetId = $_POST['target_id'] ?? null; // user_id or client_id
        $type = $_POST['type'] ?? 'info';

        if (!$title || !$message) {
            echo json_encode(['success' => false, 'message' => 'Título e mensagem obrigatórios']);
            exit;
        }

        $recipients = [];

        // Determinar destinatários
        if ($targetType === 'all_clients') {
            // Todos os usuários com role client
            $stmt = $pdo->query("SELECT id FROM users WHERE role = 'client' AND status = 'active'");
            $recipients = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        } elseif ($targetType === 'client' && $targetId) {
            // Busca user_id do cliente
            $stmt = $pdo->prepare("SELECT user_id FROM clients WHERE id = ?");
            $stmt->execute([$targetId]);
            $uid = $stmt->fetchColumn();
            if ($uid) $recipients[] = $uid;

        } elseif ($targetType === 'user' && $targetId) {
            $recipients[] = $targetId;
        }

        if (empty($recipients)) {
            echo json_encode(['success' => false, 'message' => 'Nenhum destinatário encontrado']);
            exit;
        }

        // Insert para cada destinatário
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (:uid, :title, :msg, :type, 0, NOW())");
        
        $count = 0;
        foreach ($recipients as $rid) {
            $stmt->execute([
                'uid' => $rid,
                'title' => $title,
                'msg' => $message,
                'type' => $type
            ]);
            $count++;
        }

        echo json_encode(['success' => true, 'sent_count' => $count]);
        exit;
    }

    // 4. BUSCAR DESTINATÁRIOS (Para preencher o select)
    if ($action === 'search_recipients') {
        if ($userRole !== 'admin') {
            http_response_code(403);
            exit;
        }
        
        $type = $_GET['type'] ?? 'user';
        $results = [];

        if ($type === 'client') {
            $stmt = $pdo->query("SELECT id, name FROM clients ORDER BY name ASC LIMIT 100");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $results[] = ['id' => $row['id'], 'name' => $row['name'] . " (ID: {$row['id']})"];
            }
        } elseif ($type === 'user') {
            $stmt = $pdo->query("SELECT id, name, email FROM users ORDER BY name ASC LIMIT 100");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $results[] = ['id' => $row['id'], 'name' => $row['name'] . " ({$row['email']})"];
            }
        }

        echo json_encode(['success' => true, 'data' => $results]);
        exit;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

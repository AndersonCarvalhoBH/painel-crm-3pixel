<?php
header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Nao autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Logger.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro conexao BD']);
    exit;
}

$action = $_GET['action'] ?? '';
$logger = new Logger($pdo); // Ensure table structure

switch ($action) {
    case 'list':
        try {
            // Check for new columns (migration on the fly if needed)
            // Ideally we run a migration, but here we do a quick check
            try {
                $pdo->query("SELECT metadata FROM system_logs LIMIT 1");
            } catch (Exception $e) {
                // Alter table to add new columns if they are missing
                $pdo->exec("ALTER TABLE system_logs ADD COLUMN metadata JSON NULL");
                $pdo->exec("ALTER TABLE system_logs ADD COLUMN ip_address VARCHAR(45) NULL");
                $pdo->exec("ALTER TABLE system_logs ADD COLUMN user_agent VARCHAR(255) NULL");
            }

            // Filters
            $type = $_GET['type'] ?? '';
            $category = $_GET['category'] ?? '';
            $period = $_GET['period'] ?? '24h';
            $search = $_GET['search'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $limit = 50;
            $offset = ($page - 1) * $limit;
            
            // Build Query
            $where = ['1=1'];
            $params = [];
            
            if ($type && $type !== 'all') {
                $where[] = 'type = ?';
                $params[] = $type;
            }
            
            if ($category && $category !== 'all') {
                $where[] = 'category = ?';
                $params[] = $category;
            }

            if ($search) {
                $where[] = '(message LIKE ? OR user_name LIKE ? OR category LIKE ?)';
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            
            // Period Filter
            switch ($period) {
                case '24h':
                    $where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)';
                    break;
                case '7d':
                    $where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
                    break;
                case '30d':
                    $where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
                    break;
                case 'all':
                    // No limit
                    break;
            }
            
            $whereClause = implode(' AND ', $where);
            
            // Count Total for Pagination
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM system_logs WHERE $whereClause");
            $stmtCount->execute($params);
            $totalLogs = $stmtCount->fetchColumn();
            $totalPages = ceil($totalLogs / $limit);

            // Fetch Logs
            $stmt = $pdo->prepare("
                SELECT id, type, category, message, metadata, user_id, user_name, ip_address, created_at
                FROM system_logs
                WHERE $whereClause
                ORDER BY created_at DESC
                LIMIT $limit OFFSET $offset
            ");
            $stmt->execute($params);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Fetch Stats (Last 24h only for widgets)
            $stmtStats = $pdo->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN type = 'error' THEN 1 ELSE 0 END) as errors,
                    SUM(CASE WHEN type = 'warning' THEN 1 ELSE 0 END) as warnings,
                    SUM(CASE WHEN type = 'info' THEN 1 ELSE 0 END) as info,
                    SUM(CASE WHEN type = 'success' THEN 1 ELSE 0 END) as success
                FROM system_logs
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $stmtStats->execute();
            $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'logs' => $logs,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'total_items' => $totalLogs
                ],
                'stats' => [
                    'total' => (int)$stats['total'],
                    'errors' => (int)$stats['errors'],
                    'warnings' => (int)$stats['warnings'],
                    'info' => (int)$stats['info'],
                    'success' => (int)($stats['success'] ?? 0)
                ]
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'clear':
        // Only allow clearing old logs to keep history safe? Or clear all?
        // Let's clear older than 30 days default or all if requested
        try {
            $pdo->exec("TRUNCATE TABLE system_logs");
            $logger->info('audit', 'Logs do sistema limpos por ' . $_SESSION['user_name']);
            echo json_encode(['success' => true, 'message' => 'Logs limpos com sucesso']);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;
        
    case 'categories':
        try {
            $stmt = $pdo->query("SELECT DISTINCT category FROM system_logs ORDER BY category");
            $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode(['success' => true, 'categories' => $categories]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'categories' => []]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acao invalida']);
        break;
}
?>

<?php
/**
 * API para gerenciar o timer (play/pause) de tarefas.
 * O estado do timer é persistido em project_tasks (current_timer_start /
 * current_timer_user_id) em vez de na sessão, para não se perder se a
 * sessão expirar ou o navegador fechar antes de pausar.
 */

header('Content-Type: application/json; charset=utf-8');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexão com o banco: ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? '';
$userId = $_SESSION['user_id'];

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$taskId = (int)($body['task_id'] ?? $_REQUEST['task_id'] ?? 0);

switch ($action) {
    case 'start':
        startTimer($pdo, $taskId, $userId);
        break;
    case 'pause':
    case 'stop':
        pauseTimer($pdo, $taskId);
        break;
    case 'get_status':
        getTimerStatus($pdo, (int)($_GET['task_id'] ?? 0));
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        break;
}

function startTimer($pdo, $taskId, $userId) {
    if (!$taskId) {
        echo json_encode(['success' => false, 'message' => 'ID da tarefa não informado']);
        return;
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT time_tracked, current_timer_start, current_timer_user_id FROM project_tasks WHERE id = ? FOR UPDATE");
        $stmt->execute([$taskId]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$task) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Tarefa não encontrada']);
            return;
        }

        if (!empty($task['current_timer_start'])) {
            $pdo->rollBack();
            $runningUserName = 'outro usuário';
            if ($task['current_timer_user_id']) {
                $stmtUser = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                $stmtUser->execute([$task['current_timer_user_id']]);
                $runningUserName = $stmtUser->fetchColumn() ?: $runningUserName;
            }
            echo json_encode([
                'success' => false,
                'message' => "Esta tarefa já está com o timer ativo (iniciado por {$runningUserName})."
            ]);
            return;
        }

        // Usa o horário do próprio servidor de banco para não ter desvio de relógio com o PHP
        $now = $pdo->query("SELECT NOW()")->fetchColumn();

        $stmt = $pdo->prepare("UPDATE project_tasks SET current_timer_start = ?, current_timer_user_id = ? WHERE id = ?");
        $stmt->execute([$now, $userId, $taskId]);

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Timer iniciado',
            'start_time' => $now,
            'total_time' => (int)$task['time_tracked']
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
}

function pauseTimer($pdo, $taskId) {
    if (!$taskId) {
        echo json_encode(['success' => false, 'message' => 'ID da tarefa não informado']);
        return;
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT current_timer_start FROM project_tasks WHERE id = ? FOR UPDATE");
        $stmt->execute([$taskId]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$task || empty($task['current_timer_start'])) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Nenhum timer ativo para esta tarefa']);
            return;
        }

        $stmt = $pdo->prepare("
            UPDATE project_tasks
            SET time_tracked = time_tracked + TIMESTAMPDIFF(SECOND, current_timer_start, NOW()),
                current_timer_start = NULL,
                current_timer_user_id = NULL
            WHERE id = ?
        ");
        $stmt->execute([$taskId]);

        $stmt = $pdo->prepare("SELECT time_tracked FROM project_tasks WHERE id = ?");
        $stmt->execute([$taskId]);
        $newTime = (int)$stmt->fetchColumn();

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Timer pausado',
            'total_time' => $newTime
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
}

function getTimerStatus($pdo, $taskId) {
    if (!$taskId) {
        echo json_encode(['success' => false, 'message' => 'ID da tarefa não informado']);
        return;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT t.time_tracked, t.current_timer_start,
                   TIMESTAMPDIFF(SECOND, t.current_timer_start, NOW()) as current_session,
                   u.name as running_user_name
            FROM project_tasks t
            LEFT JOIN users u ON u.id = t.current_timer_user_id
            WHERE t.id = ?
        ");
        $stmt->execute([$taskId]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$task) {
            echo json_encode(['success' => false, 'message' => 'Tarefa não encontrada']);
            return;
        }

        $isRunning = !empty($task['current_timer_start']);

        echo json_encode([
            'success' => true,
            'is_running' => $isRunning,
            'total_time' => (int)$task['time_tracked'],
            'current_session' => $isRunning ? (int)$task['current_session'] : 0,
            'start_time' => $task['current_timer_start'],
            'running_user_name' => $task['running_user_name']
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
}

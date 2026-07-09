<?php
// api_calendar.php - Gerenciamento de Reuniões e Google Calendar
header('Content-Type: application/json; charset=utf-8');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/GoogleMeetService.php';
require_once __DIR__ . '/helpers/notification_helper.php';
require_once __DIR__ . '/classes/EmailQueueService.php';
require_once __DIR__ . '/classes/EmailTemplateRenderer.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro de conexão']);
    exit;
}

$action = $_GET['action'] ?? '';

if (!$action && isset($_GET['month'])) {
    getDashboardCalendarData($_GET['month'], $_GET['year'] ?? date('Y'));
    exit;
}

switch ($action) {
    case 'schedule_meeting':
        scheduleMeeting();
        break;
    case 'get_meetings':
        getMeetings();
        break;
    case 'list_all':
        listAllMeetings();
        break;
    case 'delete':
        deleteMeeting();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Ação não encontrada']);
        break;
}

/**
 * Retorna os dados para o Calendário Executivo do Dashboard
 */
function getDashboardCalendarData($month, $year) {
    global $pdo;
    
    // Ler API Key do .env para consultas no Asaas
    $envFile = __DIR__ . '/.env';
    $apiKey = '';
    if (file_exists($envFile)) {
        $envContent = file_get_contents($envFile);
        if (preg_match('/ASAAS_API_KEY=(.*)/', $envContent, $matches)) {
            $apiKey = trim($matches[1]);
        }
    }
    
    $startDate = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01";
    $endDate = date('Y-m-t', strtotime($startDate));
    
    $eventos_por_dia = [];
    $stats = [
        'faturas_pagas' => 0,
        'faturas_pendentes' => 0,
        'faturas_vencidas' => 0,
        'tarefas' => 0,
        'chamados' => 0
    ];

    // 1. Pagamentos Manuais (Pagos) - Verde
    try {
        $stmt = $pdo->prepare("SELECT * FROM manual_payments WHERE DATE(paid_at) BETWEEN ? AND ?");
        $stmt->execute([$startDate, $endDate]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $date = date('Y-m-d', strtotime($row['paid_at']));
            $eventos_por_dia[$date][] = [
                'type' => 'fatura_paga',
                'color' => 'green',
                'icon' => 'fa-money-bill',
                'title' => "Pago: " . $row['client_name'],
                'value' => $row['paid_value']
            ];
            $stats['faturas_pagas']++;
        }
    } catch (Exception $e) {}

    // 2. Tarefas - Azul
    try {
        $stmt = $pdo->prepare("SELECT * FROM project_tasks WHERE due_date BETWEEN ? AND ?");
        $stmt->execute([$startDate, $endDate]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $date = $row['due_date'];
            $eventos_por_dia[$date][] = [
                'type' => 'tarefa',
                'color' => 'blue',
                'icon' => 'fa-tasks',
                'title' => "Tarefa: " . $row['title']
            ];
            $stats['tarefas']++;
        }
    } catch (Exception $e) {}

    // 3. Chamados - Roxo
    try {
        $stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE DATE(created_at) BETWEEN ? AND ?");
        $stmt->execute([$startDate, $endDate]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $date = date('Y-m-d', strtotime($row['created_at']));
            $eventos_por_dia[$date][] = [
                'type' => 'chamado',
                'color' => 'purple',
                'icon' => 'fa-ticket-alt',
                'title' => "Chamado: " . $row['subject']
            ];
            $stats['chamados']++;
        }
    } catch (Exception $e) {}

    // 4. Asaas (Pendentes e Vencidos)
    if (!empty($apiKey)) {
        // Pendentes - Amarelo
        $url = "https://www.asaas.com/api/v3/payments?dueDate[ge]=$startDate&dueDate[le]=$endDate&status=PENDING&limit=100";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['access_token: ' . $apiKey]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $res = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($res, true);
        if (isset($data['data'])) {
            foreach ($data['data'] as $p) {
                $date = $p['dueDate'];
                $eventos_por_dia[$date][] = [
                    'type' => 'fatura_pendente',
                    'color' => 'yellow',
                    'icon' => 'fa-clock',
                    'title' => "Pendente: " . ($p['description'] ?: 'Cobrança'),
                    'value' => $p['value']
                ];
                $stats['faturas_pendentes']++;
            }
        }

        // Vencidos - Vermelho
        $url = "https://www.asaas.com/api/v3/payments?status=OVERDUE&limit=100";
        $url .= "&dueDate[ge]=$startDate&dueDate[le]=$endDate";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['access_token: ' . $apiKey]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $res = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($res, true);
        if (isset($data['data'])) {
            foreach ($data['data'] as $p) {
                $date = $p['dueDate'];
                $eventos_por_dia[$date][] = [
                    'type' => 'fatura_vencida',
                    'color' => 'red',
                    'icon' => 'fa-exclamation-triangle',
                    'title' => "Vencido: " . ($p['description'] ?: 'Cobrança'),
                    'value' => $p['value']
                ];
                $stats['faturas_vencidas']++;
            }
        }

        // Pagos - Verde
        $url = "https://www.asaas.com/api/v3/payments?paymentDate[ge]=$startDate&paymentDate[le]=$endDate&status=RECEIVED,CONFIRMED,RECEIVED_IN_CASH&limit=100";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['access_token: ' . $apiKey]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $res = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($res, true);
        if (isset($data['data'])) {
            foreach ($data['data'] as $p) {
                $date = $p['paymentDate'];
                $eventos_por_dia[$date][] = [
                    'type' => 'fatura_paga',
                    'color' => 'green',
                    'icon' => 'fa-check-circle',
                    'title' => "Pago (Asaas): " . ($p['description'] ?: 'Cobrança'),
                    'value' => $p['value']
                ];
                $stats['faturas_pagas']++;
            }
        }
    }

    // 5. Reuniões (Scheduled Meetings) - Indigo
    try {
        $stmt = $pdo->prepare("SELECT sm.*, u.name as organizer 
                             FROM scheduled_meetings sm
                             LEFT JOIN users u ON sm.user_id = u.id
                             WHERE DATE(sm.start_time) BETWEEN ? AND ?");
        $stmt->execute([$startDate, $endDate]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $date = date('Y-m-d', strtotime($row['start_time']));
            $eventos_por_dia[$date][] = [
                'type' => 'reuniao',
                'color' => 'indigo',
                'icon' => 'fa-video',
                'title' => "Reunião: " . $row['title'] . " (" . date('H:i', strtotime($row['start_time'])) . ")",
                'description' => $row['description'],
                'link' => $row['meet_link']
            ];
        }
    } catch (Exception $e) {}

    echo json_encode([
        'success' => true,
        'data' => [
            'eventos_por_dia' => (object)$eventos_por_dia,
            'stats' => $stats
        ]
    ]);
}


function scheduleMeeting() {
    global $pdo;
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    $leadId = $data['lead_id'] ?? null;
    $clientId = $data['client_id'] ?? null;
    $title = $data['title'] ?? 'Reunião';
    $description = $data['description'] ?? '';
    $startTime = $data['start_time'] ?? null;
    $endTime = $data['end_time'] ?? null;

    if (!$startTime || !$endTime) {
        echo json_encode(['success' => false, 'message' => 'Datas são obrigatórias']);
        return;
    }

    try {
        $meetService = new GoogleMeetService($pdo, $_SESSION['user_id']);
        
        if (!$meetService->isConnected()) {
            echo json_encode([
                'success' => false, 
                'message' => 'Sua agenda Google não está conectada. Vá em configurações > integrações e conecte sua conta Google primeiro.'
            ]);
            return;
        }

        // Buscar e-mail do participante
        $email = '';
        $typeName = '';
        if ($leadId) {
            $stmt = $pdo->prepare("SELECT email, name FROM leads WHERE id = ?");
            $stmt->execute([$leadId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            $email = $res['email'] ?? '';
            $typeName = "Lead: " . $res['name'];
        } elseif ($clientId) {
            $stmt = $pdo->prepare("SELECT email, name FROM clients WHERE id = ?");
            $stmt->execute([$clientId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            $email = $res['email'] ?? '';
            $typeName = "Cliente: " . $res['name'];
        }

        // Criar no Google
        $meetingData = [
            'title' => $title,
            'description' => $description,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'email' => $email
        ];

        $googleEvent = $meetService->createMeeting($meetingData);

        // Salvar no Banco
        $stmt = $pdo->prepare("
            INSERT INTO scheduled_meetings (user_id, lead_id, client_id, title, description, start_time, end_time, meet_link, google_event_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $leadId ?: null,
            $clientId ?: null,
            $title,
            $description,
            $startTime,
            $endTime,
            $googleEvent['meet_link'],
            $googleEvent['event_id']
        ]);

        // Registrar interação se for Lead
        if ($leadId) {
            $interactionDesc = "Reunião agendada via Meet para " . date('d/m/Y H:i', strtotime($startTime)) . ". Link: " . $googleEvent['meet_link'];
            $stmt = $pdo->prepare("INSERT INTO lead_interactions (lead_id, user_id, type, description, created_at) VALUES (?, ?, 'meeting', ?, NOW())");
            $stmt->execute([$leadId, $_SESSION['user_id'], $interactionDesc]);
        }

        // --- ENVIO DE E-MAILS (VIA AUTOMAÇÃO) ---
        try {
            require_once __DIR__ . '/classes/EmailEventDispatcher.php';
            $dispatcher = new EmailEventDispatcher($pdo);
            
            $userStmt = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
            $userStmt->execute([$_SESSION['user_id']]);
            $organizer = $userStmt->fetch(PDO::FETCH_ASSOC);

            $dispatcher->dispatch('MEETING_SCHEDULED', [
                'client_id' => $clientId,
                'lead_id'   => $leadId,
                'reuniao'   => [
                    'titulo'    => $title,
                    'descricao' => $description,
                    'data_hora' => date('d/m/Y H:i', strtotime($startTime)),
                    'link_meet' => $googleEvent['meet_link']
                ],
                'responsavel' => [
                    'nome'  => $organizer['name'] ?? 'Equipe 3 Pixel',
                    'email' => $organizer['email'] ?? ''
                ]
            ]);
        } catch (Exception $eMail) {
            error_log("Erro ao disparar automação de reunião: " . $eMail->getMessage());
        }

        echo json_encode([
            'success' => true,
            'message' => 'Reunião agendada com sucesso',
            'meet_link' => $googleEvent['meet_link']
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getMeetings() {
    global $pdo;
    $leadId = $_GET['lead_id'] ?? null;
    $clientId = $_GET['client_id'] ?? null;

    if (!$leadId && !$clientId) {
        echo json_encode(['success' => false, 'message' => 'ID não fornecido']);
        return;
    }

    $sql = "SELECT sm.*, u.name as organizer_name 
            FROM scheduled_meetings sm 
            LEFT JOIN users u ON sm.user_id = u.id 
            WHERE " . ($leadId ? "sm.lead_id = ?" : "sm.client_id = ?") . " 
            ORDER BY sm.start_time DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$leadId ?: $clientId]);
    $meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'meetings' => $meetings]);
}
function listAllMeetings() {
    global $pdo;

    // Filters
    $status = $_GET['status'] ?? '';
    $search = $_GET['search'] ?? '';

    $sql = "SELECT sm.*, u.name as organizer_name, 
                   l.name as lead_name, c.name as client_name 
            FROM scheduled_meetings sm 
            LEFT JOIN users u ON sm.user_id = u.id 
            LEFT JOIN leads l ON sm.lead_id = l.id 
            LEFT JOIN clients c ON sm.client_id = c.id 
            WHERE 1=1";
    
    $params = [];

    // If not superadmin, only show own meetings (optional security, let's keep it open for now or filter by user_id if needed)
    // $sql .= " AND sm.user_id = ?";
    // $params[] = $_SESSION['user_id'];

    if ($status) {
        $sql .= " AND sm.status = ?";
        $params[] = $status;
    }

    if ($search) {
        $sql .= " AND (sm.title LIKE ? OR l.name LIKE ? OR c.name LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql .= " ORDER BY sm.start_time DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get stats
    $stats = [
        'total' => 0,
        'upcoming' => 0,
        'completed' => 0,
        'canceled' => 0
    ];

    $stmtStats = $pdo->query("SELECT status, COUNT(*) as count FROM scheduled_meetings GROUP BY status");
    while ($row = $stmtStats->fetch(PDO::FETCH_ASSOC)) {
        if ($row['status'] == 'scheduled') $stats['upcoming'] = (int)$row['count'];
        if ($row['status'] == 'completed') $stats['completed'] = (int)$row['count'];
        if ($row['status'] == 'canceled')  $stats['canceled'] = (int)$row['count'];
        $stats['total'] += (int)$row['count'];
    }

    echo json_encode([
        'success' => true, 
        'meetings' => $meetings,
        'stats' => $stats
    ]);
}

function deleteMeeting() {
    global $pdo;
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $id = $data['id'] ?? 0;

    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'ID não fornecido']);
        return;
    }

    try {
        // Find the event ID to optionally delete from Google
        $stmt = $pdo->prepare("SELECT * FROM scheduled_meetings WHERE id = ?");
        $stmt->execute([$id]);
        $meet = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$meet) {
             echo json_encode(['success' => false, 'message' => 'Reunião não encontrada']);
             return;
        }

        if ($meet['google_event_id']) {
            try {
                $meetService = new GoogleMeetService($pdo, $meet['user_id']);
                if ($meetService->isConnected()) {
                    $meetService->deleteMeeting($meet['google_event_id']);
                }
            } catch (Exception $eGoogle) {
                // If Google fails, we still delete from local DB
            }
        }

        // --- DISPARAR E-MAIL DE CANCELAMENTO ---
        try {
            require_once __DIR__ . '/classes/EmailEventDispatcher.php';
            $dispatcher = new EmailEventDispatcher($pdo);
            $dispatcher->dispatch('MEETING_CANCELED', [
                'client_id' => $meet['client_id'],
                'lead_id'   => $meet['lead_id'],
                'reuniao'   => [
                    'titulo'    => $meet['title'],
                    'data_hora' => date('d/m/Y H:i', strtotime($meet['start_time'])),
                ]
            ]);
        } catch (Exception $eMail) {}

        $stmt = $pdo->prepare("DELETE FROM scheduled_meetings WHERE id = ?");
        $res = $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Reunião removida com sucesso']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

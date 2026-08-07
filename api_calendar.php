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
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';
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
    case 'list_meeting_targets':
        listMeetingTargets();
        break;
    case 'delete':
        deleteMeeting();
        break;
    case 'get_availability_rules':
        getAvailabilityRules();
        break;
    case 'save_availability_rules':
        saveAvailabilityRules();
        break;
    case 'get_availability_blocks':
        getAvailabilityBlocks();
        break;
    case 'save_availability_block':
        saveAvailabilityBlock();
        break;
    case 'delete_availability_block':
        deleteAvailabilityBlock();
        break;
    case 'get_available_slots':
        getAvailableSlots();
        break;
    case 'client_schedule_meeting':
        clientScheduleMeeting();
        break;
    case 'client_list_meetings':
        clientListMeetings();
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


/**
 * Membros da equipe e clientes que o usuário logado pode convidar pra uma
 * reunião — usado pelo modal "Agendar Reunião" em meetings.php. Administrador
 * total vê todo mundo; demais usuários veem toda a equipe (sem restrição —
 * pedido explícito: "solicitar reunião para membros da equipe") mas só os
 * clientes em que estão alocados.
 */
function listMeetingTargets() {
    global $pdo;

    $stmtTeam = $pdo->prepare("SELECT id, name, email FROM users WHERE role = 'admin' AND status = 'active' AND id <> ? ORDER BY name");
    $stmtTeam->execute([$_SESSION['user_id']]);
    $team = $stmtTeam->fetchAll(PDO::FETCH_ASSOC);

    $restrictions = getUserRestrictions();
    if ($restrictions['full_admin'] || !userMustScopeToAllocatedProjects()) {
        $clients = $pdo->query("SELECT id, name, email FROM clients WHERE status <> 'inactive' ORDER BY name LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $allocatedClientIds = getAllocatedClientIds($pdo, $_SESSION['user_id']);
        if (empty($allocatedClientIds)) {
            $clients = [];
        } else {
            $in = implode(',', array_fill(0, count($allocatedClientIds), '?'));
            $stmtC = $pdo->prepare("SELECT id, name, email FROM clients WHERE id IN ($in) ORDER BY name");
            $stmtC->execute($allocatedClientIds);
            $clients = $stmtC->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    echo json_encode(['success' => true, 'team' => $team, 'clients' => $clients]);
}

function scheduleMeeting() {
    global $pdo;
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    $leadId = $data['lead_id'] ?? null;
    $clientId = $data['client_id'] ?? null;
    $attendeeUserId = $data['attendee_user_id'] ?? null;
    $title = $data['title'] ?? 'Reunião';
    $description = $data['description'] ?? '';
    $startTime = $data['start_time'] ?? null;
    $endTime = $data['end_time'] ?? null;

    if (!$startTime || !$endTime) {
        echo json_encode(['success' => false, 'message' => 'Datas são obrigatórias']);
        return;
    }

    // Quem pode agendar reunião com quem — administrador total agenda com
    // qualquer lead/cliente/membro da equipe; os demais só com membros da
    // equipe (sem restrição) ou clientes em que estão alocados.
    $restrictions = getUserRestrictions();
    if (!$restrictions['full_admin']) {
        if ($leadId) {
            echo json_encode(['success' => false, 'message' => 'Seu perfil não pode agendar reunião com leads.']);
            return;
        }
        if ($clientId && userMustScopeToAllocatedProjects()) {
            $allocatedClientIds = getAllocatedClientIds($pdo, $_SESSION['user_id']);
            if (!in_array((int) $clientId, $allocatedClientIds, true)) {
                echo json_encode(['success' => false, 'message' => 'Acesso negado: cliente fora da sua alocação.']);
                return;
            }
        }
    }
    if ($attendeeUserId && (int) $attendeeUserId === (int) $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Não é possível agendar reunião consigo mesmo.']);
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
        } elseif ($attendeeUserId) {
            $stmt = $pdo->prepare("SELECT email, name FROM users WHERE id = ? AND status = 'active'");
            $stmt->execute([$attendeeUserId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$res) {
                echo json_encode(['success' => false, 'message' => 'Membro da equipe não encontrado']);
                return;
            }
            $email = $res['email'] ?? '';
            $typeName = "Equipe: " . $res['name'];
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
            INSERT INTO scheduled_meetings (user_id, lead_id, client_id, attendee_user_id, title, description, start_time, end_time, meet_link, google_event_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $leadId ?: null,
            $clientId ?: null,
            $attendeeUserId ?: null,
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
        // Automação é voltada a lead/cliente (manda e-mail pro contato
        // externo); reunião entre membros da equipe não passa por ela — o
        // convite do Google Calendar/Meet já avisa o convidado.
        if ($leadId || $clientId) try {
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

    // "Reuniões" é agenda pessoal — cada usuário só vê as próprias reuniões.
    // Administrador total (sem Tipo de Usuário restrito) continua vendo tudo,
    // como sempre foi.
    $restrictions = getUserRestrictions();
    if (!$restrictions['full_admin']) {
        $sql .= " AND sm.user_id = ?";
        $params[] = $_SESSION['user_id'];
    }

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

    if ($restrictions['full_admin']) {
        $stmtStats = $pdo->query("SELECT status, COUNT(*) as count FROM scheduled_meetings GROUP BY status");
    } else {
        $stmtStats = $pdo->prepare("SELECT status, COUNT(*) as count FROM scheduled_meetings WHERE user_id = ? GROUP BY status");
        $stmtStats->execute([$_SESSION['user_id']]);
    }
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

// ============================================================
// DISPONIBILIDADE DE AGENDA ("Minha Agenda") — gerente configura a própria
// ============================================================

function getAvailabilityRules() {
    global $pdo;
    if (($_SESSION['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Não autorizado']);
        return;
    }
    $stmt = $pdo->prepare("SELECT * FROM manager_availability_rules WHERE user_id = ? ORDER BY day_of_week, start_time");
    $stmt->execute([$_SESSION['user_id']]);
    echo json_encode(['success' => true, 'rules' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

function saveAvailabilityRules() {
    global $pdo;
    if (($_SESSION['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Não autorizado']);
        return;
    }
    $data = json_decode(file_get_contents('php://input'), true);
    $rules = $data['rules'] ?? [];
    $userId = $_SESSION['user_id'];

    try {
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM manager_availability_rules WHERE user_id = ?")->execute([$userId]);

        $stmt = $pdo->prepare("INSERT INTO manager_availability_rules (user_id, day_of_week, start_time, end_time, slot_duration_minutes, is_active) VALUES (?, ?, ?, ?, ?, 1)");
        foreach ($rules as $r) {
            $day = (int)($r['day_of_week'] ?? -1);
            $start = $r['start_time'] ?? '';
            $end = $r['end_time'] ?? '';
            $duration = (int)($r['slot_duration_minutes'] ?? 30);
            if ($day < 0 || $day > 6 || !$start || !$end) continue;
            $stmt->execute([$userId, $day, $start, $end, $duration]);
        }
        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getAvailabilityBlocks() {
    global $pdo;
    if (($_SESSION['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Não autorizado']);
        return;
    }
    $stmt = $pdo->prepare("SELECT * FROM manager_availability_blocks WHERE user_id = ? AND block_date >= CURDATE() ORDER BY block_date, start_time");
    $stmt->execute([$_SESSION['user_id']]);
    echo json_encode(['success' => true, 'blocks' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

function saveAvailabilityBlock() {
    global $pdo;
    if (($_SESSION['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Não autorizado']);
        return;
    }
    $data = json_decode(file_get_contents('php://input'), true);
    $date = $data['block_date'] ?? '';
    $start = !empty($data['start_time']) ? $data['start_time'] : null;
    $end = !empty($data['end_time']) ? $data['end_time'] : null;
    $reason = $data['reason'] ?? null;

    if (!$date) {
        echo json_encode(['success' => false, 'message' => 'Data é obrigatória']);
        return;
    }

    $stmt = $pdo->prepare("INSERT INTO manager_availability_blocks (user_id, block_date, start_time, end_time, reason) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $date, $start, $end, $reason]);
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
}

function deleteAvailabilityBlock() {
    global $pdo;
    if (($_SESSION['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Não autorizado']);
        return;
    }
    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int)($data['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM manager_availability_blocks WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    echo json_encode(['success' => true]);
}

// ============================================================
// AGENDAMENTO PELO CLIENTE
// ============================================================

/**
 * Resolve o gerente de conta responsável por agendar com este cliente,
 * com o mesmo fallback (Anderson) que dashboard_cliente_enhanced.php já usa
 * quando o cliente não tem manager_id definido.
 */
function resolveClientManagerId($pdo, $clientId) {
    $stmt = $pdo->prepare("SELECT manager_id FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $managerId = $stmt->fetchColumn();

    if (empty($managerId)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute(['andersondesigner@gmail.com']);
        $managerId = $stmt->fetchColumn();
    }

    return $managerId ?: null;
}

/**
 * Calcula os horários livres de um gerente numa data específica, cruzando:
 * regras semanais -> bloqueios pontuais -> reuniões já marcadas -> agenda real do Google (se conectada).
 */
function computeAvailableSlots($pdo, $managerUserId, $date) {
    $dayOfWeek = (int)date('w', strtotime($date));

    $stmt = $pdo->prepare("SELECT start_time, end_time, slot_duration_minutes FROM manager_availability_rules WHERE user_id = ? AND day_of_week = ? AND is_active = 1");
    $stmt->execute([$managerUserId, $dayOfWeek]);
    $rules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rules) return [];

    $candidates = [];
    foreach ($rules as $rule) {
        $duration = (int)$rule['slot_duration_minutes'] ?: 30;
        $start = strtotime($date . ' ' . $rule['start_time']);
        $end = strtotime($date . ' ' . $rule['end_time']);
        for ($t = $start; $t + $duration * 60 <= $end; $t += $duration * 60) {
            $candidates[] = ['start' => $t, 'end' => $t + $duration * 60];
        }
    }
    if (!$candidates) return [];

    $minTime = time() + 3600; // antecedência mínima de 1h
    $candidates = array_values(array_filter($candidates, function ($c) use ($minTime) {
        return $c['start'] >= $minTime;
    }));

    $stmt = $pdo->prepare("SELECT start_time, end_time FROM manager_availability_blocks WHERE user_id = ? AND block_date = ?");
    $stmt->execute([$managerUserId, $date]);
    $blocks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($blocks as $block) {
        if (empty($block['start_time']) && empty($block['end_time'])) {
            return []; // dia inteiro bloqueado
        }
        $blockStart = strtotime($date . ' ' . $block['start_time']);
        $blockEnd = strtotime($date . ' ' . $block['end_time']);
        $candidates = array_values(array_filter($candidates, function ($c) use ($blockStart, $blockEnd) {
            return !($c['start'] < $blockEnd && $c['end'] > $blockStart);
        }));
    }

    $dayStart = $date . ' 00:00:00';
    $dayEnd = $date . ' 23:59:59';
    $stmt = $pdo->prepare("SELECT start_time, end_time FROM scheduled_meetings WHERE user_id = ? AND status = 'scheduled' AND start_time < ? AND end_time > ?");
    $stmt->execute([$managerUserId, $dayEnd, $dayStart]);
    $meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($meetings as $m) {
        $mStart = strtotime($m['start_time']);
        $mEnd = strtotime($m['end_time']);
        $candidates = array_values(array_filter($candidates, function ($c) use ($mStart, $mEnd) {
            return !($c['start'] < $mEnd && $c['end'] > $mStart);
        }));
    }

    // Agenda real do Google (se conectada) — falha silenciosa se não estiver
    try {
        require_once __DIR__ . '/classes/GoogleMeetService.php';
        $meetService = new GoogleMeetService($pdo, $managerUserId);
        if ($meetService->isConnected()) {
            $busy = $meetService->getBusyTimes($dayStart, $dayEnd);
            foreach ($busy as $b) {
                $bStart = strtotime($b['start']);
                $bEnd = strtotime($b['end']);
                $candidates = array_values(array_filter($candidates, function ($c) use ($bStart, $bEnd) {
                    return !($c['start'] < $bEnd && $c['end'] > $bStart);
                }));
            }
        }
    } catch (Exception $e) {
        // ignora — usa só o que já foi calculado com os dados internos
    }

    $result = [];
    foreach ($candidates as $c) {
        $result[] = [
            'start_time' => date('Y-m-d H:i:s', $c['start']),
            'end_time' => date('Y-m-d H:i:s', $c['end']),
            'label' => date('H:i', $c['start']) . ' - ' . date('H:i', $c['end']),
        ];
    }
    usort($result, function ($a, $b) { return strcmp($a['start_time'], $b['start_time']); });
    return $result;
}

function getAvailableSlots() {
    global $pdo;
    $clientId = $_GET['client_id'] ?? null;
    $date = $_GET['date'] ?? null;

    if (($_SESSION['role'] ?? '') === 'client') {
        $clientId = $_SESSION['client_id'] ?? null;
    }

    if (!$clientId || !$date) {
        echo json_encode(['success' => false, 'message' => 'client_id e date são obrigatórios']);
        return;
    }

    $managerId = resolveClientManagerId($pdo, $clientId);
    if (!$managerId) {
        echo json_encode(['success' => false, 'message' => 'Nenhum gerente de conta configurado para este cliente']);
        return;
    }

    $slots = computeAvailableSlots($pdo, $managerId, $date);
    echo json_encode(['success' => true, 'slots' => $slots]);
}

function clientListMeetings() {
    global $pdo;
    if (($_SESSION['role'] ?? '') !== 'client') {
        echo json_encode(['success' => false, 'message' => 'Não autorizado']);
        return;
    }
    $clientId = $_SESSION['client_id'] ?? null;
    if (!$clientId) {
        echo json_encode(['success' => true, 'meetings' => []]);
        return;
    }
    $stmt = $pdo->prepare("
        SELECT sm.*, u.name as manager_name
        FROM scheduled_meetings sm
        LEFT JOIN users u ON u.id = sm.user_id
        WHERE sm.client_id = ?
        ORDER BY sm.start_time DESC
    ");
    $stmt->execute([$clientId]);
    echo json_encode(['success' => true, 'meetings' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

function clientScheduleMeeting() {
    global $pdo;
    if (($_SESSION['role'] ?? '') !== 'client') {
        echo json_encode(['success' => false, 'message' => 'Não autorizado']);
        return;
    }
    $clientId = $_SESSION['client_id'] ?? null;
    if (!$clientId) {
        echo json_encode(['success' => false, 'message' => 'Cliente não identificado']);
        return;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $startTime = $data['start_time'] ?? null;
    $endTime = $data['end_time'] ?? null;
    $title = trim($data['title'] ?? '') ?: 'Reunião com cliente';
    $description = $data['description'] ?? '';

    if (!$startTime || !$endTime) {
        echo json_encode(['success' => false, 'message' => 'Horário inválido']);
        return;
    }

    $managerId = resolveClientManagerId($pdo, $clientId);
    if (!$managerId) {
        echo json_encode(['success' => false, 'message' => 'Nenhum gerente de conta configurado para agendar']);
        return;
    }

    // Revalida se o horário pedido ainda está livre (evita corrida entre duas abas/pessoas)
    $date = date('Y-m-d', strtotime($startTime));
    $normalizedStart = date('Y-m-d H:i:s', strtotime($startTime));
    $slots = computeAvailableSlots($pdo, $managerId, $date);
    $stillAvailable = false;
    foreach ($slots as $s) {
        if ($s['start_time'] === $normalizedStart) { $stillAvailable = true; break; }
    }
    if (!$stillAvailable) {
        echo json_encode(['success' => false, 'message' => 'Esse horário não está mais disponível. Escolha outro.']);
        return;
    }

    try {
        $meetService = new GoogleMeetService($pdo, $managerId);
        if (!$meetService->isConnected()) {
            echo json_encode(['success' => false, 'message' => 'Seu gerente de conta ainda não conectou a agenda do Google. Entre em contato pelo chamado.']);
            return;
        }

        $stmt = $pdo->prepare("SELECT name, email FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        $googleEvent = $meetService->createMeeting([
            'title' => $title,
            'description' => $description,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'email' => $client['email'] ?? '',
        ]);

        $stmt = $pdo->prepare("
            INSERT INTO scheduled_meetings (user_id, lead_id, client_id, title, description, start_time, end_time, meet_link, google_event_id)
            VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $managerId, $clientId, $title, $description, $startTime, $endTime,
            $googleEvent['meet_link'], $googleEvent['event_id'],
        ]);

        try {
            require_once __DIR__ . '/classes/EmailEventDispatcher.php';
            $dispatcher = new EmailEventDispatcher($pdo);
            $dispatcher->dispatch('MEETING_SCHEDULED', [
                'client_id' => $clientId,
                'reuniao' => [
                    'titulo' => $title,
                    'descricao' => $description,
                    'data_hora' => date('d/m/Y H:i', strtotime($startTime)),
                    'link_meet' => $googleEvent['meet_link'],
                ],
            ]);
        } catch (Exception $eMail) {}

        echo json_encode(['success' => true, 'meet_link' => $googleEvent['meet_link']]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro ao agendar: ' . $e->getMessage()]);
    }
}

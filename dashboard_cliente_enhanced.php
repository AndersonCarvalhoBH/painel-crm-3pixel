<?php
// DASHBOARD CLIENTE V18.3 - FIXED HEADER
session_start();

// Autenticação
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') { header('Location: login_cliente.php'); exit; }

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';

function tempoComoCliente($createdAt) {
    if (empty($createdAt)) return null;
    $inicio = new DateTime($createdAt);
    $agora = new DateTime();
    $diff = $inicio->diff($agora);

    $partes = [];
    if ($diff->y > 0) $partes[] = $diff->y . ($diff->y == 1 ? ' ano' : ' anos');
    if ($diff->m > 0) $partes[] = $diff->m . ($diff->m == 1 ? ' mês' : ' meses');
    if ($diff->d > 0 || empty($partes)) $partes[] = $diff->d . ($diff->d == 1 ? ' dia' : ' dias');

    if (count($partes) <= 1) return $partes[0] ?? '0 dias';
    $ultimo = array_pop($partes);
    return implode(', ', $partes) . ' e ' . $ultimo;
}

// Load App Settings
$appSettings = [];
try {
   $pdoSet = Database::getInstance()->getConnection();
   // Correct columns: setting_key, setting_value
   $stmtSet = $pdoSet->query("SELECT setting_key, setting_value FROM app_settings");
   while($row = $stmtSet->fetch(PDO::FETCH_ASSOC)){
       $appSettings[$row['setting_key']] = $row['setting_value'];
   }
} catch(Exception $e){}
$companyLogo = $appSettings['company_logo'] ?? 'https://3pixeldesign.com.br/wp-content/uploads/2024/06/3pixel-1.png';
$companyName = $appSettings['company_name'] ?? 'Painel';

try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare("
        SELECT c.*, 
               m.name as manager_name, 
               m.email as manager_email, 
               m.phone as manager_phone, 
               m.whatsapp as manager_whatsapp,
               m.avatar_url as manager_avatar
        FROM clients c
        LEFT JOIN users m ON c.manager_id = m.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);

    // Lógica de Fallback para o Gerente Padrão (Anderson)
    if ($client && empty($client['manager_name'])) {
        $stmtDef = $pdo->prepare("
            SELECT name as manager_name, 
                   email as manager_email, 
                   phone as manager_phone, 
                   whatsapp as manager_whatsapp, 
                   avatar_url as manager_avatar 
            FROM users 
            WHERE email = ? 
            LIMIT 1
        ");
        $stmtDef->execute(['andersondesigner@gmail.com']);
        $defaultManager = $stmtDef->fetch(PDO::FETCH_ASSOC);
        if ($defaultManager) {
            $client = array_merge($client, $defaultManager);
        }
    }
    
    if (!$client) { 
        error_log("ERRO: Cliente não encontrado para user_id: " . $_SESSION['user_id']);
        session_destroy(); 
        header('Location: login_cliente.php'); 
        exit; 
    }
    
    $clientId = (int)$client['id'];
    $clientName = htmlspecialchars($client['name']);
    $initials = strtoupper(substr($clientName, 0, 2));
    
    // Debug log
    error_log("Dashboard Cliente - ID: {$clientId}, Nome: {$clientName}, User ID: {$_SESSION['user_id']}");
    
    // Notification Count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM support_tickets WHERE client_id = ? AND status IN ('open', 'in_progress')");
    $stmt->execute([$clientId]);
    $badges = $stmt->fetchColumn();

    // Helper: Check Asaas Status
    if (!function_exists('fetchAsaasNextInvoice')) {
        function fetchAsaasNextInvoice($customerId) {
            $apiKey = getenv('ASAAS_API_KEY');
            if (!$apiKey || !$customerId) return null;
            
            $url = "https://www.asaas.com/api/v3/payments?customer=$customerId&status=PENDING,OVERDUE&limit=1&sort=dueDate&order=asc";
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ["access_token: $apiKey"]);
            $res = curl_exec($ch);
            curl_close($ch);
            $data = json_decode($res, true);
            
            if (isset($data['data']) && count($data['data']) > 0) {
                return $data['data'][0];
            }
            return null;
        }
    }

    // Próxima Fatura (DIRECT FROM ASAAS API)
    $nextInvoice = null;
    try {
        // 1. Get Asaas Customer ID
        $stmtCli = $pdo->prepare("SELECT asaas_customer_id FROM clients WHERE id = ?");
        $stmtCli->execute([$clientId]);
        $cliData = $stmtCli->fetch(PDO::FETCH_ASSOC);
        
        if ($cliData && !empty($cliData['asaas_customer_id'])) {
            // 2. Fetch from API
            $asaasInv = fetchAsaasNextInvoice($cliData['asaas_customer_id']);
            
            if ($asaasInv) {
                $nextInvoice = [
                    'id' => $asaasInv['id'],
                    'value' => $asaasInv['value'],
                    'due_date' => $asaasInv['dueDate'],
                    'status' => $asaasInv['status'], // PENDING or OVERDUE
                    'invoice_url' => $asaasInv['invoiceUrl'] ?? ($asaasInv['bankSlipUrl'] ?? '#')
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Dashboard Finance Error: " . $e->getMessage());
        $nextInvoice = null; // Fail gracefully
    }
} catch (Exception $e) { 
    error_log("ERRO FATAL no Dashboard Cliente: " . $e->getMessage());
    die("Erro ao carregar dashboard. Por favor, contate o suporte. [Ref: " . substr(md5($e->getMessage()), 0, 8) . "]"); 
}
?>
<!DOCTYPE html>
<html lang="pt-BR" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Painel do Cliente - 3 Pixel Design</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                    colors: {
                        brand: { 500: '#2563eb', 600: '#1d4ed8', 900: '#1e3a8a' }
                    },
                    boxShadow: {
                        'card': '0 4px 20px rgba(0,0,0,0.05)',
                        'floating': '0 10px 30px rgba(0,0,0,0.08)'
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #F3F4F6; }
        .glass-nav { background: rgba(30, 41, 59, 1); backdrop-filter: blur(10px); }
        .sidebar-link { transition: all 0.2s ease; border-right: 3px solid transparent; }
        .sidebar-link.active { background: rgba(255,255,255,0.1); border-right-color: #3b82f6; color: white; }
        .card-hover:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.08); }
        .progress-bar-shine { background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.4) 50%, rgba(255,255,255,0) 100%); animation: shine 2s infinite; }
        @keyframes shine { from { transform: translateX(-100%); } to { transform: translateX(100%); } }
        #view-project-details { padding-top: 3rem; }
        .max-w-md { max-width: 50rem; }

        /* Mini-Sidebar Styles */
        .sidebar-collapsed { width: 80px !important; }
        .sidebar-collapsed .sidebar-text { display: none !important; }
        .sidebar-collapsed .logo-full { display: none !important; }
        .sidebar-collapsed .logo-mini { display: block !important; }
        .sidebar-collapsed .sidebar-link { justify-content: center; padding-left: 0; padding-right: 0; }
        .sidebar-collapsed .sidebar-link i { margin-right: 0; font-size: 1.25rem; }
        .sidebar-collapsed .user-footer { padding: 1rem !important; }
        .sidebar-collapsed .user-footer span { display: none; }
        
        .logo-mini { display: none; }
        aside, main { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        
        /* Ajuste do botão de colapsar */
        #btn-toggle-sidebar {
            position: absolute;
            right: -12px;
            top: 24px;
            width: 24px;
            height: 24px;
            background: #2563eb;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            cursor: pointer;
            z-index: 100;
            opacity: 0;
            transition: opacity 0.2s;
            border: 2px solid #0f172a;
        }
        aside:hover #btn-toggle-sidebar { opacity: 1; }

        /* Chat Styles */
        .chat-bubble { position: relative; max-width: 80%; padding: 1rem; border-radius: 1rem; }
        .chat-bubble.me { background-color: #eff6ff; color: #1e3a8a; border-bottom-right-radius: 0; margin-left: auto; }
        .chat-bubble.them { background-color: #f3f4f6; color: #1f2937; border-bottom-left-radius: 0; }
        .chat-avatar { width: 2.5rem; height: 2.5rem; border-radius: 9999px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.875rem; }
        .chat-scroll::-webkit-scrollbar { width: 6px; }
        .chat-scroll::-webkit-scrollbar-track { background: transparent; }
        .chat-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 10px; }

        /* Chat scrollbar */
        .chat-scroll::-webkit-scrollbar { width: 6px; }
        .chat-scroll::-webkit-scrollbar-track { background: transparent; }
        .chat-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 10px; }
    </style>
    
    <!-- Global JS Variables -->
    <script>
        // Define CLIENT_ID globally with validation
        var CLIENT_ID = <?= (int)$clientId ?>;
        console.log('[PHP] Client ID recebido:', CLIENT_ID);
        console.log('[PHP] Client Name:', '<?= addslashes($clientName) ?>');
        
        if (!CLIENT_ID || CLIENT_ID === 0) {
            console.error('[ERRO CRÍTICO] CLIENT_ID inválido:', CLIENT_ID);
            alert('Erro: Sessão inválida. Você será redirecionado para o login.');
            window.location.href = 'login_cliente';
        } else {
            console.log('[OK] Cliente identificado com sucesso. ID:', CLIENT_ID);
        }
    </script>
    <!-- Export Libs -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
</head>
<body class="<?= !empty($_SESSION['_impersonating']) ? 'pt-10' : '' ?> h-screen flex overflow-hidden">

<?php if (!empty($_SESSION['_impersonating'])): ?>
<!-- ▌▌▌ BANNER DE IMPERSONAÇÃO ▌▌▌ -->
<div id="impersonation-bar" style="position:fixed;top:0;left:0;right:0;z-index:99999;background:linear-gradient(90deg,#7c3aed,#4f46e5);color:#fff;font-size:13px;font-family:sans-serif;display:flex;align-items:center;justify-content:space-between;padding:0 16px;height:40px;box-shadow:0 2px 12px rgba(79,70,229,.5);">
    <div style="display:flex;align-items:center;gap:10px;">
        <span style="background:rgba(255,255,255,.2);border-radius:6px;padding:3px 8px;font-weight:700;letter-spacing:.5px;font-size:11px;">👁 MODO VISUALIZAÇÃO</span>
        <span>Você está vendo o painel como <strong><?= htmlspecialchars($_SESSION['client_name'] ?? '') ?></strong> &mdash; logado como <strong><?= htmlspecialchars($_SESSION['_impersonated_by'] ?? 'Admin') ?></strong></span>
    </div>
    <a href="admin_impersonate.php?stop=1"
       style="background:rgba(255,255,255,.2);color:#fff;text-decoration:none;font-weight:700;padding:5px 14px;border-radius:8px;font-size:12px;border:1px solid rgba(255,255,255,.35);display:flex;align-items:center;gap:6px;white-space:nowrap;"
       title="Voltar ao painel de admin">
        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Sair da visualização
    </a>
</div>
<?php endif; ?>

    <style>
        .max-w-7xl {
            max-width: 100rem;
        }
        .mt-24 {
            margin-top: 3rem;
        }
        /* Admin Sidebar Logo Fix - applied here just in case dashboard uses similar classes, or for reference */
        img.w-8.h-8.rounded-lg.object-contain.bg-gray-50 {
            width: 20rem;
            height: 3.5rem;
        }
    </style>
    <!-- V13 APPLIED -->

    <!-- MOBILE OVERLAY -->
    <div id="mobile-overlay" onclick="toggleMenu()" class="fixed inset-0 bg-black/60 z-40 hidden lg:hidden backdrop-blur-sm transition-opacity"></div>

    <!-- SIDEBAR (DARK THEME - Voltando ao design original) -->
    <aside id="sidebar" class="fixed lg:relative inset-y-0 left-0 w-72 bg-slate-900 text-white z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 flex flex-col shadow-2xl">
        
        <!-- Toggle Switch (Desktop) -->
        <button id="btn-toggle-sidebar" onclick="toggleSidebar()" class="hidden lg:flex">
            <i class="fas fa-chevron-left" id="toggle-icon"></i>
        </button>

        <!-- Logo Area -->
        <div class="h-24 flex items-center px-4 border-b border-slate-800 shrink-0">
             <div class="w-full bg-white rounded-lg p-2 flex items-center justify-center h-16 overflow-hidden">
                 <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>" class="h-full w-auto object-contain logo-full">
                 <!-- Mini Logo/Icon for collapsed state -->
                 <div class="logo-mini font-black text-slate-800 text-xl">3P</div>
             </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 py-8 px-4 space-y-2 overflow-y-auto">
            
            
            <a onclick="nav('dashboard')" id="nav-dashboard" class="sidebar-link active flex items-center gap-4 px-4 py-3.5 rounded-xl cursor-pointer text-slate-300 hover:bg-slate-800 hover:text-white">
                <i class="fas fa-th-large w-6 text-center text-lg"></i>
                <span class="font-medium sidebar-text">Dashboard</span>
            </a>
            
            <a onclick="nav('projects')" id="nav-projects" class="sidebar-link flex items-center gap-4 px-4 py-3.5 rounded-xl cursor-pointer text-slate-300 hover:bg-slate-800 hover:text-white group relative">
                <i class="fas fa-layer-group w-6 text-center text-lg"></i>
                <span class="font-medium sidebar-text">Projetos</span>
            </a>
            
            <a onclick="nav('invoices')" id="nav-invoices" class="sidebar-link flex items-center gap-4 px-4 py-3.5 rounded-xl cursor-pointer text-slate-300 hover:bg-slate-800 hover:text-white group relative">
                <i class="fas fa-file-invoice-dollar w-6 text-center text-lg"></i>
                <span class="font-medium sidebar-text">Financeiro</span>
            </a>

            <a onclick="nav('tickets')" id="nav-tickets" class="sidebar-link flex items-center gap-4 px-4 py-3.5 rounded-xl cursor-pointer text-slate-300 hover:bg-slate-800 hover:text-white group relative">
                <i class="fas fa-headset w-6 text-center text-lg"></i>
                <span class="font-medium sidebar-text">Suporte</span>
                <?php if($badges > 0): ?>
                    <span class="bg-blue-600 text-white text-xs font-bold px-2 py-0.5 rounded-md shadow-lg"><?= $badges ?></span>
                <?php endif; ?>
            </a>

            <a onclick="nav('reunioes')" id="nav-reunioes" class="sidebar-link flex items-center gap-4 px-4 py-3.5 rounded-xl cursor-pointer text-slate-300 hover:bg-slate-800 hover:text-white group relative">
                <i class="fas fa-video w-6 text-center text-lg"></i>
                <span class="font-medium sidebar-text">Reuniões</span>
            </a>
        </nav>

        <!-- User Profile Footer (Simplified) -->
        <div class="p-6 border-t border-slate-800 bg-slate-900 user-footer">
             <a href="login_cliente?logout=1" class="flex items-center gap-4 p-3 rounded-2xl bg-slate-800/50 hover:bg-slate-800 border border-slate-700/50 hover:border-red-500/30 transition-all group w-full justify-center lg:justify-start">
                <div class="w-10 h-10 rounded-full bg-slate-700 flex items-center justify-center text-slate-400 group-hover:text-red-400 transition-colors shrink-0">
                    <i class="fas fa-sign-out-alt"></i>
                </div>
                <span class="font-bold text-slate-300 group-hover:text-white sidebar-text truncate">Sair da conta</span>
             </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="flex-1 flex flex-col min-w-0 bg-[#F3F4F6] relative overflow-y-auto">
        
        <!-- Mobile Header -->
        <header class="lg:hidden h-20 bg-white shadow-sm flex items-center justify-between px-6 z-30">
            <div class="flex items-center gap-4">
                <button onclick="toggleMenu()" class="text-slate-600 text-xl"><i class="fas fa-bars"></i></button>
                <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>" class="h-8 object-contain">
            </div>
            <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center font-bold text-slate-600"><?= $initials ?></div>
        </header>

        <!-- Scrollable Area -->
        <!-- Scrollable Area -->
        <div id="content-scroll">
            <div class="w-full">
            
            <!-- VIEW: DASHBOARD -->
            <!-- V12.1 APPLIED -->
            <div id="view-dashboard" class="fade-in">
                <!-- HERO SECTION (Full Width) -->
                <!-- User requested pb-3rem (pb-12) -->
                <div class="relative bg-gradient-to-r from-[#0f172a] via-[#1e3a8a] to-[#2563eb] pb-12 pt-12 px-8 lg:px-12 shadow-lg">
                    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center gap-8">
                        <div class="text-white z-10">
                            <div class="flex items-center gap-3 mb-2 opacity-90">
                                <span class="bg-white/10 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider backdrop-blur-md border border-white/10">Área do Cliente</span>
                                <span class="text-xs font-mono text-blue-200"><?= date('d M Y') ?></span>
                            </div>
                            <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight mb-2 drop-shadow-sm">Olá, <?= explode(' ', $clientName)[0] ?>! 👋</h1>
                            <p class="text-blue-100 text-lg font-light max-w-xl leading-relaxed">Seja bem-vindo ao seu painel de controle exclusivo.</p>
                            <?php if ($tempoCliente = tempoComoCliente($client['created_at'] ?? null)): ?>
                            <div class="mt-3 inline-flex items-center gap-2 bg-white/10 px-3 py-1.5 rounded-full text-xs font-medium backdrop-blur-md border border-white/10 text-blue-100">
                                <i class="fas fa-heart text-red-300"></i> Cliente há <?= htmlspecialchars($tempoCliente) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Header Actions -->
                        <div class="flex gap-4 z-10 items-center">
                            
                            <button onclick="nav('projects')" class="hidden md:flex bg-white/5 hover:bg-white/10 text-white border border-white/10 px-6 py-3 rounded-2xl backdrop-blur-md transition-all font-medium text-sm items-center gap-2 group">
                                <i class="far fa-folder-open group-hover:scale-110 transition-transform"></i> Meus Projetos
                            </button>
                            
                            <button onclick="openTicketModalV2()" class="bg-blue-500 hover:bg-blue-400 text-white px-6 py-3 rounded-2xl shadow-lg shadow-blue-900/50 hover:shadow-blue-500/30 transition-all font-bold text-sm flex items-center gap-2 transform hover:-translate-y-0.5">
                                <i class="fas fa-plus"></i> Novo Chamado
                            </button>

                            <!-- BELL NOTIFICATION (MOVED AFTER NEW TICKET) -->
                            <button onclick="toggleNotificationPanel()" class="relative bg-white/10 hover:bg-white/20 text-white w-12 h-12 rounded-2xl backdrop-blur-md transition-all flex items-center justify-center group border border-white/10">
                                <i class="fas fa-bell text-xl group-hover:scale-110 transition-transform"></i>
                                <span id="notif-badge-count" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-bold w-5 h-5 flex items-center justify-center rounded-full border-2 border-[#1e3a8a] shadow-sm">0</span>
                            </button>
                            
                             <!-- PROFILE EDIT BUTTON -->
                             <button onclick="openProfileModal()" class="bg-white/10 hover:bg-white/20 text-white w-12 h-12 rounded-2xl backdrop-blur-md transition-all flex items-center justify-center group border border-white/10" title="Editar Perfil">
                                <i class="fas fa-user-cog text-xl group-hover:rotate-90 transition-transform"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- CARDS OVERLAP -->
                <!-- User requested mt-6rem (mt-24) -->
                <div class="max-w-7xl mx-auto px-6 lg:px-12 mt-24 relative z-20 pb-12 space-y-8">

                    <!-- Grid Principal -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        
                        <!-- Coluna Esquerda (KPIs + Projetos) -->
                        <div class="lg:col-span-2 space-y-8">
                            <!-- KPIs Row -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="bg-white p-6 rounded-3xl shadow-card border border-gray-100 hover:-translate-y-1 transition-all duration-300 group">
                                    <div class="flex justify-between items-start mb-4">
                                        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl group-hover:scale-110 transition-transform"><i class="fas fa-cubes"></i></div>
                                        <span class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-1 rounded">ATIVO</span>
                                    </div>
                                    <h3 class="text-3xl font-extrabold text-gray-800" id="kpi-projects">-</h3>
                                    <p class="text-gray-500 text-sm font-medium">Projetos em desenvolvimento</p>
                                </div>
                                <div class="bg-white p-6 rounded-3xl shadow-card border border-gray-100 hover:-translate-y-1 transition-all duration-300">
                                     <div class="flex justify-between items-start mb-4">
                                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl"><i class="fas fa-coins"></i></div>
                                        <i class="fas fa-chart-line text-gray-300"></i>
                                    </div>
                                    <h3 class="text-3xl font-extrabold text-gray-800 kpi-money">R$ 0,00</h3>
                                    <p class="text-gray-500 text-sm font-medium">Investimento mensal recorrente</p>
                                </div>
                            </div>

                            <!-- Projetos Recentes -->
                            <div class="bg-white rounded-3xl shadow-card p-8 border border-gray-100">
                                <div class="flex justify-between items-center mb-6">
                                    <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2"><i class="fas fa-layer-group text-blue-500"></i> Projetos Recentes</h3>
                                    <button onclick="nav('projects')" class="text-blue-600 font-bold hover:bg-blue-50 px-3 py-1 rounded-lg transition text-sm">Ver todos</button>
                                </div>
                                <div id="dash-projects-list" class="space-y-4">
                                    <div class="animate-pulse flex gap-4"><div class="w-12 h-12 bg-gray-100 rounded"></div><div class="flex-1"><div class="h-4 bg-gray-100 w-1/3 mb-2 rounded"></div><div class="h-2 bg-gray-100 w-full rounded"></div></div></div>
                                </div>
                            </div>
                        </div>

                        <!-- Coluna Direita (Pagamentos & Suporte) -->
                        <div class="space-y-6">
                            
                            <!-- CARD DE PAGAMENTO (DINÂMICO) -->
                            <?php if ($nextInvoice): 
                                $invValue = number_format($nextInvoice['value'], 2, ',', '.');
                                $invDate = date('d/m', strtotime($nextInvoice['due_date']));
                                $isOverdue = strtotime($nextInvoice['due_date']) < time();
                                $statusLabel = $isOverdue ? 'VENCIDO' : 'PENDENTE';
                                $statusColor = $isOverdue ? 'bg-red-500/20 text-red-300' : 'bg-yellow-500/20 text-yellow-300';
                            ?>
                            <div class="bg-gradient-to-br from-gray-900 to-gray-800 p-6 rounded-3xl shadow-xl text-white relative overflow-hidden group">
                                <div class="relative z-10">
                                    <div class="flex justify-between items-center mb-6">
                                        <div class="flex items-center gap-2 text-sm font-medium text-gray-300">
                                            <i class="fas fa-file-invoice"></i> Próxima Fatura
                                        </div>
                                        <span class="<?= $statusColor ?> text-xs font-bold px-2 py-1 rounded uppercase"><?= $statusLabel ?></span>
                                    </div>
                                    
                                    <div class="mb-6">
                                        <p class="text-sm text-gray-400 mb-1">Vencimento em <?= $invDate ?></p>
                                        <h3 class="text-3xl font-bold">R$ <?= $invValue ?></h3>
                                    </div>

                                    <a href="<?= $nextInvoice['invoice_url'] ?>" target="_blank" class="block w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 rounded-xl transition-all shadow-lg shadow-blue-900/50 flex justify-center items-center gap-2 group-hover:scale-[1.02] text-center decoration-0">
                                        <i class="fas fa-barcode"></i> Pagar Agora
                                    </a>
                                    <p class="text-center text-xs text-gray-500 mt-3 flex items-center justify-center gap-1"><i class="fas fa-lock"></i> Pagamento Seguro via Asaas</p>
                                </div>
                                <!-- Background fx -->
                                <div class="absolute -right-4 -bottom-4 w-32 h-32 bg-blue-500/10 rounded-full blur-2xl"></div>
                            </div>
                            <?php else: ?>
                            <!-- CARD SEM FATURAS -->
                            <div class="bg-white p-6 rounded-3xl shadow-card border border-gray-100 flex flex-col items-center justify-center text-center py-12">
                                <div class="w-16 h-16 bg-green-50 text-green-500 rounded-full flex items-center justify-center text-2xl mb-4">
                                    <i class="fas fa-check"></i>
                                </div>
                                <h3 class="font-bold text-gray-800 text-lg">Tudo em dia!</h3>
                                <p class="text-gray-400 text-sm">Você não possui faturas pendentes no momento.</p>
                            </div>
                            <?php endif; ?>

                            <!-- Suporte Rápido -->
                            <div class="bg-white p-6 rounded-3xl shadow-card border border-gray-100">
                                <h3 class="text-lg font-bold text-gray-800 mb-4">Links Rápidos</h3>
                                <div class="grid grid-cols-2 gap-3">
                                    <a href="#" onclick="event.preventDefault(); openTicketModalV2()" class="flex flex-col items-center justify-center p-4 rounded-2xl bg-blue-50 text-blue-700 hover:bg-blue-100 transition cursor-pointer">
                                        <i class="fas fa-headset text-2xl mb-2"></i>
                                        <span class="text-xs font-bold">Suporte</span>
                                    </a>
                                    <a href="#" onclick="nav('invoices')" class="flex flex-col items-center justify-center p-4 rounded-2xl bg-purple-50 text-purple-700 hover:bg-purple-100 transition cursor-pointer">
                                        <i class="fas fa-barcode text-2xl mb-2"></i>
                                        <span class="text-xs font-bold">2ª Via</span>
                                    </a>
                                    <!-- Perfil do Gerente de Conta -->
                                    <?php 
                                    $managerWA = !empty($client['manager_whatsapp']) ? preg_replace('/\D/', '', $client['manager_whatsapp']) : '5511999999999';
                                    $managerName = !empty($client['manager_name']) ? $client['manager_name'] : 'Suporte 3Pixel';
                                    $managerEmail = !empty($client['manager_email']) ? $client['manager_email'] : 'contato@3pixeldesign.com.br';
                                    $managerAvatar = !empty($client['manager_avatar']) ? $client['manager_avatar'] : '';
                                    ?>
                                    <div class="col-span-2 mt-2 p-4 rounded-2xl bg-slate-50 border border-slate-100">
                                        <div class="flex items-center gap-4">
                                            <!-- Avatar -->
                                            <div class="shrink-0">
                                                <img src="<?= $managerAvatar ? $managerAvatar : 'https://ui-avatars.com/api/?name='.urlencode($managerName).'&background=0D9488&color=fff' ?>" 
                                                     alt="<?= htmlspecialchars($managerName) ?>" 
                                                     class="w-14 h-14 rounded-full object-cover border-2 border-white shadow-sm bg-teal-100">
                                            </div>
                                            <!-- Info -->
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center justify-between mb-0.5">
                                                    <h4 class="text-sm font-bold text-slate-800 truncate"><?= htmlspecialchars($managerName) ?></h4>
                                                    <span class="text-[9px] font-bold uppercase tracking-wider text-teal-600 bg-teal-50 px-2 py-0.5 rounded-full">Gerente</span>
                                                </div>
                                                <p class="text-[11px] text-slate-500 truncate mb-2"><?= htmlspecialchars($managerEmail) ?></p>
                                                
                                                <div class="flex items-center gap-2">
                                                    <a href="https://wa.me/<?= $managerWA ?>" target="_blank" 
                                                       class="flex-1 flex items-center justify-center gap-2 py-1.5 px-3 rounded-lg bg-green-500 text-white text-[11px] font-bold hover:bg-green-600 transition shadow-sm">
                                                        <i class="fab fa-whatsapp"></i>
                                                        WhatsApp
                                                    </a>
                                                    <a href="mailto:<?= $managerEmail ?>" 
                                                       class="flex items-center justify-center p-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-blue-600 hover:border-blue-200 transition">
                                                        <i class="fas fa-envelope text-sm"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            <!-- VIEW: PROJECTS -->
            <div id="view-projects" class="hidden fade-in w-full px-6 lg:px-12 pb-12 mt-8">
                 <!-- Header Hero Projetos -->
                 <div class="bg-slate-900 rounded-3xl p-8 md:p-12 text-white shadow-2xl relative overflow-hidden mb-12">
                     <div class="relative z-10">
                         <h2 class="text-3xl font-extrabold mb-2">Meus Projetos</h2>
                         <p class="text-slate-400">Acompanhamento detalhado e status em tempo real.</p>
                     </div>
                     <!-- Decor -->
                     <div class="absolute top-0 right-0 w-64 h-64 bg-indigo-600/20 blur-[100px] rounded-full pointer-events-none"></div>
                 </div>

                 <!-- Cards de KPI (Estilo Financeiro) -->
                 <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
                     <!-- Card: Total -->
                     <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4 card-hover transition">
                        <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-xl"><i class="fas fa-layer-group"></i></div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total de Projetos</p>
                            <h3 class="text-2xl font-extrabold text-slate-700" id="kpi-p-total">0</h3>
                        </div>
                     </div>
                     <!-- Card: Ativos -->
                     <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4 card-hover transition">
                        <div class="w-12 h-12 rounded-xl bg-green-100 text-green-600 flex items-center justify-center text-xl"><i class="fas fa-bolt"></i></div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Ativos</p>
                            <h3 class="text-2xl font-extrabold text-slate-700" id="kpi-p-active">0</h3>
                        </div>
                     </div>
                     <!-- Card: Desativados/Inativos -->
                     <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4 card-hover transition">
                        <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center text-xl"><i class="fas fa-archive"></i></div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Desativados</p>
                            <h3 class="text-2xl font-extrabold text-slate-700" id="kpi-p-disabled">0</h3>
                        </div>
                     </div>
                 </div>

                 <div id="projects-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>
            </div>

            <!-- VIEW: INVOICES (Financeiro Completo) -->
            <div id="view-invoices" class="hidden fade-in w-full px-6 lg:px-12 pb-12 mt-8">
                <!-- Header Financeiro Hero -->
                <div class="bg-slate-900 rounded-3xl p-8 md:p-12 text-white shadow-2xl relative overflow-hidden mb-12">
                    <div class="relative z-10 flex flex-col md:flex-row justify-between items-end gap-8">
                        <div>
                             <h2 class="text-3xl font-extrabold mb-2">Financeiro</h2>
                             <p class="text-slate-400">Histórico completo de faturas, pagamentos e notas fiscais.</p>
                        </div>
                        <div class="flex gap-4">
                             <button onclick="exportFinance('pdf')" class="bg-white/10 hover:bg-white/20 border border-white/20 backdrop-blur-md px-4 py-2 rounded-lg font-bold text-sm transition flex items-center gap-2"><i class="fas fa-file-pdf"></i> PDF</button>
                             <button onclick="exportFinance('excel')" class="bg-white/10 hover:bg-white/20 border border-white/20 backdrop-blur-md px-4 py-2 rounded-lg font-bold text-sm transition flex items-center gap-2"><i class="fas fa-file-excel"></i> Excel</button>
                        </div>
                    </div>
                    <!-- Decor -->
                    <div class="absolute top-0 right-0 w-64 h-64 bg-blue-600/20 blur-[100px] rounded-full pointer-events-none"></div>
                </div>

                <!-- KPIs Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
                    <!-- Total Pago -->
                    <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-green-100 text-green-600 flex items-center justify-center text-xl"><i class="fas fa-check-circle"></i></div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pago</p>
                            <h3 class="text-xl font-bold text-slate-700" id="kpi-fin-paid">R$ 0,00</h3>
                        </div>
                    </div>
                    <!-- Pendente -->
                    <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-yellow-100 text-yellow-600 flex items-center justify-center text-xl"><i class="fas fa-clock"></i></div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pendente</p>
                            <h3 class="text-xl font-bold text-slate-700" id="kpi-fin-pending">R$ 0,00</h3>
                        </div>
                    </div>
                     <!-- Vencido -->
                    <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-red-100 text-red-600 flex items-center justify-center text-xl"><i class="fas fa-exclamation-circle"></i></div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Vencido</p>
                            <h3 class="text-xl font-bold text-slate-700" id="kpi-fin-overdue">R$ 0,00</h3>
                        </div>
                    </div>
                    <!-- Previsão Futura (Next 30 days) -->
                    <div class="bg-blue-600 p-6 rounded-2xl shadow-lg shadow-blue-500/30 text-white flex items-center gap-4">
                         <div class="w-12 h-12 rounded-xl bg-white/20 flex items-center justify-center text-xl"><i class="fas fa-chart-line"></i></div>
                        <div>
                            <p class="text-xs font-bold text-blue-200 uppercase tracking-wider">Total Geral</p>
                            <h3 class="text-xl font-bold" id="kpi-fin-total">R$ 0,00</h3>
                        </div>
                    </div>
                </div>

                <!-- Sub-abas: Faturas / Notas Fiscais -->
                <div class="flex gap-2 bg-slate-100 p-1.5 rounded-xl w-fit mb-8">
                    <button onclick="switchFinanceTab('faturas')" id="fintab-faturas" class="px-5 py-2.5 rounded-lg text-sm font-bold shadow bg-white text-slate-800 transition-all flex items-center gap-2"><i class="fas fa-receipt"></i> Faturas</button>
                    <button onclick="switchFinanceTab('notas')" id="fintab-notas" class="px-5 py-2.5 rounded-lg text-sm font-bold text-slate-500 hover:text-slate-700 transition-all flex items-center gap-2"><i class="fas fa-file-invoice"></i> Notas Fiscais</button>
                </div>

                <!-- Conteúdo: Faturas -->
                <div id="fincontent-faturas">
                    <!-- Tabela de Faturas -->
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                        <div class="p-6 border-b border-slate-50 flex justify-between items-center">
                            <h3 class="font-bold text-slate-700">Histórico de Transações</h3>
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider bg-slate-50 px-3 py-1 rounded-full border border-slate-100">Últimos 12 meses</div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse" id="table-invoices">
                                <thead>
                                    <tr class="bg-slate-50 text-slate-400 text-xs font-bold uppercase tracking-wider border-b border-slate-100">
                                        <th class="px-8 py-4">Referência</th>
                                        <th class="px-8 py-4">Data</th>
                                        <th class="px-8 py-4">Vencimento</th>
                                        <th class="px-8 py-4">Valor</th>
                                        <th class="px-8 py-4">Status</th>
                                        <th class="px-8 py-4 text-right">Ação</th>
                                    </tr>
                                </thead>
                                <tbody id="invoices-list" class="divide-y divide-slate-50 text-slate-600 text-sm">
                                    <!-- JS Populated -->
                                    <tr><td colspan="6" class="px-8 py-10 text-center text-slate-400 italic">Carregando faturas...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Conteúdo: Notas Fiscais (atalho central, agrega todos os projetos) -->
                <div id="fincontent-notas" class="hidden">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                        <div class="p-6 border-b border-slate-50 flex flex-col md:flex-row justify-between md:items-center gap-4">
                            <div>
                                <h3 class="font-bold text-slate-700">Notas Fiscais dos Projetos</h3>
                                <p class="text-xs text-slate-400 mt-1" id="fin-notas-count-text">Carregando...</p>
                            </div>
                            <select id="fin-notas-filter-project" onchange="filterNotasFiscaisCliente()" class="text-xs border border-slate-200 bg-white rounded-lg px-3 py-2 text-slate-600 focus:ring-2 focus:ring-blue-500 outline-none">
                                <option value="">Todos os projetos</option>
                            </select>
                        </div>
                        <div class="p-6">
                            <div id="fin-notas-loading" class="text-center py-8">
                                <i class="fas fa-spinner fa-spin text-slate-300 text-2xl"></i>
                            </div>
                            <div id="fin-notas-empty" class="hidden text-center py-12">
                                <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-file-invoice text-2xl text-slate-300"></i>
                                </div>
                                <p class="text-slate-400 text-sm">Nenhuma nota fiscal encontrada.</p>
                            </div>
                            <div id="fin-notas-list" class="space-y-3"></div>
                        </div>
                    </div>
                </div>
            </div>   <!-- VIEW: TICKETS -->
            <!-- VIEW: TICKETS -->
            <div id="view-tickets" class="hidden fade-in w-full px-6 lg:px-12 pb-12 mt-8">
                <!-- Header Suporte -->
                <div class="bg-slate-900 rounded-3xl p-8 md:p-12 text-white shadow-2xl relative overflow-hidden mb-12">
                     <div class="relative z-10 flex flex-col md:flex-row justify-between items-end gap-6">
                         <div>
                             <h2 class="text-3xl font-extrabold mb-2">Suporte & Chamados</h2>
                             <p class="text-slate-400">Precisa de ajuda? Abra um chamado técnico.</p>
                         </div>
                         <button id="btn-banner-novo-chamado" class="bg-white/20 hover:bg-white/30 text-white px-5 py-2.5 rounded-lg backdrop-blur-sm font-bold transition flex items-center gap-2 text-sm shadow-lg shadow-black/10 border border-white/10 group">
                             <i class="fas fa-plus"></i> Novo Chamado
                         </button>
                     </div>
                     <!-- Decor -->
                     <div class="absolute top-0 right-0 w-64 h-64 bg-purple-600/20 blur-[100px] rounded-full pointer-events-none"></div>
                </div>

                <!-- KPIs Support -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
                    <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-xl"><i class="fas fa-ticket-alt"></i></div>
                        <div>
                             <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total</p>
                             <h3 class="text-2xl font-extrabold text-slate-700" id="kpi-ticket-total">0</h3>
                        </div>
                    </div>
                     <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-yellow-100 text-yellow-600 flex items-center justify-center text-xl"><i class="fas fa-clock"></i></div>
                        <div>
                             <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Abertos</p>
                             <h3 class="text-2xl font-extrabold text-slate-700" id="kpi-ticket-open">0</h3>
                        </div>
                    </div>
                     <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-green-100 text-green-600 flex items-center justify-center text-xl"><i class="fas fa-check-circle"></i></div>
                        <div>
                             <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Resolvidos</p>
                             <h3 class="text-2xl font-extrabold text-slate-700" id="kpi-ticket-solved">0</h3>
                        </div>
                    </div>
                    <!-- Create New Quick -->
                    <button onclick="openTicketModalV2()" class="bg-blue-600 hover:bg-blue-700 text-white p-6 rounded-2xl shadow-lg shadow-blue-600/30 transition flex flex-col items-center justify-center gap-2 group">
                        <i class="fas fa-plus-circle text-3xl group-hover:scale-110 transition-transform"></i>
                        <span class="font-bold text-sm">Abrir Novo Chamado</span>
                    </button>
                </div>

                <div class="max-w-full mx-auto">
                     <div id="tickets-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6"></div>
                </div>
                 </div>
            </div>

            <!-- VIEW: REUNIÕES -->
            <div id="view-reunioes" class="hidden fade-in w-full px-6 lg:px-12 pb-12 mt-8">
                <div class="bg-slate-900 rounded-3xl p-8 md:p-12 text-white shadow-2xl relative overflow-hidden mb-12">
                     <div class="relative z-10 flex flex-col md:flex-row justify-between items-end gap-6">
                         <div>
                             <h2 class="text-3xl font-extrabold mb-2">Reuniões</h2>
                             <p class="text-slate-400">Agende uma call com <?= htmlspecialchars($client['manager_name'] ?? 'seu gerente de conta') ?> direto por aqui.</p>
                         </div>
                         <button onclick="abrirModalAgendarReuniao()" class="bg-white/20 hover:bg-white/30 text-white px-5 py-2.5 rounded-lg backdrop-blur-sm font-bold transition flex items-center gap-2 text-sm shadow-lg shadow-black/10 border border-white/10 group">
                             <i class="fas fa-video"></i> Agendar Reunião
                         </button>
                     </div>
                     <div class="absolute top-0 right-0 w-64 h-64 bg-blue-600/20 blur-[100px] rounded-full pointer-events-none"></div>
                </div>

                <div id="reunioes-list" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <p class="text-slate-400 text-sm col-span-2">Carregando...</p>
                </div>
            </div>

        </div>
    </main>

    <!-- PROJECT DETAILS MODAL (NOVO) -->
    <div id="projectModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm" onclick="closeModal('projectModal')"></div>
        <div class="bg-white rounded-3xl w-full max-w-4xl h-[90vh] relative z-10 shadow-2xl overflow-hidden flex flex-col scale-in">
            <!-- Header -->
            <div class="bg-slate-50 px-8 py-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                <div>
                    <h3 class="font-bold text-2xl text-gray-900" id="modalProjectTitle">Nome do Projeto</h3>
                    <span class="text-sm text-gray-500" id="modalProjectStatus">Em andamento</span>
                </div>
                <button onclick="closeModal('projectModal')" class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 hover:bg-red-100 hover:text-red-500 transition"><i class="fas fa-times"></i></button>
            </div>
            
            <!-- Body -->
            <div class="grid grid-cols-1 lg:grid-cols-3 flex-1 overflow-hidden">
                <!-- Esquerda: Detalhes -->
                <div class="col-span-2 p-8 overflow-y-auto border-r border-gray-100">
                    <h4 class="font-bold text-gray-800 mb-4 text-lg">Sobre o Projeto</h4>
                    <p class="text-gray-600 leading-relaxed mb-8" id="modalProjectDesc">Descrição detalhada do projeto...</p>
                    
                    <h4 class="font-bold text-gray-800 mb-4 text-lg">Cronograma</h4>
                    <div class="relative pl-4 border-l-2 border-gray-200 space-y-6 pb-4">
                        <div class="relative">
                            <div class="absolute -left-[21px] top-1 w-3 h-3 bg-green-500 rounded-full ring-4 ring-white"></div>
                            <p class="text-sm font-bold text-gray-800">Início do Projeto</p>
                            <p class="text-xs text-gray-500">Documentação aprovada</p>
                        </div>
                        <div class="relative">
                             <div class="absolute -left-[21px] top-1 w-3 h-3 bg-blue-500 rounded-full ring-4 ring-white animate-pulse"></div>
                            <p class="text-sm font-bold text-blue-600">Desenvolvimento (Atual)</p>
                            <p class="text-xs text-gray-500">Estamos trabalhando no layout</p>
                        </div>
                         <div class="relative opacity-50">
                             <div class="absolute -left-[21px] top-1 w-3 h-3 bg-gray-300 rounded-full ring-4 ring-white"></div>
                            <p class="text-sm font-bold text-gray-800">Entrega Final</p>
                            <p class="text-xs text-gray-500">Previsão: 30 dias</p>
                        </div>
                    </div>
                </div>

                <!-- Direita: Arquivos e Info -->
                <div class="bg-gray-50 p-8 overflow-y-auto">
                    <div class="mb-6">
                        <h5 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3">Progresso</h5>
                        <div class="flex items-center gap-2 mb-2">
                             <span class="text-3xl font-bold text-blue-600" id="modalProjectProgress">0%</span>
                        </div>
                        <div class="w-full bg-gray-200 h-2 rounded-full overflow-hidden"><div id="modalProgressBar" class="bg-blue-600 h-full w-0"></div></div>
                    </div>

                    <div class="mb-6">
                         <h5 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3">Arquivos</h5>
                         <div class="space-y-2">
                             <a href="#" class="flex items-center gap-3 p-3 bg-white rounded-xl border border-gray-200 hover:border-blue-400 transition group">
                                 <div class="w-8 h-8 rounded bg-red-50 text-red-500 flex items-center justify-center"><i class="far fa-file-pdf"></i></div>
                                 <div class="flex-1 min-w-0">
                                     <p class="text-sm font-bold text-gray-700 truncate group-hover:text-blue-600">Briefing.pdf</p>
                                     <p class="text-xs text-gray-400">2.4 MB</p>
                                 </div>
                                 <i class="fas fa-download text-gray-300 group-hover:text-blue-500"></i>
                             </a>
                         </div>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
             <div class="p-4 border-t border-gray-100 bg-gray-50 text-right">
                 <button onclick="closeModal('projectModal')" class="px-6 py-2 bg-gray-200 text-gray-700 font-bold rounded-lg hover:bg-gray-300">Fechar Detalhes</button>
             </div>
        </div>
    </div>

    <!-- CHECKOUT MODAL (ASAAS INTEGRATION - PIX, CARD, BOLETO) -->
    <div id="checkoutModal" class="hidden fixed inset-0 z-[80] flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/90 backdrop-blur-md" onclick="closeModal('checkoutModal')"></div>
        <div class="bg-white rounded-3xl w-full max-w-md relative z-10 shadow-2xl overflow-hidden scale-in flex flex-col max-h-[90vh]">
             
             <!-- Header com Valor -->
             <div class="bg-gradient-to-r from-gray-900 to-gray-800 p-6 text-white text-center relative overflow-hidden shrink-0">
                 <div class="relative z-10">
                     <p class="text-xs text-gray-400 uppercase tracking-widest font-bold mb-1">Total a Pagar</p>
                     <h3 class="text-3xl font-bold mb-1" id="checkoutAmount">R$ 0,00</h3>
                     <p class="text-xs text-gray-500 flex justify-center items-center gap-1"><i class="fas fa-lock"></i> Ambiente Seguro (256-bit SSL)</p>
                 </div>
                 <!-- Decoration -->
                 <div class="absolute -top-10 -right-10 w-32 h-32 bg-green-500/10 rounded-full blur-2xl"></div>
                 <div class="absolute bottom-0 left-0 w-full h-1 bg-gradient-to-r from-blue-500 to-green-500"></div>
             </div>
             
             <div class="p-6 overflow-y-auto">
                 <!-- Tabs Pagamento -->
                 <div class="flex p-1 bg-gray-100 rounded-xl mb-6">
                     <button onclick="switchTab('pix')" id="tab-pix" class="flex-1 py-2.5 rounded-lg text-sm font-bold shadow bg-white text-gray-800 transition-all flex justify-center items-center gap-2"><i class="fab fa-pix text-green-600"></i> Pix</button>
                     <button onclick="switchTab('card')" id="tab-card" class="flex-1 py-2.5 rounded-lg text-sm font-bold text-gray-500 hover:text-gray-700 transition-all flex justify-center items-center gap-2"><i class="far fa-credit-card"></i> Cartão</button>
                     <button onclick="switchTab('boleto')" id="tab-boleto" class="flex-1 py-2.5 rounded-lg text-sm font-bold text-gray-500 hover:text-gray-700 transition-all flex justify-center items-center gap-2"><i class="fas fa-barcode"></i> Boleto</button>
                 </div>

                 <!-- CONTENT: PIX -->
                 <div id="content-pix" class="space-y-4 animate-fade px-2">
                     <div class="text-center">
                         <div class="w-48 h-48 bg-white border-2 border-dashed border-gray-300 rounded-xl mx-auto flex items-center justify-center overflow-hidden relative group cursor-pointer hover:border-blue-400 transition mb-4">
                             <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=00020126580014BR.GOV.BCB.PIX0136123e4567-e89b-12d3-a456-426614174000520400005303986540510.005802BR59133PixelDesign6008Brasilia62070503***6304E2CA" alt="QR Pix" class="w-40 h-40 opacity-80 group-hover:opacity-100 transition-opacity">
                         </div>
                         <p class="text-sm font-bold text-gray-800 mb-1">Escaneie o QR Code</p>
                         <p class="text-xs text-gray-500 w-2/3 mx-auto">Abra o app do seu banco e escolha "Pagar com Pix".</p>
                     </div>
                     <div class="relative">
                         <input type="text" value="Carregando Pix..." class="w-full bg-gray-50 border border-gray-200 rounded-lg pl-3 pr-10 py-3 text-xs text-gray-600 font-mono outline-none focus:ring-1 focus:ring-blue-500" readonly>
                         <button onclick="copyPixCode()" class="absolute right-2 top-2 p-1.5 text-blue-600 hover:bg-blue-50 rounded transition"><i class="far fa-copy"></i></button>
                     </div>
                 </div>

                 <!-- CONTENT: CARD (NOVO) -->
                 <div id="content-card" class="hidden space-y-4 animate-fade">
                     <form onsubmit="processCardPayment(event)" class="space-y-4">
                        <div>
                             <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Número do Cartão</label>
                             <div class="relative">
                                 <input type="text" placeholder="0000 0000 0000 0000" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none transition font-mono text-gray-800" required>
                                 <i class="fab fa-cc-mastercard absolute right-4 top-3.5 text-gray-400 text-xl"></i>
                             </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Validade</label>
                                <input type="text" placeholder="MM/AA" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none transition text-center" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">CVV</label>
                                <div class="relative">
                                    <input type="text" placeholder="123" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none transition text-center" required>
                                    <i class="fas fa-question-circle absolute right-3 top-3.5 text-gray-300 text-xs"></i>
                                </div>
                            </div>
                        </div>
                        <div>
                             <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nome no Cartão</label>
                             <input type="text" placeholder="COMO NO CARTAO" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none transition uppercase" required>
                        </div>

                        <!-- RECORRÊNCIA TOGGLE -->
                        <div class="bg-blue-50 rounded-xl p-4 flex items-start gap-3 border border-blue-100">
                             <div class="pt-0.5">
                                 <input type="checkbox" id="recurrence" class="w-4 h-4 text-blue-600 rounded focus:ring-blue-500 border-gray-300 cursor-pointer">
                             </div>
                             <label for="recurrence" class="text-sm cursor-pointer select-none">
                                 <span class="block font-bold text-blue-800">Ativar Assinatura Mensal</span>
                                 <span class="block text-xs text-blue-600 mt-0.5">Cobrar este valor automaticamente todo mês. Cancele quando quiser.</span>
                             </label>
                        </div>

                        <button id="btnPayCard" type="submit" class="w-full py-4 bg-gray-900 text-white font-bold rounded-xl shadow-lg hover:bg-black transition flex justify-center items-center gap-2">
                            <i class="fas fa-lock"></i> Pagar com Cartão
                        </button>
                     </form>
                 </div>

                 <!-- CONTENT: BOLETO -->
                 <div id="content-boleto" class="hidden space-y-6 animate-fade text-center py-4">
                     <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto text-gray-500 text-2xl mb-2">
                         <i class="fas fa-barcode"></i>
                     </div>
                     <p class="text-gray-600 text-sm px-6">Boleto gerado com sucesso. O pagamento será compensado em até 2 dias úteis.</p>
                     
                     <div class="bg-gray-50 p-4 rounded-xl border border-dashed border-gray-300 group cursor-pointer hover:bg-gray-100 transition" onclick="copyBoletoCode()">
                         <p class="font-mono text-sm text-gray-800 break-all select-all">23793.38128 60032.012308 48006.333309 3 89000000071910</p>
                         <p class="text-[10px] text-gray-400 mt-1 uppercase font-bold group-hover:text-blue-500">Clique para copiar</p>
                     </div>
                     
                     <div class="flex gap-3">
                        <button onclick="downloadBoleto()" class="flex-1 py-3 border border-gray-200 rounded-xl text-gray-600 font-bold hover:bg-gray-50 transition"><i class="fas fa-download mr-2"></i> PDF</button>
                        <button onclick="copyBoletoCode()" class="flex-1 py-3 bg-blue-100 text-blue-700 rounded-xl font-bold hover:bg-blue-200 transition"><i class="far fa-copy mr-2"></i> Copiar</button>
                     </div>
                 </div>

                 <button onclick="closeModal('checkoutModal')" class="w-full mt-6 py-3 text-gray-400 font-bold text-sm hover:text-gray-600 transition">Cancelar Pagamento</button>
             </div>
        </div>
    </div>

    <!-- TICKET MODAL (Existente - Mantido) -->
    <div id="ticketModal" class="hidden fixed inset-0 z-[60] flex items-center justify-center p-4">
        <!-- ... Conteúdo do modal de ticket já existente ... -->


                <!-- Projects & Tickets Grid -->

            </div>

            <!-- VIEW: PROJECTS -->


            <!-- VIEW: PROJECT DETAILS (Full Width) -->
            <div id="view-project-details" class="hidden fade-in w-full px-6 lg:px-12 pb-12">
                <!-- Header -->
                <button onclick="nav('projects')" class="mb-4 text-slate-500 hover:text-slate-800 font-bold flex items-center gap-2"><i class="fas fa-arrow-left"></i> Voltar para Projetos</button>
                
                <div class="bg-white rounded-t-3xl border-b border-slate-200 p-8 shadow-sm">
                    <div class="flex justify-between items-start">
                        <div>
                             <h1 class="text-3xl font-extrabold text-slate-800 mb-2" id="det-title">Carregando...</h1>
                             <p class="text-slate-500" id="det-desc">...</p>
                        </div>
                        <span class="bg-green-100 text-green-700 px-4 py-2 rounded-lg font-bold uppercase tracking-wider text-xs" id="det-status">Ativo</span>
                    </div>
                </div>

                <!-- Tabs Navigation -->
                <div class="bg-white px-8 border-b border-slate-200 shadow-sm flex gap-6 overflow-x-auto no-scrollbar">
                     <button onclick="switchProjTab('overview')" id="ptab-overview" class="py-4 border-b-2 border-blue-600 text-blue-600 font-bold text-sm transition whitespace-nowrap">Visão Geral</button>
                     <button onclick="switchProjTab('training')" id="ptab-training" class="py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap">Treinamento</button>
                     <button onclick="switchProjTab('tasks')" id="ptab-tasks" class="py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap">Tarefas</button>
                     <button onclick="switchProjTab('comments')" id="ptab-comments" class="py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap">Comentários</button>
                     <button onclick="switchProjTab('files')" id="ptab-files" class="py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap">Arquivos</button>
                     <button onclick="switchProjTab('notes')" id="ptab-notes" class="py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap">Notas</button>
                     <button onclick="switchProjTab('briefing')" id="ptab-briefing" class="py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap">Briefing</button>
                     <button onclick="switchProjTab('contracts')" id="ptab-contracts" class="py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap">Contratos</button>
                     <button onclick="switchProjTab('proposals')" id="ptab-proposals" class="py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap">Propostas</button>
                     <button onclick="switchProjTab('invoices')" id="ptab-invoices" class="py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap">Notas Fiscais</button>
                </div>

                <!-- Tabs Content -->
                <div class="bg-white rounded-b-3xl shadow-card p-6" style="min-height:300px; max-height:calc(100vh - 220px); overflow-y:auto; overflow-x:hidden;">
                    <!-- Overview -->
                    <div id="pcontent-overview" class="space-y-8">
                        <!-- Info Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                            <!-- Col 1: Dados Básicos -->
                            <div class="space-y-6">
                                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 pb-2">Detalhes do Projeto</h3>
                                <div>
                                     <label class="block text-[10px] text-slate-400 font-bold uppercase mb-1">Domínio Principal</label>
                                     <a href="#" target="_blank" class="font-medium text-blue-600 hover:underline truncate block" id="det-domain">...</a>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                     <div>
                                         <label class="block text-[10px] text-slate-400 font-bold uppercase mb-1">Início</label>
                                         <p class="font-medium text-slate-700" id="det-start">--/--</p>
                                     </div>
                                      <div>
                                         <label class="block text-[10px] text-slate-400 font-bold uppercase mb-1">Prazo</label>
                                         <p class="font-medium text-slate-700" id="det-deadline">--/--</p>
                                     </div>
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 font-bold uppercase mb-1">Plano Atual</label>
                                    <div class="bg-slate-50 p-3 rounded-lg border border-slate-100 flex justify-between items-center">
                                        <span class="font-bold text-slate-700 text-sm" id="det-plan-name">Básico</span>
                                        <span class="font-bold text-green-600 text-sm" id="det-plan-value">R$ 0,00</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Col 2: Hospedagem e Acesso -->
                            <div class="space-y-6">
                                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 pb-2">Hospedagem & Acesso</h3>
                                <div id="det-hosting-box" class="hidden">
                                    <div class="flex gap-2 mb-4">
                                        <a href="#" id="btn-cpanel" target="_blank" class="flex-1 bg-orange-50 hover:bg-orange-100 text-orange-700 px-4 py-3 rounded-xl font-bold text-sm transition flex items-center justify-center gap-2 border border-orange-200">
                                            <i class="fab fa-cpanel text-lg"></i> cPanel
                                        </a>
                                        <a href="#" id="btn-webmail" target="_blank" class="flex-1 bg-blue-50 hover:bg-blue-100 text-blue-700 px-4 py-3 rounded-xl font-bold text-sm transition flex items-center justify-center gap-2 border border-blue-200">
                                            <i class="fas fa-envelope text-lg"></i> Webmail
                                        </a>
                                    </div>
                                    <p class="text-xs text-slate-400">Usuário: <span class="font-mono text-slate-600 select-all" id="det-whm-user">---</span></p>
                                </div>
                                <div id="det-hosting-empty" class="text-slate-400 text-sm italic py-4">Sem dados de hospedagem vinculados.</div>
                            </div>

                            <!-- Col 3: Equipe & Suporte -->
                            <div class="space-y-6">
                                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 pb-2">Responsável Técnico</h3>
                                <div class="flex items-center gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                                    <div class="w-12 h-12 rounded-full bg-slate-200 flex items-center justify-center text-slate-500 font-bold overflow-hidden">
                                        <img src="https://i.pravatar.cc/150?img=11" alt="Team" class="w-full h-full object-cover">
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800 text-sm">Suporte 3Pixel</p>
                                        <p class="text-xs text-slate-400">Equipe de Desenvolvimento</p>
                                    </div>
                                    <a href="https://wa.me/5511999999999" target="_blank" class="ml-auto w-10 h-10 rounded-full bg-green-500 hover:bg-green-600 text-white flex items-center justify-center transition shadow-lg shadow-green-500/30">
                                        <i class="fab fa-whatsapp text-lg"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Outras abas -->
                    <!-- ABA: TREINAMENTO -->
                    <div id="pcontent-training" class="hidden">
                        <div class="flex flex-wrap justify-between items-center mb-6 gap-3">
                            <h3 class="font-bold text-slate-700 text-lg flex items-center gap-2">
                                <i class="fas fa-play-circle text-blue-500"></i> Treinamento do Projeto
                            </h3>
                            <p class="text-sm text-slate-400">Assista aos vídeos de treinamento preparados para você.</p>
                        </div>
                        
                        <div id="training-loading" class="text-center py-12">
                            <i class="fas fa-spinner fa-spin text-3xl text-slate-300 mb-3"></i>
                            <p class="text-slate-400">Carregando vídeos...</p>
                        </div>
                        
                        <div id="training-empty" class="hidden text-center py-16 bg-slate-50 rounded-2xl border-2 border-dashed border-slate-100">
                             <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-4 shadow-sm text-slate-300">
                                 <i class="fas fa-video text-2xl"></i>
                             </div>
                             <h4 class="font-bold text-slate-600 mb-1">Nenhum vídeo disponível</h4>
                             <p class="text-sm text-slate-400">A equipe ainda não adicionou vídeos de treinamento para este projeto.</p>
                        </div>
                        
                        <div id="training-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>
                    </div>
                    
                    <!-- KANBAN TASKS -->
                    <div id="pcontent-tasks" class="hidden">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="font-bold text-slate-700 text-lg">Quadro de Tarefas</h3>
                            <button class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition"><i class="fas fa-plus mr-2"></i> Nova Tarefa</button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 overflow-x-auto pb-4">
                            <!-- Coluna 1 -->
                            <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 min-w-[250px]">
                                <div class="flex items-center gap-2 mb-4">
                                    <div class="w-3 h-3 rounded-full bg-slate-400"></div>
                                    <span class="font-bold text-slate-500 text-sm uppercase">Não Iniciado</span>
                                </div>
                                <div class="space-y-3" id="kanban-todo">
                                    <!-- Item Mock -->
                                    <div class="bg-white p-3 rounded-lg shadow-sm border border-slate-100">
                                        <p class="text-sm font-bold text-slate-700 mb-2">Setup Inicial</p>
                                        <div class="flex justify-between items-center">
                                            <span class="text-xs text-slate-400">Há 2 dias</span>
                                            <div class="w-6 h-6 rounded-full bg-slate-200 flex items-center justify-center text-[10px] font-bold text-slate-500">A</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Coluna 2 -->
                            <div class="bg-blue-50 p-4 rounded-xl border border-blue-100 min-w-[250px]">
                                <div class="flex items-center gap-2 mb-4">
                                    <div class="w-3 h-3 rounded-full bg-blue-500"></div>
                                    <span class="font-bold text-blue-600 text-sm uppercase">Em Progresso</span>
                                </div>
                                <div class="space-y-3" id="kanban-progress">
                                     <div class="text-center py-4 text-blue-300 text-xs font-medium">Nenhuma tarefa</div>
                                </div>
                            </div>
                            <!-- Coluna 3 -->
                            <div class="bg-yellow-50 p-4 rounded-xl border border-yellow-100 min-w-[250px]">
                                <div class="flex items-center gap-2 mb-4">
                                    <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                                    <span class="font-bold text-yellow-600 text-sm uppercase">Em Teste</span>
                                </div>
                                <div class="space-y-3" id="kanban-test">
                                    <div class="text-center py-4 text-yellow-300 text-xs font-medium">Nenhuma tarefa</div>
                                </div>
                            </div>
                            <!-- Coluna 4 -->
                            <div class="bg-green-50 p-4 rounded-xl border border-green-100 min-w-[250px]">
                                <div class="flex items-center gap-2 mb-4">
                                    <div class="w-3 h-3 rounded-full bg-green-500"></div>
                                    <span class="font-bold text-green-600 text-sm uppercase">Concluído</span>
                                </div>
                                <div class="space-y-3" id="kanban-done">
                                    <div class="text-center py-4 text-green-300 text-xs font-medium">Nenhuma tarefa</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ABA: ARQUIVOS -->
                    <div id="pcontent-files" class="hidden">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="font-bold text-slate-700 text-lg">Arquivos do Projeto</h3>
                            <button onclick="document.getElementById('file-upload-input').click()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition flex items-center gap-2">
                                <i class="fas fa-upload"></i> Enviar Arquivo
                            </button>
                            <input type="file" id="file-upload-input" class="hidden" onchange="uploadProjectFile(this)" multiple>
                        </div>
                        <!-- Upload Progress -->
                        <div id="file-upload-progress" class="hidden mb-4 bg-blue-50 border border-blue-200 rounded-xl p-4">
                            <div class="flex items-center gap-3">
                                <i class="fas fa-spinner fa-spin text-blue-500"></i>
                                <span class="text-blue-700 text-sm font-medium">Enviando arquivo...</span>
                            </div>
                        </div>
                        <div id="files-loading" class="text-center py-8">
                            <i class="fas fa-spinner fa-spin text-2xl text-slate-300 mb-2"></i>
                            <p class="text-sm text-slate-400">Carregando arquivos...</p>
                        </div>
                        <div id="files-empty" class="hidden text-center py-12">
                            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fas fa-folder-open text-2xl text-slate-300"></i></div>
                            <h4 class="font-bold text-slate-600 mb-1">Nenhum arquivo ainda</h4>
                            <p class="text-sm text-slate-400">Arquivos compartilhados pelo time ou enviados por você aparecerão aqui.</p>
                        </div>
                        <div id="files-list" class="space-y-3"></div>
                    </div>

                    <!-- ABA: NOTAS (somente públicas) -->
                    <div id="pcontent-notes" class="hidden">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="font-bold text-slate-700 text-lg">Notas do Projeto</h3>
                            <span class="text-xs text-slate-400 bg-slate-50 px-3 py-1 rounded-full border border-slate-100"><i class="fas fa-eye mr-1"></i>Apenas notas públicas</span>
                        </div>
                        <div id="notes-loading" class="text-center py-8">
                            <i class="fas fa-spinner fa-spin text-2xl text-slate-300 mb-2"></i>
                            <p class="text-sm text-slate-400">Carregando notas...</p>
                        </div>
                        <div id="notes-empty" class="hidden text-center py-12">
                            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fas fa-sticky-note text-2xl text-slate-300"></i></div>
                            <h4 class="font-bold text-slate-600 mb-1">Nenhuma nota pública</h4>
                            <p class="text-sm text-slate-400">Notas compartilhadas pela equipe aparecerão aqui.</p>
                        </div>
                        <div id="notes-list" class="space-y-3"></div>
                    </div>
                    <div id="pcontent-briefing" class="hidden">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="font-bold text-slate-700 text-lg">Briefings do Projeto</h3>
                            <span class="text-xs text-slate-400 bg-slate-50 px-3 py-1 rounded-full">Questionários e Informações</span>
                        </div>
                        
                        <div id="briefings-list-container" class="space-y-3">
                            <!-- Loading State -->
                            <div id="briefings-loading" class="text-center py-8">
                                <i class="fas fa-spinner fa-spin text-2xl text-slate-300 mb-2"></i>
                                <p class="text-sm text-slate-400">Carregando briefings...</p>
                            </div>
                            
                            <!-- Empty State -->
                            <div id="briefings-empty" class="hidden text-center py-12">
                                <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i class="fas fa-clipboard-list text-2xl text-slate-300"></i>
                                </div>
                                <h4 class="font-bold text-slate-600 mb-1">Nenhum briefing disponível</h4>
                                <p class="text-sm text-slate-400">Os briefings aparecerão aqui quando criados.</p>
                            </div>
                            
                            <!-- Briefings List -->
                            <div id="briefings-list" class="space-y-3"></div>
                        </div>
                    </div>
                    <!-- ABA: CONTRATOS -->
                    <div id="pcontent-contracts" class="hidden">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="font-bold text-slate-700 text-lg">Contratos</h3>
                            <span class="text-xs text-slate-400 bg-slate-50 px-3 py-1 rounded-full border border-slate-100"><i class="fas fa-file-signature mr-1"></i>Visualize e assine</span>
                        </div>
                        <div id="contracts-loading" class="text-center py-8">
                            <i class="fas fa-spinner fa-spin text-2xl text-slate-300 mb-2"></i>
                            <p class="text-sm text-slate-400">Carregando contratos...</p>
                        </div>
                        <div id="contracts-empty" class="hidden text-center py-12">
                            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fas fa-file-contract text-2xl text-slate-300"></i></div>
                            <h4 class="font-bold text-slate-600 mb-1">Nenhum contrato disponível</h4>
                            <p class="text-sm text-slate-400">Contratos enviados pela equipe aparecerão aqui.</p>
                        </div>
                        <div id="contracts-list" class="space-y-3"></div>
                    </div>

                    <!-- ABA: COMENTÁRIOS -->
                    <div id="pcontent-comments" class="hidden">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="font-bold text-slate-700 text-lg">Comentários</h3>
                            <span class="text-xs text-slate-400 bg-slate-50 px-3 py-1 rounded-full border border-slate-100">Comunicação do projeto</span>
                        </div>
                        <!-- Send Comment -->
                        <div class="mb-6 bg-blue-50 border border-blue-100 rounded-2xl p-4">
                            <textarea id="comment-input" rows="3" placeholder="Escreva um comentário..." class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-700 focus:ring-2 focus:ring-blue-500 outline-none resize-none mb-3"></textarea>
                            <div class="flex justify-end">
                                <button onclick="sendProjectComment()" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg text-sm font-bold transition shadow-sm flex items-center gap-2">
                                    <i class="fas fa-paper-plane"></i> Enviar
                                </button>
                            </div>
                        </div>
                        <div id="comments-loading" class="text-center py-8">
                            <i class="fas fa-spinner fa-spin text-2xl text-slate-300 mb-2"></i>
                            <p class="text-sm text-slate-400">Carregando comentários...</p>
                        </div>
                        <div id="comments-empty" class="hidden text-center py-12">
                            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fas fa-comments text-2xl text-slate-300"></i></div>
                            <h4 class="font-bold text-slate-600 mb-1">Nenhum comentário ainda</h4>
                            <p class="text-sm text-slate-400">Inicie a conversa deixando um comentário acima.</p>
                        </div>
                        <div id="comments-list" class="space-y-4"></div>
                    </div>

                    <!-- ABA: PROPOSTAS -->
                    <div id="pcontent-proposals" class="hidden">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="font-bold text-slate-700 text-lg">Propostas Comerciais</h3>
                            <span class="text-xs text-slate-400 bg-slate-50 px-3 py-1 rounded-full border border-slate-100"><i class="fas fa-handshake mr-1"></i>Revise e aceite</span>
                        </div>
                        <div id="proposals-loading" class="text-center py-8">
                            <i class="fas fa-spinner fa-spin text-2xl text-slate-300 mb-2"></i>
                            <p class="text-sm text-slate-400">Carregando propostas...</p>
                        </div>
                        <div id="proposals-empty" class="hidden text-center py-12">
                            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fas fa-file-alt text-2xl text-slate-300"></i></div>
                            <h4 class="font-bold text-slate-600 mb-1">Nenhuma proposta disponível</h4>
                            <p class="text-sm text-slate-400">Propostas enviadas pela equipe aparecerão aqui.</p>
                        </div>
                        <div id="proposals-list" class="space-y-3"></div>
                    </div>
                    
                    <!-- Notas Fiscais Tab -->
                    <div id="pcontent-invoices" class="hidden">
                        <!-- Header + Filtros -->
                        <div class="flex flex-wrap justify-between items-center mb-5 gap-3">
                            <h3 class="font-bold text-slate-700 text-lg flex items-center gap-2">
                                <i class="fas fa-file-invoice text-red-500"></i> Notas Fiscais
                            </h3>
                            <div class="flex items-center gap-2 flex-wrap">
                                <!-- Filtro Mês -->
                                <select id="inv-filter-month" onchange="filterInvoices()" class="text-xs border border-slate-200 bg-white rounded-lg px-3 py-2 text-slate-600 focus:ring-2 focus:ring-blue-500 outline-none">
                                    <option value="">Todos os meses</option>
                                    <option value="01">Janeiro</option>
                                    <option value="02">Fevereiro</option>
                                    <option value="03">Março</option>
                                    <option value="04">Abril</option>
                                    <option value="05">Maio</option>
                                    <option value="06">Junho</option>
                                    <option value="07">Julho</option>
                                    <option value="08">Agosto</option>
                                    <option value="09">Setembro</option>
                                    <option value="10">Outubro</option>
                                    <option value="11">Novembro</option>
                                    <option value="12">Dezembro</option>
                                </select>
                                <!-- Filtro Ano -->
                                <select id="inv-filter-year" onchange="filterInvoices()" class="text-xs border border-slate-200 bg-white rounded-lg px-3 py-2 text-slate-600 focus:ring-2 focus:ring-blue-500 outline-none">
                                    <option value="">Todos os anos</option>
                                    <option value="2023">2023</option>
                                    <option value="2024">2024</option>
                                    <option value="2025">2025</option>
                                    <option value="2026">2026</option>
                                </select>
                                <!-- Limpar filtros -->
                                <button onclick="clearInvFilters()" class="text-xs text-slate-400 hover:text-slate-600 px-3 py-2 rounded-lg border border-slate-200 hover:border-slate-300 transition">
                                    <i class="fas fa-times mr-1"></i>Limpar
                                </button>
                            </div>
                        </div>

                        <!-- Contador -->
                        <div id="proj-inv-count" class="text-xs text-slate-400 mb-3 hidden">
                            <span id="proj-inv-count-text"></span>
                        </div>

                        <!-- Loading -->
                        <div id="proj-invoices-loading" class="text-center py-8">
                            <i class="fas fa-spinner fa-spin text-2xl text-slate-300 mb-2"></i>
                            <p class="text-sm text-slate-400">Carregando notas fiscais...</p>
                        </div>

                        <!-- Empty -->
                        <div id="proj-invoices-empty" class="hidden text-center py-12">
                            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-file-invoice text-2xl text-slate-300"></i>
                            </div>
                            <h4 class="font-bold text-slate-600 mb-1">Nenhuma nota encontrada</h4>
                            <p class="text-sm text-slate-400">Tente alterar os filtros ou aguarde novas notas.</p>
                        </div>

                        <!-- Lista de notas -->
                        <div id="proj-invoices-list" class="space-y-3"></div>
                    </div>
                </div>

            </div>



        </div>
    </main>



    <!-- NOVO MODAL DE TICKET (REFEITO DO ZERO) -->
    <!-- Colocado com ID único e estrutura simplificada -->
    <div id="modal-novo-ticket-v2" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4">
        <!-- Overlay escuro -->
        <div id="modal-overlay-v2" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm cursor-pointer"></div>
        
        <!-- Conteúdo do Modal -->
        <!-- Conteúdo do Modal -->
        <div class="bg-white rounded-2xl w-full max-w-7xl relative z-10 shadow-2xl transform transition-all duration-300">
            <!-- Header -->
            <div class="bg-slate-50 px-6 py-4 border-b border-slate-100 flex justify-between items-center rounded-t-2xl">
                <h3 class="font-bold text-lg text-slate-800">Abrir Novo Chamado</h3>
                <button id="btn-close-ticket-modal" class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center text-slate-500 hover:bg-red-100 hover:text-red-500 transition">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <!-- Form -->
            <form id="form-novo-ticket-v2" class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Assunto</label>
                    <input id="input-ticket-subject" type="text" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" required placeholder="Ex: Erro no login">
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Projeto</label>
                        <select id="input-ticket-project" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-lg outline-none focus:ring-2 focus:ring-blue-500 text-sm" onchange="checkProjectResponsible()">
                            <option value="">Nada selecionado</option>
                            <!-- Populated by JS -->
                        </select>
                        <p id="project-responsible-display" class="text-xs text-blue-600 mt-1 font-medium hidden">
                            <i class="fas fa-user-check mr-1"></i> Responsável: <span class="font-bold"></span>
                        </p>
                    </div>
                    <div>
                         <label class="block text-sm font-bold text-slate-700 mb-1">Departamento</label>
                         <select id="input-ticket-department" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-lg outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                             <option value="Suporte Técnico">Suporte Técnico</option>
                             <option value="Financeiro">Financeiro</option>
                             <option value="Comercial">Comercial</option>
                             <option value="Desenvolvimento" selected>Desenvolvimento</option>
                         </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                         <label class="block text-sm font-bold text-slate-700 mb-1">Prioridade</label>
                         <select id="input-ticket-priority" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-lg outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                             <option value="medium" selected>Média</option>
                             <option value="high">Alta</option>
                             <option value="low">Baixa</option>
                             <option value="urgent">Urgente</option>
                         </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Serviço</label>
                        <select id="input-ticket-service" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-lg outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                            <option value="">Nada selecionado</option>
                            <option value="Manutenção">Manutenção</option>
                            <option value="Bug">Bug / Erro</option>
                            <option value="Nova Funcionalidade">Nova Funcionalidade</option>
                            <option value="Dúvida">Dúvida</option>
                            <option value="Outro">Outro</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Corpo da Solicitação</label>
                    <textarea id="input-ticket-message" rows="4" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" required placeholder="Descreva o problema..."></textarea>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Anexos</label>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Anexos (Arraste e solte)</label>
                    <div id="drop-zone" class="border-2 border-dashed border-slate-300 rounded-xl p-6 text-center hover:bg-slate-50 transition cursor-pointer relative" onclick="document.getElementById('input-ticket-files').click()">
                        <input id="input-ticket-files" type="file" class="hidden" multiple onchange="handleFileSelect(this)">
                        <div id="drop-zone-content">
                            <i class="fas fa-cloud-upload-alt text-3xl text-slate-400 mb-2"></i>
                            <p class="text-slate-500 text-sm font-medium">Arraste arquivos aqui ou clique para selecionar</p>
                            <p class="text-xs text-slate-400 mt-1">Suporta diversos formatos (Max 250MB)</p>
                        </div>
                        <div id="file-list" class="mt-4 grid grid-cols-2 gap-2 text-left hidden"></div>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 bg-slate-900 text-white font-bold rounded-lg hover:bg-slate-800 transition shadow-lg">
                    Salvar
                </button>
            </form>

        </div>
    </div>

    <!-- NOTIFICATION PANEL (RIGHT DRAWER) -->
    <div id="notification-panel" class="fixed inset-y-0 right-0 w-full sm:w-96 bg-white shadow-2xl z-[100] transform translate-x-full transition-transform duration-300 flex flex-col">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-slate-50">
            <h3 class="font-bold text-lg text-slate-800">Notificações</h3>
            <button onclick="toggleNotificationPanel()" class="w-8 h-8 rounded-full bg-white text-slate-500 hover:text-red-500 shadow-sm flex items-center justify-center transition"><i class="fas fa-times"></i></button>
        </div>
        <div id="panel-notif-list" class="flex-1 overflow-y-auto p-4 space-y-3 bg-slate-50/50">
             <!-- JS Populated -->
             <div class="text-center py-10 text-gray-400">Carregando...</div>
        </div>
        <div class="p-4 border-t border-gray-100 bg-white">
            <button onclick="markAllRead()" class="w-full py-3 bg-blue-50 text-blue-600 font-bold rounded-xl hover:bg-blue-100 transition shadow-sm">Marcar todas como lidas</button>
        </div>
    </div>
    <!-- Overlay for Notification -->
    <div id="notification-overlay" onclick="toggleNotificationPanel()" class="fixed inset-0 bg-slate-900/50 z-[90] hidden fade-in w-full h-full backdrop-blur-sm"></div>

    <!-- PROFILE MODAL -->
    <div id="profileModal" class="hidden fixed inset-0 z-[80] flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm" onclick="closeModal('profileModal')"></div>
        <div class="bg-white rounded-3xl w-full max-w-2xl relative z-10 shadow-2xl overflow-hidden scale-in">
            <div class="bg-slate-900 px-8 py-6 text-white flex justify-between items-center relative overflow-hidden">
                <div class="relative z-10 flex items-center gap-4">
                    <div class="w-16 h-16 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-xl font-bold shadow-lg border-2 border-slate-800">
                        <?= $initials ?>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold"><?= $clientName ?></h3>
                        <p class="text-blue-200 text-sm">Gerenciar Perfil</p>
                    </div>
                </div>
                <button onclick="closeModal('profileModal')" class="relative z-10 text-slate-400 hover:text-white transition bg-white/10 w-10 h-10 rounded-full flex items-center justify-center hover:bg-white/20">
                    <i class="fas fa-times"></i>
                </button>
                
                <!-- Background decoration -->
                <div class="absolute top-0 right-0 w-64 h-64 bg-blue-600/20 rounded-full blur-3xl -mr-16 -mt-32 pointer-events-none"></div>
            </div>

            <div class="flex border-b border-gray-100">
                <button onclick="switchProfileTab('info')" id="tab-prof-info" class="flex-1 py-4 text-sm font-bold text-blue-600 border-b-2 border-blue-600 hover:bg-blue-50 transition">Dados Pessoais</button>
                <button onclick="switchProfileTab('address')" id="tab-prof-address" class="flex-1 py-4 text-sm font-bold text-gray-500 border-b-2 border-transparent hover:bg-gray-50 transition">Endereço</button>
                <button onclick="switchProfileTab('security')" id="tab-prof-security" class="flex-1 py-4 text-sm font-bold text-gray-500 border-b-2 border-transparent hover:bg-gray-50 transition">Segurança</button>
            </div>

            <form onsubmit="saveProfile(event)" class="p-0">
                <div class="p-8 max-h-[60vh] overflow-y-auto">
                    <!-- INFO TAB -->
                    <div id="prof-content-info" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Nome Completo</label>
                                <input type="text" id="prof-user-name" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm font-semibold text-slate-700">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Email (Login)</label>
                                <input type="email" id="prof-user-email" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm text-slate-500" readonly>
                            </div>
                        </div>
                        <hr class="border-dashed border-gray-200">
                        <h4 class="font-bold text-slate-800 flex items-center gap-2"><i class="fas fa-building text-blue-500"></i> Dados da Empresa</h4>
                         <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="col-span-2">
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Razão Social</label>
                                <input type="text" id="prof-client-name" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm font-bold text-slate-600" readonly>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">CNPJ / CPF</label>
                                <input type="text" id="prof-client-doc" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm text-slate-500" readonly>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Telefone / WhatsApp</label>
                                <input type="text" id="prof-client-phone" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                            </div>
                        </div>
                    </div>

                    <!-- ADDRESS TAB -->
                    <div id="prof-content-address" class="hidden space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div class="md:col-span-3">
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Logradouro (Rua/Av)</label>
                                <input type="text" id="prof-client-address" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm" placeholder="Ex: Rua das Flores">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Número</label>
                                <input type="text" id="prof-client-number" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm" placeholder="123">
                            </div>
                        </div>
                         <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Complemento</label>
                                <input type="text" id="prof-client-complement" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm" placeholder="Apto, Sala, Bloco">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Bairro</label>
                                <input type="text" id="prof-client-neighborhood" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm" placeholder="Seu bairro">
                            </div>
                        </div>
                         <div class="grid grid-cols-3 md:grid-cols-6 gap-4">
                            <div class="col-span-2 md:col-span-3">
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Cidade</label>
                                <input type="text" id="prof-client-city" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm" placeholder="Ex: São Paulo">
                            </div>
                            <div class="col-span-1 md:col-span-1">
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">UF</label>
                                <input type="text" id="prof-client-state" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm uppercase" maxlength="2" placeholder="SP">
                            </div>
                             <div class="col-span-3 md:col-span-2">
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">CEP</label>
                                <input type="text" id="prof-client-zip" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm" placeholder="00000-000">
                            </div>
                        </div>
                    </div>

                    <!-- SECURITY TAB -->
                    <div id="prof-content-security" class="hidden space-y-4">
                         <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 mb-4">
                            <p class="text-sm text-yellow-800"><i class="fas fa-exclamation-triangle mr-2"></i> Preencha apenas se desejar alterar sua senha.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Senha Atual <span class="text-red-500">*</span></label>
                            <input type="password" id="prof-current-pass" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm" placeholder="Obrigatório para confirmar alterações">
                        </div>
                        <div>
                             <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Nova Senha</label>
                             <input type="password" id="prof-new-pass" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none text-sm" placeholder="Mínimo 6 caracteres">
                        </div>
                    </div>
                </div>
                
                <div class="p-6 border-t border-gray-100 bg-slate-50 flex justify-end gap-3 rounded-b-3xl">
                    <button type="button" onclick="closeModal('profileModal')" class="px-6 py-3 text-slate-500 hover:text-slate-700 font-bold transition">Cancelar</button>
                    <button type="submit" id="btn-save-profile" class="px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-lg transition flex items-center gap-2">
                        <i class="fas fa-save"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script>
        // CLIENT_ID já definido no head - não redefinir aqui!
        console.log('[INIT] Cliente ID:', CLIENT_ID);
        
        // --- SISTEMA DE LOG VISUAL (DESATIVADO) ---
        function screenLog(msg, type = 'info') {
            console.log(`[${type.toUpperCase()}] ${msg}`);
        }

        // --- INICIALIZAÇÃO SEGURA (NOVA LÓGICA) ---
        document.addEventListener('DOMContentLoaded', () => {
            screenLog('DOM Carregado. Inicializando eventos...');

            // Botão Principal Novo Ticket (View Tickets)
            const btnMain = document.getElementById('btn-open-ticket-main');
            if(btnMain) {
                btnMain.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Clique detectado no botão da lista');
                    // Garante que vamos para a view de tickets ao abrir
                    nav('tickets');
                    setTimeout(openTicketModalV2, 100);
                });
                screenLog('Botão lista: OK');
            } else {
                screenLog('Botão lista: não visível agora (OK)', 'warn');
            }

            // Botão Banner Novo Chamado
            const btnBanner = document.getElementById('btn-banner-novo-chamado');
            if(btnBanner) {
                btnBanner.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Clique detectado no botão do banner');
                     // Garante que vamos para a view de tickets ao abrir
                    nav('tickets');
                    setTimeout(openTicketModalV2, 100);
                });
                screenLog('Botão banner: OK');
            } else {
                 screenLog('Botão banner: não encontrado', 'warn');
            }

            // Overlay e Botão Fechar
            document.getElementById('modal-overlay-v2')?.addEventListener('click', closeTicketModalV2);
            document.getElementById('btn-close-ticket-modal')?.addEventListener('click', closeTicketModalV2);

            // Formulário
            const form = document.getElementById('form-novo-ticket-v2');
            if(form) {
                form.addEventListener('submit', handleTicketSubmitV2);
                screenLog('Formulário: OK');
            }
            
            // Navegação Inicial
            nav('dashboard');

            // Sidebar State persistence
            if (localStorage.getItem('sidebar-collapsed') === 'true') {
                document.getElementById('sidebar').classList.add('sidebar-collapsed');
                const icon = document.getElementById('toggle-icon');
                if(icon) icon.classList.replace('fa-chevron-left', 'fa-chevron-right');
            }
        });

        // --- SIDEBAR TOGGLE ---
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const icon = document.getElementById('toggle-icon');
            const isCollapsed = sidebar.classList.toggle('sidebar-collapsed');
            
            if (icon) {
                if (isCollapsed) icon.classList.replace('fa-chevron-left', 'fa-chevron-right');
                else icon.classList.replace('fa-chevron-right', 'fa-chevron-left');
            }
            
            localStorage.setItem('sidebar-collapsed', isCollapsed);
        }

        // --- CONTROLE DO MODAL V2 ---
        let ticketFiles = []; // Armazena arquivos para envio

        async function populateProjectSelect() {
            const select = document.getElementById('input-ticket-project');
            // Sempre limpar e recarregar para garantir dados atualizados (como membros)
            select.innerHTML = '<option value="">Nada selecionado</option>';

            try {
                // Fetch projects
                const res = await fetch(`api_projects.php?action=list&client_id=${CLIENT_ID}`);
                const data = await res.json();
                
                if(data.success && data.projects) {
                    if (data.projects.length === 0) {
                        const opt = document.createElement('option');
                        opt.text = "Nenhum projeto encontrado";
                        opt.disabled = true;
                        select.appendChild(opt);
                    }
                    data.projects.forEach(p => {
                        const opt = document.createElement('option');
                        opt.value = p.id;
                        opt.text = p.name;
                        
                        // Find responsible
                        // Logic: Look for 'responsible' role, or 'manager', or 'admin', or first member
                        let respName = '';
                        if (p.members && p.members.length > 0) {
                            const responsible = p.members.find(m => m.role === 'responsible') 
                                             || p.members.find(m => m.role === 'manager')
                                             || p.members.find(m => m.role === 'admin')
                                             || p.members[0];
                            if (responsible && responsible.name) {
                                respName = responsible.name;
                            }
                        }
                        
                        if(respName) opt.dataset.responsible = respName;
                        
                        select.appendChild(opt);
                    });
                }
            } catch(e) {
                console.error("Erro ao carregar projetos para select", e);
                const opt = document.createElement('option');
                opt.text = "Erro ao carregar projetos";
                select.appendChild(opt);
            }
        }

        function checkProjectResponsible() {
            const select = document.getElementById('input-ticket-project');
            const display = document.getElementById('project-responsible-display');
            const selectedOpt = select.options[select.selectedIndex];
            
            if (selectedOpt && selectedOpt.dataset.responsible) {
                display.querySelector('span').innerText = selectedOpt.dataset.responsible;
                display.classList.remove('hidden');
            } else {
                display.classList.add('hidden');
            }
        }

        // DRAG AND DROP LOGIC
        function setupDragDrop() {
            const dropZone = document.getElementById('drop-zone');
            
            if(!dropZone) return;

            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropZone.addEventListener(eventName, preventDefaults, false);
            });

            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }

            ['dragenter', 'dragover'].forEach(eventName => {
                dropZone.addEventListener(eventName, highlight, false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropZone.addEventListener(eventName, unhighlight, false);
            });

            function highlight(e) {
                dropZone.classList.add('bg-blue-50', 'border-blue-400');
            }

            function unhighlight(e) {
                dropZone.classList.remove('bg-blue-50', 'border-blue-400');
            }

            dropZone.addEventListener('drop', handleDrop, false);

            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                handleFiles(files);
            }
        }

        function handleFileSelect(input) {
            handleFiles(input.files);
        }

        function handleFiles(files) {
            const list = document.getElementById('file-list');
            const content = document.getElementById('drop-zone-content');
            
            // Add new files to array
            ticketFiles = [...ticketFiles, ...Array.from(files)];
            
            renderFileList();
        }

        function renderFileList() {
            const list = document.getElementById('file-list');
            const content = document.getElementById('drop-zone-content');
            
            if (ticketFiles.length > 0) {
                content.classList.add('hidden');
                list.classList.remove('hidden');
                list.innerHTML = ticketFiles.map((f, index) => `
                    <div class="flex items-center justify-between bg-slate-100 p-2 rounded text-xs">
                        <span class="truncate max-w-[80%]">${f.name}</span>
                        <button type="button" onclick="removeFile(${index})" class="text-red-500 hover:text-red-700">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `).join('');
            } else {
                content.classList.remove('hidden');
                list.classList.add('hidden');
            }
        }

        function removeFile(index) {
            window.event.stopPropagation(); // prevent triggering click on parent
            ticketFiles.splice(index, 1);
            renderFileList();
        }

        function openTicketModalV2() {
            screenLog('Abrindo Modal V2...');
            populateProjectSelect(); // Load projects when opening
            
            // Setup Drag Drop
            setTimeout(setupDragDrop, 100);
            ticketFiles = []; // Reset files
            renderFileList();

            const modal = document.getElementById('modal-novo-ticket-v2');
            if(modal) {
                modal.classList.remove('hidden');
                screenLog('Modal V2 visível');
            } else {
                screenLog('ERRO CRÍTICO: Modal V2 não encontrado', 'error');
            }
        }

        function closeTicketModalV2() {
            const modal = document.getElementById('modal-novo-ticket-v2');
            if(modal) modal.classList.add('hidden');
        }

        async function handleTicketSubmitV2(e) {
            e.preventDefault();
            screenLog('Enviando formulário V2...');
            
            const btn = e.target.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-2"></i> Enviando...';

            try {
                const formData = new FormData();
                formData.append('subject', document.getElementById('input-ticket-subject').value);
                formData.append('priority', document.getElementById('input-ticket-priority').value);
                formData.append('message', document.getElementById('input-ticket-message').value);
                
                // New Fields
                formData.append('project_id', document.getElementById('input-ticket-project').value);
                formData.append('department', document.getElementById('input-ticket-department').value);
                formData.append('service', document.getElementById('input-ticket-service').value);
                
                // Attachments
                const files = document.getElementById('input-ticket-files').files;
                for(let i=0; i<files.length; i++) {
                     formData.append('attachments[]', files[i]);
                }

                screenLog('Enviando request para API...');
                const res = await fetch('api_tickets.php?action=create', {
                    method: 'POST',
                    body: formData
                });

                if (res.status === 401) {
                    alert('Sua sessão expirou. Você será redirecionado para fazer login novamente.');
                    window.location.href = 'login_cliente';
                    return;
                }

                const data = await res.json();

                if(!res.ok) throw new Error(data.message || `Erro HTTP ${res.status}`);

                if(data.success) {
                    screenLog('Sucesso ao criar ticket!');
                    alert('✅ Ticket criado com sucesso!');
                    closeTicketModalV2();
                    document.getElementById('form-novo-ticket-v2').reset();
                    ticketFiles = [];
                    renderFileList();
                    loadTickets(); // Recarrega a lista
                } else {
                    throw new Error(data.message || 'Erro desconhecido na API');
                }

            } catch(err) {
                screenLog('ERRO: ' + err.message, 'error');
                alert('Erro ao enviar: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }

        // --- NAVEGAÇÃO ---
        function nav(view) {
            try {
                screenLog('Navegando para: ' + view);
                // Sidebar Active State
                document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active', 'bg-slate-800', 'text-white'));
                const active = document.getElementById('nav-' + view);
                if(active) active.classList.add('active');
    
                // View Switching
                document.querySelectorAll('[id^=view-]').forEach(v => v.classList.add('hidden'));
                const el = document.getElementById('view-' + view);
                if(el) {
                    el.classList.remove('hidden');
                    // Auto Load
                    if(view === 'dashboard') loadDashboard();
                    if(view === 'projects') loadProjects();
                    if(view === 'tickets') loadTickets();
                    if(view === 'invoices') loadInvoices();
                    if(view === 'reunioes') loadReunioes();
                } else {
                     screenLog('View não encontrada: view-' + view, 'error');
                }
    
                // Mobile
                if(window.innerWidth < 1024) toggleMenu(false);
            } catch(e) {
                screenLog('Erro na navegação: ' + e.message, 'error');
            }
        }

        function toggleMenu() {
            const side = document.getElementById('sidebar');
            const overlay = document.getElementById('mobile-overlay');
            const texts = document.querySelectorAll('.sidebar-text');
            const isClosed = side.classList.contains('w-20');
            
            if(window.innerWidth < 1024) {
                 // Mobile behavior
                 side.classList.toggle('-translate-x-full');
                 overlay.classList.toggle('hidden');
            } else {
                 // Desktop behavior
                 if(isClosed) {
                     side.classList.remove('w-20');
                     side.classList.add('w-72');
                     texts.forEach(t => t.classList.remove('hidden'));
                 } else {
                     side.classList.remove('w-72');
                     side.classList.add('w-20');
                     texts.forEach(t => t.classList.add('hidden'));
                 }
            }
        }


        // --- DATA LOGIC ---

        function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
        function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

        async function loadDashboard() { loadProjects(true); loadDashboardTickets(); }

        // JS Logic Conectada
        
        let currentPaymentData = null; // Armazena dados reais do backend
        let allInvoices = [];

        async function openCheckout(amountStr) {
            // Reset UI
            document.getElementById('checkoutAmount').innerText = "Carregando...";
            switchTab('pix');
            openModal('checkoutModal');
            
            // Buscar dados reais da API
            try {
                const res = await fetch('api_payments.php?action=get_pending_info');
                const data = await res.json();
                
                if (data.success) {
                    currentPaymentData = data;
                    
                    // Atualizar Valores
                    document.getElementById('checkoutAmount').innerText = "R$ " + parseFloat(data.amount).toLocaleString('pt-BR', {minimumFractionDigits:2});
                    
                    // Atualizar Pix
                    const pixImg = document.querySelector('#content-pix img');
                    const pixInput = document.querySelector('#content-pix input');
                    if(data.pix_encoded_image) pixImg.src = "data:image/png;base64," + data.pix_encoded_image;
                    if(data.pix_copy_paste) pixInput.value = data.pix_copy_paste;

                    // Atualizar Boleto
                    const boletoCode = document.querySelector('#content-boleto p.font-mono');
                    if(data.boleto_code) boletoCode.innerText = data.boleto_code;

                } else {
                    document.getElementById('checkoutAmount').innerText = amountStr; // Fallback visual
                    console.warn(data.message);
                }
            } catch(e) {
                console.error("Erro ao buscar fatura:", e);
                document.getElementById('checkoutAmount').innerText = amountStr;
            }
        }

        function downloadBoleto() {
            if (currentPaymentData && currentPaymentData.invoice_url) {
                window.open(currentPaymentData.invoice_url, '_blank');
            } else {
                alert("Boleto ainda não gerado ou indisponível.");
            }
        }

        function copyBoletoCode() {
            const code = currentPaymentData?.boleto_code || document.querySelector('#content-boleto p.font-mono').innerText;
            copyToClipboard(code);
        }
        
        function copyPixCode() {
             const code = currentPaymentData?.pix_copy_paste || document.querySelector('#content-pix input').value;
             copyToClipboard(code);
        }

        function copyToClipboard(text) {
             if (!text) return;
             
             // Fallback robusto para copiar
             if (navigator.clipboard && window.isSecureContext) {
                 navigator.clipboard.writeText(text).then(() => alert("Copiado com sucesso!"));
             } else {
                 // Metodo antigo
                 let textArea = document.createElement("textarea");
                 textArea.value = text;
                 textArea.style.position = "fixed";
                 textArea.style.left = "-9999px";
                 document.body.appendChild(textArea);
                 textArea.focus();
                 textArea.select();
                 try {
                     document.execCommand('copy');
                     alert("Copiado com sucesso!");
                 } catch (err) {
                     alert("Erro ao copiar. Selecione e copie manualmente.");
                 }
                 document.body.removeChild(textArea);
             }
        }

        async function processCardPayment(e) {
            // ... (Função processCardPayment existente mantida) ...
            e.preventDefault();
            const btn = document.getElementById('btnPayCard');
            const originalText = btn.innerHTML;
            
            btn.disabled = true;
            btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Processando...`;

            const payload = {
                cardNumber: document.querySelector('input[placeholder="0000 0000 0000 0000"]').value,
                expiry: document.querySelector('input[placeholder="MM/AA"]').value,
                cvv: document.querySelector('input[placeholder="123"]').value,
                cardName: document.querySelector('input[placeholder="COMO NO CARTAO"]').value,
                recurrence: document.getElementById('recurrence').checked,
                amount: currentPaymentData ? currentPaymentData.amount : parseFloat(document.getElementById('checkoutAmount').innerText.replace('R$','').replace('.','').replace(',','.').trim())
            };
            
            try {
                const res = await fetch('api_payments.php?action=process_card', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                 // ... resto da lógica de sucesso mantida ...
                 if (data.success) {
                    btn.innerHTML = `<i class="fas fa-check"></i> Aprovado!`;
                    btn.classList.remove('bg-gray-900', 'hover:bg-black');
                    btn.classList.add('bg-green-600', 'hover:bg-green-700');
                    setTimeout(() => { alert(data.message); closeModal('checkoutModal'); btn.disabled = false; btn.innerHTML = originalText; btn.classList.add('bg-gray-900'); btn.classList.remove('bg-green-600'); }, 1500);
                } else {
                    alert('Erro: ' + data.message);
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            } catch(err) {
                 alert('Erro de conexão.');
                 btn.disabled = false;
                 btn.innerHTML = originalText;
            }
        }

        function switchTab(tab) {
             // ... (restante da função mantida)
            // Esconder todos os conteúdos
            ['pix', 'card', 'boleto'].forEach(t => {
                document.getElementById('content-' + t).classList.add('hidden');
                document.getElementById('tab-' + t).classList.remove('bg-white', 'text-gray-800', 'shadow');
                document.getElementById('tab-' + t).classList.add('text-gray-500', 'hover:text-gray-700');
            });
            
            // Mostrar selecionado
            document.getElementById('content-' + tab).classList.remove('hidden');
            const activeBtn = document.getElementById('tab-' + tab);
            activeBtn.classList.remove('text-gray-500', 'hover:text-gray-700');
            activeBtn.classList.add('bg-white', 'text-gray-800', 'shadow');
        }

        let allProjects = [];

        function switchProjTab(tab) {
             ['overview','training','tasks','comments','files','notes','briefing','contracts','proposals','invoices'].forEach(t => {
                 const content = document.getElementById('pcontent-'+t);
                 const btn = document.getElementById('ptab-'+t);
                 if(content && btn) {
                     content.classList.add('hidden');
                     btn.classList.remove('border-blue-600','text-blue-600');
                     btn.classList.add('border-transparent');
                 }
             });
             const activeC = document.getElementById('pcontent-'+tab);
             const activeB = document.getElementById('ptab-'+tab);
             if(activeC && activeB) {
                 activeC.classList.remove('hidden');
                 activeB.classList.add('border-blue-600','text-blue-600');
                 activeB.classList.remove('border-transparent');
             }
        }

        async function openProjectDetails(id) {
             const project = allProjects.find(p => p.id == id);
             if(!project) return;
             
             // --- VISIBILIDADE DAS ABAS (TAB CONTROL) ---
             let vTabs = project.visible_tabs;
             if(typeof vTabs === 'string') {
                 try { vTabs = JSON.parse(vTabs); } catch(e){ vTabs = null; }
             }
             // Se NULL (não configurado), mostra todas por padrão
             if(!vTabs) {
                 vTabs = ['overview', 'training', 'tasks', 'comments', 'files', 'notes', 'briefing', 'contracts', 'proposals', 'invoices'];
             }
             
             const tabMap = {
                'overview': 'overview',
                'training': 'training',
                'tasks': 'tasks',
                'comments': 'comments',
                'files': 'files',
                'notes': 'notes',
                'briefing': 'briefing',
                'contracts': 'contracts',
                'proposals': 'proposals',
                'invoices': 'invoices'
             };
             
             // 1. Esconder todas as abas inicialmente (exceto overview que é fixa safe)
             ['training','tasks','comments','files','notes','briefing','contracts','proposals','invoices'].forEach(t => {
                 const el = document.getElementById('ptab-'+t);
                 if(el) el.classList.add('hidden');
             });
             
             // 2. Mostrar apenas as permitidas
             if(Array.isArray(vTabs)) {
                 vTabs.forEach(adminKey => {
                     const frontKey = tabMap[adminKey];
                     if(frontKey) {
                         const el = document.getElementById('ptab-'+frontKey);
                         if(el) el.classList.remove('hidden');
                     }
                 });
             }
             
             // Garante Overview sempre
             const elOver = document.getElementById('ptab-overview');
             if(elOver) elOver.classList.remove('hidden');
             // -------------------------------------------

             // Change View
             document.querySelectorAll('[id^=view-]').forEach(v => v.classList.add('hidden'));
             document.getElementById('view-project-details').classList.remove('hidden');
             
             // Reset UI and Fill Data
             switchProjTab('overview');
             
             const statusMap = {'active':'Ativo', 'completed':'Concluído', 'pending':'Pendente', 'stopped':'Parado'};
             const st = statusMap[project.status] || project.status;
             
             document.getElementById('det-title').innerText = project.name;
             document.getElementById('det-desc').innerText = project.description || 'Sem descrição cadastrada.';
             document.getElementById('det-status').innerText = st.toUpperCase();
             
             // Overview Tab Data
             const domain = project.domain || '#';
             document.getElementById('det-domain').innerText = project.domain || '---';
             document.getElementById('det-domain').href = project.domain ? (project.domain.startsWith('http') ? project.domain : 'https://'+project.domain) : '#';
             
             document.getElementById('det-start').innerText = project.start_date ? new Date(project.start_date).toLocaleDateString('pt-BR') : '---';
             document.getElementById('det-deadline').innerText = project.end_date ? new Date(project.end_date).toLocaleDateString('pt-BR') : '---';
             
             // Plano e Valor
             document.getElementById('det-plan-name').innerText = project.plan_name || 'Personalizado';
             const val = parseFloat(project.monthly_value || 0).toLocaleString('pt-BR', {style:'currency', currency:'BRL'});
             document.getElementById('det-plan-value').innerText = val;

             // Hosting (Mocked or Real if avail)
             // Ajuste para usar dados reais se existirem
             const whmUser = project.whm_user || null;
             if(whmUser) {
                 document.getElementById('det-hosting-box').classList.remove('hidden');
                 document.getElementById('det-hosting-empty').classList.add('hidden');
                 document.getElementById('det-whm-user').innerText = whmUser;
                 document.getElementById('btn-cpanel').href = project.domain ? `https://${project.domain}/cpanel` : '#';
                 document.getElementById('btn-webmail').href = project.domain ? `https://${project.domain}/webmail` : '#';
             } else {
                 document.getElementById('det-hosting-box').classList.add('hidden');
                 document.getElementById('det-hosting-empty').classList.remove('hidden');
             }
             
             // Carregar todas as abas do projeto
             loadProjectInvoices(id);
             loadProjectBriefings(id);
             loadProjectComments(id);
             loadProjectFiles(id);
             loadProjectNotes(id);
             loadProjectContracts(id);
             loadProjectProposals(id);
             loadProjectTraining(id);
             // Guardar projeto ativo globalmente
             window.currentProjectId = id;
        }
        
        // Store invoices globally for client-side filtering
        window.allProjectInvoices = [];

        async function loadProjectInvoices(projectId) {
            const loadingEl = document.getElementById('proj-invoices-loading');
            const emptyEl   = document.getElementById('proj-invoices-empty');
            const listEl    = document.getElementById('proj-invoices-list');
            const countEl   = document.getElementById('proj-inv-count');

            if (!loadingEl) return;
            loadingEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
            if (countEl) countEl.classList.add('hidden');
            listEl.innerHTML = '';

            // Reset filtros
            const mEl = document.getElementById('inv-filter-month');
            const yEl = document.getElementById('inv-filter-year');
            if (mEl) mEl.value = '';
            if (yEl) yEl.value = '';

            try {
                const res  = await fetch(`api_project_invoices.php?action=list&project_id=${projectId}`);
                const data = await res.json();

                loadingEl.classList.add('hidden');

                if (!data.success || !data.invoices || data.invoices.length === 0) {
                    emptyEl.classList.remove('hidden');
                    return;
                }

                // Save globally for filtering
                window.allProjectInvoices = data.invoices;
                renderInvoices(data.invoices);

            } catch(e) {
                console.error('Erro ao carregar notas fiscais:', e);
                loadingEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
            }
        }

        function renderInvoices(invoices) {
            const listEl  = document.getElementById('proj-invoices-list');
            const emptyEl = document.getElementById('proj-invoices-empty');
            const countEl = document.getElementById('proj-inv-count');
            const countTxtEl = document.getElementById('proj-inv-count-text');

            if (!invoices || invoices.length === 0) {
                listEl.innerHTML = '';
                emptyEl.classList.remove('hidden');
                if (countEl) countEl.classList.add('hidden');
                return;
            }

            emptyEl.classList.add('hidden');
            if (countEl) { countEl.classList.remove('hidden'); }
            if (countTxtEl) { countTxtEl.textContent = `${invoices.length} nota(s) encontrada(s)`; }

            listEl.innerHTML = invoices.map(inv => {
                // issue_date = data de emissão da nota (campo do admin)
                // upload_date = data de cadastro no sistema (fallback)
                const hasIssueDate = inv.issue_date && inv.issue_date !== '0000-00-00';
                const rawDate  = hasIssueDate ? inv.issue_date : (inv.upload_date || '');
                const dateParts = rawDate.split('T')[0].split('-'); // YYYY-MM-DD
                const year  = dateParts[0] || '';
                const month = dateParts[1] || '';
                const dateFormatted = (year && month && dateParts[2])
                    ? `${dateParts[2]}/${month}/${year}`
                    : '--/--/----';
                const dateLabel = hasIssueDate ? '' : ' <span class="text-[10px] text-slate-300 ml-1">(cadastro)</span>';
                const size   = inv.file_size ? (inv.file_size / 1024).toFixed(1) + ' KB' : 'N/A';
                const amount = inv.amount ? 'R$ ' + parseFloat(inv.amount).toLocaleString('pt-BR', {minimumFractionDigits: 2}) : '';

                return `
                <div class="bg-white border border-slate-200 rounded-xl p-4 hover:border-blue-300 hover:shadow-md transition-all group"
                     data-month="${month}" data-year="${year}" data-has-issue="${hasIssueDate ? 1 : 0}">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-red-50 rounded-lg flex items-center justify-center text-red-600 group-hover:bg-red-100 transition">
                            <i class="fas fa-file-pdf text-xl"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="font-bold text-slate-800 text-sm truncate">${escapeHtml(inv.file_name)}</h4>
                            <div class="flex items-center gap-3 mt-1 flex-wrap">
                                ${inv.invoice_number ? `<span class="text-xs text-slate-500"><i class="fas fa-hashtag mr-1"></i>${inv.invoice_number}</span>` : ''}
                                <span class="text-xs text-slate-400"><i class="far fa-calendar mr-1"></i>${dateFormatted}${dateLabel}</span>
                                <span class="text-xs text-slate-400"><i class="fas fa-file mr-1"></i>${size}</span>
                                ${amount ? `<span class="text-xs font-bold text-green-600">${amount}</span>` : ''}
                            </div>
                        </div>
                        <a href="api_project_invoices.php?action=download&id=${inv.id}"
                           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition flex items-center gap-2 shadow-sm whitespace-nowrap">
                            <i class="fas fa-download"></i> Baixar
                        </a>
                    </div>
                    ${inv.notes ? `<p class="text-xs text-slate-500 mt-3 pl-16">${escapeHtml(inv.notes)}</p>` : ''}
                </div>`;
            }).join('');
        }

        function filterInvoices() {
            const month = (document.getElementById('inv-filter-month')?.value || '').trim();
            const year  = (document.getElementById('inv-filter-year')?.value || '').trim();

            let filtered = window.allProjectInvoices || [];

            if (month || year) {
                filtered = filtered.filter(inv => {
                    const hasIssueDate = inv.issue_date && inv.issue_date !== '0000-00-00';
                    // Notas sem issue_date SÃO SEMPRE EXIBIDAS (não temos data de emissão para filtrar)
                    if (!hasIssueDate) return true;

                    const d = inv.issue_date.split('T')[0].split('-');
                    const invYear  = d[0] || '';
                    const invMonth = d[1] || '';

                    if (month && month !== invMonth) return false;
                    if (year  && year  !== invYear)  return false;
                    return true;
                });
            }

            renderInvoices(filtered);
        }

        function clearInvFilters() {
            const mEl = document.getElementById('inv-filter-month');
            const yEl = document.getElementById('inv-filter-year');
            if (mEl) mEl.value = '';
            if (yEl) yEl.value = '';
            renderInvoices(window.allProjectInvoices || []);
        }
        
        async function loadProjectTraining(projectId) {
            const listEl = document.getElementById('training-list');
            const loadingEl = document.getElementById('training-loading');
            const emptyEl = document.getElementById('training-empty');
            
            if(!listEl) return;
            
            loadingEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
            listEl.innerHTML = '';
            
            try {
                const res = await fetch(`api_project_training.php?action=list&project_id=${projectId}`);
                const data = await res.json();
                
                loadingEl.classList.add('hidden');
                
                if(data.success && data.videos && data.videos.length > 0) {
                    listEl.innerHTML = data.videos.map(v => {
                        const videoId = getYouTubeID(v.video_url);
                        const embedUrl = videoId ? `https://www.youtube.com/embed/${videoId}` : v.video_url;
                        
                        return `
                            <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition group">
                                <div class="aspect-video bg-black relative">
                                    <iframe class="w-full h-full" src="${embedUrl}" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                                </div>
                                <div class="p-5">
                                    <h4 class="font-bold text-slate-800 mb-2 truncate" title="${v.title}">${v.title}</h4>
                                    <p class="text-xs text-slate-500 line-clamp-2 h-8">${v.description || 'Assista a este vídeo de treinamento.'}</p>
                                    <div class="mt-4 pt-4 border-t border-slate-50 flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-slate-300 uppercase tracking-widest">Treinamento</span>
                                        <i class="fab fa-youtube text-red-500 text-lg"></i>
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('');
                } else {
                    emptyEl.classList.remove('hidden');
                }
            } catch(e) {
                console.error("Erro ao carregar treinamento:", e);
                loadingEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
            }
        }

        function getYouTubeID(url) {
            const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/;
            const match = url.match(regExp);
            return (match && match[2].length === 11) ? match[2] : null;
        }
        
        async function loadProjectBriefings(projectId) {
            const loadingEl = document.getElementById('briefings-loading');
            const emptyEl = document.getElementById('briefings-empty');
            const listEl = document.getElementById('briefings-list');
            
            // Reset
            if (loadingEl) loadingEl.classList.remove('hidden');
            if (emptyEl) emptyEl.classList.add('hidden');
            if (listEl) listEl.innerHTML = '';
            
            try {
                const res = await fetch(`api_briefings.php?action=list&project_id=${projectId}`);
                const data = await res.json();
                
                if (loadingEl) loadingEl.classList.add('hidden');
                
                if (!data.success || !data.briefings || data.briefings.length === 0) {
                    if (emptyEl) emptyEl.classList.remove('hidden');
                    return;
                }
                
                // Renderizar lista
                const html = data.briefings.map(briefing => {
                    const date = new Date(briefing.created_at).toLocaleDateString('pt-BR');
                    const statusColors = {
                        draft: 'bg-gray-100 text-gray-700',
                        sent: 'bg-blue-100 text-blue-700',
                        completed: 'bg-green-100 text-green-700',
                        approved: 'bg-purple-100 text-purple-700'
                    };
                    const statusLabels = {
                        draft: 'Rascunho',
                        sent: 'Enviado',
                        completed: 'Concluído',
                        approved: 'Aprovado'
                    };
                    const statusClass = statusColors[briefing.status] || 'bg-gray-100 text-gray-700';
                    const statusLabel = statusLabels[briefing.status] || briefing.status;
                    
                    // Parsear template_snapshot se for string
                    let templateSnapshot = briefing.template_snapshot;
                    if (typeof templateSnapshot === 'string') {
                        try {
                            templateSnapshot = JSON.parse(templateSnapshot);
                        } catch(e) {
                            templateSnapshot = { fields: [] };
                        }
                    }
                    const fieldsCount = templateSnapshot?.fields?.length || 0;
                    
                    // Verificar se tem link público para preencher
                    const hasPublicLink = briefing.unique_token && briefing.unique_token.trim() !== '';
                    const canFill = hasPublicLink && (briefing.status === 'draft' || briefing.status === 'sent');
                    const isCompleted = briefing.status === 'completed' || briefing.status === 'approved';
                    
                    return `
                        <div class="bg-white border border-slate-200 rounded-xl p-4 hover:border-blue-300 hover:shadow-md transition-all">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 bg-purple-50 rounded-lg flex items-center justify-center text-purple-600">
                                        <i class="fas fa-clipboard-list text-xl"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-800 text-sm">${briefing.template_name}</h4>
                                        <p class="text-xs text-slate-400"><i class="far fa-calendar mr-1"></i>${date}</p>
                                    </div>
                                </div>
                                <span class="px-2 py-1 ${statusClass} rounded-full text-xs font-medium">
                                    ${statusLabel}
                                </span>
                            </div>
                            
                            ${isCompleted ? `
                                <div class="bg-green-50 border border-green-200 rounded-lg p-3 mb-3">
                                    <p class="text-xs text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Briefing preenchido e enviado com sucesso!
                                    </p>
                                </div>
                            ` : canFill ? `
                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-3">
                                    <p class="text-xs text-blue-800">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        Preencha este briefing para nos fornecer as informações necessárias.
                                    </p>
                                </div>
                            ` : ''}
                            
                            <div class="flex items-center justify-between">
                                <div class="text-xs text-slate-500">
                                    <i class="fas fa-list mr-1"></i>
                                    ${fieldsCount} campos
                                </div>
                                
                                ${canFill ? `
                                    <a href="briefing_publico?token=${briefing.unique_token}"
                                       target="_blank"
                                       class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition flex items-center gap-2">
                                        <i class="fas fa-edit"></i>
                                        Preencher
                                    </a>
                                ` : isCompleted ? `
                                    <button onclick="viewClientBriefing(${briefing.id})"
                                            class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-xs font-bold transition flex items-center gap-2">
                                        <i class="fas fa-eye"></i>
                                        Visualizar
                                    </button>
                                ` : ''}
                            </div>
                        </div>
                    `;
                }).join('');
                
                if (listEl) listEl.innerHTML = html;
                
            } catch(e) {
                console.error('Erro ao carregar briefings:', e);
                if (loadingEl) loadingEl.classList.add('hidden');
                if (emptyEl) emptyEl.classList.remove('hidden');
            }
        }

        // =============================================
        // ABA: COMENTÁRIOS
        // =============================================
        async function loadProjectComments(projectId) {
            const loadingEl = document.getElementById('comments-loading');
            const emptyEl   = document.getElementById('comments-empty');
            const listEl    = document.getElementById('comments-list');
            if (!loadingEl) return;
            loadingEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
            listEl.innerHTML = '';
            try {
                const res  = await fetch(`api_comments.php?action=list&project_id=${projectId}`);
                const data = await res.json();
                loadingEl.classList.add('hidden');
                if (!data.success || !data.comments || data.comments.length === 0) {
                    emptyEl.classList.remove('hidden');
                    return;
                }
                listEl.innerHTML = data.comments.map(c => {
                    const date   = new Date(c.created_at).toLocaleString('pt-BR');
                    const isMe   = (c.user_role === 'client');
                    const avatar = c.user_name ? c.user_name.charAt(0).toUpperCase() : '?';
                    const bgAvatar = isMe ? 'bg-blue-600' : 'bg-slate-700';
                    return `
                    <div class="flex gap-3 ${isMe ? 'flex-row-reverse' : ''}">
                        <div class="w-9 h-9 rounded-full ${bgAvatar} text-white flex items-center justify-center text-sm font-bold shrink-0">${avatar}</div>
                        <div class="${isMe ? 'items-end' : 'items-start'} flex flex-col max-w-[75%]">
                            <div class="${isMe ? 'bg-blue-50 border-blue-100' : 'bg-slate-50 border-slate-100'} border rounded-2xl px-4 py-3">
                                <p class="text-sm text-slate-700 leading-relaxed">${escapeHtml(c.comment)}</p>
                            </div>
                            <span class="text-[11px] text-slate-400 mt-1 px-1">${escapeHtml(c.user_name || 'Equipe')} · ${date}</span>
                        </div>
                    </div>`;
                }).join('');
            } catch(e) {
                loadingEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
            }
        }

        async function sendProjectComment() {
            const textarea   = document.getElementById('comment-input');
            const comment    = (textarea?.value || '').trim();
            const projectId  = window.currentProjectId;
            if (!comment || !projectId) return;

            textarea.disabled = true;
            try {
                const res  = await fetch('api_comments.php?action=create', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ project_id: projectId, comment, is_internal: false })
                });
                const data = await res.json();
                if (data.success) {
                    textarea.value = '';
                    await loadProjectComments(projectId);
                } else {
                    alert('Erro: ' + data.message);
                }
            } catch(e) {
                alert('Erro de conexão.');
            }
            textarea.disabled = false;
        }

        // =============================================
        // ABA: ARQUIVOS
        // =============================================
        async function loadProjectFiles(projectId) {
            const loadingEl = document.getElementById('files-loading');
            const emptyEl   = document.getElementById('files-empty');
            const listEl    = document.getElementById('files-list');
            if (!loadingEl) return;
            loadingEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
            listEl.innerHTML = '';
            try {
                const res  = await fetch(`api_project_files.php?action=list&project_id=${projectId}`);
                const data = await res.json();
                loadingEl.classList.add('hidden');
                if (!data.success || !data.files || data.files.length === 0) {
                    emptyEl.classList.remove('hidden');
                    return;
                }
                const iconMap = {
                    'application/pdf': 'fa-file-pdf text-red-500',
                    'image/jpeg': 'fa-file-image text-blue-500',
                    'image/png': 'fa-file-image text-blue-500',
                    'image/webp': 'fa-file-image text-blue-500',
                    'application/zip': 'fa-file-archive text-yellow-500',
                    'video/mp4': 'fa-file-video text-purple-500',
                };
                listEl.innerHTML = data.files.map(f => {
                    const icon = iconMap[f.mime_type] || 'fa-file text-slate-400';
                    const desc = f.description ? `<p class="text-xs text-slate-400 mt-1 pl-12">${escapeHtml(f.description)}</p>` : '';
                    return `
                    <div class="bg-white border border-slate-200 rounded-xl p-4 hover:border-blue-300 hover:shadow-md transition-all group">
                        <div class="flex items-center gap-4">
                            <div class="w-10 h-10 bg-slate-50 rounded-lg flex items-center justify-center group-hover:bg-slate-100 transition">
                                <i class="fas ${icon} text-lg"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="font-bold text-slate-800 text-sm truncate">${escapeHtml(f.original_filename)}</h4>
                                <div class="flex items-center gap-3 mt-1">
                                    <span class="text-xs text-slate-400"><i class="far fa-calendar mr-1"></i>${f.date_formatted}</span>
                                    <span class="text-xs text-slate-400">${f.size_formatted}</span>
                                    ${f.uploaded_by_name ? `<span class="text-xs text-slate-400"><i class="fas fa-user mr-1"></i>${escapeHtml(f.uploaded_by_name)}</span>` : ''}
                                </div>
                            </div>
                            <a href="api_project_files.php?action=download&id=${f.id}" class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition shadow-sm flex items-center gap-1">
                                <i class="fas fa-download"></i> Baixar
                            </a>
                        </div>
                        ${desc}
                    </div>`;
                }).join('');
            } catch(e) {
                loadingEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
            }
        }

        async function uploadProjectFile(input) {
            const files     = input.files;
            const projectId = window.currentProjectId;
            if (!files || files.length === 0 || !projectId) return;

            const progress = document.getElementById('file-upload-progress');
            progress.classList.remove('hidden');

            for (const file of files) {
                const fd = new FormData();
                fd.append('file', file);
                fd.append('project_id', projectId);
                try {
                    const res  = await fetch('api_project_files.php?action=upload', { method: 'POST', body: fd });
                    const data = await res.json();
                    if (!data.success) alert('Erro ao enviar: ' + data.message);
                } catch(e) {
                    alert('Erro de conexão ao enviar arquivo.');
                }
            }
            progress.classList.add('hidden');
            input.value = '';
            await loadProjectFiles(projectId);
        }

        // =============================================
        // ABA: NOTAS (somente públicas / tipo != internal)
        // =============================================
        async function loadProjectNotes(projectId) {
            const loadingEl = document.getElementById('notes-loading');
            const emptyEl   = document.getElementById('notes-empty');
            const listEl    = document.getElementById('notes-list');
            if (!loadingEl) return;
            loadingEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
            listEl.innerHTML = '';
            try {
                const res  = await fetch(`api_project_notes.php?action=list&project_id=${projectId}&public=1`);
                const data = await res.json();
                loadingEl.classList.add('hidden');
                if (!data.success || !data.notes || data.notes.length === 0) {
                    emptyEl.classList.remove('hidden');
                    return;
                }
                listEl.innerHTML = data.notes.map(n => {
                    const date = new Date(n.created_at).toLocaleDateString('pt-BR');
                    return `
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 hover:shadow-md transition-all">
                        ${n.title ? `<h4 class="font-bold text-slate-800 text-sm mb-2"><i class="fas fa-thumbtack text-amber-500 mr-2"></i>${escapeHtml(n.title)}</h4>` : ''}
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-wrap">${escapeHtml(n.content)}</p>
                        <p class="text-xs text-slate-400 mt-3"><i class="far fa-calendar mr-1"></i>${date}</p>
                    </div>`;
                }).join('');
            } catch(e) {
                loadingEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
            }
        }

        // =============================================
        // ABA: CONTRATOS
        // =============================================
        async function loadProjectContracts(projectId) {
            const loadingEl = document.getElementById('contracts-loading');
            const emptyEl   = document.getElementById('contracts-empty');
            const listEl    = document.getElementById('contracts-list');
            if (!loadingEl) return;
            loadingEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
            listEl.innerHTML = '';
            try {
                const res  = await fetch(`api_client_documents.php?action=list&project_id=${projectId}`);
                const data = await res.json();
                loadingEl.classList.add('hidden');
                const docs = (data.documents || []).filter(d => d.type === 'CONTRACT');
                if (!data.success || docs.length === 0) {
                    emptyEl.classList.remove('hidden');
                    return;
                }
                listEl.innerHTML = docs.map(d => renderDocumentCard(d)).join('');
            } catch(e) {
                loadingEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
            }
        }

        // =============================================
        // ABA: PROPOSTAS
        // =============================================
        async function loadProjectProposals(projectId) {
            const loadingEl = document.getElementById('proposals-loading');
            const emptyEl   = document.getElementById('proposals-empty');
            const listEl    = document.getElementById('proposals-list');
            if (!loadingEl) return;
            loadingEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
            listEl.innerHTML = '';
            try {
                const res  = await fetch(`api_client_documents.php?action=list&project_id=${projectId}`);
                const data = await res.json();
                loadingEl.classList.add('hidden');
                const docs = (data.documents || []).filter(d => d.type === 'PROPOSAL');
                if (!data.success || docs.length === 0) {
                    emptyEl.classList.remove('hidden');
                    return;
                }
                listEl.innerHTML = docs.map(d => renderDocumentCard(d)).join('');
            } catch(e) {
                loadingEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
            }
        }

        function renderDocumentCard(doc) {
            const statusColors = {
                DRAFT: 'bg-gray-100 text-gray-600',
                SENT: 'bg-blue-100 text-blue-700',
                SIGNED: 'bg-green-100 text-green-700',
                ACCEPTED: 'bg-emerald-100 text-emerald-700',
                REJECTED: 'bg-red-100 text-red-600',
            };
            const statusColor = statusColors[doc.status] || 'bg-gray-100 text-gray-600';
            const icon        = doc.type === 'CONTRACT' ? 'fa-file-contract text-indigo-500' : 'fa-file-alt text-teal-500';
            const linkUrl     = doc.type === 'CONTRACT'
                ? `view_contract.php?hash=${doc.hash}`
                : `view_proposal.php?hash=${doc.hash}`;
            return `
            <div class="bg-white border border-slate-200 rounded-xl p-4 hover:border-blue-300 hover:shadow-md transition-all group">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-slate-50 rounded-lg flex items-center justify-center group-hover:bg-slate-100 transition">
                        <i class="fas ${icon} text-xl"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h4 class="font-bold text-slate-800 text-sm truncate">${escapeHtml(doc.title)}</h4>
                        <div class="flex items-center gap-3 mt-1">
                            <span class="px-2 py-0.5 ${statusColor} rounded-full text-xs font-medium">${doc.status_label}</span>
                            <span class="text-xs text-slate-400"><i class="far fa-calendar mr-1"></i>${doc.created_at_formatted}</span>
                        </div>
                    </div>
                    <a href="${linkUrl}" target="_blank" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-bold transition shadow-sm flex items-center gap-2">
                        <i class="fas fa-eye"></i> Visualizar
                    </a>
                </div>
            </div>`;
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        async function loadProjects(isDash = false) {
            // V18.4 - Improved error handling
            const container = document.getElementById(isDash ? 'dash-projects-list' : 'projects-grid');
            if(!container) return;
            
            try {
                console.log('[API] Carregando projetos para CLIENT_ID:', CLIENT_ID);
                const res = await fetch(`api_projects.php?action=list&client_id=${CLIENT_ID}`);
                
                // Capturar resposta raw antes de tentar JSON parse
                const rawText = await res.text();
                console.log('[API] Status:', res.status, '| Raw Response Length:', rawText.length);
                
                if (!rawText || rawText.trim() === '') {
                    console.error('[API] Resposta vazia da API! Status:', res.status);
                    container.innerHTML = `<div class="text-center py-4 text-red-400 col-span-full"><i class="fas fa-exclamation-triangle mr-2"></i>Erro de conexão com a API. Resposta vazia.</div>`;
                    return;
                }
                
                let data;
                try {
                    data = JSON.parse(rawText);
                } catch(parseError) {
                    console.error('[API] Erro ao parsear JSON:', parseError);
                    console.error('[API] Conteúdo raw:', rawText.substring(0, 500));
                    container.innerHTML = `<div class="text-center py-4 text-red-400 col-span-full"><i class="fas fa-exclamation-triangle mr-2"></i>Erro de resposta da API. Verifique o console.</div>`;
                    return;
                }
                
                if (!data.success) {
                    console.warn('[API] API retornou erro:', data.message);
                    container.innerHTML = `<div class="text-center py-4 text-yellow-500 col-span-full"><i class="fas fa-info-circle mr-2"></i>${data.message || 'Erro desconhecido'}</div>`;
                    return;
                }
                const projects = data.projects || [];
                allProjects = projects; // Salvar Globalmente
                
                // KPI Update
                let total = 0; projects.forEach(p => total += parseFloat(p.monthly_value||0));
                document.querySelectorAll('.kpi-money').forEach(el => el.innerText = 'R$ ' + total.toLocaleString('pt-BR', {minimumFractionDigits:2}));
                
                // KPIs de Contagem (Topo da Pagina Projetos)
                const counts = { active:0, disabled:0 };
                
                projects.forEach(p => {
                    const s = p.status;
                    // Consideramos Ativos: Ativo, Progresso, Pendente, Aguardando
                    if(['active','in_progress','pending','waiting_client','not_started'].includes(s)) {
                        counts.active++;
                    } 
                    // Consideramos Desativados: Cancelado, Parado, Concluido (Opcional, mas geralmente concluído é inativo no fluxo)
                    else {
                        counts.disabled++;
                    }
                });

                const setTxt = (id, val) => { const el = document.getElementById(id); if(el) el.innerText = val; };
                setTxt('kpi-p-total', projects.length);
                setTxt('kpi-p-active', counts.active);
                setTxt('kpi-p-disabled', counts.disabled);
                
                // KPI Dashboard: Projetos em desenvolvimento
                setTxt('kpi-projects', counts.active);

                if(projects.length === 0) {
                     container.innerHTML = `<div class="text-center py-4 text-gray-400 col-span-full">Sem projetos ativos</div>`;
                     return;
                }

                const html = projects.slice(0, isDash ? 3 : 50).map(p => {
                    const prog = parseInt(p.progress) || 0;
                     // DASHBOARD LIST ITEM
                    if(isDash) return `
                    <div class="flex items-center gap-4 bg-white border border-gray-100 p-4 rounded-2xl hover:border-blue-200 hover:shadow-md transition-all cursor-pointer group" onclick="openProjectDetails(${p.id})">
                             <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center text-gray-600 font-bold text-lg group-hover:bg-blue-600 group-hover:text-white transition-colors">${p.name.charAt(0)}</div>
                             <div class="flex-1">
                                 <h4 class="font-bold text-gray-800 text-sm group-hover:text-blue-600 transition-colors">${p.name}</h4>
                                 <p class="text-xs text-gray-400">${p.domain || 'Sem domínio'}</p>
                             </div>
                             <span class="px-2 py-1 rounded text-[10px] font-bold uppercase bg-gray-100 text-gray-500">${p.status}</span>
                        </div>`;
                    
                    // FULL GRID CARD (MINIMALISTA V13)
                    const statusColors = {
                        'active': 'bg-blue-100 text-blue-700',
                        'completed': 'bg-green-100 text-green-700',
                        'pending': 'bg-yellow-100 text-yellow-700',
                        'stopped': 'bg-red-100 text-red-700'
                    };
                    const stColor = statusColors[p.status] || 'bg-gray-100 text-gray-600';
                    const stText = p.status === 'active' ? 'Ativo' : (p.status === 'completed' ? 'Concluído' : p.status);

                    return `
                        <div class="bg-white rounded-2xl shadow-sm hover:shadow-xl transition-all duration-300 border border-slate-100 group relative p-6 cursor-pointer flex flex-col items-start" onclick="openProjectDetails(${p.id})">
                            <div class="flex justify-between items-start w-full mb-4">
                                <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider ${stColor}">${stText}</span>
                                <div class="text-slate-300 group-hover:text-blue-500 transition"><i class="fas fa-arrow-right"></i></div>
                            </div>
                            
                            <h3 class="text-xl font-bold text-slate-800 mb-1 group-hover:text-blue-600 transition-colors line-clamp-1">${p.name}</h3>
                            <p class="text-slate-400 text-sm font-medium mb-6">${p.domain || '...'}</p>
                            
                            <div class="mt-auto w-full pt-4 border-t border-slate-50 flex items-center justify-between text-xs text-slate-400">
                                <span><i class="far fa-calendar mr-1"></i> ${p.start_date ? new Date(p.start_date).toLocaleDateString('pt-BR') : '--/--'}</span>
                                <span class="font-bold ${prog == 100 ? 'text-green-500' : 'text-slate-500'}">${prog}% Completo</span>
                            </div>
                        </div>`;
                }).join('');
                container.innerHTML = html;
                
                // Forçar Grid 3 Colunas Minimalista
                if(!isDash) {
                    container.className = "grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6";
                }

            } catch(e) { console.error(e); }
        }

        // ... (restante do código)


        async function loadDashboardTickets() {
            const container = document.getElementById('dash-tickets-list');
            if(!container) return;
            try {
                const res = await fetch(`api_tickets.php?action=list&client_id=${CLIENT_ID}`);
                const data = await res.json();
                const list = data.tickets || [];
                
                if(list.length === 0) {
                     container.innerHTML = `<div class="text-center py-6 text-slate-400">Nenhum chamado aberto.</div>`;
                     return;
                }
                
                const html = list.map(t => {
                    const colors = t.status === 'open' ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700';
                    return `
                        <div class="flex justify-between items-center p-3 hover:bg-slate-50 rounded-xl transition cursor-pointer" onclick="nav('tickets')">
                            <span class="font-bold text-slate-700 truncate w-2/3">#${t.id} - ${t.subject}</span>
                            <span class="px-2 py-1 rounded-lg text-xs font-bold uppercase ${colors}">${t.status}</span>
                        </div>`;
                }).join('');
                container.innerHTML = html;
            } catch(e) { console.error('Error loading dashboard tickets:', e); }
        }

        async function loadInvoices() {
            const container = document.getElementById('invoices-list');
            if(!container) return;
            
            try {
                // Tenta buscar da API
                // Se der erro, usa array vazio para não quebrar a tela
                let list = [];
                try {
                    const res = await fetch(`api_payments.php?action=get_history&client_id=${CLIENT_ID}`);
                    const data = await res.json();
                    list = data.data || [];
                } catch(e) { console.error("Erro API Financeiro", e); }
                
                allInvoices = list;
                
                // KPIs
                let paid = 0, pending = 0, overdue = 0, total = 0;
                list.forEach(i => {
                    const v = parseFloat(i.value || 0);
                    total += v;
                    const st = i.status;
                    if(st === 'RECEIVED' || st === 'CONFIRMED') paid += v;
                    else if(st === 'OVERDUE') overdue += v;
                    else pending += v;
                });
                
                const fmt = (v) => v.toLocaleString('pt-BR', {style:'currency', currency:'BRL'});
                
                const elPaid = document.getElementById('kpi-fin-paid'); if(elPaid) elPaid.innerText = fmt(paid);
                const elPend = document.getElementById('kpi-fin-pending'); if(elPend) elPend.innerText = fmt(pending);
                const elOver = document.getElementById('kpi-fin-overdue'); if(elOver) elOver.innerText = fmt(overdue);
                const elTotal = document.getElementById('kpi-fin-total'); if(elTotal) elTotal.innerText = fmt(total);

                if(list.length === 0) {
                     container.innerHTML = `<tr><td colspan="6" class="px-8 py-10 text-center text-slate-400 italic">Nenhuma fatura encontrada no histórico.</td></tr>`;
                     return;
                }

                container.innerHTML = list.map(inv => {
                    const statusMap = {
                        'PENDING': ['Pendente', 'bg-yellow-100 text-yellow-600'],
                        'RECEIVED': ['Pago', 'bg-green-100 text-green-600'],
                        'CONFIRMED': ['Pago', 'bg-green-100 text-green-600'],
                        'OVERDUE': ['Vencido', 'bg-red-100 text-red-600']
                    };
                    const rawSt = inv.status;
                    const st = statusMap[rawSt] || [rawSt, 'bg-gray-100 text-gray-600'];
                    const dateCreated = new Date(inv.dateCreated).toLocaleDateString('pt-BR');
                    const dateDue = new Date(inv.dueDate).toLocaleDateString('pt-BR');
                    const val = parseFloat(inv.value).toLocaleString('pt-BR', {minimumFractionDigits:2});
                    
                    let actionBtn = '';
                    if(rawSt === 'RECEIVED' || rawSt === 'CONFIRMED') {
                        actionBtn = `<a href="${inv.transactionReceiptUrl || '#'}" target="_blank" class="flex items-center justify-end gap-2 text-green-600 font-bold hover:text-green-700 transition text-xs uppercase tracking-wider"><i class="fas fa-receipt"></i> Recibo</a>`;
                    } else {
                         const payUrl = inv.bankSlipUrl || inv.invoiceUrl;
                         actionBtn = `<a href="${payUrl}" target="_blank" class="flex items-center justify-end gap-2 text-blue-600 font-bold hover:text-blue-700 transition text-xs uppercase tracking-wider"><i class="fas fa-barcode"></i> Pagar</a>`;
                    }

                    return `
                    <tr class="hover:bg-slate-50 transition group">
                        <td class="px-8 py-5 font-medium text-slate-700">FATURA #${inv.invoiceNumber || inv.id.substr(-6)}</td>
                        <td class="px-8 py-5 text-slate-500">${dateCreated}</td>
                        <td class="px-8 py-5 font-bold text-slate-600">${dateDue}</td>
                        <td class="px-8 py-5 font-mono font-bold text-slate-700">R$ ${val}</td>
                        <td class="px-8 py-5"><span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider ${st[1]}">${st[0]}</span></td>
                        <td class="px-8 py-5 text-right w-40">${actionBtn}</td>
                    </tr>`;
                }).join('');

            } catch(err) {
                console.error(err);
                container.innerHTML = `<tr><td colspan="6" class="px-8 py-10 text-center text-red-400">Erro ao carregar dados.</td></tr>`;
            }
        }

        // ========================================
        // NOTAS FISCAIS - ATALHO CENTRAL (dentro de Financeiro)
        // ========================================
        let allClientInvoicesFiscais = [];

        function switchFinanceTab(tab) {
            ['faturas', 'notas'].forEach(t => {
                const btn = document.getElementById('fintab-' + t);
                const content = document.getElementById('fincontent-' + t);
                if (!btn || !content) return;
                if (t === tab) {
                    btn.classList.add('bg-white', 'text-slate-800', 'shadow');
                    btn.classList.remove('text-slate-500');
                    content.classList.remove('hidden');
                } else {
                    btn.classList.remove('bg-white', 'text-slate-800', 'shadow');
                    btn.classList.add('text-slate-500');
                    content.classList.add('hidden');
                }
            });
            if (tab === 'notas' && allClientInvoicesFiscais.length === 0) {
                loadNotasFiscaisCliente();
            }
        }

        async function loadNotasFiscaisCliente() {
            const loadingEl = document.getElementById('fin-notas-loading');
            const emptyEl = document.getElementById('fin-notas-empty');
            const listEl = document.getElementById('fin-notas-list');
            const countTxtEl = document.getElementById('fin-notas-count-text');
            if (!listEl) return;

            loadingEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
            listEl.innerHTML = '';

            try {
                const res = await fetch('api_project_invoices.php?action=list_mine');
                const data = await res.json();
                loadingEl.classList.add('hidden');

                if (!data.success || !data.invoices || data.invoices.length === 0) {
                    emptyEl.classList.remove('hidden');
                    if (countTxtEl) countTxtEl.textContent = 'Nenhuma nota encontrada';
                    return;
                }

                allClientInvoicesFiscais = data.invoices;
                populateNotasFiscaisProjectFilter(data.invoices);
                renderNotasFiscaisCliente(data.invoices);
            } catch (e) {
                console.error('Erro ao carregar notas fiscais', e);
                loadingEl.classList.add('hidden');
                listEl.innerHTML = `<div class="text-center py-8 text-red-400 text-sm">Erro ao carregar notas fiscais.</div>`;
            }
        }

        function populateNotasFiscaisProjectFilter(invoices) {
            const sel = document.getElementById('fin-notas-filter-project');
            if (!sel) return;
            const seen = new Set();
            const opts = ['<option value="">Todos os projetos</option>'];
            invoices.forEach(inv => {
                if (seen.has(inv.project_id)) return;
                seen.add(inv.project_id);
                const name = inv.project_name || ('Projeto #' + inv.project_id);
                opts.push(`<option value="${inv.project_id}">${escapeHtml(name)}</option>`);
            });
            sel.innerHTML = opts.join('');
        }

        function filterNotasFiscaisCliente() {
            const projectId = document.getElementById('fin-notas-filter-project')?.value || '';
            let filtered = allClientInvoicesFiscais;
            if (projectId) {
                filtered = filtered.filter(inv => String(inv.project_id) === String(projectId));
            }
            renderNotasFiscaisCliente(filtered);
        }

        function renderNotasFiscaisCliente(invoices) {
            const listEl = document.getElementById('fin-notas-list');
            const emptyEl = document.getElementById('fin-notas-empty');
            const countTxtEl = document.getElementById('fin-notas-count-text');
            if (!listEl) return;

            if (countTxtEl) countTxtEl.textContent = `${invoices.length} nota(s) encontrada(s)`;

            if (!invoices || invoices.length === 0) {
                listEl.innerHTML = '';
                emptyEl.classList.remove('hidden');
                return;
            }
            emptyEl.classList.add('hidden');

            listEl.innerHTML = invoices.map(inv => {
                const hasIssueDate = inv.issue_date && inv.issue_date !== '0000-00-00';
                const rawDate = hasIssueDate ? inv.issue_date : (inv.upload_date || '');
                const dateParts = (rawDate || '').split('T')[0].split('-');
                const dateFormatted = (dateParts[0] && dateParts[1] && dateParts[2])
                    ? `${dateParts[2]}/${dateParts[1]}/${dateParts[0]}`
                    : '--/--/----';
                const amount = inv.amount ? 'R$ ' + parseFloat(inv.amount).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) : '';
                const projectName = inv.project_name || ('Projeto #' + inv.project_id);

                return `
                <div class="bg-white border border-slate-200 rounded-xl p-4 hover:border-blue-300 hover:shadow-md transition-all group">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-red-50 rounded-lg flex items-center justify-center text-red-600 group-hover:bg-red-100 transition">
                            <i class="fas fa-file-pdf text-xl"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="font-bold text-slate-800 text-sm truncate">${escapeHtml(inv.file_name || 'Nota Fiscal')}</h4>
                            <div class="flex items-center gap-3 mt-1 flex-wrap">
                                <span class="text-xs font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full"><i class="far fa-folder mr-1"></i>${escapeHtml(projectName)}</span>
                                ${inv.invoice_number ? `<span class="text-xs text-slate-500"><i class="fas fa-hashtag mr-1"></i>${inv.invoice_number}</span>` : ''}
                                <span class="text-xs text-slate-400"><i class="far fa-calendar mr-1"></i>${dateFormatted}</span>
                                ${amount ? `<span class="text-xs font-bold text-green-600">${amount}</span>` : ''}
                            </div>
                        </div>
                        <a href="api_project_invoices.php?action=download&id=${inv.id}"
                           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition flex items-center gap-2 shadow-sm whitespace-nowrap">
                            <i class="fas fa-download"></i> Baixar
                        </a>
                    </div>
                    ${inv.notes ? `<p class="text-xs text-slate-500 mt-3 pl-16">${escapeHtml(inv.notes)}</p>` : ''}
                </div>`;
            }).join('');
        }

        function exportFinance(type) {
             if(!allInvoices || allInvoices.length === 0) {
                 alert('Sem dados para exportar.');
                 return;
             }
             
             if(type === 'excel') {
                 const ws = XLSX.utils.json_to_sheet(allInvoices.map(i => ({
                     ID: i.id,
                     Data: i.dateCreated,
                     Vencimento: i.dueDate,
                     Valor: i.value,
                     Status: i.status,
                     Link: i.invoiceUrl
                 })));
                 const wb = XLSX.utils.book_new();
                 XLSX.utils.book_append_sheet(wb, ws, "Financeiro");
                 XLSX.writeFile(wb, "Financeiro_Cliente.xlsx");
             } else if (type === 'pdf') {
                 const { jsPDF } = window.jspdf;
                 const doc = new jsPDF();
                 doc.text("Relatório Financeiro", 14, 20);
                 
                 const rows = allInvoices.map(i => [
                     new Date(i.dateCreated).toLocaleDateString('pt-BR'),
                     new Date(i.dueDate).toLocaleDateString('pt-BR'),
                     `R$ ${i.value}`,
                     i.status
                 ]);
                 
                 doc.autoTable({
                     head: [['Data', 'Vencimento', 'Valor', 'Status']],
                     body: rows,
                     startY: 30,
                 });
                 doc.save("Financeiro_Cliente.pdf");
             }
        }

        // ========================================
        // SISTEMA DE TICKETS - NOVA API
        // ========================================
        
        let currentTickets = [];
        let currentTicketView = null;
        
        // ========================================
        // NOTIFICATION SYSTEM JS
        // ========================================
        function toggleNotificationPanel() {
            const panel = document.getElementById('notification-panel');
            const overlay = document.getElementById('notification-overlay');
            if(panel.classList.contains('translate-x-full')) {
                // Open
                panel.classList.remove('translate-x-full');
                overlay.classList.remove('hidden');
                loadNotifications();
            } else {
                // Close
                panel.classList.add('translate-x-full');
                overlay.classList.add('hidden');
            }
        }

        async function loadNotifications() {
            const container = document.getElementById('panel-notif-list');
            const badge = document.getElementById('notif-badge-count');
            try {
                const res = await fetch('api_notifications.php?action=list');
                const data = await res.json();
                
                // Update Badge
                if (data.unread_count > 0) {
                    badge.innerText = data.unread_count > 99 ? '99+' : data.unread_count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }

                if(!container) return; // Se apenas polling

                // Render List
                if (!data.notifications || data.notifications.length === 0) {
                    container.innerHTML = '<div class="text-center py-10 text-gray-400"><i class="far fa-bell-slash text-2xl mb-2"></i><p class="text-sm">Sem notificações</p></div>';
                    return;
                }

                container.innerHTML = data.notifications.map(n => {
                    const iconMap = {
                        'info': 'fa-info-circle text-blue-500',
                        'success': 'fa-check-circle text-green-500',
                        'warning': 'fa-exclamation-triangle text-yellow-500',
                        'error': 'fa-times-circle text-red-500',
                        'critical': 'fa-radiation text-red-600'
                    };
                    const isUnread = n.is_read == 0;
                    return `
                    <div class="bg-white p-4 rounded-xl border ${isUnread ? 'border-blue-200 shadow-sm border-l-4 border-l-blue-500' : 'border-slate-100 opacity-70 hover:opacity-100'} cursor-pointer transition group relative" onclick="readNotif(${n.id})">
                         <div class="flex gap-3">
                             <div class="mt-1"><i class="fas ${iconMap[n.type]||'fa-info'}"></i></div>
                             <div class="flex-1">
                                 <h4 class="font-bold text-slate-800 text-sm ${isUnread?'':'text-slate-500'}">${n.title}</h4>
                                 <p class="text-xs text-slate-500 mt-1 leading-relaxed">${n.message}</p>
                                 <p class="text-[10px] text-slate-400 mt-2 font-mono text-right">${new Date(n.created_at).toLocaleString()}</p>
                             </div>
                         </div>
                         ${isUnread ? '<div class="absolute top-2 right-2 w-2 h-2 bg-blue-500 rounded-full"></div>':''}
                    </div>`;
                }).join('');

            } catch(e) { console.error("Notif Error", e); }
        }

        async function readNotif(id) {
             await fetch('api_notifications.php?action=mark_read', {
                 method: 'POST', 
                 headers:{'Content-Type':'application/x-www-form-urlencoded'},
                 body: 'id='+id
             });
             loadNotifications(); 
        }

        async function markAllRead() {
             await fetch('api_notifications.php?action=mark_read', {
                 method: 'POST', 
                 headers:{'Content-Type':'application/x-www-form-urlencoded'},
                 body: 'id=all'
             });
             loadNotifications();
        }

        // Auto Poll
        setInterval(() => { loadNotifications(); }, 60000); // 60s poll only for badge update mostly
        // Initial Call done safely in DOMLoaded if possible, or here
        setTimeout(loadNotifications, 1000); 

        // Auto-open ticket if URL param exists
        setTimeout(() => {
            const urlParams = new URLSearchParams(window.location.search);
            const page = urlParams.get('page');
            const id = urlParams.get('id');
            if (page === 'tickets' && id) {
                nav('tickets');
                setTimeout(() => viewTicket(id), 1000);
            }
        }, 1500); 


        // ========================================
        // PROFILE SYSTEM JS
        // ========================================
        // ========================================
        // PROFILE SYSTEM JS
        // ========================================
        
        // Tab system for profile
        function switchProfileTab(tab) {
             ['info','address','security'].forEach(t => {
                 document.getElementById('prof-content-'+t).classList.add('hidden');
                 const btn = document.getElementById('tab-prof-'+t);
                 btn.classList.remove('text-blue-600','border-blue-600');
                 btn.classList.add('text-gray-500','border-transparent');
             });
             document.getElementById('prof-content-'+tab).classList.remove('hidden');
             const active = document.getElementById('tab-prof-'+tab);
             active.classList.add('text-blue-600','border-blue-600');
             active.classList.remove('text-gray-500','border-transparent');
        }

        async function openProfileModal() {
            // Load Data
            try {
                // Populate fields with 'Carregando...'
                const fields = [
                    'prof-user-name', 'prof-user-email', 'prof-client-name', 
                    'prof-client-doc', 'prof-client-phone', 'prof-client-address', 
                    'prof-client-number', 'prof-client-complement', 'prof-client-neighborhood',
                    'prof-client-city', 'prof-client-state', 'prof-client-zip'
                ];
                fields.forEach(id => {
                    const el = document.getElementById(id);
                    if(el) {
                        if(el.tagName === 'INPUT') el.value = 'Carregando...';
                        else el.innerText = 'Carregando...';
                    }
                });
                
                openModal('profileModal');
                
                const res = await fetch('api_profile.php?action=get_details');
                const data = await res.json();
                
                if (data.success && data.profile) {
                    const p = data.profile;
                    document.getElementById('prof-user-name').value = p.user_name || '';
                    document.getElementById('prof-user-email').value = p.user_email || '';
                    
                    document.getElementById('prof-client-name').value = p.client_name || '';
                    document.getElementById('prof-client-doc').value = p.client_document || '---';
                    document.getElementById('prof-client-phone').value = p.client_phone || '';
                    
                    document.getElementById('prof-client-address').value = p.address || '';
                    document.getElementById('prof-client-number').value = p.address_number || '';
                    document.getElementById('prof-client-complement').value = p.complement || '';
                    document.getElementById('prof-client-neighborhood').value = p.neighborhood || '';
                    document.getElementById('prof-client-city').value = p.city || '';
                    document.getElementById('prof-client-state').value = p.state || '';
                    document.getElementById('prof-client-zip').value = p.zip || '';
                    
                    // Store client ID somewhere if needed
                    document.getElementById('prof-client-id-hidden')?.remove();
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.id = 'prof-client-id-hidden';
                    input.value = p.client_id;
                    const form = document.querySelector('#profileModal form');
                    if(form) form.appendChild(input);
                    
                } else {
                    alert('Erro ao carregar perfil: ' + (data.message || 'Erro desconhecido'));
                    closeModal('profileModal');
                }
            } catch(e) {
                console.error(e);
                alert('Erro de conexão ao carregar perfil.');
            }
        }

        async function saveProfile(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-save-profile');
            const originalText = btn.innerHTML;
            
            const currentPass = document.getElementById('prof-current-pass').value;
            const newPass = document.getElementById('prof-new-pass').value;

            // Se for mudar senha, exige a atual
            if(newPass && !currentPass) { alert("Para alterar a senha, informe a senha atual."); return; }

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';

            try {
                // 1. Change Password if requested
                if(newPass) {
                    const resPass = await fetch('api_profile.php?action=change_password', {
                        method: 'POST',
                        body: JSON.stringify({ current_password: currentPass, new_password: newPass })
                    });
                    const dataPass = await resPass.json();
                    if(!dataPass.success) { throw new Error(dataPass.message); }
                }

                // 2. Update Details
                const payload = {
                    user_name: document.getElementById('prof-user-name').value,
                    client_id: document.getElementById('prof-client-id-hidden').value,
                    client_phone: document.getElementById('prof-client-phone').value,
                    client_address: document.getElementById('prof-client-address').value,
                    client_address_number: document.getElementById('prof-client-number').value,
                    client_complement: document.getElementById('prof-client-complement').value,
                    client_neighborhood: document.getElementById('prof-client-neighborhood').value,
                    client_city: document.getElementById('prof-client-city').value,
                    client_state: document.getElementById('prof-client-state').value,
                    client_zip: document.getElementById('prof-client-zip').value
                };

                const resDet = await fetch('api_profile.php?action=update_details', {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });
                const dataDet = await resDet.json();
                
                if(dataDet.success) {
                    alert("Perfil atualizado com sucesso!");
                    closeModal('profileModal');
                    e.target.reset();
                } else {
                    throw new Error(dataDet.message);
                }

            } catch(err) {
                 alert("Erro: " + err.message);
            } finally {
                btn.disabled = false; btn.innerHTML = originalText;
            }
        }


        // ========================================
        // TICKETS SYSTEM JS (UPDATED FOR GRID)
        // ========================================
        
        async function loadTickets() {
            // Render KPIs first if on Dashboard or Ticket View
            const container = document.getElementById('tickets-list');
            if(!container) return;

            try {
                const res = await fetch(`api_tickets.php?action=list&client_id=${CLIENT_ID}`);
                const data = await res.json();
                const tickets = data.tickets || [];

                // Update KPIs
                const kpiTotal = document.getElementById('kpi-ticket-total');
                const kpiOpen = document.getElementById('kpi-ticket-open');
                const kpiSolved = document.getElementById('kpi-ticket-solved');
                
                if(kpiTotal) {
                    let openC = 0, solvedC = 0;
                    tickets.forEach(t => { 
                        if(['open','in_progress','waiting_client'].includes(t.status)) openC++;
                        if(['resolved','closed'].includes(t.status)) solvedC++;
                    });
                    
                    kpiTotal.innerText = tickets.length;
                    kpiOpen.innerText = openC;
                    kpiSolved.innerText = solvedC;
                }

                if(tickets.length === 0) {
                    container.innerHTML = `<div class="col-span-full text-center py-12 text-slate-400"><i class="fas fa-ticket-alt text-4xl mb-3 opacity-20"></i><p>Nenhum chamado encontrado.</p></div>`;
                    return;
                }

                const html = tickets.map(t => {
                    const statusColors = {
                        'open': 'bg-blue-100 text-blue-700',
                        'in_progress': 'bg-yellow-100 text-yellow-700',
                        'waiting_client': 'bg-purple-100 text-purple-700',
                        'resolved': 'bg-green-100 text-green-700',
                        'closed': 'bg-slate-100 text-slate-600'
                    };
                    const statusLabels = {
                        'open': 'Aberto',
                        'in_progress': 'Em Andamento',
                        'waiting_client': 'Aguardando',
                        'resolved': 'Resolvido',
                        'closed': 'Fechado'
                    };

                    return `
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 flex flex-col h-full hover:shadow-lg transition-all cursor-pointer group hover:-translate-y-1 duration-300" onclick="viewTicket(${t.id})">
                        <div class="flex justify-between items-start mb-3">
                            <span class="text-[10px] font-mono font-bold text-slate-400">#${t.id}</span>
                            <span class="px-2 py-1 rounded text-[10px] font-bold uppercase tracking-wider ${statusColors[t.status] || 'bg-gray-100'}">${statusLabels[t.status] || t.status}</span>
                        </div>
                        <h4 class="font-bold text-slate-800 text-sm mb-2 line-clamp-2 group-hover:text-blue-600 transition-colors" title="${t.subject}">${t.subject}</h4>
                        <p class="text-xs text-slate-500 line-clamp-3 mb-4 flex-1">${t.message}</p>
                        <div class="pt-3 border-t border-slate-50 flex justify-between items-center text-[10px] text-slate-400">
                             <span>${new Date(t.created_at).toLocaleDateString('pt-BR')}</span>
                             <span class="group-hover:translate-x-1 transition-transform text-blue-500 font-bold">Ver <i class="fas fa-arrow-right ml-1"></i></span>
                        </div>
                    </div>`;
                }).join('');

                container.innerHTML = html;

            } catch(e) {
                console.error(e);
                container.innerHTML = `<div class="text-center text-red-400 col-span-full">Erro ao carregar tickets.</div>`;
            }
        }
        
        async function submitTicket() {
            const btn = document.querySelector('#ticketModal form button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-2"></i> Enviando...';
            
            try {
                const formData = new FormData();
                formData.append('subject', document.getElementById('ticketSubject').value);
                formData.append('priority', document.getElementById('ticketPriority').value);
                formData.append('message', document.getElementById('ticketMessage').value);
                
                const res = await fetch('api_tickets.php?action=create', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await res.json();
                
                if (data.success) {
                    alert('✅ Chamado criado com sucesso!');
                    closeModal('ticketModal');
                    document.querySelector('#ticketModal form').reset();
                    loadTickets();
                } else {
                    alert('❌ Erro: ' + (data.message || 'Erro desconhecido'));
                }
            } catch (err) {
                console.error('Erro:', err);
                alert('❌ Erro ao criar chamado');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }
        
        
        let currentTicketViewId = null;

        async function viewTicket(ticketId) {
            currentTicketViewId = ticketId;
            let modal = document.getElementById('ticketViewModal');
            
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'ticketViewModal';
                modal.className = 'hidden fixed inset-0 z-[70] flex items-center justify-center p-4';
                modal.innerHTML = `
                    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeTicketView()"></div>
                    <div class="bg-white rounded-2xl w-full max-w-4xl relative z-10 shadow-2xl overflow-hidden flex flex-col h-[85vh] scale-in">
                        <!-- Header -->
                        <div class="bg-white border-b border-slate-100 px-6 py-4 flex justify-between items-center shrink-0">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-lg">
                                    <i class="fas fa-ticket-alt"></i>
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-800 text-lg line-clamp-1" id="ticketViewTitle">Carregando...</h3>
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="font-mono text-slate-400 font-bold" id="ticketViewId">#000</span>
                                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                        <span class="px-2 py-0.5 rounded-full font-bold uppercase" id="ticketViewStatus">STATUS</span>
                                    </div>
                                </div>
                            </div>
                            <button onclick="closeTicketView()" class="w-8 h-8 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center transition">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        
                        <!-- Chat Content -->
                        <div class="flex-1 overflow-y-auto p-6 bg-slate-50 space-y-6 chat-scroll" id="ticketViewContent">
                            <div class="text-center py-12 text-slate-300">
                                <i class="fas fa-circle-notch fa-spin text-3xl"></i>
                            </div>
                        </div>
                        
                        <!-- Reply Area -->
                        <div class="border-t border-slate-200 p-4 bg-white shrink-0">
                            <form onsubmit="event.preventDefault(); replyToTicket();" class="relative">
                                <div class="relative">
                                    <textarea id="ticketReplyMessage" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-4 pr-12 focus:ring-2 focus:ring-blue-500 focus:bg-white transition outline-none resize-none text-sm text-slate-700" placeholder="Digite sua resposta..." required></textarea>
                                    <div class="absolute right-2 bottom-2 flex items-center gap-1">
                                        <label class="p-2 text-slate-400 hover:text-blue-500 cursor-pointer transition rounded-lg hover:bg-blue-50" title="Anexar arquivo">
                                            <input type="file" multiple id="replyFiles" class="hidden" onchange="updateReplyFileCount()">
                                            <i class="fas fa-paperclip"></i>
                                        </label>
                                        <button type="submit" class="w-9 h-9 bg-blue-600 text-white rounded-lg flex items-center justify-center hover:bg-blue-700 transition shadow-md hover:shadow-lg hover:-translate-y-0.5">
                                            <i class="fas fa-paper-plane text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                                <div id="replyFileCount" class="text-xs text-blue-600 mt-2 hidden font-medium px-1"></div>
                            </form>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);
            }
            
            modal.classList.remove('hidden');
            
            // Load Data
            try {
                const res = await fetch(`api_tickets.php?action=get&id=${ticketId}`);
                const data = await res.json();
                
                if (!data.success) throw new Error(data.message);
                
                const t = data.ticket;
                const replies = data.replies || [];
                const attachments = data.attachments || [];
                
                // Update Header
                document.getElementById('ticketViewTitle').textContent = t.subject;
                document.getElementById('ticketViewId').textContent = '#' + t.id;
                
                const statusColors = {
                    'open': 'bg-blue-100 text-blue-600',
                    'in_progress': 'bg-yellow-100 text-yellow-600',
                    'waiting_client': 'bg-purple-100 text-purple-600',
                    'resolved': 'bg-green-100 text-green-600',
                    'closed': 'bg-slate-200 text-slate-600'
                };
                const stEl = document.getElementById('ticketViewStatus');
                stEl.className = `px-2 py-0.5 rounded-full font-bold uppercase text-[10px] tracking-wider ${statusColors[t.status] || 'bg-gray-100'}`;
                stEl.textContent = t.status.replace('_', ' ');
                
                // Render Chat
                const contentEl = document.getElementById('ticketViewContent');
                let html = '';
                
                // Original Message (Client)
                html += renderClientBubble({
                    user: t.client_name,
                    msg: t.message,
                    date: t.created_at,
                    is_me: true
                }, attachments.filter(a => !a.reply_id));
                
                // Replies
                replies.forEach(r => {
                    const isMe = r.user_role === 'client';
                    html += renderClientBubble({
                        user: r.user_name,
                        msg: r.message,
                        date: r.created_at,
                        is_me: isMe
                    }, attachments.filter(a => a.reply_id == r.id));
                });
                
                contentEl.innerHTML = html;
                contentEl.scrollTop = contentEl.scrollHeight;
                
            } catch (err) {
                console.error(err);
                alert('Erro ao carregar.');
                closeTicketView();
            }
        }
        
        function renderClientBubble(data, files=[]) {
            const align = data.is_me ? 'flex-row-reverse' : 'flex-row';
            const bubbleColor = data.is_me ? 'me' : 'them';
            const initials = data.user.charAt(0).toUpperCase();
            
            let filesHtml = '';
            if(files.length > 0) {
                filesHtml = '<div class="mt-3 space-y-2 pt-2 border-t border-black/5">';
                files.forEach(f => {
                    filesHtml += `
                        <a href="${f.file_path}" target="_blank" class="flex items-center gap-3 bg-white/60 p-2 rounded-lg hover:bg-white transition border border-transparent hover:border-blue-100 group">
                            <div class="w-8 h-8 rounded bg-blue-50 text-blue-500 flex items-center justify-center"><i class="fas fa-file"></i></div>
                            <div class="overflow-hidden">
                                <p class="text-xs font-bold truncate text-slate-700">${f.file_name}</p>
                                <p class="text-[10px] text-slate-400">${(f.file_size/1024).toFixed(0)}KB</p>
                            </div>
                        </a>`;
                });
                filesHtml += '</div>';
            }

            return `
                <div class="flex gap-3 ${align}">
                    <div class="chat-avatar shrink-0 ${data.is_me ? 'bg-blue-100 text-blue-600' : 'bg-white border border-slate-100 text-slate-500'}">
                        ${initials}
                    </div>
                    <div class="chat-bubble ${bubbleColor} shadow-sm group min-w-[200px]">
                        <div class="flex justify-between items-center text-[10px] opacity-60 mb-2 font-bold tracking-wide uppercase">
                            <span>${data.user}</span>
                            <span>${new Date(data.date).toLocaleString('pt-BR', {day:'2-digit', month:'2-digit', hour:'2-digit', minute:'2-digit'})}</span>
                        </div>
                        <div class="text-sm leading-relaxed whitespace-pre-wrap">${data.msg}</div>
                        ${filesHtml}
                    </div>
                </div>
            `;
        }

        async function replyToTicket() {
            if (!currentTicketViewId) return;
            const msg = document.getElementById('ticketReplyMessage').value.trim();
            const files = document.getElementById('replyFiles').files;
            
            if (!msg && files.length === 0) return;
            
            const btn = document.querySelector('#ticketViewModal button[type="submit"]');
            const originalIcon = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            try {
                const fd = new FormData();
                fd.append('ticket_id', currentTicketViewId);
                fd.append('message', msg);
                for(let i=0; i<files.length; i++) fd.append('attachments[]', files[i]);
                
                const res = await fetch('api_tickets.php?action=reply', {method:'POST', body:fd});
                const data = await res.json();
                
                if (data.success) {
                    document.getElementById('ticketReplyMessage').value = '';
                    document.getElementById('replyFiles').value = '';
                    document.getElementById('replyFileCount').classList.add('hidden');
                    
                    // Refresh View
                    viewTicket(currentTicketViewId);
                } else {
                    alert('Erro: ' + data.message);
                }
            } catch(e) {
                alert('Erro ao enviar.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalIcon;
            }
        }
        
        function updateReplyFileCount() {
            const n = document.getElementById('replyFiles').files.length;
            const el = document.getElementById('replyFileCount');
            if (n > 0) {
                el.textContent = `${n} arquivo(s) anexado(s)`;
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        }

        
        function closeTicketView() {
            try {
                const modal = document.getElementById('ticketViewModal');
                if (modal) {
                    modal.classList.add('hidden');
                }
                currentTicketView = null;
            } catch (err) {
                console.error('Erro ao fechar modal de visualização:', err);
            }
        }
        
        // Funções auxiliares para modais
        function openModal(modalId) {
            try {
                console.log('Abrindo modal:', modalId);
                const modal = document.getElementById(modalId);
                if (!modal) {
                    console.error('Modal não encontrado:', modalId);
                    alert('Erro: Modal não encontrado. Recarregue a página.');
                    return;
                }
                modal.classList.remove('hidden');
                console.log('Modal aberto com sucesso');
            } catch (err) {
                console.error('Erro ao abrir modal:', err);
                alert('Erro ao abrir modal: ' + err.message);
            }
        }
        
        function closeModal(modalId) {
            try {
                console.log('Fechando modal:', modalId);
                const modal = document.getElementById(modalId);
                if (modal) {
                    modal.classList.add('hidden');
                }
            } catch (err) {
                console.error('Erro ao fechar modal:', err);
            }
        }

        // window.onload removido - já inicializado no DOMContentLoaded acima
    </script>

    <!-- MODAL: Agendar Reunião -->
    <div id="modalAgendarReuniao" class="hidden fixed inset-0 bg-black bg-opacity-50 z-[70] flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden">
            <div class="border-b border-slate-100 px-6 py-4 flex items-center justify-between bg-slate-50">
                <h3 class="font-bold text-slate-900 text-lg"><i class="fas fa-video mr-2 text-blue-600"></i>Agendar Reunião</h3>
                <button onclick="document.getElementById('modalAgendarReuniao').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
            </div>
            <div class="p-6 space-y-4">
                <div id="reuniaoSemHorarios" class="hidden bg-amber-50 border-l-4 border-amber-400 rounded-r-lg p-4 text-sm text-amber-800"></div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Data</label>
                    <input type="date" id="reuniaoData" class="w-full px-3 py-2 border border-slate-300 rounded-lg" onchange="carregarHorariosReuniao()">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Horário</label>
                    <div id="reuniaoHorarios" class="flex flex-wrap gap-2">
                        <p class="text-sm text-slate-400">Escolha uma data para ver os horários livres.</p>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Assunto (opcional)</label>
                    <input type="text" id="reuniaoAssunto" class="w-full px-3 py-2 border border-slate-300 rounded-lg" placeholder="Ex.: Alinhamento do projeto">
                </div>
            </div>
            <div class="bg-slate-50 px-6 py-4 flex justify-end gap-3">
                <button onclick="document.getElementById('modalAgendarReuniao').classList.add('hidden')" class="px-4 py-2 text-slate-700 hover:bg-slate-200 rounded-lg text-sm font-medium">Cancelar</button>
                <button id="btnConfirmarReuniao" onclick="confirmarAgendamentoReuniao()" disabled class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-bold disabled:opacity-40 disabled:cursor-not-allowed">Confirmar Agendamento</button>
            </div>
        </div>
    </div>

    <script>
        let reuniaoHorarioEscolhido = null;

        function loadReunioes() {
            fetch('api_calendar.php?action=client_list_meetings')
                .then(r => r.json())
                .then(res => {
                    const container = document.getElementById('reunioes-list');
                    if (!res.success || !res.meetings.length) {
                        container.innerHTML = '<p class="text-slate-400 text-sm col-span-2">Nenhuma reunião agendada ainda.</p>';
                        return;
                    }
                    container.innerHTML = res.meetings.map(m => {
                        const inicio = new Date(m.start_time.replace(' ', 'T'));
                        const passada = inicio < new Date();
                        const dataFmt = inicio.toLocaleDateString('pt-BR', { day: '2-digit', month: 'short' });
                        const horaFmt = inicio.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
                        return `<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 ${passada ? 'opacity-60' : ''}">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-xs font-bold uppercase tracking-wider ${passada ? 'text-slate-400' : 'text-blue-600'}">${passada ? 'Realizada' : 'Agendada'}</span>
                                <span class="text-sm font-bold text-slate-700">${dataFmt} · ${horaFmt}</span>
                            </div>
                            <h4 class="font-bold text-slate-800 mb-1">${m.title}</h4>
                            <p class="text-sm text-slate-500 mb-3">Com ${m.manager_name || 'nosso time'}</p>
                            ${m.meet_link && !passada ? `<a href="${m.meet_link}" target="_blank" class="inline-flex items-center gap-2 text-sm font-bold text-blue-600 hover:text-blue-800"><i class="fas fa-external-link-alt"></i> Entrar na chamada</a>` : ''}
                        </div>`;
                    }).join('');
                })
                .catch(() => {
                    document.getElementById('reunioes-list').innerHTML = '<p class="text-red-400 text-sm col-span-2">Não foi possível carregar suas reuniões.</p>';
                });
        }

        function abrirModalAgendarReuniao() {
            reuniaoHorarioEscolhido = null;
            document.getElementById('reuniaoData').value = '';
            document.getElementById('reuniaoAssunto').value = '';
            document.getElementById('reuniaoHorarios').innerHTML = '<p class="text-sm text-slate-400">Escolha uma data para ver os horários livres.</p>';
            document.getElementById('reuniaoSemHorarios').classList.add('hidden');
            const btnConfirmar = document.getElementById('btnConfirmarReuniao');
            btnConfirmar.disabled = true;
            btnConfirmar.textContent = 'Confirmar Agendamento';

            const dataInput = document.getElementById('reuniaoData');
            const amanha = new Date();
            amanha.setDate(amanha.getDate() + 1);
            dataInput.min = amanha.toISOString().split('T')[0];
            const limite = new Date();
            limite.setDate(limite.getDate() + 30);
            dataInput.max = limite.toISOString().split('T')[0];

            document.getElementById('modalAgendarReuniao').classList.remove('hidden');
        }

        function carregarHorariosReuniao() {
            const data = document.getElementById('reuniaoData').value;
            const container = document.getElementById('reuniaoHorarios');
            const aviso = document.getElementById('reuniaoSemHorarios');
            reuniaoHorarioEscolhido = null;
            document.getElementById('btnConfirmarReuniao').disabled = true;
            aviso.classList.add('hidden');

            if (!data) return;
            container.innerHTML = '<p class="text-sm text-slate-400">Carregando horários...</p>';

            fetch('api_calendar.php?action=get_available_slots&date=' + encodeURIComponent(data))
                .then(r => r.json())
                .then(res => {
                    if (!res.success) {
                        aviso.textContent = res.message || 'Seu gerente ainda não liberou horários. Fale com a gente pelo Suporte.';
                        aviso.classList.remove('hidden');
                        container.innerHTML = '';
                        return;
                    }
                    if (!res.slots.length) {
                        container.innerHTML = '<p class="text-sm text-slate-400">Nenhum horário livre nesse dia. Tente outra data.</p>';
                        return;
                    }
                    container.innerHTML = res.slots.map(s => `
                        <button type="button" class="slot-btn px-3 py-2 border border-slate-300 rounded-lg text-sm font-medium hover:border-blue-500 hover:text-blue-600 transition"
                                data-start="${s.start_time}" data-end="${s.end_time}" onclick="selecionarHorarioReuniao(this)">${s.label}</button>
                    `).join('');
                })
                .catch(() => {
                    aviso.textContent = 'Não foi possível carregar os horários. Tente novamente.';
                    aviso.classList.remove('hidden');
                });
        }

        function selecionarHorarioReuniao(btn) {
            document.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('bg-blue-600', 'text-white', 'border-blue-600'));
            btn.classList.add('bg-blue-600', 'text-white', 'border-blue-600');
            reuniaoHorarioEscolhido = { start: btn.dataset.start, end: btn.dataset.end };
            document.getElementById('btnConfirmarReuniao').disabled = false;
        }

        function confirmarAgendamentoReuniao() {
            if (!reuniaoHorarioEscolhido) return;
            const btn = document.getElementById('btnConfirmarReuniao');
            btn.disabled = true;
            btn.textContent = 'Agendando...';

            fetch('api_calendar.php?action=client_schedule_meeting', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    start_time: reuniaoHorarioEscolhido.start,
                    end_time: reuniaoHorarioEscolhido.end,
                    title: document.getElementById('reuniaoAssunto').value
                })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    document.getElementById('modalAgendarReuniao').classList.add('hidden');
                    loadReunioes();
                } else {
                    alert(res.message || 'Não foi possível agendar. Tente outro horário.');
                    btn.disabled = false;
                    btn.textContent = 'Confirmar Agendamento';
                }
            })
            .catch(() => {
                alert('Erro ao agendar. Tente novamente.');
                btn.disabled = false;
                btn.textContent = 'Confirmar Agendamento';
            });
        }
    </script>
</body>
</html>

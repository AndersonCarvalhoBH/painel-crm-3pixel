<?php
// leads.php - Gestão de Leads (Kanban)
header('Content-Type: text/html; charset=UTF-8');
session_start();

// Security Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'manager')) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();
require_once __DIR__ . '/config/permissions.php';

$pageTitle = "Gestão de Leads - Kanban";
$activeMenu = 'leads';
$userName = $_SESSION['user_name'] ?? 'Admin';

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    
    <!-- Meta and Fonts -->
    <meta name="theme-color" content="#2563eb">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/custom.css">

    <!-- Essential Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>

    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .kanban-column { min-width: 300px; max-width: 300px; }
        .card-lead { transition: transform 0.2s, box-shadow 0.2s; cursor: grab; }
        .card-lead:active { cursor: grabbing; }
        .card-lead:hover { transform: translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); }
        /* Custom Scrollbar for horizontal view */
        .kanban-container { scrollbar-width: thin; scrollbar-color: #cbd5e1 #f1f5f9; }
        .kanban-container::-webkit-scrollbar { height: 8px; }
        .kanban-container::-webkit-scrollbar-track { background: #f1f5f9; }
        .kanban-container::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 4px; }
        .ghost-card { opacity: 0.5; background: #e2e8f0; border: 2px dashed #94a3b8; }

        @media (max-width: 1024px) {
            body {
                overflow: auto !important;
                height: auto !important;
            }
            /* Override tailwind overflow-hidden on the main wrapper */
            .flex-1.flex.flex-col.min-w-0.overflow-hidden {
                overflow: visible !important;
                height: auto !important;
            }
            .kanban-container {
                overflow: visible !important;
                height: auto !important;
                padding: 1rem;
                flex: none !important;
            }
            #board {
                flex-direction: column;
                height: auto;
                display: flex;
            }
            .kanban-column {
                min-width: 100%;
                max-width: 100%;
                margin-bottom: 2rem;
                height: auto;
            }
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-gray-50">

    <!-- Sidebar -->
    <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <!-- Mobile Header -->
        <!-- Mobile Header -->
        <header class="lg:hidden bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 shrink-0 top-0 sticky z-20">
            <button onclick="window.toggleSidebar()" class="text-gray-500 hover:text-gray-700 focus:outline-none p-2 rounded-md">
                <i class="fas fa-bars text-xl"></i>
            </button>
            
            <div class="flex items-center justify-center flex-1 mx-4 overflow-hidden h-8">
                <?php if(!empty($companyLogo)): ?>
                    <img src="<?= htmlspecialchars($companyLogo) ?>" class="h-full object-contain" alt="Logo">
                <?php else: ?>
                    <span class="font-bold text-gray-900 truncate"><?= htmlspecialchars($pageTitle) ?></span>
                <?php endif; ?>
            </div>

            <div class="w-8 h-8 flex-shrink-0">
                <div class="w-8 h-8 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold text-xs">
                    <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 2)) ?>
                </div>
            </div>
        </header>

        <!-- Toolbar -->
        <div class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between shrink-0">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Funil de Vendas</h1>
                <p class="text-sm text-gray-500">Gerencie seus leads e oportunidades</p>
            </div>
            <div class="flex items-center space-x-3">
                <div class="relative">
                    <input type="text" id="searchLead" placeholder="Buscar lead..." class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 w-64">
                    <i class="fas fa-search absolute left-3 top-2.5 text-gray-400"></i>
                </div>
                <button onclick="openNewLeadModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center transition-colors shadow-sm">
                    <i class="fas fa-plus mr-2"></i> Novo Lead
                </button>
            </div>
        </div>

        <!-- KPI Stats -->
        <div class="px-6 pb-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 bg-white border-b border-gray-200 shrink-0">
            <!-- Total Leads -->
            <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                <div>
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Leads</span>
                    <div class="text-2xl font-black text-gray-800 mt-1" id="statTotalLeads">--</div>
                </div>
                <div class="p-3 rounded-lg bg-blue-50 text-blue-600">
                    <i class="fas fa-users text-xl"></i>
                </div>
            </div>

            <!-- Leads Ativos -->
            <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                <div>
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Em Negociação</span>
                    <div class="text-2xl font-black text-gray-800 mt-1" id="statActiveLeads">--</div>
                </div>
                <div class="p-3 rounded-lg bg-yellow-50 text-yellow-600">
                    <i class="fas fa-running text-xl"></i>
                </div>
            </div>

            <!-- Conversão -->
            <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                <div>
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Convertidos</span>
                    <div class="flex items-end space-x-2">
                        <div class="text-2xl font-black text-gray-800 mt-1" id="statWonLeads">--</div>
                        <div class="text-xs text-green-600 font-bold mb-1 bg-green-50 px-1.5 py-0.5 rounded" id="statConversionRate">0%</div>
                    </div>
                </div>
                <div class="p-3 rounded-lg bg-green-50 text-green-600">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
            </div>
            
            <!-- Pipeline -->
            <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                <div>
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Valor em Pipeline</span>
                    <div class="text-2xl font-black text-gray-800 mt-1" id="statPipelineValue">R$ 0,00</div>
                </div>
                <div class="p-3 rounded-lg bg-indigo-50 text-indigo-600">
                    <i class="fas fa-hand-holding-usd text-xl"></i>
                </div>
            </div>
        </div>

        <!-- Kanban Board -->
        <div class="flex-1 overflow-x-auto overflow-y-hidden p-6 bg-gray-100 kanban-container">
            <div class="flex h-full space-x-4 pb-2" id="board">
                <!-- Columns will be rendered by JS -->
                <!-- Loading State -->
                <div class="flex items-center justify-center w-full h-full text-gray-500">
                    <i class="fas fa-circle-notch fa-spin mr-2"></i> Carregando Kanban...
                </div>
            </div>
        </div>

    </div>

    <!-- Modals -->
    <?php include __DIR__ . '/partials/modal_lead_new.php'; ?>
    <?php include __DIR__ . '/partials/modal_lead_detail.php'; ?>
    <?php include __DIR__ . '/partials/modal_schedule_meeting.php'; ?>

    <!-- Logic -->
    <script src="js/crm_leads.js?v=<?= time() ?>"></script>

</body>
</html>

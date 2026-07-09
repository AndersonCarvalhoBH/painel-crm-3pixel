<?php
// Dashboard Admin - Painel Principal (Refatorado)
header('Content-Type: text/html; charset=UTF-8');

session_start();

// VerificaÃ§Ã£o de seguranÃ§a reforÃ§ada - apenas admin pode acessar
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Se for cliente, redirecionar para login do cliente
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'client') {
        header('Location: login_cliente.php');
        exit;
    }
    // Para outros casos, redirecionar para login admin
    header('Location: login.php');
    exit;
}

// Carregar configuraÃ§Ãµes essenciais
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

// ConexÃ£o com o banco de dados
try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    die("Erro crÃ­tico: NÃ£o foi possÃ­vel conectar ao banco de dados.");
}

// DefiniÃ§Ã£o de variÃ¡veis para o dashboard
$pageTitle = "Dashboard Admin - 3 Pixel CRM";
$activeMenu = 'dashboard';
$userName = $_SESSION['user_name'] ?? 'Admin';

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    
    <!-- ConfiguraÃ§Ã£o PWA / Mobile -->
    <meta name="theme-color" content="#2563eb">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Scripts Essenciais do Dashboard -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="js/ajax-helper.js"></script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/custom.css">

    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background-color: #f3f4f6; }
        
        /* Sidebar Transitions */
        #sidebar { transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        
        /* Mobile Overlay */
        #sidebar-overlay {
            transition: opacity 0.3s ease-in-out;
            background-color: rgba(0, 0, 0, 0.5);
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-gray-50">
    
    <!-- Sidebar (Include centralizado) -->
    <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <!-- Mobile Header (Hamburger Menu) -->
        <header class="lg:hidden bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4">
            <button onclick="toggleSidebar()" class="text-gray-500 hover:text-gray-700 focus:outline-none">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <span class="font-bold text-gray-900">Dashboard Admin</span>
            <div class="w-8 h-8 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold text-xs">
                <?= strtoupper(substr($userName, 0, 2)) ?>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="flex-1 overflow-y-auto w-full p-0">
            <!-- Notificações (Dashboard Only) -->
            <?php 
            $notifFile = __DIR__ . '/notifications_system.php';
            if (file_exists($notifFile)) include $notifFile; 
            ?>

            <!-- Conteúdo do Dashboard -->
            <?php include __DIR__ . '/load_section_dashboard.php'; ?>
        </main>
    </div>

    <!-- Script Global de Ajuda (Formatadores) -->
    <script>
        function formatMoney(value) {
            return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
        }
        
        function formatShortDate(dateStr) {
            if (!dateStr) return '';
            const d = new Date(dateStr);
            return d.getDate().toString().padStart(2, '0') + '/' + (d.getMonth() + 1).toString().padStart(2, '0');
        }

        function formatTimestamp(ts) {
            // Se for string SQL (yyyy-mm-dd ...)
            // Assumimos que a API jÃ¡ manda formatado ou que podemos converter
            // Simples retorno por enquanto
            return ts; 
        }

        function escapeHtml(text) {
            if (!text) return text;
            return text
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }
    </script>

</body>
</html>

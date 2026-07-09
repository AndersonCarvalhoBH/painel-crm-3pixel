<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$activeMenu = 'config-logs';
require_once 'config/database.php';
try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logs & Eventos - Painel Administrativo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 h-screen flex overflow-hidden">

    <?php include 'partials/admin_sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="bg-white border-b border-gray-200 px-8 py-4 flex-shrink-0">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="lg:hidden text-gray-500 hover:text-gray-700 mr-4 focus:outline-none">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Logs & Eventos</h1>
                        <p class="text-sm text-gray-500 mt-1">Auditoria de sistema e rastreamento de ações</p>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-4 md:p-8 relative">
            <div class="max-w-6xl mx-auto space-y-6">
                <!-- O section_logs_new.php já contém toda a lógica de exibição de Log -->
                <!-- Precisamos apenas garantir que ele não esteja 'hidden' por padrão se tiver essa classe -->
                <div id="logs-container">
                    <?php include 'section_logs_new.php'; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Force display of the included section if it has 'hidden' class by default
        document.addEventListener('DOMContentLoaded', () => {
            const logSection = document.getElementById('section-logs');
            if(logSection) {
                logSection.classList.remove('hidden', 'section-content');
                logSection.style.display = 'block';
                logSection.style.height = 'auto';
            }
            
            // Re-init logs manager if available
            if(typeof logsManager !== 'undefined') {
                logsManager.init();
            }
        });
    </script>
</body>
</html>

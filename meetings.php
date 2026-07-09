<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();
require_once __DIR__ . '/config/permissions.php';

$pageTitle = "Reuniões e Compromissos";
$activeMenu = 'meetings';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - CRM 3 Pixel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f1f1f1; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #888; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #555; }
        .card-meeting:hover { transform: translateY(-2px); transition: all 0.3s ease; }
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        
        <!-- Mobile Header -->
        <header class="lg:hidden bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 shrink-0 top-0 sticky z-20">
            <button onclick="window.toggleSidebar()" class="text-gray-500 hover:text-gray-700 focus:outline-none p-2 rounded-md">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <div class="flex items-center">
                 <img src="uploads/settings/<?= $logo ?>" class="h-8 w-auto" alt="Logo">
            </div>
            <div class="w-10"></div> <!-- Spacer -->
        </header>

        <!-- Header (Desktop) -->
        <header class="hidden lg:flex bg-white border-b border-gray-200 px-8 py-4 items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Compromissos</h1>
                <p class="text-sm text-gray-500">Gerencie todas as suas reuniões e calls agendadas</p>
            </div>
            <div class="flex items-center space-x-3">
                 <button onclick="window.location.reload()" class="p-2 text-gray-400 hover:text-gray-600 transition">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </header>

        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto p-8 custom-scrollbar">
            
            <!-- Welcome Alert (like Perfex) -->
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-8 rounded-r-lg shadow-sm flex justify-between items-center">
                <div class="flex items-center">
                    <div class="bg-blue-100 p-2 rounded-full mr-4 text-blue-600">
                        <i class="far fa-calendar-alt text-lg"></i>
                    </div>
                    <div>
                        <p class="text-blue-800 font-semibold" id="welcomeMsg">Carregando seus compromissos...</p>
                    </div>
                </div>
                <div class="text-xs font-bold text-blue-500 bg-white px-3 py-1 rounded-full shadow-sm border border-blue-100">
                    <?= date('d/m/Y') ?>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Total -->
                <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-4">
                    <div class="w-12 h-12 bg-gray-100 text-gray-600 rounded-xl flex items-center justify-center text-xl font-bold" id="stat-total">0</div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total</p>
                        <p class="text-sm font-bold text-gray-700">Compromissos</p>
                    </div>
                </div>
                <!-- Upcoming -->
                <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-4">
                    <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-xl flex items-center justify-center text-xl font-bold" id="stat-upcoming">0</div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Próximos</p>
                        <p class="text-sm font-bold text-gray-700">Agendados</p>
                    </div>
                </div>
                <!-- Completed -->
                <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-4">
                    <div class="w-12 h-12 bg-green-100 text-green-600 rounded-xl flex items-center justify-center text-xl font-bold" id="stat-completed">0</div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Acabados</p>
                        <p class="text-sm font-bold text-gray-700">Concluídos</p>
                    </div>
                </div>
                <!-- Canceled -->
                <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-4">
                    <div class="w-12 h-12 bg-red-100 text-red-600 rounded-xl flex items-center justify-center text-xl font-bold" id="stat-canceled">0</div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Cancelados</p>
                        <p class="text-sm font-bold text-gray-700">Removidos</p>
                    </div>
                </div>
            </div>

            <!-- Filters Area -->
            <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm mb-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center space-x-4 flex-1">
                    <div class="relative w-full max-w-sm">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="searchInput" placeholder="Procurar compromisso..." class="pl-10 pr-4 py-2 w-full border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                    </div>
                    <select id="statusFilter" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                        <option value="">Todos os Status</option>
                        <option value="scheduled">Agendados</option>
                        <option value="completed">Concluídos</option>
                        <option value="canceled">Cancelados</option>
                    </select>
                </div>
                <!-- <button class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg text-sm font-bold flex items-center shadow-md transition">
                    <i class="fas fa-plus mr-2"></i> Novo Compromisso
                </button> -->
                <div class="flex items-center space-x-2 text-gray-400">
                    <button class="p-2 hover:bg-gray-100 rounded-lg"><i class="fas fa-th-list"></i></button>
                    <button class="p-2 hover:bg-gray-100 rounded-lg"><i class="fas fa-filter"></i></button>
                </div>
            </div>

            <!-- Meetings Table/List -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Assunto</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Relacionado</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Data do Encontro</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Iniciado por</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="meetingsList" class="divide-y divide-gray-100">
                        <!-- Populated by JS -->
                        <tr><td colspan="6" class="py-20 text-center"><i class="fas fa-spinner fa-spin text-4xl text-gray-300"></i></td></tr>
                    </tbody>
                </table>
                <div id="emptyState" class="hidden py-20 text-center text-gray-500">
                    <i class="fas fa-video-slash text-5xl mb-4 opacity-20"></i>
                    <p class="text-lg">Nenhum compromisso encontrado</p>
                </div>
            </div>

        </div>
    </main>

    <script>
        $(document).ready(function() {
            loadMeetings();

            $('#searchInput').on('keyup', function() {
                loadMeetings();
            });

            $('#statusFilter').on('change', function() {
                loadMeetings();
            });
        });

        function loadMeetings() {
            const search = $('#searchInput').val();
            const status = $('#statusFilter').val();

            $.get('api_calendar.php', { action: 'list_all', search, status }, function(res) {
                if (res.success) {
                    renderMeetings(res.meetings);
                    updateStats(res.stats);
                    
                    // Welcome msg logic
                    const todayMeetings = res.meetings.filter(m => {
                         const d = new Date(m.start_time);
                         const today = new Date();
                         return d.toDateString() === today.toDateString();
                    });
                    if(todayMeetings.length > 0) {
                        $('#welcomeMsg').text(`Você tem ${todayMeetings.length} compromisso(s) para hoje.`);
                    } else {
                        $('#welcomeMsg').text('Você não tem compromissos para hoje.');
                    }
                }
            });
        }

        function renderMeetings(meetings) {
            const list = $('#meetingsList');
            const empty = $('#emptyState');
            list.empty();

            if (meetings.length === 0) {
                empty.removeClass('hidden');
                return;
            }
            empty.addClass('hidden');

            meetings.forEach(meet => {
                const start = new Date(meet.start_time).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
                const related = meet.lead_name ? `<span class="text-blue-600 font-medium">Lead: ${meet.lead_name}</span>` : (meet.client_name ? `<span class="text-green-600 font-medium">Cliente: ${meet.client_name}</span>` : 'Nenhum');
                
                let statusBadge = '<span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-[10px] font-bold uppercase">Agendado</span>';
                if (meet.status === 'completed') statusBadge = '<span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-[10px] font-bold uppercase">Acabado</span>';
                if (meet.status === 'canceled') statusBadge = '<span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-[10px] font-bold uppercase">Cancelado</span>';

                const html = `
                    <tr class="hover:bg-gray-50 transition card-meeting">
                        <td class="px-6 py-5">
                            <div class="font-bold text-gray-800 text-sm">${meet.title}</div>
                            <div class="text-xs text-gray-400 mt-0.5 truncate max-w-xs">${meet.description || 'Sem descrição'}</div>
                        </td>
                        <td class="px-6 py-5 text-sm">${related}</td>
                        <td class="px-6 py-5">
                            <div class="text-sm font-semibold text-gray-700 bg-gray-50 inline-block px-2 py-1 rounded-lg border border-gray-100">${start}</div>
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex flex-col items-center">
                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 text-xs font-bold mb-1">
                                    ${meet.organizer_name.substring(0, 2).toUpperCase()}
                                </div>
                                <span class="text-[10px] text-gray-400">${meet.organizer_name}</span>
                            </div>
                        </td>
                        <td class="px-6 py-5">${statusBadge}</td>
                        <td class="px-6 py-5 text-right space-x-2">
                             <a href="${meet.meet_link}" target="_blank" class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition" title="Abrir Meet">
                                <i class="fab fa-google"></i>
                             </a>
                             <a href="https://calendar.google.com/calendar/r/eventedit/${meet.google_event_id}" target="_blank" class="p-2 text-gray-400 hover:bg-gray-100 rounded-lg transition" title="Ver no Calendar">
                                <i class="far fa-calendar-check"></i>
                             </a>
                             <button onclick="deleteMeeting(${meet.id})" class="p-2 text-red-300 hover:text-red-500 hover:bg-red-50 rounded-lg transition" title="Excluir">
                                <i class="fas fa-trash-alt"></i>
                             </button>
                        </td>
                    </tr>
                `;
                list.append(html);
            });
        }

        function updateStats(stats) {
            $('#stat-total').text(stats.total);
            $('#stat-upcoming').text(stats.upcoming);
            $('#stat-completed').text(stats.completed);
            $('#stat-canceled').text(stats.canceled);
        }

        function deleteMeeting(id) {
            Swal.fire({
                title: 'Excluir Agendamento',
                text: 'Deseja remover esta reunião? Isso também tentará remover o evento do seu Google Agenda.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Manter'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: 'api_calendar.php?action=delete',
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({ id: id }),
                        success: function(res) {
                            if (res.success) {
                                Swal.fire('Removido!', res.message, 'success');
                                loadMeetings();
                            } else {
                                Swal.fire('Erro', res.message, 'error');
                            }
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>

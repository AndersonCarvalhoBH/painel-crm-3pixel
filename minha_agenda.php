<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();
require_once __DIR__ . '/config/permissions.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: admin.php');
    exit;
}

require_once __DIR__ . '/classes/GoogleMeetService.php';
$googleConnected = false;
$googleAuthUrl = '#';
try {
    $meetService = new GoogleMeetService($pdo, $_SESSION['user_id']);
    $googleConnected = $meetService->isConnected();
    $googleAuthUrl = $meetService->getAuthUrl();
} catch (Exception $e) { /* segue sem conexao */ }

$pageTitle = "Minha Agenda";
$activeMenu = 'minha_agenda';
$diasSemana = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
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
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-full overflow-hidden">

        <header class="bg-white border-b border-gray-200 px-8 py-4 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Minha Agenda</h1>
                <p class="text-sm text-gray-500">Defina os horários que você libera para os clientes agendarem reunião direto pelo painel deles</p>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8 custom-scrollbar">

            <?php if (!$googleConnected): ?>
            <div class="bg-orange-50 border-l-4 border-orange-500 p-4 mb-8 rounded-r-lg shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <i class="fab fa-google text-orange-500 text-xl"></i>
                    <p class="text-orange-800 text-sm font-medium">Sua agenda do Google ainda não está conectada. Os horários abaixo funcionam, mas sem checagem contra sua agenda real do Google até conectar.</p>
                </div>
                <a href="<?= htmlspecialchars($googleAuthUrl) ?>" class="shrink-0 bg-orange-600 hover:bg-orange-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">Conectar Google</a>
            </div>
            <?php endif; ?>

            <!-- Grade semanal -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-8">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">Horários recorrentes por semana</h2>
                        <p class="text-sm text-gray-500">Ative os dias em que você atende e defina os intervalos (pode adicionar mais de um por dia, ex.: manhã e tarde)</p>
                    </div>
                    <button onclick="salvarRegras()" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm transition">
                        <i class="fas fa-save mr-2"></i>Salvar Horários
                    </button>
                </div>

                <div id="gradeDias" class="space-y-4">
                    <?php foreach ($diasSemana as $i => $nome): ?>
                    <div class="border border-gray-100 rounded-xl p-4 dia-row" data-day="<?= $i ?>">
                        <div class="flex items-center justify-between mb-3">
                            <label class="flex items-center gap-3 font-semibold text-gray-700">
                                <input type="checkbox" class="dia-ativo w-5 h-5 rounded text-blue-600 focus:ring-blue-500" data-day="<?= $i ?>">
                                <?= $nome ?>
                            </label>
                            <button type="button" class="text-blue-600 hover:text-blue-800 text-sm font-medium" onclick="addIntervalo(<?= $i ?>)">
                                <i class="fas fa-plus mr-1"></i>Adicionar intervalo
                            </button>
                        </div>
                        <div class="intervalos-container space-y-2" data-day="<?= $i ?>"></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-6 flex items-center gap-3">
                    <label class="text-sm font-medium text-gray-700">Duração de cada horário:</label>
                    <select id="slotDuration" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="15">15 minutos</option>
                        <option value="30" selected>30 minutos</option>
                        <option value="45">45 minutos</option>
                        <option value="60">60 minutos</option>
                    </select>
                </div>
            </div>

            <!-- Bloqueios pontuais -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">Bloqueios pontuais</h2>
                        <p class="text-sm text-gray-500">Férias, feriado ou compromisso específico — bloqueia um dia inteiro ou só um intervalo</p>
                    </div>
                    <button onclick="abrirModalBloqueio()" class="bg-gray-800 hover:bg-gray-900 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm transition">
                        <i class="fas fa-plus mr-2"></i>Novo Bloqueio
                    </button>
                </div>

                <div id="listaBloqueios" class="space-y-2">
                    <p class="text-sm text-gray-400 text-center py-4">Carregando...</p>
                </div>
            </div>

        </div>
    </main>

    <!-- Modal Novo Bloqueio -->
    <div id="modalBloqueio" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
            <div class="border-b border-gray-100 px-6 py-4 flex items-center justify-between bg-gray-50">
                <h3 class="font-bold text-gray-900 text-lg">Novo Bloqueio</h3>
                <button onclick="document.getElementById('modalBloqueio').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Data</label>
                    <input type="date" id="bloqueioData" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" id="bloqueioDiaInteiro" checked onchange="document.getElementById('bloqueioIntervalo').classList.toggle('hidden', this.checked)">
                    Bloquear o dia inteiro
                </label>
                <div id="bloqueioIntervalo" class="hidden grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Início</label>
                        <input type="time" id="bloqueioInicio" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Fim</label>
                        <input type="time" id="bloqueioFim" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Motivo (opcional)</label>
                    <input type="text" id="bloqueioMotivo" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Ex.: Férias">
                </div>
            </div>
            <div class="bg-gray-50 px-6 py-4 flex justify-end gap-3">
                <button onclick="document.getElementById('modalBloqueio').classList.add('hidden')" class="px-4 py-2 text-gray-700 hover:bg-gray-200 rounded-lg text-sm font-medium">Cancelar</button>
                <button onclick="salvarBloqueio()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">Salvar</button>
            </div>
        </div>
    </div>

    <script>
        function intervaloRowHtml(day, start = '09:00', end = '18:00') {
            return `<div class="flex items-center gap-2 intervalo-row" data-day="${day}">
                <input type="time" class="intervalo-inicio border border-gray-300 rounded-lg px-2 py-1.5 text-sm" value="${start}">
                <span class="text-gray-400">até</span>
                <input type="time" class="intervalo-fim border border-gray-300 rounded-lg px-2 py-1.5 text-sm" value="${end}">
                <button type="button" onclick="this.closest('.intervalo-row').remove()" class="text-red-500 hover:text-red-700 text-sm"><i class="fas fa-trash"></i></button>
            </div>`;
        }

        function addIntervalo(day, start, end) {
            $(`.intervalos-container[data-day="${day}"]`).append(intervaloRowHtml(day, start, end));
        }

        function carregarRegras() {
            $.get('api_calendar.php', { action: 'get_availability_rules' }, function (res) {
                if (!res.success) return;
                const porDia = {};
                res.rules.forEach(r => {
                    if (!porDia[r.day_of_week]) porDia[r.day_of_week] = [];
                    porDia[r.day_of_week].push(r);
                });
                Object.keys(porDia).forEach(day => {
                    $(`.dia-ativo[data-day="${day}"]`).prop('checked', true);
                    porDia[day].forEach(r => {
                        addIntervalo(day, r.start_time.substring(0, 5), r.end_time.substring(0, 5));
                        $('#slotDuration').val(r.slot_duration_minutes);
                    });
                });
            });
        }

        function salvarRegras() {
            const rules = [];
            const duration = $('#slotDuration').val();
            $('.dia-row').each(function () {
                const day = $(this).data('day');
                const ativo = $(`.dia-ativo[data-day="${day}"]`).is(':checked');
                if (!ativo) return;
                $(`.intervalos-container[data-day="${day}"] .intervalo-row`).each(function () {
                    const start = $(this).find('.intervalo-inicio').val();
                    const end = $(this).find('.intervalo-fim').val();
                    if (start && end) {
                        rules.push({ day_of_week: day, start_time: start, end_time: end, slot_duration_minutes: duration });
                    }
                });
            });

            $.ajax({
                url: 'api_calendar.php?action=save_availability_rules',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ rules }),
                success: function (res) {
                    if (res.success) {
                        Swal.fire('Salvo!', 'Seus horários foram atualizados.', 'success');
                    } else {
                        Swal.fire('Erro', res.message || 'Não foi possível salvar', 'error');
                    }
                }
            });
        }

        function carregarBloqueios() {
            $.get('api_calendar.php', { action: 'get_availability_blocks' }, function (res) {
                if (!res.success) return;
                if (!res.blocks.length) {
                    $('#listaBloqueios').html('<p class="text-sm text-gray-400 text-center py-4">Nenhum bloqueio cadastrado</p>');
                    return;
                }
                $('#listaBloqueios').html(res.blocks.map(b => {
                    const periodo = b.start_time ? `${b.start_time.substring(0,5)} - ${b.end_time.substring(0,5)}` : 'Dia inteiro';
                    const dataFmt = new Date(b.block_date + 'T00:00:00').toLocaleDateString('pt-BR');
                    return `<div class="flex items-center justify-between border border-gray-100 rounded-lg px-4 py-3">
                        <div>
                            <span class="font-medium text-gray-800">${dataFmt}</span>
                            <span class="text-sm text-gray-500 ml-2">${periodo}</span>
                            ${b.reason ? `<span class="text-sm text-gray-400 ml-2">— ${b.reason}</span>` : ''}
                        </div>
                        <button onclick="removerBloqueio(${b.id})" class="text-red-500 hover:text-red-700 text-sm"><i class="fas fa-trash"></i></button>
                    </div>`;
                }).join(''));
            });
        }

        function abrirModalBloqueio() {
            $('#bloqueioData').val('');
            $('#bloqueioDiaInteiro').prop('checked', true);
            $('#bloqueioIntervalo').addClass('hidden');
            $('#bloqueioMotivo').val('');
            $('#modalBloqueio').removeClass('hidden');
        }

        function salvarBloqueio() {
            const diaInteiro = $('#bloqueioDiaInteiro').is(':checked');
            const payload = {
                block_date: $('#bloqueioData').val(),
                start_time: diaInteiro ? null : $('#bloqueioInicio').val(),
                end_time: diaInteiro ? null : $('#bloqueioFim').val(),
                reason: $('#bloqueioMotivo').val()
            };
            if (!payload.block_date) {
                Swal.fire('Atenção', 'Escolha uma data', 'warning');
                return;
            }
            $.ajax({
                url: 'api_calendar.php?action=save_availability_block',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(payload),
                success: function (res) {
                    if (res.success) {
                        $('#modalBloqueio').addClass('hidden');
                        carregarBloqueios();
                    } else {
                        Swal.fire('Erro', res.message || 'Não foi possível salvar', 'error');
                    }
                }
            });
        }

        function removerBloqueio(id) {
            $.ajax({
                url: 'api_calendar.php?action=delete_availability_block',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ id }),
                success: function () { carregarBloqueios(); }
            });
        }

        $(document).ready(function () {
            carregarRegras();
            carregarBloqueios();
        });
    </script>
</body>
</html>

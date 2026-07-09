<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Versão de Emergência - Cron Jobs
 * Sem dependências, funcionalidade básica
 */
?>
<div class="bg-white rounded-lg shadow-lg p-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-clock text-blue-600 mr-2"></i>
                Gerenciamento de Cron Jobs
            </h2>
            <p class="text-sm text-gray-600 mt-1">Monitore e teste todas as tarefas agendadas do sistema</p>
        </div>
        <div class="flex gap-2">
            <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm font-semibold">
                <i class="fas fa-exclamation-triangle mr-1"></i>Modo Emergência
            </span>
        </div>
    </div>

    <!-- Mensagem de Status -->
    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
        <p class="text-yellow-700">
            <i class="fas fa-info-circle mr-2"></i>
            <strong>Modo de Emergência Ativado</strong><br>
            Esta é uma versão simplificada. Para funcionalidade completa, verifique os logs do sistema.
        </p>
    </div>

    <!-- Estatísticas -->
    <div class="grid md:grid-cols-4 gap-4 mb-8">
        <div class="bg-blue-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-blue-600">8</div>
            <div class="text-sm text-gray-600">Total de Crons</div>
        </div>
        <div class="bg-red-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-red-600">3</div>
            <div class="text-sm text-gray-600">Alta Prioridade</div>
        </div>
        <div class="bg-yellow-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-yellow-600">3</div>
            <div class="text-sm text-gray-600">Média Prioridade</div>
        </div>
        <div class="bg-green-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-green-600">2</div>
            <div class="text-sm text-gray-600">Baixa Prioridade</div>
        </div>
    </div>

    <!-- Lista de Crons -->
    <div class="space-y-4">
        <!-- Cron 1 -->
        <div class="border border-red-200 bg-red-50 rounded-lg p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-red-800">⚡ Processamento de IA</h3>
                    <p class="text-sm text-red-600">Gera documentos automaticamente</p>
                </div>
                <div class="flex gap-2">
                    <button class="bg-red-600 text-white px-3 py-1 rounded text-sm">Testar</button>
                    <button class="bg-gray-600 text-white px-3 py-1 rounded text-sm">Ver Log</button>
                </div>
            </div>
            <div class="mt-2 text-xs text-red-700">
                <code>*/5 * * * * php /path/to/cron_process_ai_queue.php</code>
            </div>
        </div>

        <!-- Cron 2 -->
        <div class="border border-red-200 bg-red-50 rounded-lg p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-red-800">💳 Sincronização Asaas</h3>
                    <p class="text-sm text-red-600">Sincroniza pagamentos e clientes</p>
                </div>
                <div class="flex gap-2">
                    <button class="bg-red-600 text-white px-3 py-1 rounded text-sm">Testar</button>
                    <button class="bg-gray-600 text-white px-3 py-1 rounded text-sm">Ver Log</button>
                </div>
            </div>
            <div class="mt-2 text-xs text-red-700">
                <code>*/5 * * * * php /path/to/cron_sync_asaas.php</code>
            </div>
        </div>

        <!-- Cron 3 -->
        <div class="border border-red-200 bg-red-50 rounded-lg p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-red-800">📧 Fila de Emails</h3>
                    <p class="text-sm text-red-600">Processa envio de emails</p>
                </div>
                <div class="flex gap-2">
                    <button class="bg-red-600 text-white px-3 py-1 rounded text-sm">Testar</button>
                    <button class="bg-gray-600 text-white px-3 py-1 rounded text-sm">Ver Log</button>
                </div>
            </div>
            <div class="mt-2 text-xs text-red-700">
                <code>*/2 * * * * php /path/to/cron_email_queue.php</code>
            </div>
        </div>

        <!-- Crons Média Prioridade -->
        <div class="border border-yellow-200 bg-yellow-50 rounded-lg p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-yellow-800">🎫 SLA de Tickets</h3>
                    <p class="text-sm text-yellow-600">Gerencia prazos de atendimento</p>
                </div>
                <div class="flex gap-2">
                    <button class="bg-yellow-600 text-white px-3 py-1 rounded text-sm">Testar</button>
                    <button class="bg-gray-600 text-white px-3 py-1 rounded text-sm">Ver Log</button>
                </div>
            </div>
            <div class="mt-2 text-xs text-yellow-700">
                <code>0 * * * * php /path/to/cron_tickets_sla.php</code>
            </div>
        </div>

        <!-- Link para Debug -->
        <div class="mt-6 p-4 bg-gray-100 rounded-lg">
            <p class="text-sm text-gray-600">
                <i class="fas fa-tools mr-2"></i>
                Para diagnóstico completo, <a href="debug_sections.php" class="text-blue-600 hover:underline">clique aqui</a>
            </p>
        </div>
    </div>
</div>

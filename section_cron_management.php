<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Seção de Gerenciamento de Cron Jobs
 * Centraliza todos os crons do sistema com testes e logs
 */

require_once __DIR__ . '/config/database.php';

// Definir todos os crons do sistema
$cronJobs = [
    [
        'id' => 'ai_queue',
        'name' => 'Processamento de IA',
        'description' => 'Processa fila de documentos gerados pela IA (PDR, Proposta, Contrato, etc)',
        'file' => 'cron_process_ai_queue.php',
        'schedule' => '*/5 * * * *',
        'schedule_text' => 'A cada 5 minutos',
        'priority' => 'high',
        'log_file' => 'logs/ai_queue.log'
    ],
    [
        'id' => 'sync_asaas',
        'name' => 'Sincronização Asaas',
        'description' => 'Sincroniza clientes e cobranças com o Asaas',
        'file' => 'cron_sync_asaas.php',
        'schedule' => '*/5 * * * *',
        'schedule_text' => 'A cada 5 minutos',
        'priority' => 'high',
        'log_file' => 'logs/cron_sync.log'
    ],
    [
        'id' => 'delinquency',
        'name' => 'Verificação de Inadimplência',
        'description' => 'Verifica clientes inadimplentes e suspende/reativa contas no WHM',
        'file' => 'cron_delinquency.php',
        'schedule' => '0 */6 * * *',
        'schedule_text' => 'A cada 6 horas',
        'priority' => 'high',
        'log_file' => 'logs/delinquency.log'
    ],
    [
        'id' => 'email_queue',
        'name' => 'Fila de Emails',
        'description' => 'Processa fila de emails pendentes',
        'file' => 'cron_email_queue.php',
        'schedule' => '*/2 * * * *',
        'schedule_text' => 'A cada 2 minutos',
        'priority' => 'medium',
        'log_file' => 'logs/email_queue.log'
    ],
    [
        'id' => 'tickets_sla',
        'name' => 'SLA de Tickets',
        'description' => 'Verifica SLA de tickets e fecha automaticamente após 48h sem resposta do cliente',
        'file' => 'cron_tickets_sla.php',
        'schedule' => '0 * * * *',
        'schedule_text' => 'A cada 1 hora',
        'priority' => 'medium',
        'log_file' => 'logs/tickets_sla.log'
    ],
    [
        'id' => 'suspension',
        'name' => 'Suspensão Automática',
        'description' => 'Suspende contas de clientes inadimplentes',
        'file' => 'cron_suspension.php',
        'schedule' => '0 2 * * *',
        'schedule_text' => 'Diariamente às 2h',
        'priority' => 'medium',
        'log_file' => 'logs/suspension.log'
    ],
    [
        'id' => 'backup',
        'name' => 'Backup Automático',
        'description' => 'Realiza backup do banco de dados',
        'file' => 'cron_backup.php',
        'schedule' => '0 18 * * *',
        'schedule_text' => 'Diariamente às 18h',
        'priority' => 'high',
        'log_file' => 'logs/backup_cron.log'
    ],
    [
        'id' => 'monitor',
        'name' => 'Monitor de Sistema',
        'description' => 'Monitora saúde do sistema e envia alertas',
        'file' => 'cron_monitor.php',
        'schedule' => '*/15 * * * *',
        'schedule_text' => 'A cada 15 minutos',
        'priority' => 'low',
        'log_file' => 'logs/monitor.log'
    ]
];

// Processar ações
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $cronId = $_POST['cron_id'] ?? '';
    
    if ($action === 'test_cron' && $cronId) {
        $cron = array_filter($cronJobs, fn($c) => $c['id'] === $cronId);
        $cron = reset($cron);
        
        if ($cron) {
            $output = [];
            $returnCode = 0;
            
            exec("php " . __DIR__ . "/" . $cron['file'] . " 2>&1", $output, $returnCode);
            
            $message = "Cron executado: " . $cron['name'] . "\n\n";
            $message .= "Código de retorno: " . $returnCode . "\n\n";
            $message .= "Output:\n" . implode("\n", $output);
            $messageType = $returnCode === 0 ? 'success' : 'error';
        }
    }
    
    if ($action === 'clear_log' && $cronId) {
        $cron = array_filter($cronJobs, fn($c) => $c['id'] === $cronId);
        $cron = reset($cron);
        
        if ($cron && file_exists(__DIR__ . '/' . $cron['log_file'])) {
            file_put_contents(__DIR__ . '/' . $cron['log_file'], '');
            $message = "Log limpo com sucesso!";
            $messageType = 'success';
        }
    }
}

// Função para ler últimas linhas do log
function getLastLogLines($file, $lines = 50) {
    if (!file_exists($file)) {
        return "Log vazio ou não encontrado.";
    }
    
    $content = file($file);
    $content = array_slice($content, -$lines);
    return implode('', $content);
}

// Função para verificar última execução
function getLastExecution($logFile) {
    if (!file_exists($logFile)) {
        return 'Nunca executado';
    }
    
    $lines = file($logFile);
    if (empty($lines)) {
        return 'Nunca executado';
    }
    
    $lastLine = end($lines);
    if (preg_match('/\[([\d\-\s:]+)\]/', $lastLine, $matches)) {
        $date = new DateTime($matches[1]);
        $now = new DateTime();
        $diff = $now->diff($date);
        
        if ($diff->days > 0) {
            return $diff->days . ' dia(s) atrás';
        } elseif ($diff->h > 0) {
            return $diff->h . ' hora(s) atrás';
        } elseif ($diff->i > 0) {
            return $diff->i . ' minuto(s) atrás';
        } else {
            return 'Agora mesmo';
        }
    }
    
    return 'Desconhecido';
}
?>

<div class="bg-white rounded-lg shadow-lg p-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-clock text-purple-600 mr-2"></i>
                Gerenciamento de Cron Jobs
            </h2>
            <p class="text-sm text-gray-600 mt-1">Monitore e teste todos os agendamentos automáticos do sistema</p>
        </div>
        <button onclick="location.reload()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-semibold transition">
            <i class="fas fa-sync-alt mr-2"></i>Atualizar
        </button>
    </div>

    <?php if ($message): ?>
        <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' ?>">
            <pre class="text-sm <?= $messageType === 'success' ? 'text-green-800' : 'text-red-800' ?> whitespace-pre-wrap"><?= htmlspecialchars($message) ?></pre>
        </div>
    <?php endif; ?>

    <!-- Resumo -->
    <div class="grid md:grid-cols-4 gap-4 mb-6">
        <div class="bg-purple-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-purple-600"><?= count($cronJobs) ?></div>
            <div class="text-sm text-gray-600">Total de Crons</div>
        </div>
        <div class="bg-red-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-red-600"><?= count(array_filter($cronJobs, fn($c) => $c['priority'] === 'high')) ?></div>
            <div class="text-sm text-gray-600">Alta Prioridade</div>
        </div>
        <div class="bg-yellow-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-yellow-600"><?= count(array_filter($cronJobs, fn($c) => $c['priority'] === 'medium')) ?></div>
            <div class="text-sm text-gray-600">Média Prioridade</div>
        </div>
        <div class="bg-blue-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-blue-600"><?= count(array_filter($cronJobs, fn($c) => $c['priority'] === 'low')) ?></div>
            <div class="text-sm text-gray-600">Baixa Prioridade</div>
        </div>
    </div>

    <!-- Lista de Crons -->
    <div class="space-y-4">
        <?php foreach ($cronJobs as $cron): ?>
            <div class="border border-gray-200 rounded-lg p-6 hover:shadow-md transition">
                <div class="flex items-start justify-between mb-4">
                    <div class="flex-1">
                        <div class="flex items-center gap-3 mb-2">
                            <h3 class="text-lg font-bold text-gray-800"><?= $cron['name'] ?></h3>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full <?= 
                                $cron['priority'] === 'high' ? 'bg-red-100 text-red-700' : 
                                ($cron['priority'] === 'medium' ? 'bg-yellow-100 text-yellow-700' : 'bg-blue-100 text-blue-700') 
                            ?>">
                                <?= strtoupper($cron['priority']) ?>
                            </span>
                        </div>
                        <p class="text-sm text-gray-600 mb-3"><?= $cron['description'] ?></p>
                        
                        <div class="grid md:grid-cols-3 gap-4 text-sm">
                            <div>
                                <span class="text-gray-500">Arquivo:</span>
                                <code class="ml-2 bg-gray-100 px-2 py-1 rounded text-xs"><?= $cron['file'] ?></code>
                            </div>
                            <div>
                                <span class="text-gray-500">Agendamento:</span>
                                <span class="ml-2 font-semibold text-gray-700"><?= $cron['schedule_text'] ?></span>
                            </div>
                            <div>
                                <span class="text-gray-500">Última execução:</span>
                                <span class="ml-2 font-semibold text-gray-700"><?= getLastExecution(__DIR__ . '/' . $cron['log_file']) ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex gap-2 ml-4">
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="test_cron">
                            <input type="hidden" name="cron_id" value="<?= $cron['id'] ?>">
                            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold transition text-sm">
                                <i class="fas fa-play mr-1"></i>Testar
                            </button>
                        </form>
                        <button onclick="toggleLog('<?= $cron['id'] ?>')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-semibold transition text-sm">
                            <i class="fas fa-file-alt mr-1"></i>Ver Log
                        </button>
                    </div>
                </div>
                
                <!-- Comando para crontab -->
                <div class="bg-gray-50 p-3 rounded border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div class="flex-1">
                            <span class="text-xs text-gray-500 block mb-1">Comando para crontab:</span>
                            <code class="text-xs bg-white px-3 py-2 rounded border border-gray-200 block font-mono"><?= $cron['schedule'] ?> php <?= __DIR__ ?>/<?= $cron['file'] ?></code>
                        </div>
                        <button onclick="copyCronCommand('<?= $cron['id'] ?>')" class="ml-3 text-gray-600 hover:text-gray-800" title="Copiar comando">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Log (oculto por padrão) -->
                <div id="log-<?= $cron['id'] ?>" class="hidden mt-4">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="font-semibold text-gray-700">Log de Execução</h4>
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="clear_log">
                            <input type="hidden" name="cron_id" value="<?= $cron['id'] ?>">
                            <button type="submit" class="text-red-600 hover:text-red-700 text-sm" onclick="return confirm('Limpar log?')">
                                <i class="fas fa-trash mr-1"></i>Limpar Log
                            </button>
                        </form>
                    </div>
                    <div class="bg-gray-900 text-green-400 p-4 rounded font-mono text-xs overflow-auto max-h-96">
                        <pre><?= htmlspecialchars(getLastLogLines(__DIR__ . '/' . $cron['log_file'])) ?></pre>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Instruções de Configuração -->
    <div class="mt-8 p-6 bg-blue-50 rounded-lg border border-blue-200">
        <h3 class="text-lg font-bold text-blue-900 mb-4">
            <i class="fas fa-info-circle mr-2"></i>Como Configurar os Cron Jobs
        </h3>
        
        <div class="space-y-4 text-sm">
            <div>
                <p class="font-semibold text-blue-800 mb-2">Opção 1: Painel da Hospedagem (cPanel, Plesk, etc.)</p>
                <ol class="list-decimal list-inside text-blue-700 space-y-1 ml-4">
                    <li>Acesse o painel de controle da hospedagem</li>
                    <li>Procure por "Cron Jobs" ou "Agendador de Tarefas"</li>
                    <li>Copie o comando de cada cron acima e adicione</li>
                    <li>Configure o agendamento conforme indicado</li>
                </ol>
            </div>
            
            <div>
                <p class="font-semibold text-blue-800 mb-2">Opção 2: Servidor Linux (SSH)</p>
                <ol class="list-decimal list-inside text-blue-700 space-y-1 ml-4">
                    <li>Conecte via SSH ao servidor</li>
                    <li>Execute: <code class="bg-blue-100 px-2 py-1 rounded">crontab -e</code></li>
                    <li>Cole todos os comandos acima</li>
                    <li>Salve e saia (Ctrl+X, Y, Enter)</li>
                </ol>
            </div>
            
            <div>
                <p class="font-semibold text-blue-800 mb-2">Opção 3: Serviços Online</p>
                <p class="text-blue-700">Use serviços como <strong>cron-job.org</strong> ou <strong>EasyCron</strong> para executar via URL</p>
            </div>
        </div>
    </div>
</div>

<script>
function toggleLog(cronId) {
    const logDiv = document.getElementById('log-' + cronId);
    logDiv.classList.toggle('hidden');
}

function copyCronCommand(cronId) {
    const codeElement = document.querySelector(`#log-${cronId}`).previousElementSibling.querySelector('code');
    const text = codeElement.textContent;
    
    navigator.clipboard.writeText(text).then(() => {
        alert('Comando copiado para a área de transferência!');
    });
}
</script>

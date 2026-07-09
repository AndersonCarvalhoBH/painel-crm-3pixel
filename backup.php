<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$activeMenu = 'backup';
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
    <title>Backup e Manutenção - Painel Administrativo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 h-screen flex overflow-hidden">

    <!-- Sidebar -->
    <?php include 'partials/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <!-- Header -->
        <header class="bg-white border-b border-gray-200 px-8 py-4 flex-shrink-0">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="lg:hidden text-gray-500 hover:text-gray-700 mr-4 focus:outline-none">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Backup e Manutenção</h1>
                        <p class="text-sm text-gray-500 mt-1">Gerenciamento de cópias de segurança e integridade do banco de dados</p>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content Area -->
        <div class="flex-1 overflow-y-auto p-8 relative">
            <div class="max-w-6xl mx-auto space-y-6">

                <!-- Backup Control Card -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                     <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-database text-blue-600 text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Backup do Sistema</h3>
                                <p class="text-sm text-gray-500">Cópias completas (Arquivos + Banco de Dados).</p>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <button onclick="createBackup()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium shadow-sm flex items-center">
                                <i class="fas fa-plus mr-2"></i>Gerar Backup Agora
                            </button>
                             <button onclick="loadBackups()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium flex items-center">
                                <i class="fas fa-sync mr-2"></i>Atualizar Lista
                            </button>
                        </div>
                    </div>
                    
                    <div class="rounded-lg border border-gray-200 overflow-hidden">
                         <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Data/Hora</th>
                                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Arquivo</th>
                                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Tipo</th>
                                        <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Tamanho</th>
                                        <th class="text-right py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="backupTableBody" class="divide-y divide-gray-200 bg-white">
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
                                            <i class="fas fa-spinner fa-spin mr-2"></i>Carregando backups...
                                        </td>
                                    </tr>
                                </tbody>
                        </table>
                    </div>
                </div>

                <!-- Database Maintenance -->
                 <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Manutenção do Banco de Dados</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="p-4 border border-gray-100 rounded-lg bg-gray-50">
                            <h4 class="font-medium text-gray-900 mb-2">Otimizar Tabelas</h4>
                            <p class="text-xs text-gray-500 mb-4">Reorganiza o armazenamento físico dos dados de tabela e índices associados.</p>
                            <button onclick="runMaintenance('optimize')" class="text-sm font-medium text-blue-600 hover:text-blue-800">Executar Otimização &rarr;</button>
                        </div>
                        <div class="p-4 border border-gray-100 rounded-lg bg-gray-50">
                            <h4 class="font-medium text-gray-900 mb-2">Limpar Logs Antigos</h4>
                            <p class="text-xs text-gray-500 mb-4">Remove registros de log com mais de 90 dias para liberar espaço.</p>
                             <button onclick="runMaintenance('clean_logs')" class="text-sm font-medium text-blue-600 hover:text-blue-800">Executar Limpeza &rarr;</button>
                        </div>
                         <div class="p-4 border border-gray-100 rounded-lg bg-gray-50">
                            <h4 class="font-medium text-gray-900 mb-2">Verificar Integridade</h4>
                            <p class="text-xs text-gray-500 mb-4">Verifica erros nas tabelas do banco de dados.</p>
                             <button onclick="runMaintenance('check')" class="text-sm font-medium text-blue-600 hover:text-blue-800">Verificar Agora &rarr;</button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        // Carrega backups ao iniciar
        document.addEventListener('DOMContentLoaded', () => {
            loadBackups();
        });

        async function loadBackups() {
            const tbody = document.getElementById('backupTableBody');
            
            try {
                // Chama API existente que lista backups
                const response = await fetch('api_backup.php?action=list'); 
                const data = await response.json();

                if (data.success) {
                    if (data.backups.length === 0) {
                        tbody.innerHTML = `
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                    Nenhum backup encontrado. Gere um novo backup para começar.
                                </td>
                            </tr>
                        `;
                        return;
                    }

                    tbody.innerHTML = data.backups.map(backup => `
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 text-sm text-gray-900 font-medium whitespace-nowrap">
                                ${formatDate(backup.date)}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <i class="fas fa-file-archive text-yellow-500 mr-2"></i>${backup.filename}
                            </td>
                            <td class="px-6 py-4 text-xs font-semibold uppercase tracking-wide text-gray-500">SQL Dump</td>
                            <td class="px-6 py-4 text-sm text-gray-600 font-mono">${formatBytes(backup.size)}</td>
                            <td class="px-6 py-4 text-right text-sm font-medium whitespace-nowrap">
                                <a href="api_backup.php?action=download&file=${backup.filename}" class="text-blue-600 hover:text-blue-900 mr-4" title="Download">
                                    <i class="fas fa-download"></i>
                                </a>
                                <button onclick="restoreBackup('${backup.filename}')" class="text-green-600 hover:text-green-900 mr-4" title="Restaurar (Cuidado!)">
                                    <i class="fas fa-undo"></i>
                                </button>
                                <button onclick="deleteBackup('${backup.filename}')" class="text-red-600 hover:text-red-900" title="Excluir">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `).join('');
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Erro ao listar backups:', error);
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-red-500">
                            Erro ao carregar lista de backups. Verifique a conexão.
                        </td>
                    </tr>
                `;
            }
        }

        async function createBackup() {
            Swal.fire({
                title: 'Gerando Backup Completo...',
                text: 'Aguarde enquanto o sistema cria uma cópia dos arquivos e banco de dados. Isso pode levar alguns minutos.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                const response = await fetch('api_backup.php?action=create', { method: 'POST' });
                const result = await response.json();

                if (result.success) {
                    await Swal.fire({
                        icon: 'success',
                        title: 'Backup Concluído!',
                        text: result.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    loadBackups();
                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                Swal.fire('Erro', 'Falha ao criar backup: ' + error.message, 'error');
            }
        }

        async function deleteBackup(filename) {
            const confirm = await Swal.fire({
                title: 'Excluir Backup?',
                text: "Essa ação não pode ser desfeita.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Cancelar'
            });

            if (confirm.isConfirmed) {
                try {
                    const response = await fetch('api_backup.php?action=delete', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ filename })
                    });
                    const result = await response.json();

                    if (result.success) {
                        Swal.fire('Deletado!', 'O arquivo de backup foi removido.', 'success');
                        loadBackups();
                    } else {
                        throw new Error(result.message);
                    }
                } catch (error) {
                    Swal.fire('Erro', 'Falha ao excluir: ' + error.message, 'error');
                }
            }
        }

        async function restoreBackup(filename) {
             const confirm = await Swal.fire({
                title: 'DANGER ZONE: Restaurar Backup?',
                text: "Isso SOBRESCREVERÁ todos os arquivos e o banco de dados atual com a versão do backup. Dados recentes serão perdidos.",
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sim, RESTAURAR AGORA',
                cancelButtonText: 'Cancelar'
            });

            if (confirm.isConfirmed) {
                Swal.fire({
                    title: 'Restaurando...',
                    text: 'Não feche a página. Isso pode levar alguns instantes.',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                try {
                     const response = await fetch('api_backup.php?action=restore', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ filename })
                    });
                    const result = await response.json();
                     if (result.success) {
                        Swal.fire('Restaurado!', 'O banco de dados foi revertido com sucesso. A página será recarregada.', 'success')
                        .then(() => window.location.reload());
                    } else {
                        throw new Error(result.message);
                    }
                } catch (error) {
                     Swal.fire('Erro Crítico', 'Falha na restauração: ' + error.message, 'error');
                }
            }
        }

        async function runMaintenance(type) {
             try {
                const response = await fetch('api_backup.php?action=maintenance&type=' + type, { method: 'POST' });
                const result = await response.json();
                
                 if (result.success) {
                        Swal.fire('Sucesso', result.message, 'success');
                } else {
                    throw new Error(result.message);
                }
             } catch(error) {
                 Swal.fire('Erro', error.message, 'error');
             }
        }

        function formatDate(dateStr) {
            // Formata YYYY-MM-DD HH:MM:SS para DD/MM/YYYY HH:MM
            try {
                const date = new Date(dateStr);
                return new Intl.DateTimeFormat('pt-BR', { 
                    day: '2-digit', month: '2-digit', year: 'numeric',
                    hour: '2-digit', minute: '2-digit'
                }).format(date);
            } catch(e) { return dateStr; }
        }

        function formatBytes(bytes, decimals = 2) {
            if (!+bytes) return '0 Bytes';
            const k = 1024;
            const dm = decimals < 0 ? 0 : decimals;
            const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return `${parseFloat((bytes / Math.pow(k, i)).toFixed(dm))} ${sizes[i]}`;
        }
    </script>
</body>
</html>

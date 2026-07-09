<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// backup_tool.php - Ferramenta de Backup Standalone
// Funciona independente do painel admin principal para evitar conflitos JS

// 1. Configuração e Segurança
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Iniciar sessão se não estiver iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar autenticação (usa a mesma sessão do admin)
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_nivel']) || $_SESSION['user_nivel'] !== 'admin') {
    die('<div style="font-family:sans-serif; text-align:center; padding:50px;">
            <h1>Acesso Negado</h1>
            <p>Você precisa estar logado como administrador no painel para acessar esta ferramenta.</p>
            <p><a href="login.php">Fazer Login</a></p>
         </div>');
}

// Dependências
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/BackupManager.php';

// CSS Limpo
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ferramenta de Backup de Emergência</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #f3f4f6; padding: 20px; margin: 0; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        h1 { margin-top: 0; color: #111827; border-bottom: 2px solid #e5e7eb; padding-bottom: 15px; }
        .btn { display: inline-block; padding: 10px 20px; background: #2563eb; color: white; text-decoration: none; border-radius: 5px; cursor: pointer; border: none; font-size: 16px; font-weight: bold; }
        .btn:hover { background: #1d4ed8; }
        .btn:disabled { background: #9ca3af; cursor: not-allowed; }
        .btn-refresh { background: #4b5563; }
        .btn-download { background: #059669; font-size: 14px; padding: 5px 10px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #e5e7eb; }
        th { background: #f9fafb; font-weight: 600; color: #374151; }
        tr:hover { background: #f9fafb; }
        
        .status-box { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 15px; border-radius: 6px; margin-bottom: 20px; }
        .log-box { background: #1f2937; color: #10b981; padding: 15px; border-radius: 6px; font-family: monospace; height: 150px; overflow-y: auto; margin-bottom: 20px; display: none; }
        .log-line { margin: 5px 0; border-bottom: 1px solid #374151; }
        .error { color: #feecDC; background: #b91c1c; }
    </style>
</head>
<body>

<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h1>Ferramenta de Backup</h1>
        <a href="admin.php" style="color:#6b7280; text-decoration:none;">&larr; Voltar ao Painel</a>
    </div>

    <div class="status-box">
        <strong>Status do Sistema:</strong> 
        PHP v<?php echo phpversion(); ?> | 
        ZipArchive: <?php echo class_exists('ZipArchive') ? '✅ Ativo' : '❌ Inativo'; ?> |
        Pasta: <?php echo is_writable(__DIR__ . '/backups') ? '✅ Gravável' : '❌ Sem permissão'; ?>
    </div>

    <div id="console" class="log-box"></div>

    <div style="margin-bottom: 20px; display: flex; gap: 10px;">
        <button id="btnCreate" class="btn" onclick="createBackup()">Criar Backup Completo</button>
        <button class="btn btn-refresh" onclick="loadBackups()">Atualizar Lista</button>
    </div>

    <table id="backupTable">
        <thead>
            <tr>
                <th>Arquivo</th>
                <th>Data</th>
                <th>Tamanho</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="4">Carregando...</td></tr>
        </tbody>
    </table>
</div>

<script>
    const consoleDiv = document.getElementById('console');
    
    function log(msg, isError = false) {
        consoleDiv.style.display = 'block';
        const line = document.createElement('div');
        line.className = 'log-line';
        line.style.color = isError ? '#f87171' : '#34d399';
        line.innerText = `[${new Date().toLocaleTimeString()}] ${msg}`;
        consoleDiv.appendChild(line);
        consoleDiv.scrollTop = consoleDiv.scrollHeight;
    }

    async function loadBackups() {
        try {
            const res = await fetch('api_backup.php?action=list');
            const json = await res.json();
            
            const tbody = document.querySelector('#backupTable tbody');
            tbody.innerHTML = '';
            
            if (!json.success || !json.data || json.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center">Nenhum backup encontrado.</td></tr>';
                return;
            }
            
            json.data.forEach(bkp => {
                tbody.innerHTML += `
                    <tr>
                        <td><strong>${bkp.file}</strong></td>
                        <td>${bkp.date}</td>
                        <td>${bkp.size}</td>
                        <td>
                            <a href="api_backup.php?action=download&file=${bkp.file}" class="btn btn-download" target="_blank">Download</a>
                        </td>
                    </tr>
                `;
            });
        } catch (e) {
            log('Erro ao carregar lista: ' + e.message, true);
        }
    }

    async function createBackup() {
        if (!confirm('Deseja iniciar o backup agora?')) return;
        
        const btn = document.getElementById('btnCreate');
        btn.disabled = true;
        btn.innerText = 'Criando... (Aguarde)';
        log('Iniciando backup... NÃO FECHE A PÁGINA!');
        
        try {
            const res = await fetch('api_backup.php?action=create', { method: 'POST' });
            const text = await res.text();
            
            try {
                const json = JSON.parse(text);
                if (json.success) {
                    log('✅ SUCESSO! Backup criado: ' + json.file);
                    alert('Backup criado com sucesso!');
                    loadBackups();
                } else {
                    log('❌ ERRO: ' + json.message, true);
                    alert('Erro: ' + json.message);
                }
            } catch (e) {
                log('❌ ERRO NA RESPOSTA: ' + text.substring(0, 100), true);
            }
        } catch (e) {
            log('❌ ERRO DE CONEXÃO: ' + e.message, true);
        }
        
        btn.disabled = false;
        btn.innerText = 'Criar Backup Completo';
    }

    // Iniciar
    loadBackups();
</script>

</body>
</html>

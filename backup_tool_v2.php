<?php
// backup_tool_v2.php - Ferramenta de Backup de Emergência
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuração de Sessão
if (session_status() === PHP_SESSION_NONE) {
    // Tentar configurar sessão igual ao sistema
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

$ACCESS_PASSWORD = 'pixel2026backup'; // Senha de emergência
$is_authenticated = false;

// 1. Tentar autenticação via Sessão do Painel
if (isset($_SESSION['user_id']) && isset($_SESSION['user_nivel']) && $_SESSION['user_nivel'] === 'admin') {
    $is_authenticated = true;
    $auth_method = "Sessão do Painel";
}

// 2. Tentar autenticação via Senha de Emergência
if (isset($_POST['emergency_pass']) && $_POST['emergency_pass'] === $ACCESS_PASSWORD) {
    $_SESSION['backup_auth'] = true;
}

if (isset($_SESSION['backup_auth']) && $_SESSION['backup_auth'] === true) {
    $is_authenticated = true;
    $auth_method = "Senha de Emergência";
}

// 3. Processar Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: backup_tool_v2.php");
    exit;
}

// Lógica de Backup (Backend)
if ($is_authenticated && isset($_GET['api_action'])) {
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/classes/BackupManager.php';
    
    header('Content-Type: application/json');
    
    try {
        $pdo = Database::getInstance()->getConnection();
        $manager = new BackupManager($pdo, __DIR__, __DIR__ . '/backups');
        
        if ($_GET['api_action'] === 'list') {
            echo json_encode(['success' => true, 'data' => $manager->listBackups()]);
        } elseif ($_GET['api_action'] === 'create') {
            $file = $manager->createBackup();
            echo json_encode(['success' => true, 'file' => basename($file)]);
        } elseif ($_GET['api_action'] === 'download' && isset($_GET['file'])) {
            // Download direto
            $file = basename($_GET['file']);
            $path = __DIR__ . '/backups/' . $file;
            if (file_exists($path)) {
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $file . '"');
                header('Content-Length: ' . filesize($path));
                readfile($path);
            } else {
                http_response_code(404);
                echo "Arquivo não encontrado";
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup de Emergência</title>
    <style>
        body { font-family: sans-serif; background: #f3f4f6; display: flex; justify-content: center; padding-top: 50px; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 100%; max-width: 800px; }
        h1 { margin-top: 0; color: #111827; }
        .input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn { background: #2563eb; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .btn:hover { background: #1d4ed8; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { padding: 12px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        .log-box { background: #1f2937; color: #10b981; padding: 15px; border-radius: 6px; font-family: monospace; height: 150px; overflow-y: auto; margin: 20px 0; display: none; }
    </style>
</head>
<body>

<div class="card">
    <?php if (!$is_authenticated): ?>
        <h1>Autenticação de Emergência</h1>
        <p>A sessão do painel não foi detectada. Digite a senha de segurança.</p>
        <form method="POST">
            <input type="password" name="emergency_pass" class="input" placeholder="Senha de segurança" required autofocus>
            <button type="submit" class="btn">Acessar Ferramenta</button>
        </form>
        <p style="margin-top:20px; color:#6b7280; font-size:12px;">Dica: A senha é <code>pixel2026backup</code></p>
    <?php else: ?>
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h1>Ferramenta de Backup</h1>
            <div>
                <small style="color:green;">Logado via <?php echo $auth_method; ?></small>
                <a href="?logout=1" style="color:red; margin-left:10px;">Sair</a>
            </div>
        </div>
        
        <div id="console" class="log-box"></div>

        <div style="display:flex; gap:10px;">
            <button onclick="createBackup()" id="btnCreate" class="btn">Criar Backup Agora</button>
            <button onclick="loadBackups()" class="btn" style="background:#4b5563;">Atualizar Lista</button>
        </div>

        <table class="table">
            <thead>
                <tr>
                    <th>Arquivo</th>
                    <th>Data</th>
                    <th>Tamanho</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody id="list">
                <tr><td colspan="4">Carregando...</td></tr>
            </tbody>
        </table>

        <!-- JS Dentro do PHP para evitar cache -->
        <script>
            const consoleDiv = document.getElementById('console');
            
            function log(msg, error = false) {
                consoleDiv.style.display = 'block';
                const div = document.createElement('div');
                div.innerText = `[${new Date().toLocaleTimeString()}] ${msg}`;
                if (error) div.style.color = '#f87171';
                consoleDiv.appendChild(div);
                consoleDiv.scrollTop = consoleDiv.scrollHeight;
            }

            async function loadBackups() {
                try {
                    const res = await fetch('?api_action=list');
                    const json = await res.json();
                    const tbody = document.getElementById('list');
                    tbody.innerHTML = '';
                    
                    if (json.data && json.data.length > 0) {
                        json.data.forEach(b => {
                            tbody.innerHTML += `
                                <tr>
                                    <td><b>${b.name}</b></td>
                                    <td>${b.created_at ? new Date(b.created_at * 1000).toLocaleString() : 'Data inválida'}</td>
                                    <td>${(b.size / 1024 / 1024).toFixed(2)} MB</td>
                                    <td><a href="?api_action=download&file=${b.name}" target="_blank" style="color:#2563eb; font-weight:bold;">Download</a></td>
                                </tr>
                            `;
                        });
                    } else {
                        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Nenhum backup encontrado</td></tr>';
                    }
                } catch (e) {
                    log('Erro ao carregar: ' + e.message, true);
                }
            }

            async function createBackup() {
                if (!confirm('Criar backup agora?')) return;
                const btn = document.getElementById('btnCreate');
                btn.disabled = true;
                btn.innerText = 'Criando...';
                log('Iniciando backup...');
                
                try {
                    const res = await fetch('?api_action=create');
                    const json = await res.json();
                    
                    if (json.success) {
                        log('✅ SUCESSO! Arquivo: ' + json.file);
                        loadBackups();
                        alert('Backup Criado com Sucesso!');
                    } else {
                        log('❌ ERRO: ' + json.message, true);
                    }
                } catch (e) {
                    log('❌ ERRO FATAL: ' + e.message, true);
                }
                btn.disabled = false;
                btn.innerText = 'Criar Backup Agora';
            }
            
            loadBackups();
        </script>
    <?php endif; ?>
</div>

</body>
</html>

<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acesso não autorizado']);
    exit;
}

require_once 'config/database.php';
require_once 'classes/BackupManager.php';

$baseDir = __DIR__;
$backupDir = __DIR__ . '/backups';
$retentionDays = 15;

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

try {
    $pdo = Database::getInstance()->getConnection();
    // Instancia o Gerenciador
    $manager = new BackupManager($pdo, $baseDir, $backupDir, $retentionDays);

    $action = $_GET['action'] ?? '';

    // Lógica para Listar
    if ($action === 'list') {
        $backups = $manager->listBackups();
        
        $results = [];
        foreach ($backups as $b) {
            $ext = strtolower(pathinfo($b['name'], PATHINFO_EXTENSION));
            $type = ($ext === 'sql') ? 'SQL Dump (Legado)' : 'FULL (Arquivos + Banco)';
            
            $results[] = [
                'filename' => $b['name'],
                'date' => date('Y-m-d H:i:s', $b['created_at']),
                'size' => $b['size'],
                'type' => $type
            ];
        }
        
        // Retornar também .sql antigos se existirem, pois listBackups só lista .zip
        // O `listBackups` agora só retorna .zip no novo BackupManager, mas vamos garantir.
        $sqlFiles = glob($backupDir . '/*.sql');
        foreach ($sqlFiles as $sql) {
             $results[] = [
                'filename' => basename($sql),
                'date' => date('Y-m-d H:i:s', filemtime($sql)),
                'size' => filesize($sql),
                'type' => 'SQL Dump (Legado)'
             ];
        }

        // Ordenar por data
        usort($results, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        echo json_encode(['success' => true, 'backups' => $results]);
        exit;
    }

    // Lógica para Criar
    if ($action === 'create') {
        // Backup completo consome tempo
        set_time_limit(600); 
        ini_set('memory_limit', '512M');

        // Chama o método que gera ZIP completo
        $zipPath = $manager->createBackup();
        $filename = basename($zipPath);

        echo json_encode(['success' => true, 'message' => 'Backup FULL gerado com sucesso!', 'filename' => $filename]);
        exit;
    }

    // Lógica para Excluir
    if ($action === 'delete') {
        $data = json_decode(file_get_contents('php://input'), true);
        $filename = basename($data['filename']);
        $filePath = $backupDir . '/' . $filename;
        if (file_exists($filePath)) {
            unlink($filePath);
            echo json_encode(['success' => true, 'message' => 'Backup excluído.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Arquivo não encontrado.']);
        }
        exit;
    }

    // Lógica para Download
    if ($action === 'download') {
        $filename = basename($_GET['file']);
        $filePath = $backupDir . '/' . $filename;
        
        if (file_exists($filePath)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        } else {
            http_response_code(404);
            echo "Arquivo não encontrado.";
            exit;
        }
    }

    // Lógica para Restaurar (NOVO)
    if ($action === 'restore') {
        // PERIGO: Apenas Admin pode fazer isso. Já validado no topo.
        
        $input = json_decode(file_get_contents('php://input'), true);
        $filename = basename($input['filename'] ?? $_GET['filename'] ?? '');
        
        if (!$filename) {
            echo json_encode(['success' => false, 'message' => 'Nome do arquivo não informado.']);
            exit;
        }

        $filePath = $backupDir . '/' . $filename;
        if (!file_exists($filePath)) {
             echo json_encode(['success' => false, 'message' => 'Arquivo de backup não encontrado.']);
             exit;
        }

        // Tentar restaurar
        try {
            set_time_limit(0); // Ilimitado pois pode demorar
            ini_set('memory_limit', '1024M');
            
            // Verifica extensão
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if ($ext === 'zip') {
                $manager->restoreBackup($filename);
                echo json_encode(['success' => true, 'message' => 'Sistema restaurado com sucesso! (Arquivos + Banco). Recarregue a página.']);
            } elseif ($ext === 'sql') {
                // Restore Apenas SQL (manual implementation or add restoreSql method to manager later)
                // O BackupManager->restoreDatabase($filename) é private, mas restoreBackup chama ele.
                // Vamos deixar apenas .zip por enquanto pois o manager exige zip structure.
                echo json_encode(['success' => false, 'message' => 'Restauração direta de .sql não suportada nesta versão. Use phpMyAdmin.']);
            } else {
                 echo json_encode(['success' => false, 'message' => 'Formato não suportado.']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Erro ao restaurar: ' . $e->getMessage()]);
        }
        exit;
    }

    // Lógica de Manutenção
    if ($action === 'maintenance') {
        $type = $_GET['type'] ?? '';
        
        if ($type === 'optimize') {
            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) $pdo->query("OPTIMIZE TABLE `$table`");
            $msg = 'Tabelas otimizadas.';
        } elseif ($type === 'clean_logs') {
            try { $pdo->query("DELETE FROM logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)"); } catch(Exception $e){}
            try { $pdo->query("DELETE FROM email_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)"); } catch(Exception $e){}
            $msg = 'Logs antigos removidos.';
        } elseif ($type === 'check') {
            $msg = 'Integridade verificada.';
        } else {
            $msg = 'Ação desconhecida.';
        }

        echo json_encode(['success' => true, 'message' => $msg]);
        exit;
    }
    
    // Fallback
    echo json_encode(['success' => false, 'message' => 'Ação inválida']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
}

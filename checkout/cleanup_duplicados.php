<?php
/**
 * Script de limpeza de clientes duplicados
 * Remove duplicados pelo email, mantendo o registro mais antigo (menor ID)
 * Remove também no Asaas via API
 * 
 * ATENÇÃO: Apague este arquivo do servidor após usar!
 */

// Segurança mínima - chave de execução
define('CLEANUP_KEY', 'pixel3xcleanup2026');
if (($_GET['key'] ?? '') !== CLEANUP_KEY) {
    die('<h2>Acesso negado. Informe ?key=pixel3xcleanup2026</h2>');
}

header('Content-Type: text/html; charset=UTF-8');
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AsaasAPI.php';

$pdo = Database::getInstance()->getConnection();
$asaas = new AsaasAPI();

$dryRun = isset($_GET['dry']) && $_GET['dry'] === '1';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>";
echo "<title>Limpeza Duplicados</title>";
echo "<style>
    body { font-family: monospace; background: #0f172a; color: #e2e8f0; padding: 24px; }
    h1 { color: #818cf8; }
    h2 { color: #94a3b8; margin-top: 28px; }
    .ok   { color: #34d399; }
    .err  { color: #f87171; }
    .warn { color: #fbbf24; }
    .info { color: #60a5fa; }
    pre   { background: #1e293b; border-left: 4px solid #6366f1; padding: 12px; margin: 8px 0; border-radius: 6px; white-space: pre-wrap; }
    .badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
    .badge-dry { background: #fbbf24; color: #000; }
    .badge-live { background: #ef4444; color: #fff; }
    table { border-collapse: collapse; width: 100%; margin: 12px 0; }
    th, td { border: 1px solid #334155; padding: 8px 12px; text-align: left; font-size: 13px; }
    th { background: #1e293b; color: #94a3b8; }
    tr:hover td { background: #1e293b; }
</style></head><body>";

echo "<h1>🧹 Limpeza de Clientes Duplicados</h1>";
if ($dryRun) {
    echo "<p><span class='badge badge-dry'>DRY RUN – Nenhuma alteração será feita</span> <a href='?key=" . CLEANUP_KEY . "' style='color:#f87171;margin-left:16px'>→ Executar de verdade</a></p>";
} else {
    echo "<p><span class='badge badge-live'>MODO LIVE – Alterações REAIS</span> <a href='?key=" . CLEANUP_KEY . "&dry=1' style='color:#fbbf24;margin-left:16px'>→ Rodar Dry Run primeiro</a></p>";
}

$log = [];

function L($msg, $type = 'info') {
    global $log;
    $cls = ['info'=>'info','ok'=>'ok','err'=>'err','warn'=>'warn'][$type] ?? 'info';
    echo "<p class='$cls'>$msg</p>\n";
    $log[] = strip_tags($msg);
    flush();
    ob_flush();
}

// ========== 1. IDENTIFICAR DUPLICADOS ==========
echo "<h2>1. Identificando duplicados</h2>";

$stmt = $pdo->query("
    SELECT email, COUNT(*) as cnt, GROUP_CONCAT(id ORDER BY id ASC) as ids
    FROM clients
    WHERE deleted_at IS NULL
    GROUP BY email
    HAVING COUNT(*) > 1
");
$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($groups)) {
    L("✓ Nenhum cliente duplicado encontrado!", 'ok');
    echo "</body></html>";
    exit;
}

L("Encontrados " . count($groups) . " grupos com duplicados:", 'warn');

foreach ($groups as $g) {
    $ids = explode(',', $g['ids']);
    L("  📧 <b>{$g['email']}</b> → {$g['cnt']} registros | IDs: " . implode(', ', $ids));
}

// ========== 2. PROCESSAR CADA GRUPO ==========
echo "<h2>2. Processando remoções</h2>";

$totalRemoved = 0;
$totalAsaasRemoved = 0;

foreach ($groups as $group) {
    $email = $group['email'];
    $allIds = array_map('intval', explode(',', $group['ids']));
    $keepId = $allIds[0]; // manter o mais antigo
    $removeIds = array_slice($allIds, 1); // remover os mais novos

    // Buscar dados do cliente a manter
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$keepId]);
    $keepClient = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "<pre>";
    echo "📧 E-mail: <span class='info'>$email</span>\n";
    echo "✅ Mantendo: ID <b>$keepId</b> (Asaas: " . ($keepClient['asaas_customer_id'] ?? 'sem ID') . ")\n";
    echo "🗑️  Removendo: IDs " . implode(', ', $removeIds);
    echo "</pre>";

    foreach ($removeIds as $removeId) {
        // Buscar dados do duplicado
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$removeId]);
        $removeClient = $stmt->fetch(PDO::FETCH_ASSOC);

        $asaasId = $removeClient['asaas_customer_id'] ?? null;

        // --- Asaas: remover cliente duplicado ---
        if ($asaasId) {
            L("  🔗 Asaas: removendo customer <b>$asaasId</b> (cliente ID $removeId)...");
            if (!$dryRun) {
                try {
                    // Asaas: GET para verificar se existe
                    $check = $asaas->request_public('GET', '/customers/' . $asaasId);
                    if (!isset($check['id'])) {
                        L("    ⚠️ Customer $asaasId não encontrado no Asaas", 'warn');
                    } else {
                        // Deletar no Asaas
                        $del = $asaas->request_public('DELETE', '/customers/' . $asaasId);
                        if (isset($del['deleted']) && $del['deleted']) {
                            L("    ✓ Removido do Asaas: $asaasId", 'ok');
                            $totalAsaasRemoved++;
                        } else {
                            L("    ⚠️ Asaas retornou: " . json_encode($del), 'warn');
                        }
                    }
                } catch (Exception $e) {
                    L("    ✗ Erro Asaas: " . $e->getMessage(), 'err');
                }
            } else {
                L("    [DRY] Removeria Asaas customer: $asaasId", 'warn');
            }
        } else {
            L("  ℹ️ Cliente ID $removeId não tem Asaas ID (sem ação no Asaas)", 'info');
        }

        if (!$dryRun) {
            // Remover projetos do duplicado
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE client_id = ?");
            $stmt->execute([$removeId]);
            $projectCount = $stmt->fetchColumn();

            if ($projectCount > 0) {
                L("  🗂️  Apagando $projectCount projeto(s) do cliente duplicado $removeId...", 'warn');
                $pdo->prepare("DELETE FROM projects WHERE client_id = ?")->execute([$removeId]);
            }

            // Remover checkout_sessions vinculadas ao client
            try {
                $pdo->prepare("DELETE FROM checkout_sessions WHERE client_data LIKE ?")->execute(["%$email%"]);
            } catch (Exception $e) {}

            // Remover usuário vinculado
            $userId = $removeClient['user_id'] ?? null;
            if ($userId) {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
                L("  👤 Usuário ID $userId removido", 'ok');
            }

            // Remover cliente
            $pdo->prepare("DELETE FROM clients WHERE id = ?")->execute([$removeId]);
            L("  ✓ Cliente ID $removeId removido do CRM", 'ok');
            $totalRemoved++;
        } else {
            L("  [DRY] Removeria cliente ID $removeId e user_id " . ($removeClient['user_id'] ?? 'N/A'), 'warn');
        }
    }
}

// ========== 3. RESULTADO FINAL ==========
echo "<h2>3. Resultado</h2>";

if ($dryRun) {
    L("🔍 DRY RUN concluído — nenhuma alteração foi feita.", 'warn');
    L("📋 " . count($groups) . " grupos com duplicados foram identificados.", 'info');
    L("→ Acesse sem &dry=1 para executar de verdade.", 'info');
} else {
    L("✅ Removidos $totalRemoved registros duplicados do CRM.", 'ok');
    L("✅ Removidos $totalAsaasRemoved clientes duplicados do Asaas.", 'ok');

    // Verificar estado final
    $stmt = $pdo->query("SELECT id, name, email, asaas_customer_id FROM clients WHERE email = 'adrianabelioficial@gmail.com' AND deleted_at IS NULL");
    $remaining = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h2>4. Estado final</h2>";
    echo "<table><tr><th>ID</th><th>Nome</th><th>E-mail</th><th>Asaas ID</th></tr>";
    foreach ($remaining as $r) {
        echo "<tr><td>{$r['id']}</td><td>{$r['name']}</td><td>{$r['email']}</td><td>" . ($r['asaas_customer_id'] ?? '<span style="color:#f87171">Sem ID</span>') . "</td></tr>";
    }
    echo "</table>";
    L("🗑️ LEMBRE-SE: Apague este arquivo do servidor! (cleanup_duplicados.php)", 'warn');
}

echo "</body></html>";
?>

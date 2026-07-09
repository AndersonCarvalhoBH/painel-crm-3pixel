<?php
/**
 * Migration: normaliza lifecycle_status vazio/nulo para PLANNED
 * E corrige projetos com valores em português antigo
 * 
 * Acesse: /fix_lifecycle.php?key=pixel3fix2026
 * APAGUE APÓS USAR
 */

if (($_GET['key'] ?? '') !== 'pixel3fix2026') die('Acesso negado. Use ?key=pixel3fix2026');

require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();
header('Content-Type: text/plain; charset=UTF-8');

$updates = [
    // Vazio/nulo → PLANNED
    ["UPDATE projects SET lifecycle_status = 'PLANNED' WHERE (lifecycle_status IS NULL OR lifecycle_status = '') AND deleted_at IS NULL", "Vazio/null → PLANNED"],
    // Valores em português antigo
    ["UPDATE projects SET lifecycle_status = 'IN_PROGRESS'      WHERE lifecycle_status IN ('Em andamento','in_progress','IN PROGRESS') AND deleted_at IS NULL",     "Em andamento → IN_PROGRESS"],
    ["UPDATE projects SET lifecycle_status = 'PENDING_APPROVAL' WHERE lifecycle_status IN ('Em aprovação','Em aprovacao','PENDING APPROVAL') AND deleted_at IS NULL", "Em aprovação → PENDING_APPROVAL"],
    ["UPDATE projects SET lifecycle_status = 'COMPLETED'        WHERE lifecycle_status IN ('Concluido','Concluído','completed') AND deleted_at IS NULL",               "Concluido → COMPLETED"],
    ["UPDATE projects SET lifecycle_status = 'ON_HOLD'          WHERE lifecycle_status IN ('Pausado','on_hold','ON HOLD') AND deleted_at IS NULL",                    "Pausado → ON_HOLD"],
    ["UPDATE projects SET lifecycle_status = 'CANCELED'         WHERE lifecycle_status IN ('Cancelado','canceled','cancelled','CANCELLED') AND deleted_at IS NULL",   "Cancelado → CANCELED"],
    ["UPDATE projects SET lifecycle_status = 'PLANNED'          WHERE lifecycle_status IN ('Planejado','planned') AND deleted_at IS NULL",                           "Planejado → PLANNED"],
];

echo "=== Fix lifecycle_status ===\n\n";
$total = 0;
foreach ($updates as [$sql, $label]) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $affected = $stmt->rowCount();
    $total += $affected;
    if ($affected > 0) {
        echo "✓ [$label] → $affected linha(s) corrigida(s)\n";
    } else {
        echo "- [$label] → nenhuma linha afetada\n";
    }
}

echo "\n=== Total: $total linha(s) atualizada(s) ===\n\n";

// Mostrar estado final
echo "Estado atual dos lifecycle_status:\n";
$rows = $pdo->query("SELECT lifecycle_status, COUNT(*) as total FROM projects WHERE deleted_at IS NULL GROUP BY lifecycle_status ORDER BY total DESC")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo sprintf("  %-25s => %d projetos\n", '"' . ($r['lifecycle_status'] ?? '') . '"', $r['total']);
}
echo "\nAPAGUE este arquivo do servidor!\n";
?>

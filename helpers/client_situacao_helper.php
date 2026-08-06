<?php
/**
 * Deriva a "situação" (nomenclatura de negócio) de um cliente combinando:
 *   - clients.status (active/inactive/suspended/overdue) — cobrança/hospedagem
 *   - o status da assinatura de manutenção mais recente (subscriptions.status)
 *
 * Prioridade (do mais urgente para o mais neutro):
 *   1. Suspenso             -> clients.status = 'suspended'
 *                              (automático via cron_suspension.php, fatura vencida há 5+ dias)
 *   2. Inadimplente         -> clients.status = 'overdue'
 *                              (automático via webhook_asaas.php::processarPagamentoVencido)
 *   3. Assinatura Cancelada -> já teve assinatura, mas a mais recente não está ativa
 *   4. Assinatura Ativa     -> assinatura mais recente com status = 'active'
 *   5. Avulso               -> nunca teve nenhuma assinatura de manutenção (serviço pontual)
 *
 * Mantenha esta lógica em sincronia com o CASE SQL equivalente em
 * classes/Reports/ClientesReportBuilder.php (a consulta em lote usa SQL puro
 * por performance, esta função é usada onde os dados já estão em PHP).
 *
 * @param string|null $clientStatus           valor bruto de clients.status
 * @param string|null $latestSubscriptionStatus status da assinatura mais recente do cliente (ou null se nunca teve nenhuma)
 * @return array{key:string,label:string,color:string}
 */
function resolveClientSituacao(?string $clientStatus, ?string $latestSubscriptionStatus): array {
    $status = strtolower((string) $clientStatus);
    $subStatus = $latestSubscriptionStatus !== null ? strtolower($latestSubscriptionStatus) : null;

    if ($status === 'suspended') {
        return ['key' => 'suspended', 'label' => 'Suspenso', 'color' => 'orange'];
    }
    if ($status === 'overdue') {
        return ['key' => 'overdue', 'label' => 'Inadimplente', 'color' => 'red'];
    }
    if ($subStatus === 'active') {
        return ['key' => 'subscription_active', 'label' => 'Assinatura Ativa', 'color' => 'emerald'];
    }
    if ($subStatus !== null) {
        return ['key' => 'subscription_cancelled', 'label' => 'Assinatura Cancelada', 'color' => 'gray'];
    }
    return ['key' => 'avulso', 'label' => 'Avulso', 'color' => 'blue'];
}

/**
 * Busca em lote o status da assinatura mais recente de cada cliente.
 * Retorna um mapa [client_id => status] pronto para alimentar resolveClientSituacao().
 */
function fetchLatestSubscriptionStatusByClient(PDO $pdo): array {
    $map = [];
    try {
        $stmt = $pdo->query("
            SELECT s1.client_id, s1.status
            FROM subscriptions s1
            INNER JOIN (
                SELECT client_id, MAX(id) AS max_id
                FROM subscriptions
                GROUP BY client_id
            ) latest ON latest.client_id = s1.client_id AND latest.max_id = s1.id
        ");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(int) $row['client_id']] = $row['status'];
        }
    } catch (Throwable $e) {
        // Tabela subscriptions pode não existir em ambientes antigos — degrada para "sem assinatura".
    }
    return $map;
}

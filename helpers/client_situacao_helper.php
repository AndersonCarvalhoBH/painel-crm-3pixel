<?php
/**
 * Deriva a "situação" (nomenclatura de negócio) de um cliente combinando:
 *   - clients.status (active/inactive/suspended/overdue) — cobrança/hospedagem
 *   - clients.current_subscription_value — soma ao vivo do valor mensal dos projetos
 *     ativos do cliente, recalculada pelo BillingManager::recalculateClientSubscription()
 *     toda vez que um projeto é criado, tem o plano alterado ou é cancelado
 *     (ver "Cliente Master -> Múltiplos Projetos -> 1 Assinatura Asaas" em
 *     database/create_projects_architecture.sql). É a fonte de verdade de
 *     "esse cliente paga uma assinatura de manutenção hoje" — não a tabela
 *     avulsa `subscriptions`, que fica desatualizada em relação a isso.
 *   - histórico em billing_logs (old_value > 0) — indica que o cliente já
 *     pagou uma assinatura no passado, mesmo que hoje o valor esteja zerado.
 *
 * Prioridade (do mais urgente para o mais neutro):
 *   1. Suspenso             -> clients.status = 'suspended'
 *                              (automático via cron_suspension.php, fatura vencida há 5+ dias)
 *   2. Inadimplente         -> clients.status = 'overdue'
 *                              (automático via webhook_asaas.php::processarPagamentoVencido)
 *   3. Assinatura Ativa     -> current_subscription_value > 0 (tem projeto(s) ativo(s) com plano/cobrança)
 *   4. Assinatura Cancelada -> valor atual é zero, mas já teve valor > 0 no histórico (billing_logs)
 *   5. Avulso               -> nunca teve nenhum valor de assinatura (só serviços pontuais)
 *
 * Mantenha esta lógica em sincronia com o CASE SQL equivalente em
 * classes/Reports/ClientesReportBuilder.php (a consulta em lote usa SQL puro
 * por performance, esta função é usada onde os dados já estão em PHP).
 *
 * @param string|null $clientStatus              valor bruto de clients.status
 * @param float|null  $currentSubscriptionValue   clients.current_subscription_value
 * @param bool        $hadBillingHistory          true se já existiu um valor > 0 no passado (billing_logs)
 * @return array{key:string,label:string,color:string}
 */
function resolveClientSituacao(?string $clientStatus, $currentSubscriptionValue, bool $hadBillingHistory): array {
    $status = strtolower((string) $clientStatus);
    $value = (float) ($currentSubscriptionValue ?? 0);

    if ($status === 'suspended') {
        return ['key' => 'suspended', 'label' => 'Suspenso', 'color' => 'orange'];
    }
    if ($status === 'overdue') {
        return ['key' => 'overdue', 'label' => 'Inadimplente', 'color' => 'red'];
    }
    if ($value > 0) {
        return ['key' => 'subscription_active', 'label' => 'Assinatura Ativa', 'color' => 'emerald'];
    }
    if ($hadBillingHistory) {
        return ['key' => 'subscription_cancelled', 'label' => 'Assinatura Cancelada', 'color' => 'gray'];
    }
    return ['key' => 'avulso', 'label' => 'Avulso', 'color' => 'blue'];
}

/**
 * Busca em lote os ids de clientes que já tiveram um valor de assinatura > 0
 * no histórico de billing_logs — usado para distinguir "Assinatura Cancelada"
 * de "Avulso" quando current_subscription_value está zerado hoje.
 * Retorna um mapa [client_id => true] pronto para consultar com isset().
 */
function fetchClientsWithBillingHistory(PDO $pdo): array {
    $map = [];
    try {
        $stmt = $pdo->query("
            SELECT DISTINCT client_id
            FROM billing_logs
            WHERE old_value > 0
        ");
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $clientId) {
            $map[(int) $clientId] = true;
        }
    } catch (Throwable $e) {
        // Tabela billing_logs pode não existir em ambientes antigos — degrada para "sem histórico".
    }
    return $map;
}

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
 *   - histórico de billing (project_billing.mode) — indica que algum projeto do
 *     cliente já foi configurado com plano/cobrança recorrente (mode PLAN ou
 *     MANUAL) em algum momento, mesmo que hoje esteja cancelado/suspenso e
 *     contribua R$0 para o total. NÃO usamos billing_logs pra isso: suspensão
 *     automática (cron_suspension.php -> BillingManager::suspendClientProjects())
 *     zera o projeto sem nunca gravar um log, então old_value>0 no billing_logs
 *     não é confiável pra detectar "já teve assinatura".
 *
 * Prioridade (do mais urgente para o mais neutro):
 *   1. Suspenso             -> clients.status = 'suspended'
 *                              (automático via cron_suspension.php, fatura vencida há 5+ dias)
 *   2. Inadimplente         -> clients.status = 'overdue'
 *                              (automático via webhook_asaas.php::processarPagamentoVencido)
 *   3. Assinatura Ativa     -> current_subscription_value > 0 (tem projeto(s) ativo(s) com plano/cobrança)
 *   4. Assinatura Cancelada -> valor atual é zero, mas algum projeto já teve mode PLAN/MANUAL
 *   5. Avulso               -> nenhum projeto jamais teve plano/cobrança recorrente configurada
 *
 * Mantenha esta lógica em sincronia com o CASE SQL equivalente em
 * classes/Reports/ClientesReportBuilder.php (a consulta em lote usa SQL puro
 * por performance, esta função é usada onde os dados já estão em PHP).
 *
 * @param string|null $clientStatus              valor bruto de clients.status
 * @param float|null  $currentSubscriptionValue   clients.current_subscription_value
 * @param bool        $hadBillingHistory          true se algum projeto do cliente já teve mode PLAN/MANUAL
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
 * Busca em lote os ids de clientes que têm (ou já tiveram) algum projeto com
 * cobrança recorrente real: mode = 'PLAN'/'MANUAL' na configuração de billing
 * mais recente do projeto, OU nenhuma linha em project_billing (o projeto usa
 * o plan_id padrão dele, que por convenção do sistema conta como PLAN —
 * ver api_projects.php: "$mode = $row['billing_mode_db'] ?? 'PLAN';").
 * Só NÃO conta quando o projeto foi explicitamente marcado mode='NONE'
 * (avulso, via "Sem Plano" ou "Sem cobrança").
 * Retorna um mapa [client_id => true] pronto para consultar com isset().
 */
function fetchClientsWithBillingHistory(PDO $pdo): array {
    $map = [];
    try {
        $stmt = $pdo->query("
            SELECT DISTINCT p.client_id
            FROM projects p
            LEFT JOIN (
                SELECT project_id, MAX(id) AS max_id FROM project_billing GROUP BY project_id
            ) pbx ON pbx.project_id = p.id
            LEFT JOIN project_billing pb ON pb.id = pbx.max_id
            WHERE pb.id IS NULL OR pb.mode IN ('PLAN', 'MANUAL')
        ");
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $clientId) {
            $map[(int) $clientId] = true;
        }
    } catch (Throwable $e) {
        // Tabela project_billing pode não existir em ambientes antigos — degrada para "sem histórico".
    }
    return $map;
}

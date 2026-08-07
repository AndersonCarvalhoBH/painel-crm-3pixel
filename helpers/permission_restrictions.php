<?php
/**
 * Permissões de RESTRIÇÃO — complementam config/permissions.php (que fica em
 * config/, protegido pelo bloqueio de deploy de tools/deploy_files.php, então
 * qualquer coisa nova de permissão que precise de deploy frequente vive aqui).
 *
 * Polaridade invertida em relação a userHasPermission(): aqui, checkbox
 * MARCADO = mais restrito. Isso é proposital — como nenhum Tipo de Usuário
 * existente tem essas chaves em permissions_json hoje, o comportamento padrão
 * (chave ausente) continua sendo o de sempre (ninguém perde acesso que já
 * tinha ao ligar esta feature). Só fica mais restrito quem o admin marcar
 * explicitamente na tela de Usuários > Tipos de Usuário.
 *
 * Requer que config/database.php e config/permissions.php (getUserAccess())
 * já tenham sido incluídos antes.
 */

function getUserRestrictions() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        return ['full_admin' => false, 'permissions' => []];
    }
    static $cache = null;
    if ($cache === null) {
        try {
            $pdo = Database::getInstance()->getConnection();
            $access = getUserAccess($pdo, $_SESSION['user_id']);
            $cache = [
                'full_admin' => empty($access['user_type_id']) || ($access['slug'] ?? '') === 'admin',
                'permissions' => $access['permissions'] ?? []
            ];
        } catch (Throwable $e) {
            // Falha ao consultar: nao restringe (mesmo comportamento de antes desta feature existir).
            $cache = ['full_admin' => true, 'permissions' => []];
        }
    }
    return $cache;
}

/**
 * true = este usuário NÃO deve ver valores financeiros de clientes (assinatura,
 * valor de projeto, faturas, etc.) em nenhuma tela ou resposta de API.
 * Administrador total (sem Tipo de Usuário restrito) nunca é afetado.
 */
function userMustHideClientValues() {
    $access = getUserRestrictions();
    if ($access['full_admin']) {
        return false;
    }
    return in_array('clientes_ocultar_valores', $access['permissions'], true);
}

/**
 * true = este usuário só deve ver os clientes/projetos em que está alocado
 * (tabela project_members), não a base inteira. Administrador total nunca é afetado.
 */
function userMustScopeToAllocatedProjects() {
    $access = getUserRestrictions();
    if ($access['full_admin']) {
        return false;
    }
    return in_array('clientes_apenas_alocados', $access['permissions'], true);
}

/**
 * true = este usuário não deve ver "Briefing Templates" nem "Documentos"
 * dentro do menu Clientes. Administrador total nunca é afetado.
 */
function userMustHideBriefingDocumentos() {
    $access = getUserRestrictions();
    if ($access['full_admin']) {
        return false;
    }
    return in_array('clientes_ocultar_briefing_documentos', $access['permissions'], true);
}

/**
 * true = este usuário só deve ver chamados dos projetos em que está alocado
 * (tabela project_members), não a base inteira. Administrador total nunca é afetado.
 */
function userMustScopeChamadosToAllocated() {
    $access = getUserRestrictions();
    if ($access['full_admin']) {
        return false;
    }
    return in_array('chamados_apenas_alocados', $access['permissions'], true);
}

/**
 * Checagem genérica de restrição "ocultar item de submenu" — pros submenus
 * que não precisam de uma função própria nomeada, só de uma chave de
 * restrição dentro do módulo pai (ver checkboxes com ⚠ em usuarios.php).
 * Administrador total nunca é afetado.
 */
function userMustHideSubmenuItem($restrictionKey) {
    $access = getUserRestrictions();
    if ($access['full_admin']) {
        return false;
    }
    return in_array($restrictionKey, $access['permissions'], true);
}

/**
 * IDs dos projetos em que o usuário logado está alocado (project_members).
 * Usar só quando userMustScopeToAllocatedProjects() for true.
 */
function getAllocatedProjectIds(PDO $pdo, $userId) {
    try {
        $stmt = $pdo->prepare("SELECT project_id FROM project_members WHERE user_id = ?");
        $stmt->execute([$userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * IDs dos clientes que têm ao menos um projeto em que o usuário logado está
 * alocado. Usar só quando userMustScopeToAllocatedProjects() for true.
 */
function getAllocatedClientIds(PDO $pdo, $userId) {
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT p.client_id
            FROM project_members pm
            INNER JOIN projects p ON p.id = pm.project_id
            WHERE pm.user_id = ?
        ");
        $stmt->execute([$userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * IDs dos usuários internos (role='admin', ativos) que devem receber
 * notificações financeiras (pagamento recebido, nova assinatura, etc.) — ou
 * seja, TODOS exceto quem tem 'clientes_ocultar_valores' marcado no Tipo de
 * Usuário. Diferente de getUserRestrictions()/userMustHideClientValues(),
 * não depende de sessão (usada em webhook_asaas.php, que roda sem usuário
 * logado — o Asaas chama direto), por isso recebe $pdo e olha o
 * permissions_json de cada usuário individualmente.
 */
function getFinancialNotificationRecipients(PDO $pdo) {
    try {
        $stmt = $pdo->query("
            SELECT u.id, u.user_type_id, t.slug, t.permissions_json
            FROM users u
            LEFT JOIN user_types t ON t.id = u.user_type_id
            WHERE u.role = 'admin' AND u.status = 'active'
        ");
        $ids = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $isFullAdmin = empty($row['user_type_id']) || ($row['slug'] ?? '') === 'admin';
            if ($isFullAdmin) {
                $ids[] = (int) $row['id'];
                continue;
            }
            $perms = !empty($row['permissions_json']) ? json_decode($row['permissions_json'], true) : [];
            if (!is_array($perms) || !in_array('clientes_ocultar_valores', $perms, true)) {
                $ids[] = (int) $row['id'];
            }
        }
        return $ids;
    } catch (Throwable $e) {
        // Falha ao checar restrição: mantém o comportamento de antes desta
        // feature existir (notifica todo mundo com role=admin) em vez de
        // silenciosamente não notificar ninguém.
        try {
            $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'");
            return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable $e2) {
            return [];
        }
    }
}

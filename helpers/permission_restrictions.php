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

<?php
// Componente de Sidebar Padrão - CRM 3 Pixel
// Este arquivo deve ser incluído em todas as páginas administrativas
// para padronizar o menu lateral

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!-- Sidebar -->
<aside id="sidebar" class="w-64 bg-white border-r border-gray-200 flex flex-col">
    <!-- Logo -->
    <div class="p-6 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-shield-alt text-white text-sm"></i>
                </div>
                <span class="logo-text sidebar-text text-lg font-semibold text-gray-900">HostManager</span>
            </div>
            <button onclick="toggleSidebar()" class="toggle-btn p-2 hover:bg-gray-100 rounded-lg transition">
                <i class="fas fa-chevron-left text-gray-600"></i>
            </button>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 p-4 space-y-1">
<?php if (userHasPermission('dashboard')): ?>
        <a href="admin.php" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="dashboard">
            <i class="fas fa-chart-line w-5"></i>
            <span class="sidebar-text">Dashboard</span>
        </a>
<?php endif; ?>
<?php if (userHasPermission('clientes')): ?>
        <div class="menu-group" data-menu-group="clientes">
            <button type="button" onclick="toggleMenuGroup('clientes')" class="menu-group-toggle flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm w-full">
                <i class="fas fa-users w-5"></i>
                <span class="sidebar-text flex-1 text-left">Clientes</span>
                <i class="fas fa-chevron-down menu-chevron text-xs sidebar-text"></i>
            </button>
            <div class="menu-group-children sidebar-text pl-11 mt-1 space-y-1">
                <a href="admin.php#clientes" class="menu-subitem flex items-center px-3 py-2 text-gray-700 rounded-lg text-sm font-medium" data-section="clientes">
                    Todos os clientes
                </a>
                <a href="admin.php#projetos" class="menu-subitem flex items-center px-3 py-2 text-gray-700 rounded-lg text-sm font-medium" data-section="projetos">
                    Projetos
                </a>
                <a href="admin.php#briefing-templates" class="menu-subitem flex items-center px-3 py-2 text-gray-700 rounded-lg text-sm font-medium" data-section="briefing-templates">
                    Templates Briefing
                </a>
            </div>
        </div>
<?php endif; ?>
<?php if (userHasPermission('tarefas')): ?>
        <a href="admin.php#tarefas" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="tarefas">
            <i class="fas fa-tasks w-5"></i>
            <span class="sidebar-text">Tarefas</span>
        </a>
<?php endif; ?>
        <a href="meetings.php" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="meetings">
            <i class="fas fa-video w-5 text-red-500"></i>
            <span class="sidebar-text">Reuniões</span>
        </a>
<?php if (userHasPermission('usuarios')): ?>
        <a href="admin.php#usuarios" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="usuarios">
            <i class="fas fa-users text-lg"></i>
            <span class="sidebar-text">Usuários</span>
        </a>
<?php endif; ?>

<?php if (userHasPermission('planos')): ?>
        <a href="admin.php#planos" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="planos">
            <i class="fas fa-credit-card w-5"></i>
            <span class="sidebar-text">Planos</span>
        </a>
<?php endif; ?>
<?php if (userHasPermission('hospedagem')): ?>
        <a href="admin.php#hospedagem" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="hospedagem">
            <i class="fas fa-server w-5"></i>
            <span class="sidebar-text">Hospedagem</span>
        </a>
<?php endif; ?>
<?php if (userHasPermission('financeiro')): ?>
        <a href="admin.php#financeiro" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="financeiro">
            <i class="fas fa-dollar-sign w-5"></i>
            <span class="sidebar-text">Financeiro</span>
        </a>
<?php endif; ?>
<?php if (userHasPermission('integracoes')): ?>
        <a href="admin.php#integracoes" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="integracoes">
            <i class="fas fa-sync-alt w-5"></i>
            <span class="sidebar-text">Integrações</span>
        </a>
<?php endif; ?>
<?php if (userHasPermission('backup')): ?>
        <a href="admin.php#backup" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="backup">
            <i class="fas fa-database w-5"></i>
            <span class="sidebar-text">Backup</span>
        </a>
<?php endif; ?>
<?php if (userHasPermission('logs')): ?>
        <a href="admin.php#logs" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="logs">
            <i class="fas fa-bell w-5"></i>
            <span class="sidebar-text">Logs / Eventos</span>
        </a>
<?php endif; ?>
<?php if (userHasPermission('emails')): ?>
        <a href="admin.php#emails" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="emails">
            <i class="fas fa-envelope w-5"></i>
            <span class="sidebar-text">E-mails</span>
        </a>
<?php endif; ?>
<?php if (userHasPermission('chamados')): ?>
        <a href="admin.php#chamados" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="chamados">
            <i class="fas fa-phone w-5"></i>
            <span class="sidebar-text">Chamados</span>
        </a>
<?php endif; ?>
        <a href="admin.php#relatorios" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="relatorios">
            <i class="fas fa-chart-bar w-5"></i>
            <span class="sidebar-text">Relatórios</span>
        </a>
<?php if (userHasPermission('configuracoes')): ?>
        <a href="admin.php#configuracoes" class="menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100" data-section="configuracoes">
            <i class="fas fa-cog w-5"></i>
            <span class="sidebar-text">Configurações</span>
        </a>
<?php endif; ?>
    </nav>

    <!-- User Profile -->
    <div class="p-4 border-t border-gray-200">
        <div class="flex items-center space-x-3 px-3 py-2">
            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                <span class="text-blue-600 font-semibold text-sm">
                    <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?>
                </span>
            </div>
            <div class="user-info flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 truncate"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></p>
                <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></p>
            </div>
            <a href="login.php?logout=1" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</aside>

<script>
// Função para toggle do sidebar
if (typeof toggleSidebar !== 'function') {
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('collapsed');
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
    }
}

// Função para toggle do menu group
if (typeof toggleMenuGroup !== 'function') {
    function toggleMenuGroup(groupName) {
        const group = document.querySelector(`[data-menu-group="${groupName}"]`);
        if (group) {
            group.classList.toggle('open');
        }
    }
}

// Restaurar estado do sidebar
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        sidebar.classList.add('collapsed');
    }
});
</script>

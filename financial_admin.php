<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

// Check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check permissions
if (!userHasPermission('financeiro')) {
    header('Location: admin.php');
    exit;
}

// Page settings
$pageTitle = 'Financeiro';
$activeMenu = 'financeiro';

include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Sections -->
<div id="section-financeiro" class="section-content">
    <?php include __DIR__ . '/load_section_financeiro.php'; ?>
</div>

<div id="section-criar-cobranca" class="section-content hidden">
    <?php include __DIR__ . '/load_section_criar_cobranca.php'; ?>
</div>

<div id="section-historico-cobrancas" class="section-content hidden">
    <?php include __DIR__ . '/load_section_historico_cobrancas.php'; ?>
</div>

<script>
    // Tab/Section Management
    window.loadSection = function(sectionName) {
        // Hide all sections
        document.querySelectorAll('.section-content').forEach(el => {
            el.classList.add('hidden');
        });

        // Show target section
        const target = document.getElementById('section-' + sectionName);
        if (target) {
            target.classList.remove('hidden');
            
            // Trigger specific load functions if they exist
            if (sectionName === 'financeiro' && typeof carregarFinanceiro === 'function') {
                carregarFinanceiro();
            }
            // historico-cobrancas script might not expose a global reload function but runs on include. 
            // If needed we can add one in the include file or here if we know it.
        } else {
            console.warn('Seção não encontrada:', sectionName);
            // Fallback: redirects to admin.php if it's a known admin section
            const adminSections = ['dashboard', 'clientes', 'projetos', 'tarefas', 'usuarios', 'planos', 'hospedagem', 'emails', 'chamados'];
            if (adminSections.includes(sectionName)) {
                window.location.href = 'admin.php#' + sectionName;
            }
        }
    };

    // Handle hash navigation
    window.addEventListener('load', function() {
        const hash = window.location.hash.substring(1);
        if (hash) {
            loadSection(hash);
        } else {
            // Default section
            loadSection('financeiro');
        }
    });
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

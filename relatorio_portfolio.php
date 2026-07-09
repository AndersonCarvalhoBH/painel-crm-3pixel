<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();

$activeMenu = 'projetos';
$pageTitle  = 'Portfólio de Projetos';

// Nome da empresa (fallback)
$companyNameReport = 'Pixel';
try {
    $s = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('company_name','company_logo')")->fetchAll(PDO::FETCH_KEY_PAIR);
    $companyNameReport = $s['company_name'] ?? $companyNameReport;
} catch (Exception $e) {}

// Buscar projetos
$projects = [];
try {
    $stmt = $pdo->query("
        SELECT
            p.id,
            p.name        AS project_name,
            c.name        AS client_name,
            c.asaas_subscription_id,
            p.domain,
            p.main_url,
            p.lifecycle_status,
            p.status,
            p.description,
            p.plan_id,
            p.start_date,
            p.due_date,
            p.created_at
        FROM projects p
        LEFT JOIN clients c ON c.id = p.client_id
        WHERE p.deleted_at IS NULL
        ORDER BY p.created_at DESC
    ");
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$totalProjects   = count($projects);
$completedCount  = count(array_filter($projects, fn($p) => strtoupper($p['lifecycle_status'] ?? '') === 'COMPLETED'));
$activeCount     = count(array_filter($projects, fn($p) => strtoupper($p['lifecycle_status'] ?? '') === 'IN_PROGRESS'));
$recurringCount  = count(array_filter($projects, fn($p) => (!empty($p['asaas_subscription_id']) && $p['status'] === 'active')));
$totalClients    = count(array_unique(array_filter(array_column($projects, 'client_name'))));
$generatedAt     = date('d/m/Y \à\s H:i');

include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- ======================== ESTILOS ESPECÍFICOS ======================== -->
<style>
    /* ---- Variáveis ---- */
    :root {
        --port-primary:   #6366f1;
        --port-primary-d: #4f46e5;
        --port-primary-l: #e0e7ff;
        --port-success:   #10b981;
        --port-warning:   #f59e0b;
        --port-danger:    #ef4444;
        --port-muted:     #64748b;
        --port-light:     #94a3b8;
        --port-border:    #e2e8f0;
    }

    /* ---- Page header ---- */
    .port-page-header {
        background: #fff;
        border-bottom: 1px solid var(--port-border);
        padding: 20px 32px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .port-page-header h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -.02em;
    }

    .port-page-header p {
        font-size: 13px;
        color: var(--port-muted);
        margin-top: 2px;
    }

    .port-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* ---- Botões ---- */
    .port-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 18px;
        border-radius: 9px;
        border: none;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        font-family: inherit;
        text-decoration: none;
        transition: all .2s;
    }

    .port-btn-outline {
        background: #fff;
        color: #374151;
        border: 1px solid var(--port-border);
    }

    .port-btn-outline:hover {
        border-color: var(--port-primary);
        color: var(--port-primary);
        background: var(--port-primary-l);
    }

    .port-btn-primary {
        background: linear-gradient(135deg, var(--port-primary), var(--port-primary-d));
        color: #fff;
        box-shadow: 0 4px 12px rgba(99,102,241,.3);
    }

    .port-btn-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(99,102,241,.4);
    }

    .port-btn-primary:disabled {
        opacity: .7;
        cursor: not-allowed;
        transform: none;
    }

    /* ---- Body da página ---- */
    .port-body {
        padding: 28px 32px 60px;
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    /* ---- Stat cards ---- */
    .port-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
    }

    @media (max-width: 900px) { .port-stats { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 520px) { .port-stats { grid-template-columns: 1fr; } }

    .port-stat-card {
        background: #fff;
        border: 1px solid var(--port-border);
        border-radius: 14px;
        padding: 20px 22px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 1px 6px rgba(0,0,0,.04);
        transition: border-color .2s, box-shadow .2s;
    }

    .port-stat-card:hover {
        border-color: var(--port-primary);
        box-shadow: 0 4px 16px rgba(99,102,241,.1);
    }

    .port-stat-icon {
        width: 46px; height: 46px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .port-stat-info { flex: 1; min-width: 0; }

    .port-stat-value {
        font-size: 26px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1;
    }

    .port-stat-label {
        font-size: 12px;
        color: var(--port-muted);
        font-weight: 600;
        margin-top: 4px;
        text-transform: uppercase;
        letter-spacing: .05em;
    }

    /* ---- Filtros ---- */
    .port-filters {
        background: #fff;
        border: 1px solid var(--port-border);
        border-radius: 14px;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        box-shadow: 0 1px 6px rgba(0,0,0,.04);
    }

    .port-filter-group {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .port-filter-group label {
        font-size: 11px;
        font-weight: 700;
        color: var(--port-muted);
        text-transform: uppercase;
        letter-spacing: .06em;
        white-space: nowrap;
    }

    .port-filter-input, .port-filter-select {
        padding: 7px 12px;
        border: 1px solid var(--port-border);
        border-radius: 8px;
        font-size: 13px;
        font-family: inherit;
        outline: none;
        color: #0f172a;
        background: #fff;
        transition: border-color .2s, box-shadow .2s;
    }

    .port-filter-input:focus, .port-filter-select:focus {
        border-color: var(--port-primary);
        box-shadow: 0 0 0 3px rgba(99,102,241,.12);
    }

    .port-filter-input { min-width: 220px; }
    .port-filter-sep { width: 1px; height: 24px; background: var(--port-border); flex-shrink: 0; }

    .port-results-count {
        margin-left: auto;
        font-size: 13px;
        color: var(--port-muted);
        font-weight: 500;
    }

    .port-results-count strong { color: var(--port-primary); font-weight: 700; }

    /* ---- Documento do relatório ---- */
    #portDocument {
        background: #fff;
        border: 1px solid var(--port-border);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 20px rgba(0,0,0,.06);
    }

    /* ---- Cabeçalho do relatório ---- */
    .port-doc-header {
        background: linear-gradient(135deg, #1e1b4b 0%, #312e81 55%, #4f46e5 100%);
        padding: 40px 44px;
        position: relative;
        overflow: hidden;
    }

    .port-doc-header::before {
        content: '';
        position: absolute;
        top: -70px; right: -70px;
        width: 260px; height: 260px;
        border-radius: 50%;
        background: rgba(255,255,255,.05);
        pointer-events: none;
    }

    .port-doc-header::after {
        content: '';
        position: absolute;
        bottom: -50px; left: 28%;
        width: 200px; height: 200px;
        border-radius: 50%;
        background: rgba(255,255,255,.04);
        pointer-events: none;
    }

    .port-doc-header-inner {
        position: relative; z-index: 1;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 24px;
        flex-wrap: wrap;
    }

    .port-doc-title {
        font-size: 30px;
        font-weight: 900;
        color: #fff;
        letter-spacing: -.02em;
        line-height: 1.1;
    }

    .port-doc-subtitle {
        font-size: 14px;
        color: rgba(255,255,255,.6);
        margin-top: 6px;
    }

    .port-doc-brand {
        font-size: 12px;
        color: rgba(255,255,255,.45);
        text-transform: uppercase;
        letter-spacing: .12em;
        font-weight: 600;
        margin-bottom: 10px;
    }

    .port-doc-meta-date {
        font-size: 12px;
        color: rgba(255,255,255,.45);
        margin-bottom: 14px;
        text-align: right;
    }

    .port-doc-pills {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .port-pill {
        text-align: center;
        background: rgba(255,255,255,.12);
        border: 1px solid rgba(255,255,255,.15);
        border-radius: 10px;
        padding: 12px 18px;
        backdrop-filter: blur(6px);
        min-width: 72px;
    }

    .port-pill-val  { font-size: 22px; font-weight: 800; color: #fff; line-height: 1; }
    .port-pill-lbl  { font-size: 10px; color: rgba(255,255,255,.5); margin-top: 4px; text-transform: uppercase; letter-spacing: .08em; font-weight: 600; }

    /* ---- Tabela ---- */
    .port-table-wrap { overflow-x: auto; }

    .port-table { width: 100%; border-collapse: collapse; }

    .port-table thead th {
        background: #f8fafc;
        padding: 12px 18px;
        text-align: left;
        font-size: 11px;
        font-weight: 700;
        color: var(--port-muted);
        text-transform: uppercase;
        letter-spacing: .07em;
        border-bottom: 2px solid var(--port-border);
        white-space: nowrap;
    }

    .port-table thead th:first-child { padding-left: 28px; }
    .port-table thead th:last-child  { padding-right: 28px; text-align: right; }

    .port-table tbody tr {
        transition: background .13s;
    }

    .port-table tbody tr:hover { background: #f8f8ff; }
    .port-table tbody tr:not(:last-child) td { border-bottom: 1px solid #f1f5f9; }

    .port-table tbody td {
        padding: 14px 18px;
        vertical-align: middle;
    }

    .port-table tbody td:first-child { padding-left: 28px; }
    .port-table tbody td:last-child  { padding-right: 28px; text-align: right; }

    /* cells */
    .port-cell-num { font-size: 12px; font-weight: 700; color: var(--port-light); width: 36px; }

    .port-cell-client { font-size: 14px; font-weight: 700; color: #0f172a; }

    .port-cell-project { display: flex; align-items: center; gap: 10px; }

    .port-proj-icon {
        width: 36px; height: 36px;
        border-radius: 9px;
        background: var(--port-primary-l);
        display: flex; align-items: center; justify-content: center;
        color: var(--port-primary);
        font-size: 14px;
        flex-shrink: 0;
    }

    .port-proj-name { font-size: 14px; font-weight: 600; color: #0f172a; }
    .port-proj-domain { font-size: 12px; color: var(--port-light); margin-top: 2px; }

    .port-cell-url a {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 12px;
        color: var(--port-primary);
        text-decoration: none;
        font-weight: 500;
        padding: 4px 10px;
        background: var(--port-primary-l);
        border-radius: 6px;
        transition: all .2s;
        word-break: break-all;
    }

    .port-cell-url a:hover { background: var(--port-primary); color: #fff; }

    .port-cell-url.no-url { font-size: 12px; color: var(--port-light); }

    .port-cell-date { font-size: 13px; color: var(--port-muted); font-weight: 500; white-space: nowrap; }
    .port-cell-date .sub { font-size: 11px; color: var(--port-light); margin-top: 2px; }

    /* badges */
    .port-badge {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px; font-weight: 600;
        white-space: nowrap;
    }

    .port-badge-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .7; }

    .badge-done      { background:#ede9fe; color:#5b21b6; }
    .badge-progress  { background:#dbeafe; color:#1e40af; }
    .badge-review    { background:#dcfce7; color:#166534; }
    .badge-paused    { background:#fef3c7; color:#92400e; }
    .badge-cancelled { background:#fee2e2; color:#991b1b; }
    .badge-planned   { background:#f1f5f9; color:#475569; }

    /* ---- Rodapé do doc ---- */
    .port-doc-footer {
        padding: 22px 44px;
        background: #f8fafc;
        border-top: 1px solid var(--port-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .port-doc-footer-txt { font-size: 12px; color: var(--port-light); }
    .port-doc-footer-txt strong { color: var(--port-muted); }

    /* ---- Empty state ---- */
    .port-empty {
        padding: 70px 24px;
        text-align: center;
        color: var(--port-muted);
    }

    .port-empty i { font-size: 44px; color: #e2e8f0; margin-bottom: 14px; display: block; }
    .port-empty h3 { font-size: 17px; font-weight: 700; color: #0f172a; margin-bottom: 6px; }
    .port-empty p  { font-size: 13px; }

    /* ---- Toast ---- */
    .port-toast {
        position: fixed;
        bottom: 24px; right: 24px;
        background: #1e1b4b;
        color: #fff;
        padding: 13px 20px;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 9px;
        box-shadow: 0 8px 28px rgba(0,0,0,.2);
        z-index: 9999;
        transform: translateY(80px);
        opacity: 0;
        transition: all .35s cubic-bezier(.34,1.56,.64,1);
    }

    .port-toast.show { transform: translateY(0); opacity: 1; }
    .port-toast i { color: #fbbf24; }

    /* ---- Animação linhas ---- */
    @keyframes portFadeUp {
        from { opacity: 0; transform: translateY(14px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    .port-table tbody tr[data-client] {
        animation: portFadeUp .3s ease both;
    }

    /* ---- Print ---- */
    @media print {
        .port-page-header, .port-filters, .port-stats, .port-header-actions { display: none !important; }
        .port-body { padding: 0 !important; gap: 0 !important; }
        #portDocument { box-shadow: none !important; border: none !important; border-radius: 0 !important; }
        .port-table tbody tr:hover { background: transparent !important; }
    }
</style>

<!-- ======================== PAGE HEADER ======================== -->
<div class="port-page-header">
    <div>
        <h1><i class="fas fa-layer-group mr-2" style="color:#6366f1;font-size:18px"></i>Portfólio de Projetos</h1>
        <p>Relatório completo de sites e projetos realizados · Gerado em <?= $generatedAt ?></p>
    </div>
    <div class="port-header-actions">
        <a href="projetos.php" class="port-btn port-btn-outline">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
        <button class="port-btn port-btn-outline" onclick="window.print()">
            <i class="fas fa-print"></i> Imprimir
        </button>
        <button class="port-btn port-btn-primary" id="btnExportPDF" onclick="portExportPDF()">
            <i class="fas fa-file-pdf"></i> Exportar PDF
        </button>
    </div>
</div>

<!-- ======================== BODY ======================== -->
<div class="port-body">

    <!-- Stat Cards -->
    <div class="port-stats">
        <div class="port-stat-card">
            <div class="port-stat-icon" style="background:#e0e7ff;color:#6366f1">
                <i class="fas fa-folder"></i>
            </div>
            <div class="port-stat-info">
                <div class="port-stat-value"><?= $totalProjects ?></div>
                <div class="port-stat-label">Total de Projetos</div>
            </div>
        </div>

        <div class="port-stat-card">
            <div class="port-stat-icon" style="background:#dbeafe;color:#2563eb">
                <i class="fas fa-users"></i>
            </div>
            <div class="port-stat-info">
                <div class="port-stat-value"><?= $totalClients ?></div>
                <div class="port-stat-label">Clientes</div>
            </div>
        </div>

        <div class="port-stat-card">
            <div class="port-stat-icon" style="background:#d1fae5;color:#059669">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="port-stat-info">
                <div class="port-stat-value"><?= $completedCount ?></div>
                <div class="port-stat-label">Concluídos</div>
            </div>
        </div>

        <div class="port-stat-card">
            <div class="port-stat-icon" style="background:#fef3c7;color:#d97706">
                <i class="fas fa-rocket"></i>
            </div>
            <div class="port-stat-info">
                <div class="port-stat-value"><?= $activeCount ?></div>
                <div class="port-stat-label">Em Andamento</div>
            </div>
        </div>

        <div class="port-stat-card">
            <div class="port-stat-icon" style="background:#f3e8ff;color:#9333ea">
                <i class="fas fa-sync"></i>
            </div>
            <div class="port-stat-info">
                <div class="port-stat-value"><?= $recurringCount ?></div>
                <div class="port-stat-label">Recorrentes</div>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="port-filters">
        <div class="port-filter-group">
            <label><i class="fas fa-search" style="font-size:10px"></i> Buscar</label>
            <input type="text" class="port-filter-input" id="portSearch" placeholder="Cliente, projeto, URL...">
        </div>
        <div class="port-filter-sep"></div>
        <div class="port-filter-group">
            <label>Status</label>
            <select class="port-filter-select" id="portStatus">
                <option value="">Todos</option>
                <option value="IN_PROGRESS">Em andamento</option>
                <option value="PENDING_APPROVAL">Em aprovação</option>
                <option value="PLANNED">Planejado</option>
                <option value="COMPLETED">Concluído</option>
                <option value="ON_HOLD">Pausado</option>
                <option value="CANCELED">Cancelado</option>
            </select>
        </div>
        <div class="port-filter-sep"></div>
        <div class="port-filter-group">
            <label>Ordenar</label>
            <select class="port-filter-select" id="portOrder">
                <option value="date_desc">Data ↓ recente</option>
                <option value="date_asc">Data ↑ antigo</option>
                <option value="client">Cliente A→Z</option>
                <option value="project">Projeto A→Z</option>
            </select>
        </div>
        <span class="port-results-count" id="portCount">
            Mostrando <strong><?= $totalProjects ?></strong> projetos
        </span>
    </div>

    <!-- Documento Relatório -->
    <div id="portDocument">

        <!-- Header do doc -->
        <div class="port-doc-header">
            <div class="port-doc-header-inner">
                <div>
                    <div class="port-doc-brand"><?= htmlspecialchars($companyNameReport) ?></div>
                    <div class="port-doc-title">Portfólio de Projetos</div>
                    <div class="port-doc-subtitle">Relatório de sites e projetos realizados</div>
                </div>
                <div>
                    <div class="port-doc-meta-date">
                        <i class="fas fa-calendar-alt" style="margin-right:5px;opacity:.6"></i>
                        <?= $generatedAt ?>
                    </div>
                    <div class="port-doc-pills">
                        <div class="port-pill">
                            <div class="port-pill-val"><?= $totalProjects ?></div>
                            <div class="port-pill-lbl">Total</div>
                        </div>
                        <div class="port-pill">
                            <div class="port-pill-val"><?= $totalClients ?></div>
                            <div class="port-pill-lbl">Clientes</div>
                        </div>
                        <div class="port-pill">
                            <div class="port-pill-val"><?= $completedCount ?></div>
                            <div class="port-pill-lbl">Concluídos</div>
                        </div>
                        <div class="port-pill">
                            <div class="port-pill-val"><?= $activeCount ?></div>
                            <div class="port-pill-lbl">Ativos</div>
                        </div>
                        <div class="port-pill">
                            <div class="port-pill-val"><?= $recurringCount ?></div>
                            <div class="port-pill-lbl">Recorrência</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela -->
        <div class="port-table-wrap">
            <table class="port-table">
                <thead>
                    <tr>
                        <th style="width:36px">#</th>
                        <th>Cliente</th>
                        <th>Projeto</th>
                        <th>URL do Site</th>
                        <th>Status</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody id="portTableBody">
                    <?php if (empty($projects)): ?>
                        <tr><td colspan="6">
                            <div class="port-empty">
                                <i class="fas fa-folder-open"></i>
                                <h3>Nenhum projeto encontrado</h3>
                                <p>Os projetos cadastrados aparecerão aqui.</p>
                            </div>
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($projects as $idx => $p):
                            $url = trim($p['main_url'] ?? '');
                            if (empty($url) && !empty($p['domain'])) {
                                $d = trim($p['domain']);
                                $url = preg_match('#^https?://#', $d) ? $d : 'https://' . $d;
                            }

                            $dateRaw       = $p['start_date'] ?? $p['created_at'] ?? null;
                            $dateFmt       = $dateRaw ? date('d/m/Y', strtotime($dateRaw)) : '–';
                            $yearFmt       = $dateRaw ? date('Y', strtotime($dateRaw)) : '';

                            $lc = strtoupper($p['lifecycle_status'] ?? '');
                            $bLabel = '';
                            $bClass = 'badge-planned';

                            $lcMap = [
                                'IN_PROGRESS'      => ['Em andamento',  'badge-progress'],
                                'PENDING_APPROVAL' => ['Em aprovação',  'badge-review'],
                                'PLANNED'          => ['Planejado',     'badge-planned'],
                                'ON_HOLD'          => ['Pausado',       'badge-paused'],
                                'COMPLETED'        => ['Concluído',     'badge-done'],
                                'CANCELED'         => ['Cancelado',     'badge-cancelled'],
                            ];

                            if (isset($lcMap[$lc])) {
                                [$bLabel, $bClass] = $lcMap[$lc];
                            } else {
                                $bLabel = $p['lifecycle_status'] ?: 'Planejado';
                            }
                        ?>
                        <tr
                            data-client="<?= htmlspecialchars(strtolower($p['client_name'] ?? '')) ?>"
                            data-project="<?= htmlspecialchars(strtolower($p['project_name'] ?? '')) ?>"
                            data-url="<?= htmlspecialchars(strtolower($url)) ?>"
                            data-status="<?= htmlspecialchars(strtoupper($p['lifecycle_status'] ?? '')) ?>"
                            data-date="<?= htmlspecialchars($dateRaw ?? '') ?>"
                            style="animation-delay:<?= min($idx * 0.03, 0.3) ?>s"
                        >
                            <td class="port-cell-num"><?= $idx + 1 ?></td>
                            <td>
                                <div class="port-cell-client">
                                    <?= htmlspecialchars($p['client_name'] ?? 'Sem cliente') ?>
                                </div>
                            </td>
                            <td>
                                <div class="port-cell-project">
                                    <div class="port-proj-icon"><i class="fas fa-globe"></i></div>
                                    <div>
                                        <div class="port-proj-name">
                                            <?= htmlspecialchars($p['project_name'] ?? '–') ?>
                                            <?php if (!empty($p['asaas_subscription_id']) && $p['status'] === 'active'): ?>
                                                <i class="fas fa-sync-alt animate-spin-slow" style="color:#9333ea;font-size:10px;margin-left:5px" title="Recorrente (Asaas)"></i>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($p['domain'])): ?>
                                            <div class="port-proj-domain"><?= htmlspecialchars($p['domain']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="port-cell-url <?= empty($url) ? 'no-url' : '' ?>">
                                <?php if (!empty($url)): ?>
                                    <a href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener">
                                        <i class="fas fa-external-link-alt" style="font-size:10px"></i>
                                        <?= htmlspecialchars(preg_replace('#^https?://#', '', rtrim($url, '/'))) ?>
                                    </a>
                                <?php else: ?>
                                    <span><i class="fas fa-minus"></i> Sem URL</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="port-badge <?= $bClass ?>">
                                    <span class="port-badge-dot"></span>
                                    <?= htmlspecialchars($bLabel) ?>
                                </span>
                            </td>
                            <td class="port-cell-date">
                                <div><?= $dateFmt ?></div>
                                <?php if ($yearFmt): ?><div class="sub"><?= $yearFmt ?></div><?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Sem resultados (filtro) -->
        <div id="portNoResults" style="display:none">
            <div class="port-empty">
                <i class="fas fa-search"></i>
                <h3>Nenhum projeto encontrado</h3>
                <p>Ajuste os filtros ou a busca para ver resultados.</p>
            </div>
        </div>

        <!-- Rodapé do doc -->
        <div class="port-doc-footer">
            <div class="port-doc-footer-txt">
                <strong><?= htmlspecialchars($companyNameReport) ?></strong> · Portfólio de Projetos<br>
                Gerado em <?= $generatedAt ?>
            </div>
            <div class="port-doc-footer-txt" style="text-align:right">
                Uso interno · Confidencial<br>
                <?= $totalProjects ?> projetos · <?= $totalClients ?> clientes
            </div>
        </div>
    </div><!-- /portDocument -->

</div><!-- /port-body -->

<!-- Toast -->
<div class="port-toast" id="portToast">
    <i class="fas fa-spinner fa-spin" id="portToastIcon"></i>
    <span id="portToastMsg">Gerando PDF...</span>
</div>

<!-- Script html2pdf -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
(function () {
    const allRows = Array.from(document.querySelectorAll('#portTableBody tr[data-client]'));
    const searchEl = document.getElementById('portSearch');
    const statusEl = document.getElementById('portStatus');
    const orderEl  = document.getElementById('portOrder');
    const countEl  = document.getElementById('portCount');
    const noRes    = document.getElementById('portNoResults');
    const tbody    = document.getElementById('portTableBody');

        const LIFECYCLE_MAP = {
            'IN_PROGRESS':      'Em andamento',
            'PENDING_APPROVAL': 'Em aprovação',
            'PLANNED':          'Planejado',
            'ON_HOLD':          'Pausado',
            'COMPLETED':        'Concluído',
            'CANCELED':         'Cancelado',
        };

    function applyFilters() {
        const q  = (searchEl.value || '').toLowerCase().trim();
        const st = (statusEl.value || '').toUpperCase();
        const or = orderEl.value;

        let vis = allRows.filter(r => {
            const ok_search = !q || r.dataset.client.includes(q) || r.dataset.project.includes(q) || r.dataset.url.includes(q);
            // dataset.status agora é em maiúsculas (IN_PROGRESS, etc.)
            const ok_status = !st || r.dataset.status === st;
            return ok_search && ok_status;
        });

        vis.sort((a, b) => {
            if (or === 'date_desc') return (b.dataset.date || '').localeCompare(a.dataset.date || '');
            if (or === 'date_asc')  return (a.dataset.date || '').localeCompare(b.dataset.date || '');
            if (or === 'client')    return (a.dataset.client || '').localeCompare(b.dataset.client || '');
            if (or === 'project')   return (a.dataset.project || '').localeCompare(b.dataset.project || '');
            return 0;
        });

        allRows.forEach(r => r.style.display = 'none');
        vis.forEach((r, i) => {
            r.style.display = '';
            const nc = r.querySelector('.port-cell-num');
            if (nc) nc.textContent = i + 1;
            tbody.appendChild(r);
        });

        const n = vis.length;
        countEl.innerHTML = `Mostrando <strong>${n}</strong> projeto${n !== 1 ? 's' : ''}`;
        noRes.style.display = n === 0 ? 'block' : 'none';
    }

    searchEl.addEventListener('input', applyFilters);
    statusEl.addEventListener('change', applyFilters);
    orderEl.addEventListener('change', applyFilters);

    // ---- Exportar PDF ----
    function showToast(msg, icon = 'fa-spinner fa-spin') {
        document.getElementById('portToastMsg').textContent = msg;
        document.getElementById('portToastIcon').className = 'fas ' + icon;
        document.getElementById('portToast').classList.add('show');
    }

    function hideToast() {
        document.getElementById('portToast').classList.remove('show');
    }

    window.portExportPDF = async function () {
        showToast('Gerando PDF, aguarde...', 'fa-spinner fa-spin');
        const btn = document.getElementById('btnExportPDF');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Gerando...';

        // Esconde elementos que não devem ir pro PDF
        const hide = document.querySelectorAll('.port-page-header, .port-stats, .port-filters, #portNoResults, .port-toast');
        hide.forEach(el => el.style.setProperty('display', 'none', 'important'));

        const el = document.getElementById('portDocument');

        const opts = {
            margin:      [8, 8, 8, 8],
            filename:    `portfolio-projetos-<?= date('Y-m-d') ?>.pdf`,
            image:       { type: 'jpeg', quality: 0.97 },
            html2canvas: { scale: 2, useCORS: true, logging: false },
            jsPDF:       { unit: 'mm', format: 'a4', orientation: 'landscape', compress: true },
            pagebreak:   { mode: ['avoid-all', 'css', 'legacy'] }
        };

        try {
            await html2pdf().set(opts).from(el).save();
            showToast('PDF gerado com sucesso!', 'fa-check-circle');
            setTimeout(hideToast, 3000);
        } catch (err) {
            showToast('Erro ao gerar. Use Imprimir (Ctrl+P).', 'fa-exclamation-triangle');
            setTimeout(hideToast, 4000);
        }

        hide.forEach(el => el.style.removeProperty('display'));
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-file-pdf"></i> Exportar PDF';
    };
})();
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

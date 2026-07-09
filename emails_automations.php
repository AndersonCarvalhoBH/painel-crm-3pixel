<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!userHasPermission('emails')) {
    header('Location: admin.php');
    exit;
}

$pageTitle = 'Automações - Central de E-mails';
$activeMenu = 'emails-automations';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<style>
/* ====== AUTOMATION DASHBOARD STYLES ====== */
.auto-page { background: #f8fafc; min-height: 100vh; }

/* Category section */
.cat-section { margin-bottom: 28px; }
.cat-header {
    display: flex; align-items: center; gap: 10px;
    padding: 12px 20px; border-radius: 12px;
    margin-bottom: 12px; cursor: pointer; user-select: none;
    font-weight: 700; font-size: 13px; letter-spacing: .5px; text-transform: uppercase;
    transition: opacity .15s;
}
.cat-header:hover { opacity: .85; }
.cat-header .cat-count-badge {
    margin-left: auto; background: rgba(255,255,255,.3);
    border-radius: 999px; padding: 2px 10px; font-size: 11px; font-weight: 600;
}
.cat-events { display: flex; flex-direction: column; gap: 8px; }

/* Event row */
.event-row {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 12px;
    overflow: hidden; transition: box-shadow .2s;
}
.event-row:hover { box-shadow: 0 4px 16px rgba(0,0,0,.06); }

.event-header {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 20px; cursor: pointer;
}
.event-code-pill {
    font-family: monospace; font-size: 11px; font-weight: 700;
    padding: 3px 10px; border-radius: 6px; white-space: nowrap; letter-spacing: .3px;
}
.event-name { font-weight: 600; font-size: 14px; color: #111827; flex: 1; min-width: 0; }
.event-desc  { font-size: 12px; color: #9ca3af; margin-top: 1px; }
.event-auto-count {
    font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 999px;
    white-space: nowrap; flex-shrink: 0;
}
.event-auto-count.has-auto { background: #dcfce7; color: #15803d; }
.event-auto-count.no-auto  { background: #f3f4f6; color: #9ca3af; }
.expand-chevron { color: #9ca3af; font-size: 12px; transition: transform .2s; flex-shrink: 0; }
.event-row.open .expand-chevron { transform: rotate(180deg); }

/* Automations panel */
.automations-panel { border-top: 1px solid #f3f4f6; background: #fafbfc; }
.automation-card {
    padding: 16px 20px; display: grid;
    grid-template-columns: 1fr auto;
    gap: 12px; align-items: start;
    border-bottom: 1px solid #f0f0f0;
}
.automation-card:last-child { border-bottom: none; }

/* Flow visualization */
.flow-line {
    display: flex; align-items: center; flex-wrap: wrap; gap: 6px;
    font-size: 13px;
}
.flow-node {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 5px 12px; border-radius: 8px; font-size: 12px; font-weight: 500;
}
.flow-node.trigger { background: #eef2ff; color: #4f46e5; }
.flow-node.template { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
.flow-node.recipient { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
.flow-node.delay-node { background: #fff7ed; color: #9a3412; border: 1px solid #fed7aa; }
.flow-node.stat-node { background: #f5f3ff; color: #5b21b6; border: 1px solid #ddd6fe; }
.flow-arrow { color: #d1d5db; font-size: 14px; }

/* Add automation card */
.add-auto-card {
    padding: 14px 20px; display: flex; align-items: center; gap: 10px;
    color: #9ca3af; font-size: 13px; cursor: pointer;
    transition: background .15s;
}
.add-auto-card:hover { background: #f0fdf4; color: #15803d; }

/* Toggle switch */
.toggle-wrap { display: flex; align-items: center; gap: 8px; }
.tgl { position:relative; display:inline-block; width:38px; height:22px; }
.tgl input { opacity:0; width:0; height:0; }
.tgl-slider {
    position:absolute; cursor:pointer; inset:0;
    background:#e5e7eb; border-radius:100px; transition:.2s;
}
.tgl-slider:before {
    position:absolute; content:""; height:16px; width:16px;
    left:3px; bottom:3px; background:#fff;
    border-radius:50%; transition:.2s; box-shadow:0 1px 3px rgba(0,0,0,.2);
}
.tgl input:checked + .tgl-slider { background:#6366f1; }
.tgl input:checked + .tgl-slider:before { transform:translateX(16px); }

/* Stats pills */
.stat-pill {
    display:inline-flex; align-items:center; gap:4px;
    font-size:11px; font-weight:600; padding:3px 8px; border-radius:6px;
}
.stat-pill.sent { background:#dcfce7; color:#15803d; }
.stat-pill.never { background:#f3f4f6; color:#9ca3af; }

/* Empty state */
.empty-auto {
    padding: 16px 20px; font-size: 13px; color: #9ca3af;
    font-style: italic;
}

/* Color themes */
.cat-indigo  { background: linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; }
.cat-emerald { background: linear-gradient(135deg,#059669,#10b981); color:#fff; }
.cat-blue    { background: linear-gradient(135deg,#2563eb,#3b82f6); color:#fff; }
.cat-violet  { background: linear-gradient(135deg,#7c3aed,#a78bfa); color:#fff; }
.cat-orange  { background: linear-gradient(135deg,#d97706,#f59e0b); color:#fff; }
.cat-rose    { background: linear-gradient(135deg,#e11d48,#f43f5e); color:#fff; }
.cat-gray    { background: linear-gradient(135deg,#4b5563,#6b7280); color:#fff; }

.pill-indigo  { background:#eef2ff; color:#4f46e5; }
.pill-emerald { background:#dcfce7; color:#15803d; }
.pill-blue    { background:#dbeafe; color:#1d4ed8; }
.pill-violet  { background:#f5f3ff; color:#7c3aed; }
.pill-orange  { background:#fff7ed; color:#c2410c; }
.pill-rose    { background:#fff1f2; color:#be123c; }
.pill-gray    { background:#f3f4f6; color:#374151; }

/* Stats banner */
.stats-bar {
    display:flex; gap:20px; flex-wrap:wrap;
    background:#fff; border-radius:12px; border:1px solid #e5e7eb;
    padding:16px 24px; margin-bottom:24px;
}
.stat-box { text-align:center; flex:1; min-width:80px; }
.stat-box .val { font-size:24px; font-weight:800; color:#111827; }
.stat-box .lbl { font-size:11px; color:#9ca3af; margin-top:2px; text-transform:uppercase; letter-spacing:.4px; }

/* Modal */
.modal-overlay {
    position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:50;
    display:flex; align-items:center; justify-content:center; padding:16px;
}
.modal-box {
    background:#fff; border-radius:16px; width:100%; max-width:540px;
    box-shadow:0 20px 60px rgba(0,0,0,.2); overflow:hidden;
    max-height:90vh; display:flex; flex-direction:column;
}
.modal-hdr { padding:20px 24px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; justify-content:space-between; }
.modal-body { padding:24px; overflow-y:auto; flex:1; }
.modal-ftr { padding:16px 24px; border-top:1px solid #f0f0f0; display:flex; justify-content:flex-end; gap:10px; background:#fafafa; }

/* Recipients builder */
.recip-builder { display:flex; flex-wrap:wrap; gap:8px; }
.recip-chip {
    display:inline-flex; align-items:center; gap:6px;
    padding:5px 12px; border-radius:8px; font-size:12px; font-weight:500;
    border:2px solid transparent; cursor:pointer; transition:all .15s; user-select:none;
}
.recip-chip.selected { border-color:currentColor; font-weight:700; }
.recip-chip.client   { background:#fef3c7; color:#92400e; }
.recip-chip.admin    { background:#dbeafe; color:#1e40af; }
.recip-chip.responsavel { background:#f0fdf4; color:#15803d; }

/* Form helpers */
.form-group { margin-bottom:18px; }
.form-label { display:block; font-size:12px; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:.4px; margin-bottom:6px; }
.form-input { width:100%; padding:10px 14px; border:1px solid #e5e7eb; border-radius:8px; font-size:14px; color:#111827; outline:none; transition:border-color .15s; }
.form-input:focus { border-color:#6366f1; box-shadow:0 0 0 3px rgba(99,102,241,.1); }
select.form-input { background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236b7280' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 12px center; padding-right:32px; appearance:none; }

/* Delay presets */
.delay-presets { display:flex; gap:6px; flex-wrap:wrap; margin-top:8px; }
.delay-preset {
    padding:4px 12px; border-radius:6px; font-size:12px; font-weight:500;
    background:#f3f4f6; color:#374151; cursor:pointer; border:1px solid transparent;
    transition:all .15s;
}
.delay-preset:hover, .delay-preset.active { background:#eef2ff; color:#4f46e5; border-color:#c7d2fe; }

/* CRITICAL: override display:flex from .modal-overlay so hidden works */
.modal-overlay { display: none; }
.modal-overlay.modal-open { display: flex; }
</style>

<!-- Header -->
<header class="bg-white border-b border-gray-200 px-8 py-4 flex-shrink-0">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Automações de E-mail</h1>
            <p class="text-sm text-gray-500 mt-1">Fluxo de gatilhos → templates → destinatários</p>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="openModal()" class="flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm font-semibold shadow-sm">
                <i class="fas fa-plus"></i> Nova Automação
            </button>
        </div>
    </div>
</header>

<!-- Nav -->
<div class="bg-white border-b border-gray-200 px-8 py-3 flex-shrink-0">
    <div class="flex items-center gap-2 overflow-x-auto">
        <a href="emails.php" class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100">
            <i class="fas fa-chart-pie mr-2"></i>Visão Geral
        </a>
        <a href="emails_templates.php" class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100">
            <i class="fas fa-layer-group mr-2"></i>Templates
        </a>
        <a href="emails_automations.php" class="px-4 py-2 rounded-lg text-sm font-medium bg-indigo-600 text-white">
            <i class="fas fa-bolt mr-2"></i>Automações
        </a>
        <a href="emails_settings.php" class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100">
            <i class="fas fa-cog mr-2"></i>Configurações
        </a>
    </div>
</div>

<!-- Content -->
<div class="auto-page p-6 overflow-y-auto flex-1">

    <!-- Stats bar -->
    <div class="stats-bar" id="statsBar">
        <div class="stat-box"><div class="val" id="statTotal">—</div><div class="lbl">Automações</div></div>
        <div class="stat-box"><div class="val" id="statActive">—</div><div class="lbl">Ativas</div></div>
        <div class="stat-box"><div class="val" id="statEvents">—</div><div class="lbl">Gatilhos com Auto.</div></div>
        <div class="stat-box"><div class="val" id="statSent">—</div><div class="lbl">E-mails enviados</div></div>
    </div>

    <!-- Dashboard principal -->
    <div id="dashboardContainer">
        <div class="flex items-center justify-center py-20 text-gray-400">
            <i class="fas fa-spinner fa-spin text-3xl mr-3"></i>
            <span class="text-lg">Carregando automações...</span>
        </div>
    </div>

</div>

<!-- ===================== MODAL NOVA/EDITAR AUTOMAÇÃO ===================== -->
<div id="modalAuto" class="modal-overlay hidden" onclick="handleOverlayClick(event)">
    <div class="modal-box" onclick="event.stopPropagation()">
        <div class="modal-hdr">
            <div>
                <h3 class="text-lg font-bold text-gray-900" id="modalTitle">Nova Automação</h3>
                <p class="text-sm text-gray-500 mt-0.5" id="modalEventName">Configure o gatilho e o template</p>
            </div>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-700 text-xl leading-none">&times;</button>
        </div>
        <div class="modal-body space-y-4">
            <input type="hidden" id="mId">

            <div class="form-group">
                <label class="form-label">Evento Gatilho</label>
                <select id="mEvent" class="form-input" onchange="onEventChange()">
                    <option value="">Selecione...</option>
                </select>
                <p class="text-xs text-gray-400 mt-1.5 hidden" id="mEventDesc"></p>
            </div>

            <div class="form-group">
                <label class="form-label">Template de E-mail</label>
                <select id="mTemplate" class="form-input">
                    <option value="">Selecione...</option>
                </select>
                <p class="text-xs text-gray-400 mt-1.5" id="mTemplateSubject"></p>
            </div>

            <div class="form-group">
                <label class="form-label">Destinatários (Para:)</label>
                <div class="recip-builder" id="recipBuilder">
                    <div class="recip-chip client" data-recip="client" onclick="toggleRecip(this)">
                        <i class="fas fa-user"></i> Cliente
                    </div>
                    <div class="recip-chip admin" data-recip="admin" onclick="toggleRecip(this)">
                        <i class="fas fa-user-shield"></i> Admin
                    </div>
                    <div class="recip-chip responsavel" data-recip="responsavel" onclick="toggleRecip(this)">
                        <i class="fas fa-user-tie"></i> Responsável
                    </div>
                </div>
                <input type="email" id="mCustomEmail" class="form-input mt-2" placeholder="Ou adicione um e-mail fixo (opcional)">
            </div>

            <div class="form-group">
                <label class="form-label">Atraso no Envio</label>
                <input type="number" id="mDelay" min="0" value="0" class="form-input" placeholder="Minutos">
                <div class="delay-presets">
                    <span class="delay-preset active" onclick="setDelay(0,this)">Imediato</span>
                    <span class="delay-preset" onclick="setDelay(60,this)">1h</span>
                    <span class="delay-preset" onclick="setDelay(1440,this)">24h</span>
                    <span class="delay-preset" onclick="setDelay(4320,this)">3 dias</span>
                    <span class="delay-preset" onclick="setDelay(7200,this)">5 dias</span>
                    <span class="delay-preset" onclick="setDelay(10080,this)">1 semana</span>
                </div>
                <p class="text-xs text-gray-400 mt-2">Tempo após o gatilho para disparar o e-mail.</p>
            </div>

            <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                <label class="tgl">
                    <input type="checkbox" id="mActive" checked>
                    <span class="tgl-slider"></span>
                </label>
                <div>
                    <div class="font-semibold text-sm text-gray-800">Automação Ativa</div>
                    <div class="text-xs text-gray-500">Se desativado, o gatilho não disparará envios.</div>
                </div>
            </div>
        </div>
        <div class="modal-ftr">
            <button id="btnDeleteAuto" class="px-4 py-2 text-red-600 hover:bg-red-50 rounded-lg text-sm font-medium transition hidden">
                <i class="fas fa-trash mr-1"></i> Excluir
            </button>
            <div class="flex-1"></div>
            <button onclick="closeModal()" class="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg text-sm font-medium transition">Cancelar</button>
            <button onclick="saveAuto()" class="px-6 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700 transition shadow-sm">
                <i class="fas fa-save mr-1"></i> Salvar Automação
            </button>
        </div>
    </div>
</div>

<script>
// =====================================================================
// STATE
// =====================================================================
let _data       = { grouped: [], templates: [] };
let _editingId  = null;

// =====================================================================
// LOAD & RENDER
// =====================================================================
async function loadDashboard() {
    try {
        const res  = await fetch('api_comms.php?action=automation_dashboard');
        const data = await res.json();
        if (!data.success) throw new Error(data.message);
        _data = data;
        renderDashboard(data);
    } catch (e) {
        document.getElementById('dashboardContainer').innerHTML =
            `<div class="text-center py-16 text-red-500"><i class="fas fa-exclamation-triangle text-4xl mb-3"></i><p>Erro: ${e.message}</p></div>`;
    }
}

function renderDashboard(data) {
    const container = document.getElementById('dashboardContainer');

    // compute stats
    let totalAuto = 0, activeAuto = 0, eventsWithAuto = 0, totalSent = 0;
    data.grouped.forEach(grp => {
        grp.events.forEach(evt => {
            if (evt.automations.length > 0) eventsWithAuto++;
            evt.automations.forEach(a => {
                totalAuto++;
                if (a.is_active) activeAuto++;
                totalSent += a.total_sent || 0;
            });
        });
    });
    document.getElementById('statTotal').textContent  = totalAuto;
    document.getElementById('statActive').textContent  = activeAuto;
    document.getElementById('statEvents').textContent  = eventsWithAuto;
    document.getElementById('statSent').textContent    = totalSent;

    if (!data.grouped.length) {
        container.innerHTML = emptyState();
        return;
    }

    container.innerHTML = data.grouped.map(grp => renderCategory(grp)).join('');
}

function renderCategory(grp) {
    const meta   = grp.meta || { label: 'Outros', icon: 'fa-bolt', color: 'gray' };
    const color  = meta.color || 'gray';
    const catId  = 'cat-' + (meta.label || 'x').replace(/\W/g, '');
    const totalAutos = grp.events.reduce((s, e) => s + e.automations.length, 0);

    return `
    <div class="cat-section">
        <div class="cat-header cat-${color}" onclick="toggleCategory('${catId}')">
            <i class="fas ${meta.icon}"></i>
            <span>${meta.label}</span>
            <span class="cat-count-badge">${grp.events.length} gatilhos · ${totalAutos} automações</span>
            <i class="fas fa-chevron-down" style="margin-left:8px;opacity:.7;transition:transform .2s" id="chv-${catId}"></i>
        </div>
        <div class="cat-events" id="${catId}">
            ${grp.events.map(evt => renderEvent(evt, color)).join('')}
        </div>
    </div>`;
}

function renderEvent(evt, color) {
    const rowId   = 'evt-' + evt.code;
    const panelId = 'panel-' + evt.code;
    const hasAuto = evt.automations.length > 0;
    const countLabel = hasAuto
        ? `${evt.automations.length} automação${evt.automations.length > 1 ? 'ões' : ''}`
        : 'Sem automação';

    return `
    <div class="event-row" id="${rowId}">
        <div class="event-header" onclick="toggleEvent('${rowId}','${panelId}')">
            <span class="event-code-pill pill-${color}">${evt.code}</span>
            <div style="flex:1;min-width:0">
                <div class="event-name">${evt.name}</div>
                ${evt.description ? `<div class="event-desc">${evt.description}</div>` : ''}
            </div>
            <span class="event-auto-count ${hasAuto ? 'has-auto' : 'no-auto'}">
                <i class="fas ${hasAuto ? 'fa-check-circle' : 'fa-circle'} mr-1" style="font-size:10px"></i>
                ${countLabel}
            </span>
            <i class="fas fa-chevron-down expand-chevron" id="chv-${panelId}"></i>
        </div>
        <div class="automations-panel" id="${panelId}" style="display:none">
            ${evt.automations.length
                ? evt.automations.map(a => renderAutomationCard(a, evt.code)).join('')
                : `<div class="empty-auto">Nenhuma automação configurada para este evento.</div>`
            }
            <div class="add-auto-card" onclick="openModal('${evt.code}')">
                <i class="fas fa-plus-circle text-green-500"></i>
                <span>Adicionar automação para <strong>${evt.name}</strong></span>
            </div>
        </div>
    </div>`;
}

function renderAutomationCard(a, eventCode) {
    const delayLabel = a.delay_minutes === 0
        ? '<span style="color:#6366f1;font-weight:600;">Imediato</span>'
        : `<span style="color:#c2410c;font-weight:600;">${formatDelay(a.delay_minutes)}</span>`;

    const recipBadges = a.recipients.length
        ? a.recipients.map(r => `<span class="flow-node recipient"><i class="fas fa-user mr-1" style="font-size:10px"></i>${r}</span>`).join('')
        : `<span class="flow-node recipient" style="background:#fff0f0;color:#dc2626;border-color:#fca5a5">⚠ Sem destinatário</span>`;

    const sentBadge = a.total_sent > 0
        ? `<span class="stat-pill sent"><i class="fas fa-check"></i> ${a.total_sent} enviado${a.total_sent > 1 ? 's' : ''}</span>`
        : `<span class="stat-pill never"><i class="fas fa-clock"></i> Nunca enviado</span>`;

    const lastSent = a.last_sent
        ? `<span class="stat-pill sent" style="background:#f0fdf4" title="Último envio">
               <i class="fas fa-history"></i> ${formatDate(a.last_sent)}
           </span>`
        : '';

    const activeState = a.is_active
        ? `<span style="font-size:11px;color:#15803d;font-weight:600;"><i class="fas fa-circle" style="font-size:7px;margin-right:3px;"></i>Ativa</span>`
        : `<span style="font-size:11px;color:#9ca3af;font-weight:600;"><i class="fas fa-circle" style="font-size:7px;margin-right:3px;"></i>Pausada</span>`;

    return `
    <div class="automation-card" id="autocard-${a.id}">
        <div>
            <!-- Flow Line -->
            <div class="flow-line" style="margin-bottom:10px;">
                <span class="flow-node trigger"><i class="fas fa-bolt mr-1" style="font-size:10px"></i>Gatilho</span>
                <span class="flow-arrow">→</span>
                ${a.delay_minutes > 0 ? `<span class="flow-node delay-node"><i class="fas fa-clock mr-1" style="font-size:10px"></i>Aguardar ${formatDelay(a.delay_minutes)}</span><span class="flow-arrow">→</span>` : ''}
                <span class="flow-node template" title="${escHtml(a.template_subject)}">
                    <i class="fas fa-envelope mr-1" style="font-size:10px"></i>${escHtml(a.template_name)}
                </span>
                <span class="flow-arrow">→</span>
                ${recipBadges}
            </div>
            <!-- Stats row -->
            <div style="display:flex;align-items:center;flex-wrap:wrap;gap:6px;margin-top:6px;">
                ${sentBadge}
                ${lastSent}
                <span style="margin-left:4px;">${activeState}</span>
                ${a.template_subject ? `<span style="font-size:11px;color:#9ca3af;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${escHtml(a.template_subject)}">· ${escHtml(a.template_subject)}</span>` : ''}
            </div>
        </div>
        <!-- Actions -->
        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;margin-top:2px;">
            <label class="tgl" title="${a.is_active ? 'Desativar' : 'Ativar'}">
                <input type="checkbox" ${a.is_active ? 'checked' : ''} onchange="quickToggle(${a.id},this)">
                <span class="tgl-slider"></span>
            </label>
            <button data-auto-id="${a.id}" data-event-code="${eventCode}"
                    class="btn-edit-auto p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="Editar">
                <i class="fas fa-edit text-sm"></i>
            </button>
        </div>
    </div>`;
}

// =====================================================================
// TOGGLE HELPERS
// =====================================================================
function toggleCategory(id) {
    const el  = document.getElementById(id);
    const chv = document.getElementById('chv-' + id);
    if (!el) return;
    const hidden = el.style.display === 'none';
    el.style.display   = hidden ? '' : 'none';
    if (chv) chv.style.transform = hidden ? '' : 'rotate(-90deg)';
}

function toggleEvent(rowId, panelId) {
    const row   = document.getElementById(rowId);
    const panel = document.getElementById(panelId);
    const chv   = document.getElementById('chv-' + panelId);
    if (!panel) return;
    const open  = panel.style.display !== 'none';
    panel.style.display = open ? 'none' : 'block';
    if (row)  row.classList.toggle('open', !open);
    if (chv)  chv.style.transform = open ? '' : 'rotate(180deg)';
}

// =====================================================================
// QUICK TOGGLE
// =====================================================================
async function quickToggle(id, checkbox) {
    try {
        const res = await fetch('api_comms.php?action=toggle_automation', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, active: checkbox.checked ? 1 : 0 })
        });
        const d = await res.json();
        if (!d.success) { checkbox.checked = !checkbox.checked; showToast('Erro ao atualizar', 'error'); }
        else showToast(checkbox.checked ? 'Automação ativada' : 'Automação pausada', 'success');
        loadDashboard(); // refresh stats
    } catch(e) { checkbox.checked = !checkbox.checked; }
}

// =====================================================================
// MODAL
// =====================================================================
function openModal(presetEventCode = null, editData = null) {
    _editingId = editData ? editData.id : null;

    // --- Populate event select ---
    const evSel = document.getElementById('mEvent');
    evSel.innerHTML = '<option value="">Selecione o gatilho...</option>';
    _data.grouped.forEach(grp => {
        const optgrp = document.createElement('optgroup');
        optgrp.label = grp.meta.label;
        grp.events.forEach(evt => {
            const o = document.createElement('option');
            o.value = evt.code;
            o.textContent = evt.name;
            o.dataset.desc = evt.description || '';
            optgrp.appendChild(o);
        });
        evSel.appendChild(optgrp);
    });

    // --- Populate template select ---
    const tplSel = document.getElementById('mTemplate');
    tplSel.innerHTML = '<option value="">Selecione o template...</option>';
    const byCategory = {};
    _data.templates.forEach(t => {
        if (!byCategory[t.category]) byCategory[t.category] = [];
        byCategory[t.category].push(t);
    });
    Object.entries(byCategory).forEach(([cat, tpls]) => {
        const grp = document.createElement('optgroup');
        grp.label = cat.charAt(0).toUpperCase() + cat.slice(1);
        tpls.forEach(t => {
            const o = document.createElement('option');
            o.value = t.id;
            o.textContent = t.name;
            o.dataset.subject = t.subject || '';
            grp.appendChild(o);
        });
        tplSel.appendChild(grp);
    });

    // --- Reset fields ---
    clearRecipients();
    document.getElementById('mDelay').value        = 0;
    document.getElementById('mActive').checked     = true;
    document.getElementById('mCustomEmail').value  = '';
    updateActiveDelay(0);

    // --- Delete button ---
    const btnDel = document.getElementById('btnDeleteAuto');

    if (editData) {
        // EDIT MODE
        document.getElementById('modalTitle').textContent     = 'Editar Automação';
        document.getElementById('modalEventName').textContent = 'Editando regra existente';
        document.getElementById('mId').value    = editData.id;
        evSel.value                             = editData.event_code   || '';
        tplSel.value                            = editData.template_id  || '';
        document.getElementById('mDelay').value = editData.delay_minutes || 0;
        document.getElementById('mActive').checked = editData.is_active == 1;
        updateActiveDelay(editData.delay_minutes || 0);

        btnDel.classList.remove('hidden');
        btnDel.onclick = () => deleteAuto(editData.id);

        // Fill recipients
        try {
            const rj = JSON.parse(editData.recipients_json || '{}');
            (rj.to || []).forEach(r => {
                const chip = document.querySelector(`.recip-chip[data-recip="${r}"]`);
                if (chip) chip.classList.add('selected');
            });
            if (rj.custom_to && rj.custom_to.length) {
                document.getElementById('mCustomEmail').value = rj.custom_to[0];
            }
        } catch(e) {}

    } else {
        // NEW MODE
        document.getElementById('modalTitle').textContent     = 'Nova Automação';
        document.getElementById('modalEventName').textContent = presetEventCode ? `Gatilho: ${presetEventCode}` : 'Configure o gatilho e o template';
        document.getElementById('mId').value = '';
        if (presetEventCode) evSel.value = presetEventCode;

        btnDel.classList.add('hidden');
        btnDel.onclick = null;
    }

    onEventChange();
    onTemplateChange();

    document.getElementById('modalAuto').classList.add('modal-open');
    document.getElementById('modalAuto').classList.remove('hidden');
    document.addEventListener('keydown', escListener);
}



function closeModal() {
    document.getElementById('modalAuto').classList.remove('modal-open');
    document.getElementById('modalAuto').classList.add('hidden');
    document.removeEventListener('keydown', escListener);
}
function handleOverlayClick(e) {
    // Close only if clicking the dark backdrop itself, not the modal box
    if (e.target === document.getElementById('modalAuto')) closeModal();
}
function escListener(e) { if (e.key === 'Escape') closeModal(); }

function onEventChange() {
    const sel   = document.getElementById('mEvent');
    const desc  = document.getElementById('mEventDesc');
    const opt   = sel.options[sel.selectedIndex];
    if (opt && opt.dataset.desc) {
        desc.textContent = opt.dataset.desc;
        desc.classList.remove('hidden');
    } else {
        desc.classList.add('hidden');
    }
}

function onTemplateChange() {
    const sel  = document.getElementById('mTemplate');
    const info = document.getElementById('mTemplateSubject');
    const opt  = sel.options[sel.selectedIndex];
    info.textContent = (opt && opt.dataset.subject) ? ('Assunto: ' + opt.dataset.subject) : '';
}
document.getElementById('mTemplate').addEventListener('change', onTemplateChange);

function toggleRecip(el) { el.classList.toggle('selected'); }
function clearRecipients() {
    document.querySelectorAll('.recip-chip').forEach(c => c.classList.remove('selected'));
}

function setDelay(mins, btn) {
    document.getElementById('mDelay').value = mins;
    updateActiveDelay(mins);
}
function updateActiveDelay(mins) {
    const map = { 0:'0', 60:'60', 1440:'1440', 4320:'4320', 7200:'7200', 10080:'10080' };
    document.querySelectorAll('.delay-preset').forEach(b => {
        const v = b.getAttribute('onclick')?.match(/setDelay\((\d+)/)?.[1];
        b.classList.toggle('active', v == String(mins));
    });
}

// =====================================================================
// SAVE & DELETE
// =====================================================================
async function saveAuto() {
    const id         = document.getElementById('mId').value;
    const event_code = document.getElementById('mEvent').value;
    const template_id= document.getElementById('mTemplate').value;
    const delay      = parseInt(document.getElementById('mDelay').value) || 0;
    const is_active  = document.getElementById('mActive').checked ? 1 : 0;

    if (!event_code) return showToast('Selecione o evento gatilho.', 'warning');
    if (!template_id) return showToast('Selecione o template de e-mail.', 'warning');

    // Build recipients JSON
    const selectedChips = [...document.querySelectorAll('.recip-chip.selected')].map(c => c.dataset.recip);
    const customEmail   = document.getElementById('mCustomEmail').value.trim();
    const recipients = {
        to:        selectedChips.filter(r => !r.startsWith('cc:')),
        cc:        [],
        bcc:       [],
        custom_to: customEmail ? [customEmail] : []
    };

    if (!selectedChips.length && !customEmail) {
        return showToast('Defina pelo menos um destinatário.', 'warning');
    }

    const payload = { event_code, template_id: parseInt(template_id), delay_minutes: delay, is_active, recipients_json: JSON.stringify(recipients) };
    if (id) payload.id = parseInt(id);

    try {
        const res  = await fetch('api_comms.php?action=save_automation', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.success) {
            showToast('Automação salva!', 'success');
            closeModal();
            loadDashboard();
        } else {
            showToast('Erro: ' + data.message, 'error');
        }
    } catch(e) { showToast('Falha na conexão', 'error'); }
}

async function deleteAuto(id) {
    if (!confirm('Excluir esta automação?')) return;
    try {
        const res  = await fetch('api_comms.php?action=delete_automation', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const data = await res.json();
        if (data.success) { showToast('Excluída!', 'success'); closeModal(); loadDashboard(); }
        else showToast('Erro: ' + data.message, 'error');
    } catch(e) { showToast('Falha', 'error'); }
}

// =====================================================================
// HELPERS
// =====================================================================
function formatDelay(mins) {
    if (mins < 60)   return mins + 'min';
    if (mins < 1440) return (mins/60) + 'h';
    if (mins < 10080) return Math.round(mins/1440) + ' dia' + (mins/1440 > 1 ? 's' : '');
    return Math.round(mins/10080) + ' semana' + (mins/10080 > 1 ? 's' : '');
}

function formatDate(str) {
    if (!str) return '';
    const d = new Date(str);
    const now = new Date();
    const diff = Math.floor((now - d) / 60000);
    if (diff < 60)   return diff + 'min atrás';
    if (diff < 1440) return Math.floor(diff/60) + 'h atrás';
    if (diff < 10080) return Math.floor(diff/1440) + 'd atrás';
    return d.toLocaleDateString('pt-BR', {day:'2-digit',month:'short'});
}

function escHtml(str) {
    return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function emptyState() {
    return `<div class="text-center py-20 text-gray-400">
        <i class="fas fa-robot text-5xl mb-4 opacity-30"></i>
        <p class="text-lg font-medium">Nenhum evento encontrado</p>
        <p class="text-sm mt-1">Execute a migração do banco de dados primeiro.</p>
    </div>`;
}

function showToast(msg, type = 'info') {
    if (typeof Swal !== 'undefined') {
        Swal.fire({ toast: true, position: 'top-end', icon: type, title: msg, showConfirmButton: false, timer: 2500 });
    }
}

// =====================================================================
// INIT
// =====================================================================
document.addEventListener('DOMContentLoaded', () => {
    loadDashboard();

    // Event delegation: edit buttons use data-attributes to avoid JSON-in-HTML issues
    document.getElementById('dashboardContainer').addEventListener('click', e => {
        const btn = e.target.closest('.btn-edit-auto');
        if (!btn) return;
        const autoId    = parseInt(btn.dataset.autoId);
        const eventCode = btn.dataset.eventCode;
        // Find the automation object in loaded data
        let foundAuto = null;
        for (const grp of _data.grouped || []) {
            for (const evt of grp.events || []) {
                for (const a of evt.automations || []) {
                    if (a.id === autoId) { foundAuto = a; break; }
                }
                if (foundAuto) break;
            }
            if (foundAuto) break;
        }
        if (foundAuto) openModal(eventCode, foundAuto);
    });
});

</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

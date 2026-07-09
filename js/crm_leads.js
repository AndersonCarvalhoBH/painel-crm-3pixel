
// js/crm_leads.js

const STATUSES = ['new', 'contacted', 'qualified', 'proposal', 'negotiation', 'won', 'lost'];

const STATUS_LABELS = {
    'new': 'Novo',
    'contacted': 'Contatado',
    'qualified': 'Qualificado',
    'proposal': 'Proposta',
    'negotiation': 'Negociação',
    'won': 'Ganho (Convertido)',
    'lost': 'Perdido'
};

const STATUS_COLORS = {
    'new': 'bg-blue-100 text-blue-800 border-blue-200',
    'contacted': 'bg-yellow-100 text-yellow-800 border-yellow-200',
    'qualified': 'bg-purple-100 text-purple-800 border-purple-200',
    'proposal': 'bg-indigo-100 text-indigo-800 border-indigo-200',
    'negotiation': 'bg-orange-100 text-orange-800 border-orange-200',
    'won': 'bg-green-100 text-green-800 border-green-200',
    'lost': 'bg-red-100 text-red-800 border-red-200'
};

let leadsData = [];
let currentLeadId = null;

$(document).ready(function () {
    loadLeads();
    loadStats();
    initModals();

    $('#searchLead').on('keyup', function () {
        const term = $(this).val().toLowerCase();
        if (term.length > 2 || term.length === 0) {
            loadLeads(term);
        }
    });


    $('.tab-btn').on('click', function () {
        // Handle visual tab switch
        const tab = $(this).data('tab');

        // Remove active class from all
        $('.tab-btn').removeClass('active-tab border-blue-500 text-blue-600').addClass('border-transparent text-gray-500');
        // Add to current
        $(this).addClass('active-tab border-blue-500 text-blue-600').removeClass('border-transparent text-gray-500');

        // Content
        $('.tab-content').addClass('hidden');
        $('#tab-' + tab).removeClass('hidden');

        // Load data if needed
        if (tab === 'proposals' && currentLeadId) loadLeadProposals(currentLeadId);
        if (tab === 'activity' && currentLeadId) loadLeadActivity(currentLeadId);
        if (tab === 'notes' && currentLeadId) loadLeadNotes(currentLeadId);
        if (tab === 'meetings' && currentLeadId) loadLeadMeetings(currentLeadId);
    });
});

function loadLeads(search = '') {
    $.ajax({
        url: 'api_leads.php',
        method: 'GET',
        data: { action: 'list', search: search },
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                leadsData = response.leads;
                renderBoard(response.leads);
            }
        }
    });
}

function renderBoard(leads) {
    const board = $('#board');
    board.empty();

    STATUSES.forEach(status => {
        const statusLeads = leads.filter(l => l.status === status);
        const columnHtml = `
            <div class="flex flex-col h-full bg-gray-100 rounded-lg shrink-0 kanban-column border border-gray-200 shadow-sm overflow-hidden" data-status="${status}">
                <div class="p-3 bg-white border-b border-gray-200 flex justify-between items-center sticky top-0 z-10">
                    <h3 class="font-bold text-gray-700 text-sm uppercase tracking-wider flex items-center">
                        <span class="w-3 h-3 rounded-full mr-2 ${getStatusDotColor(status)}"></span>
                        ${STATUS_LABELS[status]}
                    </h3>
                    <span class="bg-gray-100 text-gray-600 text-xs font-bold px-2 py-0.5 rounded-full count-badge">${statusLeads.length}</span>
                </div>
                <div class="flex-1 overflow-y-auto p-2 space-y-3 custom-scrollbar kanban-list" id="list-${status}" data-status="${status}">
                    ${statusLeads.map(lead => renderCard(lead)).join('')}
                </div>
                ${status === 'won' ? '' : `
                <div class="p-2 border-t border-gray-200 bg-gray-50">
                    <button onclick="openNewLeadModal('${status}')" class="w-full py-1.5 text-xs font-medium text-gray-500 hover:text-blue-600 hover:bg-blue-50 rounded dashed border border-gray-300 hover:border-blue-300 transition-colors">
                        + Adicionar
                    </button>
                </div>
                `}
            </div>
        `;
        board.append(columnHtml);
    });
    initSortable();
}

function getStatusDotColor(status) {
    if (status === 'won') return 'bg-green-500';
    if (status === 'lost') return 'bg-red-500';
    if (status === 'new') return 'bg-blue-500';
    return 'bg-gray-400';
}

function renderCard(lead) {
    const valueFormatted = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(lead.value || 0);
    const dateFormatted = new Date(lead.created_at).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
    const phone = lead.mobile_phone || lead.phone;
    let waLink = '';
    if (phone) {
        waLink = `https://wa.me/55${phone.replace(/\D/g, '')}`;
    }

    return `
        <div class="bg-white p-3 rounded-lg shadow-sm border border-gray-200 card-lead relative group" onclick="openLeadDetail(${lead.id})" data-id="${lead.id}">
            <div class="flex justify-between items-start mb-2">
                <span class="text-xs font-bold text-gray-500">#${lead.id}</span>
                <span class="text-xs text-gray-400">${dateFormatted}</span>
            </div>
            <h4 class="font-semibold text-gray-800 text-sm leading-tight mb-1 truncate">${lead.name}</h4>
            ${lead.company_name ? `<p class="text-xs text-gray-500 truncate mb-2"><i class="far fa-building mr-1"></i>${lead.company_name}</p>` : ''}
            <div class="flex items-center justify-between mt-3">
                <span class="text-xs font-medium text-gray-700 bg-gray-100 px-2 py-1 rounded">${valueFormatted}</span>
                <div class="flex items-center space-x-2">
                    ${waLink ? `<a href="${waLink}" target="_blank" onclick="event.stopPropagation()" class="text-green-500 hover:text-green-600 transition-colors transform hover:scale-110"><i class="fab fa-whatsapp text-lg"></i></a>` : ''}
                    ${lead.assigned_to_name ? `<div class="w-6 h-6 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-xs font-bold">${lead.assigned_to_name.substring(0, 2).toUpperCase()}</div>` : ''}
                </div>
            </div>
        </div>
    `;
}

function initSortable() {
    STATUSES.forEach(status => {
        const list = document.getElementById(`list-${status}`);
        if (list) {
            new Sortable(list, {
                group: 'leads',
                animation: 150,
                ghostClass: 'ghost-card',
                onEnd: function (evt) {
                    const itemEl = evt.item;
                    const newStatus = evt.to.getAttribute('data-status');
                    const oldStatus = evt.from.getAttribute('data-status');
                    const leadId = itemEl.getAttribute('data-id');
                    if (newStatus !== oldStatus) {
                        updateLeadStatus(leadId, newStatus);
                    }
                }
            });
        }
    });
}

function updateLeadStatus(id, newStatus) {
    if (newStatus === 'won') confirmConversion(id);
    $.ajax({
        url: 'api_leads.php?action=update',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ id: id, status: newStatus }),
        success: function (response) {
            if (!response.success) loadLeads();
            else {
                const lead = leadsData.find(l => l.id == id);
                if (lead) lead.status = newStatus;
                loadLeads();
                loadStats();
            }
        }
    });
}

function openLeadDetail(id) {
    Swal.showLoading();
    $.ajax({
        url: 'api_leads.php',
        method: 'GET',
        data: { action: 'get', id: id },
        dataType: 'json',
        success: function (response) {
            Swal.close();
            if (response.success) {
                const lead = response.lead;
                currentLeadId = lead.id;
                populateViewModal(lead);
                $('#modalLeadDetail').removeClass('hidden');

                // Load default tab (Profile) data? already in populateViewModal
                // Switch to Profile Tab
                $('[data-tab="profile"]').click();
            }
        }
    });
}

function populateViewModal(lead) {
    $('#viewLeadName').text(lead.name);
    $('#viewLeadId').text('#' + lead.id);
    $('#viewLeadValue').text(new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(lead.value || 0));
    $('#viewLeadCreated').text(new Date(lead.created_at).toLocaleDateString('pt-BR'));
    $('#viewLeadStatusLabel').text(STATUS_LABELS[lead.status] || lead.status);
    const colorClass = STATUS_COLORS[lead.status] || 'bg-gray-400';
    $('#viewLeadStatusColor').attr('class', 'w-3 h-3 rounded-full mr-2 ' + colorClass.split(' ')[0].replace('100', '500'));

    // Fields
    $('#viewLeadNameTable').text(lead.name);
    $('#viewLeadCompany').text(lead.company_name || '--');
    $('#viewLeadEmail').text(lead.email || '--').attr('href', lead.email ? 'mailto:' + lead.email : '#');
    $('#viewLeadPhone').text(lead.phone || lead.mobile_phone || '--');
    $('#viewLeadWebsite').text(lead.website || '--').attr('href', lead.website ? (lead.website.startsWith('http') ? lead.website : 'http://' + lead.website) : '#');
    $('#viewLeadSource').text(lead.source || '--');
    $('#viewLeadAssigned').text(lead.assigned_to_name || '--');
    $('#viewLeadAddress').text(lead.address || '--');
    let loc = []; if (lead.city) loc.push(lead.city); if (lead.state) loc.push(lead.state);
    $('#viewLeadCityState').text(loc.length ? loc.join('/') : '--');
    $('#viewLeadDescription').text(lead.notes || '--');
}

// --- TAB LOADERS ---

function loadLeadProposals(id) {
    $('#viewLeadProposalsList').html('<p class="text-gray-500">Carregando...</p>');

    $.ajax({
        url: 'api_documents.php',
        method: 'GET',
        data: { action: 'list', type: 'proposal', lead_id: id },
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                renderProposals(response.documents);
            } else {
                $('#viewLeadProposalsList').html('<p class="text-red-500">Erro ao carregar propostas.</p>');
            }
        }
    });
}

function renderProposals(docs) {
    const list = $('#viewLeadProposalsList');
    list.empty();

    if (!docs || docs.length === 0) {
        list.html('<div class="text-center py-8 text-gray-500">Nenhuma proposta encontrada.</div>');
        return;
    }

    docs.forEach(doc => {
        const date = new Date(doc.created_at).toLocaleDateString('pt-BR');
        const val = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(doc.value);
        let statusBadge = '<span class="px-2 py-1 bg-gray-100 text-gray-600 rounded text-xs">Rascunho</span>';
        if (doc.status == 'sent') statusBadge = '<span class="px-2 py-1 bg-blue-100 text-blue-600 rounded text-xs">Enviado</span>';
        if (doc.status == 'accepted') statusBadge = '<span class="px-2 py-1 bg-green-100 text-green-600 rounded text-xs">Aceito</span>';
        if (doc.status == 'rejected') statusBadge = '<span class="px-2 py-1 bg-red-100 text-red-600 rounded text-xs">Recusado</span>';

        const html = `
            <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm flex justify-between items-center hover:bg-gray-50 transition-colors">
                <div>
                    <h4 class="font-bold text-gray-800 text-sm mb-1">${doc.title}</h4>
                    <div class="text-xs text-gray-500 flex items-center space-x-3">
                        <span><i class="far fa-calendar-alt mr-1"></i> ${date}</span>
                        <span><i class="fas fa-tag mr-1"></i> ${val}</span>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    ${statusBadge}
                    <div class="flex items-center space-x-2">
                        <a href="document_edit.php?id=${doc.id}" class="text-blue-600 hover:text-blue-800 p-1" title="Editar"><i class="fas fa-edit"></i></a>
                        <a href="view_document.php?h=${doc.hash || ''}" target="_blank" class="text-gray-500 hover:text-gray-700 p-1" title="Visualizar Link Público"><i class="fas fa-external-link-alt"></i></a>
                        <button onclick="deleteProposal(${doc.id})" class="text-red-500 hover:text-red-700 p-1" title="Excluir"><i class="fas fa-trash-alt"></i></button>
                    </div>
                </div>
            </div>
        `;
        list.append(html);
    });
}

function deleteProposal(id) {
    Swal.fire({
        title: 'Excluir Proposta',
        text: 'Tem certeza que deseja excluir esta proposta? Esta ação não pode ser desfeita.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sim, excluir',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'api_documents.php?action=delete',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ id: id }),
                success: function (res) {
                    if (res.success) {
                        Swal.fire('Excluído!', 'A proposta foi removida.', 'success');
                        loadLeadProposals(currentLeadId);
                    } else {
                        Swal.fire('Erro', res.message, 'error');
                    }
                }
            });
        }
    });
}

function loadLeadMeetings(id) {
    const list = $('#viewLeadMeetingsList');
    list.html('<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-gray-400 text-3xl"></i></div>');

    $.get('api_calendar.php', { action: 'get_meetings', lead_id: id }, function (res) {
        list.empty();
        if (res.success && res.meetings.length > 0) {
            res.meetings.forEach(meet => {
                const date = new Date(meet.start_time).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
                const end = new Date(meet.end_time).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });

                let badgeClass = 'bg-blue-100 text-blue-700';
                if (meet.status === 'completed') badgeClass = 'bg-green-100 text-green-700';
                if (meet.status === 'canceled') badgeClass = 'bg-red-100 text-red-700';

                const html = `
                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-100 hover:border-blue-200 transition shadow-sm group">
                        <div class="flex justify-between items-start">
                            <div>
                                <h4 class="font-bold text-gray-800 mb-1">${meet.title}</h4>
                                <div class="text-sm text-gray-600 flex flex-wrap gap-x-4">
                                    <span><i class="far fa-calendar-alt mr-1"></i> ${date} - ${end}</span>
                                    <span><i class="far fa-user mr-1"></i> Por: ${meet.organizer_name}</span>
                                </div>
                            </div>
                            <span class="px-2 py-1 rounded-full text-xs font-bold ${badgeClass}">${meet.status.toUpperCase()}</span>
                        </div>
                        <div class="mt-4 flex gap-2">
                             <a href="${meet.meet_link}" target="_blank" class="flex-1 bg-red-600 hover:bg-red-700 text-white text-xs font-bold py-2 px-3 rounded-lg text-center transition">
                                <i class="fab fa-google mr-1"></i> ENTRAR NO MEET
                             </a>
                             <a href="https://calendar.google.com/calendar/r/eventedit/${meet.google_event_id}" target="_blank" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-600 text-xs font-bold py-2 px-3 rounded-lg transition" title="Ver no Google Calendar">
                                <i class="far fa-calendar-check"></i>
                             </a>
                        </div>
                    </div>
                `;
                list.append(html);
            });
        } else {
            list.html('<div class="text-center py-12 text-gray-500"><i class="fas fa-video-slash text-3xl mb-3 block opacity-20"></i>Nenhuma reunião agendada para este lead.</div>');
        }
    });
}
function loadLeadNotes(id) {
    // Re-fetch lead to get latest interactions
    $.get('api_leads.php', { action: 'get', id: id }, function (res) {
        if (res.success && res.lead.interactions) {
            renderNotes(res.lead.interactions);
        }
    }, 'json');
}

function renderNotes(list) {
    const container = $('#viewLeadNotesList');
    container.empty();
    const notes = list.filter(i => i.type === 'note');

    if (notes.length === 0) {
        container.html('<p class="text-gray-400 text-sm text-center">Nenhuma nota registrada.</p>');
        return;
    }

    notes.forEach(item => {
        const date = new Date(item.created_at).toLocaleString('pt-BR');
        const user = item.user_name || 'Sistema';
        container.append(`
            <div class="bg-white p-3 rounded shadow-sm border border-gray-100">
                <div class="flex justify-between items-center mb-1">
                    <span class="font-bold text-xs text-blue-600">${user}</span>
                    <span class="text-xs text-gray-400">${date}</span>
                </div>
                <p class="text-gray-700 text-sm whitespace-pre-wrap">${item.description}</p>
            </div>
        `);
    });
}

function loadLeadActivity(id) {
    $.get('api_leads.php', { action: 'get', id: id }, function (res) {
        if (res.success && res.lead.interactions) {
            renderActivity(res.lead.interactions);
        }
    }, 'json');
}

function renderActivity(list) {
    const container = $('#viewLeadActivityList');
    container.empty();

    if (list.length === 0) {
        container.html('<p class="text-gray-400 text-sm">Histórico vazio.</p>');
        return;
    }

    list.forEach(item => {
        const date = new Date(item.created_at).toLocaleString('pt-BR');
        const user = item.user_name || 'Sistema';
        let icon = '<i class="fas fa-sticky-note bg-blue-100 text-blue-600 p-1 rounded-full text-xs"></i>';
        if (item.type === 'status') icon = '<i class="fas fa-exchange-alt bg-purple-100 text-purple-600 p-1 rounded-full text-xs"></i>';

        container.append(`
            <div class="relative flex items-start space-x-3 pb-6 border-l-2 border-gray-100 last:border-0 pl-4" style="margin-left: -1px;">
                <div class="absolute -left-[9px] top-1 bg-white">
                    ${icon}
                </div>
                <div>
                     <p class="text-sm text-gray-800">${item.description}</p>
                     <div class="text-xs text-gray-400 mt-1">
                        ${user} - ${date}
                     </div>
                </div>
            </div>
        `);
    });
}

function addInteraction() {
    const desc = $('#newInteractionNote').val();
    if (!desc.trim()) return;

    $.ajax({
        url: 'api_leads.php?action=add_interaction',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ lead_id: currentLeadId, description: desc, type: 'note' }),
        success: function (res) {
            if (res.success) {
                $('#newInteractionNote').val('');
                loadLeadNotes(currentLeadId);
                Swal.fire({ position: 'top-end', icon: 'success', title: 'Nota adicionada', showConfirmButton: false, timer: 1000, toast: true });
            }
        }
    });
}

function createNewProposalForLead() {
    $.get('api_documents.php', { action: 'list_templates', type: 'proposal' }, function (tplRes) {
        if (tplRes.success && tplRes.templates && tplRes.templates.length > 0) {
            let options = {};
            tplRes.templates.forEach(tpl => {
                options[tpl.id] = tpl.name;
            });

            Swal.fire({
                title: 'Selecione um Modelo',
                input: 'select',
                inputOptions: options,
                inputPlaceholder: 'Escolha o modelo da proposta',
                showCancelButton: true,
                confirmButtonText: 'Criar Proposta',
                cancelButtonText: 'Cancelar',
                inputValidator: (value) => {
                    return new Promise((resolve) => {
                        if (value) {
                            resolve();
                        } else {
                            resolve('Você precisa selecionar um modelo.');
                        }
                    });
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    createProposalAPI(result.value);
                }
            });
        } else {
            Swal.fire({
                title: 'Nenhum Modelo Encontrado',
                text: 'Não existem modelos de proposta cadastrados. Deseja criar uma proposta em branco?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sim, criar em branco',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    createProposalAPI(0);
                }
            });
        }
    }, 'json');
}

function createProposalAPI(templateId) {
    Swal.showLoading();
    $.ajax({
        url: 'api_documents.php?action=create',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            type: 'proposal',
            target_type: 'lead',
            target_id: currentLeadId,
            template_id: templateId
        }),
        success: function (res) {
            if (res.success) {
                window.location.href = 'document_edit.php?id=' + res.id;
            } else {
                Swal.fire('Erro', res.message, 'error');
            }
        },
        error: function () {
            Swal.fire('Erro', 'Falha ao criar proposta.', 'error');
        }
    });
}

// Global Exports
window.openNewLeadModal = openNewLeadModal;
window.openLeadDetail = openLeadDetail;
window.editLeadFromView = editLeadFromView;
window.convertLeadFromView = convertLeadFromView;
window.switchTab = switchTab;
window.addInteraction = addInteraction;
window.loadLeadProposals = loadLeadProposals;
window.loadLeadMeetings = loadLeadMeetings;
window.loadLeadActivity = loadLeadActivity;
window.createNewProposalForLead = createNewProposalForLead;
window.deleteProposal = deleteProposal;
window.openMeetScheduleForLead = openMeetScheduleForLead;

function openMeetScheduleForLead() {
    if (!currentLeadId) return;
    const lead = leadsData.find(l => l.id == currentLeadId);
    let name = '';
    let email = '';

    if (lead) {
        name = lead.name;
        email = lead.email;
    } else {
        name = $('#viewLeadName').text();
        email = $('#viewLeadEmail').text();
    }

    if (typeof openScheduleMeetingModal === 'function') {
        openScheduleMeetingModal('lead', currentLeadId, name, email);
    }
}

function switchTab(tab) { /* dummy definition if needed, mostly handled by event */ }
function openNewLeadModal(status = 'new', lead = null) {
    // Basic logic repeated from previous Step 1911, simplified
    $('#formNewLead')[0].reset();
    $('#newLeadStatus').val(status);
    if (lead) {
        $('#leadId').val(lead.id);
        $('#modalLeadTitle').text('Editar Lead #' + lead.id);
        $('#leadNameInput').val(lead.name);
        $('#leadEmailInput').val(lead.email);
        $('#leadPhoneInput').val(lead.phone || lead.mobile_phone);
        $('#leadValue').val(new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2 }).format(lead.value || 0));
        $('#leadCompanyInput').val(lead.company_name);
        $('#leadWebsiteInput').val(lead.website);
        $('#leadAddressInput').val(lead.address);
        $('#leadCityInput').val(lead.city);
        $('#leadStateInput').val(lead.state);
        $('#leadZipCodeInput').val(lead.zip_code);
        $('#leadCountryInput').val(lead.country);
        $('#leadNotesInput').val(lead.notes);
        if (lead.source) $('#newLeadSource').val(lead.source);
        if (lead.assigned_to) $('#assignedToSelect').val(lead.assigned_to);
        if (lead.service_type_id) $('#serviceTypeSelect').val(lead.service_type_id);
    } else {
        $('#leadId').val('');
        $('#modalLeadTitle').text('Adicionar novo Lead');
    }
    document.getElementById('modalNewLead').classList.remove('hidden');
}

function editLeadFromView() {
    if (!currentLeadId) return;
    const lead = leadsData.find(l => l.id == currentLeadId);
    if (lead) {
        $('#modalLeadDetail').addClass('hidden');
        openNewLeadModal(lead.status, lead);
    } else {
        $.get('api_leads.php', { action: 'get', id: currentLeadId }, function (res) {
            if (res.success) {
                $('#modalLeadDetail').addClass('hidden');
                openNewLeadModal(res.lead.status, res.lead);
            }
        }, 'json');
    }
}
function convertLeadFromView() { if (currentLeadId) confirmConversion(currentLeadId); }
function confirmConversion(id) { Swal.fire('Em breve', 'Conversão será ativada.', 'info'); }

function loadStats() {
    $.get('api_leads.php', { action: 'get_stats' }, function (res) {
        if (res.success && res.stats) {
            $('#statTotalLeads').text(res.stats.total);
            $('#statActiveLeads').text(res.stats.active);
            $('#statWonLeads').text(res.stats.won);
            $('#statConversionRate').text(res.stats.conversion_rate.toString().replace('.', ',') + '%');
            $('#statPipelineValue').text(new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(res.stats.pipeline_value));
        }
    }, 'json');
}

function initModals() { }

<script>
// Communication Hub Logic

    function switchCommsTab(tabName) {
        // UI Updates
        document.querySelectorAll('.comms-tab').forEach(t => {
            t.classList.remove('border-blue-600', 'text-blue-600');
            t.classList.add('border-transparent', 'text-gray-500');
        });
    const btn = document.querySelector(`.comms-tab[data-tab="${tabName}"]`);
    if(btn) {
        btn.classList.add('border-blue-600', 'text-blue-600');
    btn.classList.remove('border-transparent', 'text-gray-500');
    }

    document.querySelectorAll('.comms-content').forEach(c => c.classList.add('hidden'));
    const content = document.getElementById(`comms-tab-${tabName}`);
    if(content) content.classList.remove('hidden');

    // Load Data
    try {
        if (tabName === 'notifications') loadAdminNotifications();
    if (tabName === 'templates') loadEmailTemplates();
    if (tabName === 'automations') loadEmailAutomationsTable();
    if (tabName === 'queue') loadEmailQueueTable();
    if (tabName === 'overview') loadCommsOverview();
    if (tabName === 'layout') loadEmailLayout();
    if (tabName === 'smtp') loadSmtpConfig();
    } catch(e) {
        console.error('Erro switchCommsTab:', e);
    }
}

    function loadCommsOverview() {
        // Load Stats
        fetch('api_comms.php?action=stats')
            .then(r => r.json())
            .then(data => {
                if (data.success && data.stats) {
                    if (document.getElementById('statsEmailsSent')) document.getElementById('statsEmailsSent').innerText = data.stats.emails_today || 0;
                    if (document.getElementById('statsNotifsSent')) document.getElementById('statsNotifsSent').innerText = data.stats.notifications_total || 0;
                    if (document.getElementById('statsQueuePending')) document.getElementById('statsQueuePending').innerText = data.stats.queue_pending || 0;
                    if (document.getElementById('statsQueueFailed')) document.getElementById('statsQueueFailed').innerText = data.stats.queue_failed || 0;
                }
            })
            .catch(err => console.error('Erro stats:', err));

    // Load Logs
    fetch('api_comms.php?action=list_logs')
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                const tbody = document.getElementById('overviewLogsBody');
    if(!tbody) return;

    if (data.logs.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3" class="text-center py-4 text-gray-500">Nenhum registro recente</td></tr>';
    return;
                }
                tbody.innerHTML = data.logs.slice(0, 5).map(log => {
        let statusBadge = '';
    if (log.status === 'sent') {
        statusBadge = `<span class="px-2 py-0.5 rounded text-xs font-semibold bg-green-100 text-green-800">Enviado</span>`;
                    } else {
        statusBadge = `<span class="px-2 py-0.5 rounded text-xs font-semibold bg-red-100 text-red-800">Falha</span>`;
                    }
    return `
    <tr>
        <td class="px-3 py-2 font-medium text-gray-900">${log.event_code}</td>
        <td class="px-3 py-2 text-gray-600 truncate max-w-xs" title="${log.to_emails}">${log.to_emails}</td>
        <td class="px-3 py-2">${statusBadge}</td>
    </tr>
                `}).join('');
            }
        })
    .catch(console.error);

    // Automations Preview
    fetch('api_comms.php?action=list_automations')
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                const list = document.getElementById('overviewAutomationsList');
    if(!list) return;

    if(data.automations.length === 0) {
        list.innerHTML = '<p class="text-gray-500 text-sm">Nenhuma automação ativa</p>';
    return;
                }
                list.innerHTML = data.automations.filter(a => a.is_active == 1).slice(0, 3).map(a => `
    <div class="flex items-center gap-3 p-2 bg-gray-50 rounded-lg">
        <div class="bg-green-100 text-green-600 p-1.5 rounded"><i class="fas fa-bolt text-xs"></i></div>
        <div>
            <p class="text-sm font-medium text-gray-900">${a.event_name || a.event_code}</p>
            <p class="text-xs text-gray-500">${a.template_name || 'Sem template'}</p>
        </div>
    </div>
    `).join('');
            }
        })
    .catch(console.error);
}

    // SMTP Logic
    function loadSmtpConfig() {
        fetch('api_comms.php?action=get_smtp')
            .then(r => r.json())
            .then(data => {
                if (data.success && data.config) {
                    const cfg = data.config;
                    const isResend = (cfg.host || '').includes('resend.com');
                    document.getElementById('smtpType').value = isResend ? 'resend' : 'custom';

                    document.getElementById('smtpHost').value = cfg.host || '';
                    document.getElementById('smtpPort').value = cfg.port || '';
                    document.getElementById('smtpUser').value = cfg.user || '';
                    document.getElementById('smtpPass').value = cfg.pass || '';
                    document.getElementById('smtpSecure').value = cfg.secure || 'tls';
                    document.getElementById('smtpFromEmail').value = cfg.from_email || '';
                    document.getElementById('smtpFromName').value = cfg.from_name || '';
                    document.getElementById('smtpReplyTo').value = cfg.reply_to || '';

                    toggleSmtpType();
                }
            });
}

    function saveSmtpConfig() {
    const type = document.getElementById('smtpType').value;
    const data = {
        type: type,
    host: document.getElementById('smtpHost').value,
    port: document.getElementById('smtpPort').value,
    user: document.getElementById('smtpUser').value,
    pass: document.getElementById('smtpPass').value,
    secure: document.getElementById('smtpSecure').value,
    from_email: document.getElementById('smtpFromEmail').value,
    from_name: document.getElementById('smtpFromName').value,
    reply_to: document.getElementById('smtpReplyTo').value
    };

    fetch('api_comms.php?action=save_smtp', {
        method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(data => {
        if(data.success) Swal.fire('Sucesso', 'Configurações salvas!', 'success');
    else Swal.fire('Erro', data.message, 'error');
    });
}

    function toggleSmtpType() {
    const isResend = document.getElementById('smtpType').value === 'resend';
    if (isResend) {
        document.getElementById('smtpHost').value = 'smtp.resend.com';
    document.getElementById('smtpPort').value = '465';
    document.getElementById('smtpUser').value = 'resend';
    document.getElementById('smtpSecure').value = 'ssl';
    document.getElementById('smtpPassHelp').innerText = 'Cole sua API Key (re_...)';
        ['smtpHost', 'smtpPort', 'smtpUser', 'smtpSecure'].forEach(id => {
        document.getElementById(id).readOnly = true;
    document.getElementById(id).classList.add('bg-gray-100');
        });
    } else {
        document.getElementById('smtpPassHelp').innerText = 'Senha do servidor SMTP';
        ['smtpHost', 'smtpPort', 'smtpUser', 'smtpSecure'].forEach(id => {
        document.getElementById(id).readOnly = false;
    document.getElementById(id).classList.remove('bg-gray-100');
        });
    }
}
    function fillResendDefaults() {
        document.getElementById('smtpType').value = 'resend';
    toggleSmtpType();
}
    function togglePassVisibility(id) {
    const el = document.getElementById(id);
    el.type = el.type === 'password' ? 'text' : 'password';
}
    function testSmtpConnection() {
        Swal.fire({
            title: 'Testar Conexão',
            text: 'Salve antes de testar.',
            showCancelButton: true,
            confirmButtonText: 'Testar Agora'
        }).then((res) => {
            if (res.isConfirmed) {
                Swal.showLoading();
                fetch('trigger_queue.php')
                    .then(r => r.text())
                    .then(text => Swal.fire({ title: 'Resultado', html: '<pre class="text-left text-xs p-2">' + text + '</pre>', width: '600px' }));
            }
        });
}

    // Layout Logic
    function loadEmailLayout() {
        fetch('api_comms.php?action=get_layout')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('layoutHeaderHtml').value = data.layouts.header || '';
                    document.getElementById('layoutFooterHtml').value = data.layouts.footer || '';
                }
            });
}
    function saveEmailLayout() {
    const layout = {
        header: document.getElementById('layoutHeaderHtml').value,
    footer: document.getElementById('layoutFooterHtml').value
    };
    fetch('api_comms.php?action=save_layout', {method:'POST', body:JSON.stringify(layout)})
    .then(r => r.json())
    .then(data => {
        if(data.success) Swal.fire('Sucesso', 'Layout salvo!', 'success');
    else Swal.fire('Erro', 'Falha ao salvar', 'error');
    });
}

    // Templates Logic
    function loadEmailTemplates() {
    const container = document.getElementById('emailTemplatesList');
    container.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin"></i> Carregando templates...</div>';

    fetch('api_comms.php?action=list_templates')
        .then(r => r.json())
        .then(data => {
            if(data.success) renderTemplatesAccordion(data.templates || []);
    else container.innerHTML = '<p class="text-red-500">Erro ao carregar templates</p>';
        })
        .catch(e => container.innerHTML = '<p class="text-red-500">Erro de conexão</p>');
}

    function renderTemplatesAccordion(templates) {
    const container = document.getElementById('emailTemplatesList');
    if(!templates.length) {
        container.innerHTML = '<p class="text-center text-gray-500 py-8">Nenhum template encontrado.</p>';
    return;
    }
    let html = '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">';
    templates.forEach(tpl => {
            html += `
            <div class="bg-white border border-gray-200 p-4 rounded-lg shadow-sm hover:shadow-md transition">
                <div class="flex justify-between mb-2">
                    <h4 class="font-bold text-gray-900 truncate">${tpl.name}</h4>
                    <span class="text-xs px-2 py-0.5 rounded bg-gray-100">${tpl.category || 'Geral'}</span>
                </div>
                <p class="text-xs text-gray-500 mb-3 truncate">Assunto: ${tpl.subject}</p>
                <div class="flex justify-end gap-2">
                     <button onclick="openEmailEditor(${tpl.id})" class="text-blue-600 text-sm hover:underline">Editar</button>
                     <button onclick="deleteEmailTemplate(${tpl.id})" class="text-red-600 text-sm hover:underline">Excluir</button>
                </div>
            </div>
        `;
    });
        html += '</div>';
    container.innerHTML = html;
}

    // Queue Logic
    function loadEmailQueueTable() {
    const tbody = document.getElementById('emailQueueTableBody');
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>';

    fetch('api_comms.php?action=list_queue')
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                if(!data.queue.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">Fila vazia</td></tr>';
    return;
                }
                tbody.innerHTML = data.queue.map(q => `
    <tr class="border-b border-gray-50 hover:bg-gray-50">
        <td class="px-4 py-2">#${q.id}</td>
        <td class="px-4 py-2">${q.event_code}</td>
        <td class="px-4 py-2">${q.to_email || 'N/A'}</td>
        <td class="px-4 py-2"><span class="badge badge-${q.status}">${q.status}</span></td>
        <td class="px-4 py-2">${q.attempts}</td>
        <td class="px-4 py-2 text-red-500 text-xs truncate max-w-xs">${q.last_error || '-'}</td>
        <td class="px-4 py-2">
            ${q.status === 'failed' || q.status === 'canceled' ?
                `<button onclick="retryEmail(${q.id})" class="text-blue-600 hover:underline">Reenviar</button>` : ''}
        </td>
    </tr>
    `).join('');
            }
        });
}

    function retryEmail(id) {
        fetch('api_comms.php?action=retry_queue', { method: 'POST', body: JSON.stringify({ id }) })
            .then(r => r.json()).then(d => {
                if (d.success) {
                    Swal.fire('OK', 'Reenfileirado', 'success');
                    loadEmailQueueTable();
                }
            });
}
    // Stub functions
    function openEmailEditor() {Swal.fire('Info', 'Editor incompleto neste fix rápido.', 'info'); }
    function deleteEmailTemplate(id) { 
    if(confirm('Excluir?')) {
        fetch('api_comms.php?action=delete_template', { method: 'POST', body: JSON.stringify({ id }) })
            .then(r => r.json()).then(d => { if (d.success) loadEmailTemplates(); });
    }
}
    function cancelEmail(id) {
        fetch('api_comms.php?action=cancel_queue', { method: 'POST', body: JSON.stringify({ id }) })
            .then(r => r.json()).then(d => { if (d.success) loadEmailQueueTable(); });
}

    // Automations Logic
    function loadEmailAutomationsTable() {
    const tbody = document.getElementById('automationsTableBody');
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>';
    fetch('api_comms.php?action=list_automations')
    .then(r=>r.json())
    .then(data => {
        if(data.success) {
             if(!data.automations.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-gray-500">Nenhuma automação</td></tr>';
    return;
             }
             tbody.innerHTML = data.automations.map(a => `
    <tr class="border-b border-gray-50 hover:bg-gray-50">
        <td class="px-4 py-3 font-medium">${a.event_name || a.event_code}</td>
        <td class="px-4 py-3">${a.template_name || '-'}</td>
        <td class="px-4 py-3">
            <input type="checkbox" ${a.is_active == 1 ? 'checked' : ''} onchange="toggleAutomation(${a.id}, this.checked)">
        </td>
        <td class="px-4 py-3">${a.delay_minutes} min</td>
        <td class="px-4 py-3">
            <button onclick="openAutomationModal(${a.id})" class="text-blue-600"><i class="fas fa-edit"></i></button>
        </td>
    </tr>
    `).join('');
        }
    });
}
    function toggleAutomation(id, active) {
        fetch('api_comms.php?action=toggle_automation', { method: 'POST', body: JSON.stringify({ id, active }) });
}
    function openAutomationModal() {Swal.fire('Info', 'Editar automação não implementado neste fix.', 'info'); }

    // Notifications
    function loadAdminNotifications() {
    const tbody = document.getElementById('notificationsHistoryBody');
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>';
    fetch('api_notifications.php?action=list_all')
    .then(r=>r.json())
    .then(data => {
        if(data.success && data.notifications) {
            if(!data.notifications.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-gray-500">Nenhuma notificação</td></tr>';
    return;
            }
            tbody.innerHTML = data.notifications.map(n => `
    <tr class="hover:bg-gray-50 border-b border-gray-50">
        <td class="px-4 py-2 font-medium">${n.title}</td>
        <td class="px-4 py-2 text-gray-600 text-sm truncate max-w-xs">${n.message}</td>
        <td class="px-4 py-2 text-xs">${n.user_name || '-'}</td>
        <td class="px-4 py-2 text-xs">${n.type}</td>
        <td class="px-4 py-2 text-xs text-gray-400">${n.created_at}</td>
    </tr>
    `).join('');
        }
    });
}
    function openNotificationModal() {document.getElementById('modalSendNotification').classList.remove('hidden'); }
    function closeNotificationModal() {document.getElementById('modalSendNotification').classList.add('hidden'); }
    // Missing notif helpers
    function toggleNotifTarget() {
    const type = document.getElementById('notifTargetType').value;
    const select = document.getElementById('notifTargetId');
    if (type === 'all_clients') {
        select.classList.add('hidden');
    } else {
        select.classList.remove('hidden');
        // Lazy load logic omitted for brevity, assuming populated or handled elsewhere or simpler
    }
}
    function sendNotificationFromModal() {
    const title = document.getElementById('notifTitle').value;
    const message = document.getElementById('notifMessage').value;
    // ... basic logic ...
    fetch('api_notifications.php', {method: 'POST', body: new FormData(document.querySelector('#modalSendNotification form')) }) // Simplified
    .then(r=>r.json()).then(d => {
        if(d.success) {Swal.fire('Enviado', '', 'success'); closeNotificationModal(); loadAdminNotifications(); }
    else Swal.fire('Erro', d.message, 'error');
    });
}

// Global Init
document.addEventListener('DOMContentLoaded', () => {
    const section = document.getElementById('section-emails');
    if(section && !section.classList.contains('hidden')) {
        loadCommsOverview();
    }
});
</script>

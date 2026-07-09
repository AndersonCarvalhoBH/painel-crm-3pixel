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

$pageTitle = 'Templates - Central de E-mails';
$activeMenu = 'emails-templates';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Header -->
<header class="bg-white border-b border-gray-200 px-8 py-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Modelos de E-mail</h1>
            <p class="text-sm text-gray-500 mt-1">Gerencie layouts e templates de comunicação</p>
        </div>
        <div class="flex gap-2">
             <button onclick="switchTab('templates')" id="btn-templates" class="px-4 py-2 bg-blue-100 text-blue-700 rounded-lg text-sm font-medium hover:bg-blue-200 transition">
                Meus Templates
            </button>
            <button onclick="switchTab('layout')" id="btn-layout" class="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg text-sm font-medium transition">
                Configurar Layout
            </button>
        </div>
    </div>
</header>

<!-- Navegação -->
<div class="bg-white border-b border-gray-200 px-8 py-3">
    <div class="flex items-center gap-2 overflow-x-auto">
        <a href="emails.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-chart-pie mr-2"></i>Visão Geral
        </a>
        <a href="emails_queue.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-list-ol mr-2"></i>Fila de Envio
        </a>
        <a href="emails_notifications.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-bell mr-2"></i>Notificações
        </a>
        <a href="emails_templates.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors bg-blue-600 text-white">
            <i class="fas fa-layer-group mr-2"></i>Templates
        </a>
        <a href="emails_automations.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-bolt mr-2"></i>Automações
        </a>
        <a href="emails_settings.php" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 bg-gray-50">
            <i class="fas fa-cog mr-2"></i>Configurações
        </a>
    </div>
</div>

<!-- Conteúdo -->
<div class="p-8">
    
    <!-- Tab Templates -->
    <div id="tab-templates" class="space-y-6">
        <div class="flex justify-between items-center bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
            <div class="relative w-full max-w-sm">
                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input type="text" id="emailTemplateSearch" onkeyup="filterEmailTemplates()" placeholder="Buscar template..." class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm w-full focus:ring-2 focus:ring-blue-500">
            </div>
            <button onclick="openEditorModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium text-sm shadow-sm transition">
                <i class="fas fa-plus mr-2"></i>Novo Template
            </button>
        </div>

        <div id="emailTemplatesList" class="min-h-[200px]">
            <div class="text-center py-12 text-gray-500">
                <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                <p>Carregando templates...</p>
            </div>
        </div>
    </div>

    <!-- Tab Layout -->
    <div id="tab-layout" class="hidden space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex justify-between items-center mb-6">
                <div>
                        <h3 class="text-lg font-bold text-gray-900">Layout Padrão (Header/Footer)</h3>
                        <p class="text-sm text-gray-500">Configure o cabeçalho e rodapé que envolvem todos os e-mails HTML.</p>
                </div>
                <button onclick="saveEmailLayout()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-medium text-sm shadow-sm transition">
                    <i class="fas fa-save mr-2"></i>Salvar Layout
                </button>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">Cabeçalho (HTML)</label>
                    <p class="text-xs text-gray-500 mb-2">Use <code>{{logo_url}}</code> para inserir o logo da empresa.</p>
                    <textarea id="layoutHeaderHtml" class="w-full h-80 p-4 border border-gray-300 rounded-lg font-mono text-xs bg-gray-50 focus:bg-white focus:ring-2 focus:ring-blue-500 transition resize-none"></textarea>
                </div>
                
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">Rodapé (HTML)</label>
                    <p class="text-xs text-gray-500 mb-2">HTML do rodapé.</p>
                    <textarea id="layoutFooterHtml" class="w-full h-80 p-4 border border-gray-300 rounded-lg font-mono text-xs bg-gray-50 focus:bg-white focus:ring-2 focus:ring-blue-500 transition resize-none"></textarea>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Template -->
<div id="commsModalPreviewTemplate" class="fixed inset-0 bg-black bg-opacity-75 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl mx-4 overflow-hidden h-[80vh] flex flex-col">
        <div class="border-b border-gray-100 px-6 py-4 flex items-center justify-between bg-gray-50">
            <h3 class="font-bold text-gray-900 text-lg">Visualizar Template</h3>
            <button onclick="document.getElementById('commsModalPreviewTemplate').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="flex-1 bg-gray-100 p-4 relative">
             <iframe id="commsPreviewFrame" class="w-full h-full bg-white rounded shadow border-none"></iframe>
             <div id="commsPreviewLoading" class="absolute inset-0 flex items-center justify-center bg-gray-100 bg-opacity-80">
                 <i class="fas fa-spinner fa-spin text-3xl text-blue-600"></i>
             </div>
        </div>
    </div>
</div>

<!-- Modal Send Email (For Using Template) -->
<div id="commsModalSendEmail" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl mx-4 overflow-hidden transform transition-all flex flex-col max-h-[90vh]">
        <div class="border-b border-gray-100 px-6 py-4 flex items-center justify-between bg-gray-50">
            <h3 class="font-bold text-gray-900 text-lg">Usar Template (Envio Avulso)</h3>
            <button onclick="document.getElementById('commsModalSendEmail').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 focus:outline-none"><i class="fas fa-times"></i></button>
        </div>
        <div class="p-6 space-y-4 overflow-y-auto flex-1">
            <div>
                <label class="block text-sm font-medium mb-1">Destinatário</label>
                <input type="text" id="commsEmailTo" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="email@exemplo.com">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Assunto</label>
                <input type="text" id="commsEmailSubject" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Mensagem</label>
                <textarea id="commsEmailBody" class="w-full h-64 p-4 border border-gray-300 rounded-lg font-mono text-sm"></textarea>
            </div>
        </div>
        <div class="bg-gray-50 px-6 py-4 flex justify-end gap-3">
             <button onclick="commsSendEmailSingle()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium"><i class="fas fa-paper-plane mr-2"></i>Enviar</button>
        </div>
    </div>
</div>

<!-- Modal Editor de Template (Novo/Editar) -->
<div id="modalEditorTemplate" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-5xl mx-4 overflow-hidden transform transition-all flex flex-col h-[90vh]">
        <div class="border-b border-gray-100 px-6 py-4 flex items-center justify-between bg-gray-50">
            <h3 class="font-bold text-gray-900 text-lg" id="editorTitle">Editar Template</h3>
            <button onclick="document.getElementById('modalEditorTemplate').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 focus:outline-none"><i class="fas fa-times"></i></button>
        </div>
        <div class="flex flex-1 overflow-hidden">
            <!-- Form -->
            <div class="w-2/3 p-6 space-y-4 overflow-y-auto border-r border-gray-100">
                <input type="hidden" id="editTplId">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Nome do Template</label>
                        <input type="text" id="editTplName" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Categoria</label>
                        <select id="editTplCategory" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="geral">Geral</option>
                            <option value="financeiro">Financeiro</option>
                            <option value="tickets">Tickets</option>
                            <option value="hosting">Hospedagem</option>
                            <option value="projeto">Projeto</option>
                            <option value="auth">Autenticação</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Assunto do E-mail</label>
                    <input type="text" id="editTplSubject" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex-1 flex flex-col">
                    <label class="block text-sm font-medium mb-1">Conteúdo HTML</label>
                    <textarea id="editTplContent" class="w-full flex-1 p-4 border border-gray-300 rounded-lg font-mono text-sm focus:ring-2 focus:ring-blue-500 min-h-[300px]"></textarea>
                </div>
            </div>
            
            <!-- Variáveis (Sidebar) -->
            <div class="w-1/3 bg-gray-50 p-6 overflow-y-auto">
                <h4 class="font-bold text-gray-700 mb-3 text-sm uppercase">Variáveis Disponíveis</h4>
                <p class="text-xs text-gray-500 mb-4">Clique para copiar.</p>
                
                <div class="space-y-4">
                    <div>
                        <h5 class="font-semibold text-xs text-gray-600 mb-2">Cliente</h5>
                        <div class="grid grid-cols-1 gap-1">
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{cliente.nome}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{cliente.email}}</code>
                        </div>
                    </div>
                    <div>
                        <h5 class="font-semibold text-xs text-gray-600 mb-2">Fatura (Financeiro)</h5>
                        <div class="grid grid-cols-1 gap-1">
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{fatura.valor}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{fatura.vencimento}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{fatura.link}}</code>
                        </div>
                    </div>
                    <div>
                        <h5 class="font-semibold text-xs text-gray-600 mb-2">Projeto</h5>
                        <div class="grid grid-cols-1 gap-1">
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{projeto.nome}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{projeto.status}}</code>
                        </div>
                    </div>
                    <div>
                        <h5 class="font-semibold text-xs text-gray-600 mb-2">Ticket / Suporte</h5>
                        <div class="grid grid-cols-1 gap-1">
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{ticket.id}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{ticket.assunto}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{ticket.status}}</code>
                        </div>
                    </div>
                    <div>
                        <h5 class="font-semibold text-xs text-gray-600 mb-2">Geral / Empresa</h5>
                        <div class="grid grid-cols-1 gap-1">
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{company_name}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{logo_url}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{company_email}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{data_atual}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{ano_atual}}</code>
                            <code class="text-xs bg-white border border-gray-200 px-2 py-1 rounded cursor-pointer hover:bg-blue-50" onclick="copyVar(this)">{{site_url}}</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="bg-gray-50 px-6 py-4 flex justify-end gap-3 border-t border-gray-200">
             <button onclick="document.getElementById('modalEditorTemplate').classList.add('hidden')" class="px-4 py-2 text-gray-700 hover:bg-gray-200 rounded-lg text-sm font-medium">Cancelar</button>
             <button onclick="saveTemplate()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium transition shadow-sm"><i class="fas fa-save mr-2"></i>Salvar Template</button>
        </div>
    </div>
</div>

<script>
    function switchTab(tab) {
        document.getElementById('tab-templates').classList.add('hidden');
        document.getElementById('tab-layout').classList.add('hidden');
        document.getElementById('btn-templates').classList.remove('bg-blue-100', 'text-blue-700');
        document.getElementById('btn-layout').classList.remove('bg-blue-100', 'text-blue-700');
        document.getElementById('btn-templates').classList.add('text-gray-600');
        document.getElementById('btn-layout').classList.add('text-gray-600');
        
        document.getElementById('tab-' + tab).classList.remove('hidden');
        document.getElementById('btn-' + tab).classList.add('bg-blue-100', 'text-blue-700');
        document.getElementById('btn-' + tab).classList.remove('text-gray-600');
        
        if(tab === 'layout') loadEmailLayout();
    }

    function loadEmailTemplates() {
        const container = document.getElementById('emailTemplatesList');
        fetch('api_comms.php?action=list_templates')
            .then(r => r.json())
            .then(data => {
                if(data.success) {
                    allTemplatesCache = data.templates || [];
                    renderTemplates(allTemplatesCache);
                } else {
                    container.innerHTML = '<p class="text-red-500 text-center py-8">' + data.message + '</p>';
                }
            })
            .catch(e => {
                container.innerHTML = '<p class="text-red-500 text-center py-8">Erro ao carregar templates</p>';
            });
    }

    function renderTemplates(templates) {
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
                        <h4 class="font-bold text-gray-900 truncate" title="${tpl.name}">${tpl.name}</h4>
                        <span class="text-xs px-2 py-0.5 rounded bg-gray-100 border border-gray-200 uppercase font-semibold text-gray-600 text-[10px] tracking-wide">${tpl.category || 'Geral'}</span>
                    </div>
                    <p class="text-xs text-gray-500 mb-3 truncate">Assunto: ${tpl.subject}</p>
                    <div class="flex justify-end gap-2 border-t pt-2 border-gray-100">
                         <button onclick="commsPreviewTemplate(${tpl.id})" class="text-gray-600 text-sm hover:text-gray-900 px-2 py-1 rounded hover:bg-gray-100" title="Visualizar"><i class="fas fa-eye"></i></button>
                         <button onclick="openEditorModal(${tpl.id})" class="text-blue-600 text-sm hover:text-blue-800 px-2 py-1 rounded hover:bg-blue-50" title="Editar Template"><i class="fas fa-edit"></i> Editar</button>
                         <button onclick="commsUseTemplate(${tpl.id})" class="text-green-600 text-sm hover:text-green-800 px-2 py-1 rounded hover:bg-green-50" title="Usar (Enviar agora)"><i class="fas fa-paper-plane"></i></button>
                         <button onclick="deleteEmailTemplate(${tpl.id})" class="text-red-600 text-sm hover:text-red-800 px-2 py-1 rounded hover:bg-red-50" title="Excluir"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    }

    function commsPreviewTemplate(id) {
        document.getElementById('commsModalPreviewTemplate').classList.remove('hidden');
        document.getElementById('commsPreviewLoading').classList.remove('hidden');
        
        fetch('api_comms.php?action=get_template&id=' + id)
        .then(r => r.json())
        .then(tplData => {
            // Usa preview_html gerado pelo backend (shortcodes ja substituidos + layout aplicado)
            const html = tplData.template?.preview_html || tplData.template?.body_html || tplData.template?.content || '<p>Sem conteúdo</p>';
            document.getElementById('commsPreviewFrame').srcdoc = html;
            document.getElementById('commsPreviewLoading').classList.add('hidden');
        })
        .catch(() => {
            document.getElementById('commsPreviewLoading').classList.add('hidden');
        });
    }

    // Filtra templates pelo campo de busca
    let allTemplatesCache = [];
    function filterEmailTemplates() {
        const q = (document.getElementById('emailTemplateSearch')?.value || '').toLowerCase();
        const filtered = allTemplatesCache.filter(t =>
            (t.name || '').toLowerCase().includes(q) ||
            (t.subject || '').toLowerCase().includes(q) ||
            (t.category || '').toLowerCase().includes(q)
        );
        renderTemplates(filtered);
    }

    function commsUseTemplate(templateId) {
        document.getElementById('commsModalSendEmail').classList.remove('hidden');
        fetch('api_comms.php?action=get_template&id=' + templateId)
            .then(r=>r.json())
            .then(d => {
                if(d.success && d.template) {
                    document.getElementById('commsEmailSubject').value = d.template.subject;
                    document.getElementById('commsEmailBody').value = d.template.content;
                }
            });
    }
    
    // Editor Logic
    function openEditorModal(id = null) {
        document.getElementById('modalEditorTemplate').classList.remove('hidden');
        if (id) {
            document.getElementById('editorTitle').innerText = 'Editar Template';
            fetch('api_comms.php?action=get_template&id=' + id).then(r=>r.json()).then(d => {
                if(d.success && d.template) {
                    const t = d.template;
                    document.getElementById('editTplId').value = t.id;
                    document.getElementById('editTplName').value = t.name;
                    document.getElementById('editTplCategory').value = t.category;
                    document.getElementById('editTplSubject').value = t.subject;
                    document.getElementById('editTplContent').value = t.content;
                }
            });
        } else {
            document.getElementById('editorTitle').innerText = 'Novo Template';
            document.getElementById('editTplId').value = '';
            document.getElementById('editTplName').value = '';
            document.getElementById('editTplCategory').value = 'geral';
            document.getElementById('editTplSubject').value = '';
            document.getElementById('editTplContent').value = '';
        }
    }
    
    function saveTemplate() {
         const data = {
             id: document.getElementById('editTplId').value,
             name: document.getElementById('editTplName').value,
             category: document.getElementById('editTplCategory').value,
             subject: document.getElementById('editTplSubject').value,
             content: document.getElementById('editTplContent').value,
             status: 'published'
         };
         
         if(!data.name || !data.subject) {
             Swal.fire('Erro', 'Nome e Assunto são obrigatórios', 'warning');
             return;
         }

         fetch('api_comms.php?action=save_template', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(data) })
         .then(r=>r.json()).then(res => {
             if(res.success) {
                 Swal.fire('Sucesso', 'Template salvo!', 'success');
                 document.getElementById('modalEditorTemplate').classList.add('hidden');
                 loadEmailTemplates();
             } else {
                 Swal.fire('Erro', res.message, 'error');
             }
         });
    }

    function copyVar(el) {
        const text = el.innerText;
        navigator.clipboard.writeText(text).then(() => {
            const originalColor = el.style.borderColor;
            el.style.borderColor = '#10b981'; // green
            el.style.backgroundColor = '#ecfdf5';
            setTimeout(() => {
                el.style.borderColor = originalColor;
                el.style.backgroundColor = 'white';
            }, 500);
        });
    }

    function commsSendEmailSingle() {
        const data = {
            to: document.getElementById('commsEmailTo').value,
            subject: document.getElementById('commsEmailSubject').value,
            html: document.getElementById('commsEmailBody').value
        };
        fetch('api_comms.php?action=send_email_single', { method: 'POST', body: JSON.stringify(data) })
        .then(r=>r.json()).then(res => {
            if(res.success) {
                Swal.fire('Sucesso', 'E-mail enviado!', 'success');
                document.getElementById('commsModalSendEmail').classList.add('hidden');
            } else {
                Swal.fire('Erro', res.message, 'error');
            }
        });
    }

    function deleteEmailTemplate(id) { 
        if(confirm('Excluir template?')) {
            fetch('api_comms.php?action=delete_template', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ id }) })
                .then(r => r.json()).then(d => { if (d.success) loadEmailTemplates(); });
        }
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
        fetch('api_comms.php?action=save_layout', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(layout)})
        .then(r => r.json())
        .then(data => {
            if(data.success) Swal.fire('Sucesso', 'Layout salvo!', 'success');
            else Swal.fire('Erro', 'Falha ao salvar', 'error');
        });
    }

    document.addEventListener('DOMContentLoaded', loadEmailTemplates);
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

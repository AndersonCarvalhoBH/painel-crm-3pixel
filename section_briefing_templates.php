<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// section_briefing_templates.php - Admin UI for Managing Briefing Templates
// This is included inside admin.php
?>
<div id="section-briefing-templates" class="section-content hidden">
    
    <!-- Header com fundo branco (padrão Modelos de Documentos) -->
    <header class="bg-white border-b border-gray-200 px-8 py-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-clipboard-list text-2xl text-purple-600"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Templates de Briefing</h1>
                    <p class="text-gray-500 text-sm">Gerencie modelos de perguntas para seus clientes</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button onclick="loadBriefingTemplates()" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg flex items-center transition" title="Recarregar Lista">
                    <i class="fas fa-sync-alt"></i>
                </button>
                <button onclick="openBriefingEditor()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center font-semibold shadow-lg transition">
                    <i class="fas fa-plus mr-2"></i> Novo Template
                </button>
                <button onclick="alert('Importar JSON: Em breve')" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center font-semibold shadow-lg transition">
                    <i class="fas fa-file-upload mr-2"></i> Importar
                </button>
            </div>
        </div>
    </header>

    <div class="p-8 max-w-7xl mx-auto">
        <!-- Templates List -->
        <div id="briefing-templates-list" class="space-y-4">
            <!-- Loading State -->
            <div class="animate-pulse space-y-4">
                <div class="h-24 bg-gray-200 rounded-xl"></div>
                <div class="h-24 bg-gray-200 rounded-xl"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Briefing Editor -->
<div id="briefing-editor-modal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl w-full max-w-4xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden animate-fade-in-up">
        
        <!-- Modal Header -->
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800" id="editor-title">Novo Template</h3>
            <button onclick="closeBriefingEditor()" class="text-gray-400 hover:text-gray-600 text-2xl">&times;</button>
        </div>

        <!-- Modal Body -->
        <div class="p-6 overflow-y-auto flex-1 space-y-4">
            <input type="hidden" id="template-id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Título do Briefing</label>
                    <input type="text" id="template-title" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none" placeholder="Ex: Briefing Branding Completo">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Descrição Interna</label>
                    <input type="text" id="template-desc" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none" placeholder="Ex: Para clientes de advocacia...">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Estrutura (JSON)</label>
                <p class="text-xs text-gray-500 mb-2">Defina as perguntas em formato JSON array.</p>
                <textarea id="template-json" class="w-full h-80 font-mono text-sm bg-slate-800 text-green-400 p-4 rounded-lg focus:outline-none" spellcheck="false"></textarea>
                <div class="flex justify-between mt-1 text-xs text-gray-400">
                    <button onclick="loadExampleJson()" class="hover:text-blue-500 underline">Carregar Exemplo padrão</button>
                    <span id="json-status">JSON Inválido</span>
                </div>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="bg-gray-50 px-6 py-4 border-t border-gray-100 flex justify-end space-x-3">
            <button onclick="closeBriefingEditor()" class="text-gray-600 hover:bg-gray-100 px-4 py-2 rounded-lg transition">Cancelar</button>
            <button onclick="saveTemplate()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg flex items-center shadow-lg transition-transform transform hover:-translate-y-0.5">
                <i class="fas fa-save mr-2"></i> Salvar Template
            </button>
        </div>
    </div>
</div>

<script>
// Global function to be called by admin navigation if possible
// Global function to be called by admin navigation if possible
window.loadBriefingTemplates = async function() {
    const list = document.getElementById('briefing-templates-list');
    if(!list) return; // Not in DOM yet

    list.innerHTML = `<div class="text-center py-8 text-gray-400"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Carregando dados...</div>`;

    try {
        const res = await fetch('api_briefing.php?action=list_templates');
        const text = await res.text();
        
        let data;
        try {
            data = JSON.parse(text);
        } catch(e) {
            console.error("Invalid JSON:", text);
            throw new Error("Resposta inválida do servidor: " + text.substring(0, 50));
        }
        
        if(data.success) {
            if(data.templates.length === 0) {
                list.innerHTML = `<div class="text-center py-12 text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-300">Nenhum template criado ainda.</div>`;
                return;
            }
            
            list.innerHTML = data.templates.map(t => `
                <div class="bg-white p-5 rounded-xl border border-gray-200 hover:shadow-md transition flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 group mb-4">
                    <div class="flex items-start space-x-4 w-full sm:w-auto">
                        <div class="w-12 h-12 bg-purple-100 text-purple-600 rounded-lg flex items-center justify-center text-xl shrink-0">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-800 text-lg break-all pr-2">${t.title}</h3>
                            <p class="text-sm text-gray-500 mb-1 line-clamp-2">${t.description || 'Sem descrição'}</p>
                            <div class="flex flex-wrap items-center gap-2 sm:gap-3 text-xs text-gray-400">
                                <span class="bg-gray-100 px-2 py-0.5 rounded text-gray-600 font-mono">${t.fields_count} campos</span>
                                <span><i class="fas fa-history mr-1"></i> Usado ${t.usage_count}x</span>
                                <span class="bg-green-100 text-green-700 px-2 py-0.5 rounded-full border border-green-200 text-xs font-bold">Ativo</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex space-x-2 w-full sm:w-auto justify-end border-t sm:border-t-0 pt-3 sm:pt-0 mt-2 sm:mt-0 border-gray-100">
                         <button onclick="previewTemplate(${t.id})" class="p-2 text-purple-600 hover:bg-purple-50 rounded-lg" title="Visualizar Formulário">
                            <i class="fas fa-eye"></i>
                        </button>
                         <button onclick="generateLink(${t.id}, '${t.slug}')" class="p-2 text-green-600 hover:bg-green-50 rounded-lg" title="Gerar Link">
                            <i class="fas fa-link"></i>
                        </button>
                         <button onclick="editTemplate(${t.id})" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg" title="Editar">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="deleteTemplate(${t.id})" class="p-2 text-red-600 hover:bg-red-50 rounded-lg" title="Excluir">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `).join('');
        } else {
             list.innerHTML = `<div class="text-red-500 text-center p-4">Erro: ${data.message}</div>`;
        }
    } catch(e) {
        console.error(e);
        list.innerHTML = `<div class="text-red-500 text-center p-4">Erro ao carregar templates.<br><small>${e.message}</small></div>`;
    }
}

// Auto-detect navigation via Hash Change
window.addEventListener('hashchange', () => {
    if(window.location.hash === '#briefing-templates' || window.location.hash === '#section-briefing-templates') {
        loadBriefingTemplates();
        
        // Ensure visibility if admin.php logic misses it
        document.querySelectorAll('.section-content').forEach(el => el.classList.add('hidden'));
        const sec = document.getElementById('section-briefing-templates');
        if(sec) sec.classList.remove('hidden');
    }
});

// Auto-detect on Load
document.addEventListener('DOMContentLoaded', () => {
    if(window.location.hash === '#briefing-templates' || window.location.hash === '#section-briefing-templates') {
        loadBriefingTemplates();
         // Ensure visibility
        document.querySelectorAll('.section-content').forEach(el => el.classList.add('hidden'));
        const sec = document.getElementById('section-briefing-templates');
        if(sec) sec.classList.remove('hidden');
    }
});

// Modal Logic - Get elements inside functions to avoid null reference errors

function getEditorModal() {
    return document.getElementById('briefing-editor-modal');
}

function getJsonInput() {
    return document.getElementById('template-json');
}

function getJsonStatus() {
    return document.getElementById('json-status');
}

function openBriefingEditor() {
    const editorModal = getEditorModal();
    if (!editorModal) {
        console.error('Modal briefing-editor-modal não encontrado');
        return;
    }
    document.getElementById('template-id').value = '';
    document.getElementById('template-title').value = '';
    document.getElementById('template-desc').value = '';
    document.getElementById('template-json').value = '';
    document.getElementById('editor-title').innerText = 'Novo Template';
    editorModal.classList.remove('hidden');
    editorModal.classList.add('flex');
}

function closeBriefingEditor() {
    const editorModal = getEditorModal();
    if (!editorModal) return;
    editorModal.classList.add('hidden');
    editorModal.classList.remove('flex');
}

async function editTemplate(id) {
    // Fetch data again or find in DOM (simpler to fetch list again but let's assume we have data)
    // For simplicity, re-fetching list data strictly:
    const res = await fetch('api_briefing.php?action=list_templates');
    const data = await res.json();
    const t = data.templates.find(x => x.id == id);
    
    if(t) {
        document.getElementById('template-id').value = t.id;
        document.getElementById('template-title').value = t.title;
        document.getElementById('template-desc').value = t.description;
        // Prettify JSON
        try {
            const parsed = typeof t.structure_json === 'string' ? JSON.parse(t.structure_json) : t.structure_json;
            document.getElementById('template-json').value = JSON.stringify(parsed, null, 2);
        } catch(e) {
            document.getElementById('template-json').value = t.structure_json;
        }
        
        document.getElementById('editor-title').innerText = 'Editar Template';
        const editorModal = getEditorModal();
        if (editorModal) {
            editorModal.classList.remove('hidden');
            editorModal.classList.add('flex');
        }
    }
}

function loadExampleJson() {
    const example = [
        {
            "id": "q1",
            "type": "text",
            "label": "Nome da Empresa",
            "required": true
        },
        {
            "id": "q2",
            "type": "textarea",
            "label": "Descreva seu serviço",
            "description": "Seja detalhado."
        }
    ];
    const jsonInput = getJsonInput();
    if (jsonInput) {
        jsonInput.value = JSON.stringify(example, null, 2);
    }
    validateJson();
}

// JSON Validation - Setup event listener when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    const jsonInput = getJsonInput();
    if (jsonInput) {
        jsonInput.addEventListener('input', validateJson);
    }
});

function validateJson() {
    const jsonInput = getJsonInput();
    const jsonStatus = getJsonStatus();
    if (!jsonInput || !jsonStatus) return false;
    
    try {
        JSON.parse(jsonInput.value);
        jsonStatus.innerText = "JSON Válido ✅";
        jsonStatus.className = "text-green-500 font-bold";
        return true;
    } catch (e) {
        jsonStatus.innerText = "JSON Inválido ❌";
        jsonStatus.className = "text-red-500 font-bold";
        return false;
    }
}

async function saveTemplate() {
    if(!validateJson()) {
        alert("O JSON precisa ser válido para salvar.");
        return;
    }
    
    const id = document.getElementById('template-id').value;
    const title = document.getElementById('template-title').value;
    const desc = document.getElementById('template-desc').value;
    const json = document.getElementById('template-json').value;
    
    if(!title || !json) return alert("Preencha título e estrutura.");
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('title', title);
    formData.append('description', desc);
    formData.append('structure_json', json);
    
    try {
        const res = await fetch('api_briefing.php?action=save_template', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if(data.success) {
            closeBriefingEditor();
            loadBriefingTemplates();
            // Show toast success
        } else {
            alert("Erro: " + data.message);
        }
    } catch(e) {
        console.error(e);
        alert("Erro de conexão.");
    }
}

async function deleteTemplate(id) {
    if(!confirm("Tem certeza que deseja excluir?")) return;
    const formData = new FormData();
    formData.append('id', id);
    
    await fetch('api_briefing.php?action=delete_template', {
        method: 'POST',
        body: formData
    });
    loadBriefingTemplates();
}

async function previewTemplate(id) {
    // Buscar dados do template
    const res = await fetch('api_briefing.php?action=list_templates');
    const data = await res.json();
    const template = data.templates.find(x => x.id == id);
    
    if(!template) {
        alert('Template não encontrado');
        return;
    }
    
    // Abrir modal de preview
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black/50 flex items-center justify-center z-50 backdrop-blur-sm';
    modal.innerHTML = `
        <div class="bg-white rounded-2xl w-full max-w-3xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-purple-600 to-blue-600 px-6 py-4 flex justify-between items-center">
                <h3 class="text-xl font-bold text-white">${template.title}</h3>
                <button onclick="this.closest('.fixed').remove()" class="text-white hover:text-gray-200 text-2xl">&times;</button>
            </div>
            <div class="p-6 overflow-y-auto flex-1">
                <p class="text-gray-600 mb-6">${template.description || 'Sem descrição'}</p>
                <div id="preview-form-container"></div>
            </div>
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-end">
                <button onclick="this.closest('.fixed').remove()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 font-medium">
                    Fechar
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Renderizar formulário
    try {
        const fields = typeof template.structure_json === 'string' ? JSON.parse(template.structure_json) : template.structure_json;
        const container = modal.querySelector('#preview-form-container');
        
        container.innerHTML = fields.map(field => {
            let input = '';
            switch(field.type) {
                case 'text':
                    input = `<input type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="${field.placeholder || ''}" ${field.required ? 'required' : ''}>`;
                    break;
                case 'textarea':
                    input = `<textarea class="w-full border border-gray-300 rounded-lg px-3 py-2 h-24" placeholder="${field.placeholder || ''}" ${field.required ? 'required' : ''}></textarea>`;
                    break;
                case 'select':
                    input = `<select class="w-full border border-gray-300 rounded-lg px-3 py-2" ${field.required ? 'required' : ''}>
                        <option value="">Selecione...</option>
                        ${(field.options || []).map(opt => `<option value="${opt}">${opt}</option>`).join('')}
                    </select>`;
                    break;
                case 'checkbox':
                    input = `<div class="space-y-2">
                        ${(field.options || []).map(opt => `
                            <label class="flex items-center space-x-2">
                                <input type="checkbox" value="${opt}" class="rounded border-gray-300">
                                <span>${opt}</span>
                            </label>
                        `).join('')}
                    </div>`;
                    break;
                default:
                    input = `<input type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2">`;
            }
            
            return `
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        ${field.label}${field.required ? ' <span class="text-red-500">*</span>' : ''}
                    </label>
                    ${field.description ? `<p class="text-xs text-gray-500 mb-2">${field.description}</p>` : ''}
                    ${input}
                </div>
            `;
        }).join('');
    } catch(e) {
        container.innerHTML = `<div class="text-red-500">Erro ao renderizar formulário: ${e.message}</div>`;
    }
}

async function generateLink(templateId, slug) {
    // Criar modal para gerar link
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black/50 flex items-center justify-center z-50 backdrop-blur-sm';
    modal.innerHTML = `
        <div class="bg-white rounded-2xl w-full max-w-2xl shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-green-600 to-teal-600 px-6 py-4 flex justify-between items-center">
                <h3 class="text-xl font-bold text-white"><i class="fas fa-link mr-2"></i>Gerar Link do Briefing</h3>
                <button onclick="this.closest('.fixed').remove()" class="text-white hover:text-gray-200 text-2xl">&times;</button>
            </div>
            <div class="p-6">
                <p class="text-gray-600 mb-4">Selecione um cliente e projeto para gerar um link único de briefing:</p>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Cliente</label>
                    <select id="client-select" class="w-full border border-gray-300 rounded-lg px-3 py-2" onchange="loadProjectsForValues(this.value)">
                        <option value="">Carregando clientes...</option>
                    </select>
                </div>

                <div class="mb-4" id="project-select-container" style="display:none;">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Projeto</label>
                    <select id="project-select" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">Selecione um projeto...</option>
                    </select>
                </div>
                
                <div id="generated-link-container" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Link Gerado</label>
                    <div class="flex gap-2">
                        <input type="text" id="generated-link" readonly class="flex-1 border border-gray-300 rounded-lg px-3 py-2 bg-gray-50 font-mono text-sm" value="">
                        <button onclick="copyLink()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            <i class="fas fa-copy"></i> Copiar
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Este link é único e pode ser enviado ao cliente para preencher o briefing.</p>
                </div>
            </div>
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-end gap-2">
                <button onclick="this.closest('.fixed').remove()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">
                    Fechar
                </button>
                <button onclick="createBriefingLink(${templateId})" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                    <i class="fas fa-link mr-2"></i>Gerar Link
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Carregar lista de clientes
    try {
        const res = await fetch('api_clients.php?action=list');
        const data = await res.json();
        const select = modal.querySelector('#client-select');
        
        if(data.success && data.clients) {
            select.innerHTML = '<option value="">Selecione um cliente...</option>' + 
                data.clients.map(c => `<option value="${c.id}">${c.name} (${c.email})</option>`).join('');
        } else {
            select.innerHTML = '<option value="">Erro ao carregar clientes</option>';
        }
    } catch(e) {
        console.error(e);
    }
}

async function loadProjectsForValues(clientId) {
    const container = document.getElementById('project-select-container');
    const select = document.getElementById('project-select');
    
    if(!clientId) {
        container.style.display = 'none';
        return;
    }
    
    select.innerHTML = '<option value="">Carregando...</option>';
    container.style.display = 'block';
    
    try {
        const res = await fetch(`api_projects.php?action=list&client_id=${clientId}`);
        const data = await res.json();
        
        if(data.success && data.projects) {
            if(data.projects.length === 0) {
                 select.innerHTML = '<option value="">Cliente sem projetos</option>';
            } else {
                 select.innerHTML = '<option value="">Selecione um projeto...</option>' + 
                    data.projects.map(p => `<option value="${p.id}">${p.name} (${p.domain || 'Sem domínio'})</option>`).join('');
            }
        } else {
            select.innerHTML = '<option value="">Erro ao carregar projetos</option>';
        }
    } catch(e) {
        select.innerHTML = '<option value="">Erro de conexão</option>';
    }
}

async function createBriefingLink(templateId) {
    const clientId = document.querySelector('#client-select').value;
    const projectId = document.querySelector('#project-select').value;
    
    if(!clientId) {
        alert('Selecione um cliente');
        return;
    }
    if(!projectId) {
         alert('Selecione um projeto');
         return;
    }
    
    const formData = new FormData();
    formData.append('template_id', templateId);
    formData.append('client_id', clientId);
    formData.append('project_id', projectId);
    
    try {
        const res = await fetch('api_briefing.php?action=create_briefing_link', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        
        if(data.success) {
            const container = document.querySelector('#generated-link-container');
            const input = document.querySelector('#generated-link');
            input.value = data.link;
            container.classList.remove('hidden');
        } else {
            alert('Erro: ' + data.message);
        }
    } catch(e) {
        console.error(e);
        alert('Erro ao gerar link');
    }
}

function copyLink() {
    const input = document.querySelector('#generated-link');
    input.select();
    document.execCommand('copy');
    alert('Link copiado para a área de transferência!');
}
</script>

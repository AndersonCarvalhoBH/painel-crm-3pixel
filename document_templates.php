<?php
// document_templates.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';
require_once __DIR__ . '/helpers/permission_restrictions.php';

session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
if (userMustHideBriefingDocumentos()) {
    header('Location: admin.php?section=clientes');
    exit;
}

$activeMenu = 'documents';
$pageTitle = 'Modelos de Documentos';

include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- Styles for Editor and Section -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<style>
    .doc-card { transition: all 0.2s; border-left: 4px solid transparent; }
    .doc-card:hover { transform: translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
    .doc-card.contract { border-left-color: #2563eb; }
    .doc-card.proposal { border-left-color: #7c3aed; }
    .doc-card.checklist { border-left-color: #10b981; }
    .ql-container { height: 400px; font-size: 16px; }
    .variable-tag { 
        display: inline-block; 
        background: #e0f2fe; 
        color: #0369a1; 
        padding: 2px 6px; 
        border-radius: 4px; 
        font-size: 0.8em; 
        margin: 2px; 
        cursor: pointer;
        border: 1px solid #bae6fd;
    }
    .variable-tag:hover { background: #bae6fd; }
</style>

<div class="w-full bg-gray-50 min-h-screen">
    <!-- Header -->
    <header class="bg-white border-b border-gray-200 px-8 py-5 shadow-sm sticky top-0 z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-file-contract text-blue-600"></i>
                    Modelos de Documentos
                </h1>
                <p class="text-sm text-gray-500 mt-1">Gerencie templates para contratos e propostas comerciais</p>
            </div>
            <div class="flex gap-3 flex-wrap">
                <a href="documentacao/variaveis_templates.php" target="_blank" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm flex items-center gap-2" title="Ver documentação de variáveis">
                    <i class="fas fa-book"></i> Variáveis Disponíveis
                </a>
                <button onclick="openDocTemplateModal('CONTRACT')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm flex items-center gap-2">
                    <i class="fas fa-plus"></i> Novo Contrato
                </button>
                <button onclick="openDocTemplateModal('PROPOSAL')" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm flex items-center gap-2">
                    <i class="fas fa-plus"></i> Nova Proposta
                </button>
                <button onclick="openDocTemplateModal('CHECKLIST')" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm flex items-center gap-2">
                    <i class="fas fa-plus"></i> Novo Checklist
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="p-8 max-w-7xl mx-auto">
        <!-- Stats/Filters -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div onclick="filterDocTemplates('all')" class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm cursor-pointer hover:border-blue-300 transition">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Total de Modelos</p>
                        <h3 class="text-2xl font-bold text-gray-900 mt-1" id="stat-total-docs">0</h3>
                    </div>
                    <div class="p-2 bg-gray-100 rounded-lg text-gray-600"><i class="fas fa-layer-group"></i></div>
                </div>
            </div>
            <div onclick="filterDocTemplates('CONTRACT')" class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm cursor-pointer hover:border-blue-300 transition">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Contratos</p>
                        <h3 class="text-2xl font-bold text-blue-600 mt-1" id="stat-total-contracts">0</h3>
                    </div>
                    <div class="p-2 bg-blue-50 rounded-lg text-blue-600"><i class="fas fa-file-signature"></i></div>
                </div>
            </div>
            <div onclick="filterDocTemplates('PROPOSAL')" class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm cursor-pointer hover:border-purple-300 transition">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Propostas</p>
                        <h3 class="text-2xl font-bold text-purple-600 mt-1" id="stat-total-proposals">0</h3>
                    </div>
                    <div class="p-2 bg-purple-50 rounded-lg text-purple-600"><i class="fas fa-file-invoice-dollar"></i></div>
                </div>
            </div>
            <div onclick="filterDocTemplates('CHECKLIST')" class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm cursor-pointer hover:border-green-300 transition">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Checklists</p>
                        <h3 class="text-2xl font-bold text-green-600 mt-1" id="stat-total-checklists">0</h3>
                    </div>
                    <div class="p-2 bg-green-50 rounded-lg text-green-600"><i class="fas fa-tasks"></i></div>
                </div>
            </div>
        </div>

        <!-- Templates Grid -->
        <div id="docTemplatesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Populated via JS -->
            <div class="col-span-full text-center py-12 text-gray-400">
                <i class="fas fa-circle-notch fa-spin text-3xl mb-3"></i>
                <p>Carregando modelos...</p>
            </div>
        </div>
    </main>
</div>

<!-- Modal Editor de Template -->
<div id="modalDocTemplate" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Overlay -->
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeDocTemplateModal()"></div>

        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl w-full">
            <!-- Modal Header -->
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900" id="modalDocTitle">Editor de Modelo</h3>
                <button onclick="closeDocTemplateModal()" class="text-gray-400 hover:text-gray-500 focus:outline-none">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="px-6 py-4">
                <form id="formDocTemplate" onsubmit="saveDocTemplate(event)">
                    <input type="hidden" id="docTemplateId" name="id">
                    <input type="hidden" id="docTemplateType" name="type">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nome do Modelo *</label>
                            <input type="text" id="docName" name="name" required class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 border" placeholder="Ex: Contrato de Manutenção Padrão">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Descrição (Interna)</label>
                            <input type="text" id="docDescription" name="description" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 border" placeholder="Uso para clientes mensais...">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Editor de Conteúdo</label>
                        <!-- Variáveis Helper -->
                        <div id="variablesHelper" class="bg-blue-50 p-3 rounded-lg mb-2 text-xs border border-blue-100">
                            <span class="font-bold text-blue-700 mr-2">Variáveis Disponíveis (clique para copiar):</span>
                            <div class="mt-1 flex flex-wrap gap-1" id="variableTags">
                                <!-- JS Populates -->
                            </div>
                        </div>
                        
                        <!-- Quill Editor Container -->
                        <div id="editor-container" class="bg-white"></div>
                        
                        <!-- JSON Editor Container for Checklists -->
                        <div id="json-editor-container" class="hidden">
                            <p class="text-xs text-gray-500 mb-2 font-medium">Defina as perguntas em formato JSON array, igual ao Briefing.</p>
                            <textarea id="template-json" class="w-full h-80 font-mono text-sm bg-slate-800 text-green-400 p-4 rounded-lg outline-none" spellcheck="false"></textarea>
                            <div class="flex justify-between mt-1 text-xs text-gray-500">
                                <button type="button" onclick="loadExampleJson()" class="hover:text-blue-600 underline">Carregar Exemplo de SEO/Segurança</button>
                                <span id="json-status"></span>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Modal Footer -->
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-end gap-3">
                <button type="button" onclick="closeDocTemplateModal()" class="px-4 py-2 bg-white text-gray-700 border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 focus:outline-none text-sm font-medium">
                    Cancelar
                </button>
                <button type="button" onclick="submitDocForm()" class="px-4 py-2 bg-blue-600 text-white border border-transparent rounded-md shadow-sm hover:bg-blue-700 focus:outline-none text-sm font-medium">
                    Salvar Modelo
                </button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

<!-- Scripts -->
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
<script>
(function() {
    'use strict';
    
    // Variables definition
    const availableVariables = [
        // Dados do Cliente
        { key: '{{client_name}}', label: 'Nome Cliente/Empresa' },
        { key: '{{client_document}}', label: 'CPF/CNPJ' },
        { key: '{{client_email}}', label: 'E-mail Cliente' },
        { key: '{{client_address}}', label: 'Endereço Completo' },
        
        // Dados do Projeto
        { key: '{{project_name}}', label: 'Nome do Projeto' },
        { key: '{{project_domain}}', label: 'Domínio' },
        
        // Valores e Datas
        { key: '{{total_value}}', label: 'Valor Total' },
        { key: '{{current_date}}', label: 'Data Atual' },
        { key: '{{valid_until}}', label: 'Validade Proposta' },
        
        // Dados da Empresa
        { key: '{{company_name}}', label: 'Nome da Empresa' },
        { key: '{{company_email}}', label: 'E-mail da Empresa' },
        { key: '{{company_cnpj}}', label: 'CNPJ da Empresa' },
        { key: '{{company_address}}', label: 'Endereço da Empresa' },
        { key: '{{company_phone}}', label: 'Telefone da Empresa' },
        { key: '{{company_website}}', label: 'Website da Empresa' },
        { key: '{{company_logo}}', label: 'Logo da Empresa (URL)' },
        { key: '{{company_footer_text}}', label: 'Texto Rodapé Empresa' }
    ];

    // Global Templates Cache
    let allTemplates = [];
    let quill = null;
    let quillInitialized = false;

    // Initialize Quill (lazy)
    function initQuillEditor() {
        if (quillInitialized || !document.getElementById('editor-container')) {
            return;
        }
        
        try {
            quill = new Quill('#editor-container', {
                theme: 'snow',
                modules: {
                    toolbar: [
                        [{ 'header': [1, 2, 3, false] }],
                        ['bold', 'italic', 'underline'],
                        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                        [{ 'color': [] }, { 'background': [] }],
                        [{ 'align': [] }],
                        ['link', 'clean']
                    ]
                }
            });
            quillInitialized = true;
            console.log('✅ Quill.js inicializado');
            
            // Render Variables
            renderVariableTags();
        } catch(e) {
            console.error('❌ Erro ao inicializar Quill:', e);
        }
    }
    
    function renderVariableTags() {
        const varContainer = document.getElementById('variableTags');
        if(!varContainer || varContainer.children.length > 0) return;
        
        availableVariables.forEach(v => {
            const tag = document.createElement('span');
            tag.className = 'variable-tag';
            tag.textContent = v.label;
            tag.title = v.key;
            tag.onclick = () => {
                if (!quill) {
                    alert('Editor não inicializado');
                    return;
                }
                const range = quill.getSelection(true);
                quill.insertText(range.index, v.key);
                // Flash effect
                tag.style.backgroundColor = '#86efac';
                setTimeout(() => tag.style.backgroundColor = '', 200);
            };
            varContainer.appendChild(tag);
        });
    }

    // Load function
    function loadDocTemplates() {
        console.log('📥 Carregando templates...');
        const grid = document.getElementById('docTemplatesGrid');
        if (!grid) {
            console.error('❌ docTemplatesGrid not found');
            return;
        }
        
        grid.innerHTML = '<div class="col-span-full text-center py-12 text-gray-400"><i class="fas fa-circle-notch fa-spin text-3xl mb-3"></i><p>Carregando modelos...</p></div>';
        
        fetch('api_document_templates.php?action=list')
            .then(r => {
                console.log('📡 Resposta da API:', r.status, r.statusText);
                if (!r.ok) {
                    throw new Error(`HTTP ${r.status}: ${r.statusText}`);
                }
                return r.text();
            })
            .then(text => {
                try {
                    return JSON.parse(text);
                } catch(e) {
                    console.error('❌ Invalid JSON:', text);
                    throw new Error('Resposta inválida do servidor');
                }
            })
            .then(data => {
                console.log('✅ Dados recebidos:', data);
                if(data.success) {
                    allTemplates = data.templates || [];
                    renderDocTemplates(allTemplates);
                    updateStats();
                } else {
                    grid.innerHTML = `<p class="col-span-full text-red-500 text-center py-8">Erro: ${data.message || 'Erro desconhecido'}</p>`;
                }
            })
            .catch(err => {
                console.error('❌ loadDocTemplates error:', err);
                grid.innerHTML = `<p class="col-span-full text-red-500 text-center py-8">Erro de conexão: ${err.message}</p>`;
            });
    }

    function renderDocTemplates(list) {
        const grid = document.getElementById('docTemplatesGrid');
        if(list.length === 0) {
            grid.innerHTML = `
                <div class="col-span-full text-center py-12 bg-white rounded-xl border border-dashed border-gray-300">
                    <div class="text-gray-400 mb-3"><i class="fas fa-folder-open text-4xl"></i></div>
                    <p class="text-gray-500">Nenhum modelo encontrado.</p>
                </div>`;
            return;
        }

        grid.innerHTML = list.map(tpl => {
            const typeClass = tpl.type === 'CONTRACT' ? 'contract' : tpl.type === 'PROPOSAL' ? 'proposal' : 'checklist';
            const typeBadge = tpl.type === 'CONTRACT' 
                ? '<span class="px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">Contrato</span>'
                : tpl.type === 'PROPOSAL' 
                ? '<span class="px-2 py-0.5 rounded text-xs font-semibold bg-purple-100 text-purple-800">Proposta</span>'
                : '<span class="px-2 py-0.5 rounded text-xs font-semibold bg-green-100 text-green-800">Checklist</span>';
                
            return `
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5 doc-card ${typeClass} relative group">
                <div class="flex justify-between items-start mb-3">
                    ${typeBadge}
                    <div class="flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button onclick="window.editDocTemplate(${tpl.id})" class="text-blue-600 hover:text-blue-800" title="Editar">
                            <i class="fas fa-pen"></i>
                        </button>
                        <button onclick="window.deleteDocTemplate(${tpl.id})" class="text-red-400 hover:text-red-600" title="Excluir">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1 truncate" title="${tpl.name}">${tpl.name}</h3>
                <p class="text-sm text-gray-500 mb-4 h-10 overflow-hidden line-clamp-2">${tpl.description || 'Sem descrição'}</p>
                <div class="pt-3 border-t border-gray-100 flex justify-between items-center text-xs text-gray-400">
                    <span><i class="fas fa-code mr-1"></i> HTML Dinâmico</span>
                    <button onclick="window.editDocTemplate(${tpl.id})" class="text-blue-600 font-medium hover:underline">Editar Conteúdo</button>
                </div>
            </div>
            `;
        }).join('');
    }

    function updateStats() {
        const total = allTemplates.length;
        const contracts = allTemplates.filter(t => t.type === 'CONTRACT').length;
        const proposals = allTemplates.filter(t => t.type === 'PROPOSAL').length;
        const checklists = allTemplates.filter(t => t.type === 'CHECKLIST').length;

        const statTotal = document.getElementById('stat-total-docs');
        const statContracts = document.getElementById('stat-total-contracts');
        const statProposals = document.getElementById('stat-total-proposals');
        const statChecklists = document.getElementById('stat-total-checklists');

        if(statTotal) statTotal.innerText = total;
        if(statContracts) statContracts.innerText = contracts;
        if(statProposals) statProposals.innerText = proposals;
        if(statChecklists) statChecklists.innerText = checklists;
    }

    function filterDocTemplates(type) {
        if(type === 'all') {
            renderDocTemplates(allTemplates);
        } else {
            const filtered = allTemplates.filter(t => t.type === type);
            renderDocTemplates(filtered);
        }
    }

    // Modal Actions
    function openDocTemplateModal(type, template = null) {
        const modal = document.getElementById('modalDocTemplate');
        const form = document.getElementById('formDocTemplate');
        
        // Inicializar Quill se necessário
        if (!quillInitialized) {
            initQuillEditor();
        }
        
        // Reset
        form.reset();
        if (quill) {
            quill.setText('');
        }
        document.getElementById('docTemplateId').value = '';
        
        if (template) {
            // Edit Mode
            document.getElementById('modalDocTitle').innerText = 'Editar Modelo: ' + template.name;
            document.getElementById('docTemplateId').value = template.id;
            document.getElementById('docTemplateType').value = template.type;
            document.getElementById('docName').value = template.name;
            document.getElementById('docDescription').value = template.description || '';
            
            if (template.type === 'CHECKLIST') {
                document.getElementById('editor-container').classList.add('hidden');
                document.getElementById('variablesHelper').classList.add('hidden');
                document.getElementById('json-editor-container').classList.remove('hidden');
            } else {
                document.getElementById('json-editor-container').classList.add('hidden');
                document.getElementById('variablesHelper').classList.remove('hidden');
                document.getElementById('editor-container').classList.remove('hidden');
            }
            
            // Load content via API (Full content)
            fetch(`api_document_templates.php?action=get&id=${template.id}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.template.content) {
                        if (template.type === 'CHECKLIST') {
                            try {
                                // Assume it might already be JSON if we saved it as JSON
                                JSON.parse(data.template.content);
                                document.getElementById('template-json').value = data.template.content;
                            } catch(e) {
                                // Or it might be old HTML from before. Let's just output it.
                                document.getElementById('template-json').value = data.template.content;
                            }
                        } else {
                            if (quill) quill.clipboard.dangerouslyPasteHTML(data.template.content);
                        }
                    }
                });
        } else {
            // Create Mode
            document.getElementById('modalDocTitle').innerText = 
                type === 'CONTRACT' ? 'Novo Modelo de Contrato' : 
                type === 'PROPOSAL' ? 'Novo Modelo de Proposta' : 'Novo Modelo de Checklist';
            document.getElementById('docTemplateType').value = type;
            
            if (type === 'CHECKLIST') {
                document.getElementById('editor-container').classList.add('hidden');
                document.getElementById('variablesHelper').classList.add('hidden');
                document.getElementById('json-editor-container').classList.remove('hidden');
                document.getElementById('template-json').value = '[\n  {\n    "id": "q1",\n    "type": "checkbox",\n    "label": "SEO - PROGRAMADOR",\n    "options": [\n      "VERIFICAR SE EXISTE OU CRIAR EMAIL DO GOOGLE",\n      "INSTALAR O PLUGIN YOAST SEO"\n    ]\n  }\n]';
            } else {
                document.getElementById('json-editor-container').classList.add('hidden');
                document.getElementById('variablesHelper').classList.remove('hidden');
                document.getElementById('editor-container').classList.remove('hidden');
            }
        }
        
        modal.classList.remove('hidden');
    }

    function closeDocTemplateModal() {
        document.getElementById('modalDocTemplate').classList.add('hidden');
    }

    function editDocTemplate(id) {
        // Find basic info in cache, then load full
        const basic = allTemplates.find(t => t.id == id);
        if(basic) openDocTemplateModal(basic.type, basic);
    }

    function submitDocForm() {
        const form = document.getElementById('formDocTemplate');
        if(!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        
        const id = document.getElementById('docTemplateId').value;
        const type = document.getElementById('docTemplateType').value;
        const name = document.getElementById('docName').value;
        const description = document.getElementById('docDescription').value;
        
        let content = '';
        if (type === 'CHECKLIST') {
            const jsonText = document.getElementById('template-json').value;
            try {
                if(jsonText.trim() !== '') {
                    JSON.parse(jsonText);
                }
                content = jsonText;
            } catch(e) {
                Swal.fire('Erro', 'O formato do seu Checklist JSON está inválido.', 'error');
                return;
            }
        } else {
            if (!quill) {
                alert('Editor não inicializado');
                return;
            }
            content = quill.root.innerHTML;
            if(content === '<p><br></p>') content = ''; // Empty case
        }
        
        // Extract Data
        const payload = {
            id: id || undefined,
            type: type,
            name: name,
            description: description,
            content: content
        };
        
        fetch('api_document_templates.php?action=save', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                Swal.fire('Salvo!', data.message, 'success');
                closeDocTemplateModal();
                loadDocTemplates();
            } else {
                Swal.fire('Erro', data.message, 'error');
            }
        })
        .catch(err => Swal.fire('Erro', 'Falha na comunicação', 'error'));
    }

    // Exemplo de JSON de um Checklist SEO
    function loadExampleJson() {
        const example = [
            {
                "id": "q1",
                "type": "checkbox",
                "label": "SEO - PROGRAMADOR",
                "options": [
                    "VERIFICAR SE EXISTE OU CRIAR EMAIL DO GOOGLE",
                    "INSTALAR O PLUGIN YOAST SEO",
                    "Analytics, Search Console, AdSense, Speed",
                    "Linkar o site kit by google com email.",
                    "Cadastrar o site no Google Search Console",
                    "Configurou o Google Analytics?",
                    "Após publicação habilitou a indexação?",
                    "Enviou o sitemap para os buscadores como Google, Bing e Yahoo?",
                    "O robots.txt está configurado corretamente?"
                ]
            },
            {
                "id": "q2",
                "type": "checkbox",
                "label": "PERFORMANCE",
                "options": [
                    "Instalar plugin Smush Pro",
                    "Otimizou todas imagens?",
                    "Instalar WebP Express",
                    "Converter todas as imagens para WEBP",
                    "Instalar WpRocket",
                    "Habilitar cache para dispositivos móveis",
                    "Os arquivos javascript estão minificados?",
                    "Os arquivos css estão minificados?",
                    "Implementou lazy load?",
                    "Otimizar banco de dados",
                    "Fez a análise de velocidade em sites como PageSpeed do Google"
                ]
            },
            {
                "id": "q3",
                "type": "checkbox",
                "label": "SEGURANÇA",
                "options": [
                    "Instalar e configurar plugin iThemes Security (Solid Security)",
                    "Ativar proteção de reCAPTCHA",
                    "Utilização obrigatória de senhas fortes",
                    "Ativar cadeado HTTPS",
                    "Alterar a rota padrão de login",
                    "Desabilitar o editor interno de código"
                ]
            }
        ];
        document.getElementById('template-json').value = JSON.stringify(example, null, 4);
    }
    
    function deleteDocTemplate(id) {
        Swal.fire({
            title: 'Tem certeza?',
            text: "Não será possível reverter isso!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sim, excluir!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('api_document_templates.php?action=delete', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({id: id})
                })
                .then(r => r.json())
                .then(data => {
                    if(data.success) {
                        Swal.fire('Deletado!', data.message, 'success');
                        loadDocTemplates();
                    } else {
                        Swal.fire('Erro', data.message, 'error');
                    }
                });
            }
        });
    }

    // Expose to global scope
    window.openDocTemplateModal = openDocTemplateModal;
    window.closeDocTemplateModal = closeDocTemplateModal;
    window.editDocTemplate = editDocTemplate;
    window.submitDocForm = submitDocForm;
    window.deleteDocTemplate = deleteDocTemplate;
    window.filterDocTemplates = filterDocTemplates;
    window.loadExampleJson = loadExampleJson;
    
    // Auto load
    loadDocTemplates();

})();
</script>

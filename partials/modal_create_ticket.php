<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// Modal de Criação de Ticket (Compartilhado)
// Pode ser incluído em tickets_admin.php, ficha_cliente.php, project_admin.php
?>
<!-- Modal de Criação de Ticket (Enhanced) -->
<div id="createTicketModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black bg-opacity-50 backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden transform transition-all">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4 flex justify-between items-center">
            <div>
                <h3 class="font-bold text-lg text-white">Abrir Novo Chamado</h3>
                <p class="text-blue-100 text-xs mt-0.5">Preencha os dados para registrar a solicitação</p>
            </div>
            <button onclick="closeCreateModal()" class="text-white/80 hover:text-white transition rounded-full p-1 hover:bg-white/10">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <!-- Form -->
        <form id="createTicketForm" onsubmit="event.preventDefault(); submitCreateTicket();" class="flex-1 overflow-y-auto p-6 space-y-5">
            
            <!-- Cliente e Assunto -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-gray-700 uppercase tracking-wide">Cliente <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <select id="createClient" class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none text-sm transition-all" required onchange="loadClientProjects(this.value)">
                            <option value="">Selecione um cliente...</option>
                        </select>
                        <i class="fas fa-user absolute left-3.5 top-3 text-gray-400"></i>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-gray-700 uppercase tracking-wide">Projeto Relacionado</label>
                    <div class="relative">
                        <select id="createProject" class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none text-sm transition-all">
                            <option value="">Selecione um projeto...</option>
                        </select>
                        <i class="fas fa-boxes absolute left-3.5 top-3 text-gray-400"></i>
                    </div>
                </div>
            </div>

            <div class="space-y-1.5">
                 <label class="text-xs font-bold text-gray-700 uppercase tracking-wide">Assunto <span class="text-red-500">*</span></label>
                 <input id="createSubject" type="text" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none text-sm section-transition" placeholder="Resumo do problema ou solicitação" required>
            </div>

            <!-- Detalhes em Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-gray-50 p-4 rounded-xl border border-gray-100">
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-gray-600 block">Departamento</label>
                    <select id="createDepartment" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="Suporte Técnico">Suporte Técnico</option>
                        <option value="Financeiro">Financeiro</option>
                        <option value="Comercial">Comercial</option>
                        <option value="Desenvolvimento">Desenvolvimento</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-gray-600 block">Prioridade</label>
                    <select id="createPriority" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="low">Baixa</option>
                        <option value="medium" selected>Média</option>
                        <option value="high">Alta</option>
                        <option value="urgent">Urgente</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-gray-600 block">Tipo de Serviço</label>
                    <select id="createService" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="Dúvida" selected>Dúvida</option>
                        <option value="Manutenção">Manutenção</option>
                        <option value="Bug">Erro / Bug</option>
                        <option value="Nova Funcionalidade">Nova Funcionalidade</option>
                        <option value="Outro">Outro</option>
                    </select>
                </div>
            </div>

            <!-- Mensagem -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-gray-700 uppercase tracking-wide">Descrição Detalhada <span class="text-red-500">*</span></label>
                <textarea id="createMessage" rows="5" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none text-sm resize-none" placeholder="Descreva o problema com o máximo de detalhes possível..." required></textarea>
            </div>

            <!-- Drag & Drop Zone -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-gray-700 uppercase tracking-wide">Anexos</label>
                <div id="drop-zone" class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center cursor-pointer hover:border-blue-500 hover:bg-blue-50 transition group">
                    <input type="file" id="createFiles" multiple class="hidden">
                    
                    <div id="drop-zone-content">
                        <div class="w-12 h-12 bg-blue-50 text-blue-500 rounded-full flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition">
                            <i class="fas fa-cloud-upload-alt text-xl"></i>
                        </div>
                        <p class="text-sm font-medium text-gray-700">Clique ou arraste arquivos aqui</p>
                        <p class="text-xs text-gray-400 mt-1">Imagens, PDF, Docs (Max 10MB)</p>
                    </div>

                    <!-- Lista de Arquivos Selecionados -->
                    <div id="file-list" class="hidden text-left space-y-2 mt-2">
                        <!-- Items via JS -->
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="pt-2 flex items-center justify-end gap-3 sticky bottom-0 bg-white">
                <button type="button" onclick="closeCreateModal()" class="px-5 py-2.5 text-gray-600 font-medium hover:bg-gray-100 rounded-lg transition text-sm">
                    Cancelar
                </button>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold rounded-lg shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition text-sm flex items-center">
                    <i class="fas fa-paper-plane mr-2"></i> Criar Chamado
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Variável Global para arquivos
let ticketFiles = [];

// Funções do Modal
async function openCreateModal(preselectedClientId = null, preselectedProjectId = null) {
    document.getElementById('createTicketModal').classList.remove('hidden');
    ticketFiles = []; 
    renderDragList();
    document.getElementById('createTicketForm').reset();
    
    // Configurar Drag & Drop
    const dropZone = document.getElementById('drop-zone');
    const input = document.getElementById('createFiles');
    
    if (dropZone && !dropZone.hasAttribute('data-initialized')) {
        dropZone.setAttribute('data-initialized', 'true');
        
        dropZone.addEventListener('click', () => input.click());
        input.addEventListener('change', () => handleFiles(input.files));
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(evt => {
            dropZone.addEventListener(evt, e => { e.preventDefault(); e.stopPropagation(); });
        });
        
        dropZone.addEventListener('dragover', () => dropZone.classList.add('bg-blue-50', 'border-blue-400'));
        dropZone.addEventListener('dragleave', () => dropZone.classList.remove('bg-blue-50', 'border-blue-400'));
        dropZone.addEventListener('drop', (e) => {
            dropZone.classList.remove('bg-blue-50', 'border-blue-400');
            handleFiles(e.dataTransfer.files);
        });
    }

    // Carregar clientes
    await loadClients(preselectedClientId);
    
    // Se tiver cliente pré-selecionado, carregar projetos
    if (preselectedClientId) {
        document.getElementById('createClient').value = preselectedClientId;
        document.getElementById('createClient').disabled = true; // Bloquear troca se vier de contexto específico? Ou deixar trocar? Vou deixar trocar por enquanto, mas selecionar o atual.
        // Melhor: Deixar bloqueado se for contexto rígido, mas aqui vou só selecionar.
        await loadClientProjects(preselectedClientId, preselectedProjectId);
    } else {
         document.getElementById('createClient').disabled = false;
    }
}

function closeCreateModal() {
    document.getElementById('createTicketModal').classList.add('hidden');
}

function handleFiles(files) {
    ticketFiles = [...ticketFiles, ...Array.from(files)];
    renderDragList();
}

function renderDragList() {
    const list = document.getElementById('file-list');
    const content = document.getElementById('drop-zone-content');
    
    if (ticketFiles.length > 0) {
        content.classList.add('hidden');
        list.classList.remove('hidden');
        list.innerHTML = ticketFiles.map((f, i) => `
            <div class="flex justify-between items-center bg-gray-100 p-2 rounded text-xs mb-1">
                <span class="truncate">${f.name}</span>
                <button type="button" onclick="removeFile(${i}); event.stopPropagation();" class="text-red-500 hover:text-red-700 p-1"><i class="fas fa-times"></i></button>
            </div>
        `).join('');
    } else {
        content.classList.remove('hidden');
        list.classList.add('hidden');
    }
}

function removeFile(i) {
    ticketFiles.splice(i, 1);
    renderDragList();
}

async function loadClients(selectedId = null) {
    const select = document.getElementById('createClient');
    if (select.options.length > 1) return; // Já carregou

    try {
        const res = await fetch('api_clientes.php?action=list'); 
        const data = await res.json();
        
        // Limpar (mantendo o placeholder)
        select.innerHTML = '<option value="">Selecione um cliente...</option>';

        if(data.clients) {
            data.clients.forEach(c => {
                const opt = new Option(c.name, c.id);
                if (selectedId && c.id == selectedId) opt.selected = true;
                select.add(opt);
            });
        }
    } catch(e) { console.error('Erro ao carregar clientes', e); }
}

async function loadClientProjects(clientId, selectedProjectId = null) {
    const select = document.getElementById('createProject');
    select.innerHTML = '<option value="">Carregando...</option>';
    
    if (!clientId) {
        select.innerHTML = '<option value="">Selecione um projeto...</option>';
        return;
    }
    
    try {
        const res = await fetch(`api_projects.php?action=list&client_id=${clientId}`);
        const data = await res.json();
        
        select.innerHTML = '<option value="">Selecione um projeto...</option>';
        
        if (data.success && data.projects) {
            data.projects.forEach(p => {
                const opt = new Option(p.name, p.id);
                if (selectedProjectId && p.id == selectedProjectId) opt.selected = true;
                select.add(opt);
            });
        }
        
        if (data.projects && data.projects.length === 0) {
             select.innerHTML = '<option value="">Nenhum projeto encontrado</option>';
        }

    } catch(e) {
        select.innerHTML = '<option value="">Erro ao carregar</option>';
    }
}

async function submitCreateTicket() {
    const btn = document.querySelector('#createTicketForm button[type="submit"]');
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-2"></i> Criando...';

    try {
        const formData = new FormData();
        const clientId = document.getElementById('createClient').value;
        if (!clientId) throw new Error('Selecione um cliente');

        formData.append('client_id', clientId);
        formData.append('subject', document.getElementById('createSubject').value);
        formData.append('priority', document.getElementById('createPriority').value);
        formData.append('department', document.getElementById('createDepartment').value);
        formData.append('service', document.getElementById('createService').value);
        formData.append('project_id', document.getElementById('createProject').value);
        formData.append('message', document.getElementById('createMessage').value);

        ticketFiles.forEach(f => formData.append('attachments[]', f));

        const res = await fetch('api_tickets.php?action=create', { method: 'POST', body: formData });
        const data = await res.json();

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Sucesso!',
                text: 'Chamado criado com sucesso.',
                timer: 2000,
                showConfirmButton: false
            });
            closeCreateModal();
            // Call refresh function if exists
            if (typeof refreshTickets === 'function') refreshTickets();
            if (typeof loadProjectTickets === 'function') loadProjectTickets(); // Para project_admin.php
        } else {
            throw new Error(data.message || 'Erro desconhecido');
        }
    } catch(e) {
        Swal.fire({
            icon: 'error',
            title: 'Erro',
            text: e.message
        });
    } finally {
        btn.disabled = false;
        btn.innerHTML = original;
    }
}
</script>

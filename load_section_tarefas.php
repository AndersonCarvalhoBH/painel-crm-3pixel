<?php
/**
 * Seção de Tarefas e Chamados - Gerenciamento Profissional
 * Suporta visualização Kanban e Lista
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>

<div class="p-6 space-y-6">
    <!-- Header e Ações -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Gestão de Tarefas</h1>
            <p class="text-gray-600 mt-1">Gerencie chamados, bugs e tarefas do projeto</p>
        </div>
        <div class="flex items-center gap-2 bg-white p-1 rounded-lg border border-gray-200">
            <button onclick="setViewMode('list')" id="btnViewList" class="px-3 py-2 text-sm font-medium rounded-md transition-colors text-blue-600 bg-blue-50">
                <i class="fas fa-list mr-2"></i>Lista
            </button>
            <button onclick="setViewMode('kanban')" id="btnViewKanban" class="px-3 py-2 text-sm font-medium rounded-md transition-colors text-gray-600 hover:bg-gray-50">
                <i class="fas fa-columns mr-2"></i>Kanban
            </button>
        </div>
        <button onclick="openNewTaskModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium shadow-sm transition-all hover:shadow-md flex items-center">
            <i class="fas fa-plus mr-2"></i>Nova Tarefa
        </button>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Pendentes</p>
                    <p class="text-2xl font-bold text-gray-900" id="statPending">0</p>
                </div>
                <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center text-orange-600">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Em Progresso</p>
                    <p class="text-2xl font-bold text-gray-900" id="statInProgress">0</p>
                </div>
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600">
                    <i class="fas fa-spinner"></i>
                </div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Concluídas (Mês)</p>
                    <p class="text-2xl font-bold text-gray-900" id="statCompleted">0</p>
                </div>
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center text-green-600">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Atrasadas</p>
                    <p class="text-2xl font-bold text-red-600" id="statOverdue">0</p>
                </div>
                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center text-red-600">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Buscar</label>
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="searchTasks" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Título, ID ou descrição..." oninput="debounce(filterTasks, 300)()">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Status</label>
                <select id="filterStatus" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" onchange="filterTasks()">
                    <option value="">Todos</option>
                    <option value="not_started">A Fazer</option>
                    <option value="in_progress">Em Progresso</option>
                    <option value="testing">Em Teste</option>
                    <option value="awaiting_feedback">Aguardando Feedback</option>
                    <option value="completed">Concluído</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Prioridade</label>
                <select id="filterPriority" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" onchange="filterTasks()">
                    <option value="">Todas</option>
                    <option value="urgent">Urgente</option>
                    <option value="high">Alta</option>
                    <option value="medium">Média</option>
                    <option value="low">Baixa</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Responsável</label>
                <select id="filterAssignee" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" onchange="filterTasks()">
                    <option value="">Todos</option>
                    <!-- Preenchido via JS -->
                </select>
            </div>
        </div>
    </div>

    <!-- Visualização Lista -->
    <div id="viewList" class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Tarefa</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status / Prioridade</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Responsável</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Projeto / Cliente</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Vencimento</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Ações</th>
                    </tr>
                </thead>
                <tbody id="tasksTableBody" class="divide-y divide-gray-200">
                    <!-- Conteúdo via JS -->
                </tbody>
            </table>
        </div>
        
        <!-- Paginação (Simplificada por enquanto) -->
        <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-500" id="paginationInfo">Mostrando 0 tarefas</div>
        </div>
    </div>

    <!-- Visualização Kanban -->
    <div id="viewKanban" class="hidden overflow-x-auto pb-6">
        <div class="flex gap-6 min-w-max pb-2">
            <!-- Colunas Kanban -->
            <?php
            $columns = [
                'not_started' => ['label' => 'A Fazer', 'color' => 'gray', 'icon' => 'list'],
                'in_progress' => ['label' => 'Em Progresso', 'color' => 'blue', 'icon' => 'spinner'],
                'testing' => ['label' => 'Em Teste', 'color' => 'yellow', 'icon' => 'vial'],
                'awaiting_feedback' => ['label' => 'Aguardando', 'color' => 'purple', 'icon' => 'comments'],
                'completed' => ['label' => 'Concluído', 'color' => 'green', 'icon' => 'check']
            ];

            foreach ($columns as $key => $col):
            ?>
            <div class="w-80 flex-shrink-0 flex flex-col bg-gray-100 rounded-xl max-h-[calc(100vh-250px)]">
                <div class="p-4 border-b border-gray-200 bg-white rounded-t-xl sticky top-0 z-10">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-gray-700 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-<?= $col['color'] ?>-500"></span>
                            <?= $col['label'] ?>
                        </h3>
                        <span class="bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full text-xs font-medium count-badge" data-status="<?= $key ?>">0</span>
                    </div>
                </div>
                <div class="p-3 flex-1 overflow-y-auto space-y-3 kanban-column min-h-[150px] transition-colors duration-200" 
                     id="kanban-<?= $key ?>" 
                     data-status="<?= $key ?>"
                     ondrop="window.drop(event)" 
                     ondragover="window.allowDrop(event)"
                     ondragleave="window.dragLeave(event)">
                    <!-- Cards via JS -->
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal de Tarefa -->
<div id="taskModal" class="hidden fixed inset-0 bg-black/50 z-[60] flex items-center justify-center p-4 backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-2xl w-full max-w-3xl max-h-[90vh] overflow-hidden flex flex-col shadow-2xl transform transition-all scale-100">
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between bg-gray-50">
            <h2 class="text-xl font-bold text-gray-900" id="taskModalTitle">Nova Tarefa</h2>
            <button onclick="closeTaskModal()" class="text-gray-400 hover:text-gray-600 transition-colors p-1 rounded-lg hover:bg-gray-200">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <!-- Modal Body -->
        <div class="flex-1 overflow-y-auto p-6">
            <form id="taskForm" onsubmit="saveTask(event)" class="space-y-6">
                <input type="hidden" id="taskId">
                
                <!-- Título e Projeto -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="md:col-span-2 space-y-1">
                        <label class="block text-sm font-medium text-gray-700">Título da Tarefa <span class="text-red-500">*</span></label>
                        <input type="text" id="taskTitle" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-shadow" placeholder="Ex: Corrigir bug no login">
                    </div>
                    <div class="space-y-1">
                         <label class="block text-sm font-medium text-gray-700">Projeto / Cliente</label>
                         <select id="taskProject" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
                             <option value="">Selecione...</option>
                             <!-- Populado via JS -->
                         </select>
                    </div>
                </div>

                <!-- Detalhes Principais -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="space-y-1">
                        <label class="block text-sm font-medium text-gray-700">Status</label>
                        <select id="taskStatus" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="not_started">A Fazer</option>
                            <option value="in_progress">Em Progresso</option>
                            <option value="testing">Em Teste</option>
                            <option value="awaiting_feedback">Aguardando Feedback</option>
                            <option value="completed">Concluído</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-sm font-medium text-gray-700">Prioridade</label>
                        <select id="taskPriority" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="low">Baixa</option>
                            <option value="medium" selected>Média</option>
                            <option value="high">Alta</option>
                            <option value="urgent">Urgente</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-sm font-medium text-gray-700">Responsável</label>
                        <select id="taskAssignedTo" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Ninguém</option>
                            <!-- Populado via JS -->
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-sm font-medium text-gray-700">Data Limite</label>
                        <input type="date" id="taskDueDate" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <!-- Descrição -->
                <div class="space-y-1">
                    <label class="block text-sm font-medium text-gray-700">Descrição Detalhada</label>
                    <textarea id="taskDescription" rows="5" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 font-normal text-gray-600" placeholder="Descreva os detalhes da tarefa, passos para reproduzir, critérios de aceitação..."></textarea>
                </div>

                <!-- Tags e Timer Manual -->
                <div class="space-y-1">
                    <label class="block text-sm font-medium text-gray-700">Tempo Já Trabalhado (segundos)</label>
                    <input type="number" id="taskTimeTracked" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" placeholder="0">
                    <p class="text-xs text-gray-500">Calculado automaticamente pelo timer ou inserido manualmente</p>
                </div>
            </form>
        </div>

        <!-- Modal Footer -->
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-3">
            <button type="button" onclick="closeTaskModal()" class="px-5 py-2.5 text-gray-700 font-medium hover:bg-gray-200 rounded-lg transition-colors">
                Cancelar
            </button>
            <button type="button" onclick="document.getElementById('taskForm').dispatchEvent(new Event('submit'))" class="px-5 py-2.5 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition-all shadow-md hover:shadow-lg flex items-center">
                <i class="fas fa-save mr-2"></i>Salvar Alterações
            </button>
        </div>
    </div>
</div>

<style>
    /* Estilos Específicos para o Kanban e UI Moderna */
    .kanban-column::-webkit-scrollbar {
        width: 4px;
    }
    .kanban-column::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 4px;
    }
    .task-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }
    .badge-urgent { @apply bg-red-100 text-red-800 border-red-200; }
    .badge-high { @apply bg-orange-100 text-orange-800 border-orange-200; }
    .badge-medium { @apply bg-blue-100 text-blue-800 border-blue-200; }
    .badge-low { @apply bg-gray-100 text-gray-800 border-gray-200; }

    .kanban-column.drag-over {
        background-color: #f0f9ff;
        border: 2px dashed #3b82f6;
    }
    .task-card.dragging {
        opacity: 0.5;
        transform: scale(0.95);
    }
</style>

<script>
// Estado Global
let state = {
    tasks: [],
    viewMode: 'list', // 'list' or 'kanban'
    filters: {
        search: '',
        status: '',
        priority: '',
        assignee: ''
    },
    meta: {
        users: [],
        projects: []
    }
};

// Inicialização Global
window.state = state; // Expor state

(async function initTasks() {
    await loadMetadata();
    await fetchTasks();
    setInterval(updateTimersUI, 1000);
})();

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Carregamento de Dados
async function loadMetadata() {
    try {
        // Carrega usuários e projetos em paralelo
        const [usersReq, projectsReq] = await Promise.all([
            fetch('api_users.php?action=list'),
            fetch('api_projects.php?action=list_all')
        ]);
        
        const usersData = await usersReq.json();
        const projectsData = await projectsReq.json();
        
        state.meta.users = usersData.success ? usersData.users : [];
        state.meta.projects = projectsData.success ? projectsData.projects : [];
        
        populateSelects();
    } catch (error) {
        console.error('Erro ao carregar metadados:', error);
        alert('Erro ao carregar dados do sistema. Recarregue a página.');
    }
}

function populateSelects() {
    // Populate Assignee Filters and Modal Inputs
    const assigneeOptions = state.meta.users.map(u => `<option value="${u.id}">${u.name}</option>`).join('');
    
    // Filter Assignee
    const filterAssignee = document.getElementById('filterAssignee');
    if (filterAssignee) {
        const currentVal = filterAssignee.value;
        filterAssignee.innerHTML = '<option value="">Todos</option>' + assigneeOptions;
        filterAssignee.value = currentVal;
    }
    
    // Modal Assignee
    document.getElementById('taskAssignedTo').innerHTML = '<option value="">Ninguém</option>' + assigneeOptions;
    
    // Modal Projects
    const projectOptions = state.meta.projects.map(p => 
        `<option value="${p.id}">${p.name} (${p.client_name || 'Sem cliente'})</option>`
    ).join('');
    document.getElementById('taskProject').innerHTML = '<option value="">Selecione um projeto...</option>' + projectOptions;
}

async function fetchTasks() {
    try {
        const response = await fetch('api_tasks.php?action=list_all');
        const data = await response.json();
        
        if (data.success) {
            state.tasks = data.tasks;
            renderAll();
            updateStats();
        } else {
            console.error('Erro na API:', data.message);
        }
    } catch (error) {
        console.error('Erro ao buscar tarefas:', error);
    }
}

// Renderização
function renderAll() {
    filterTasksLogic(); // Aplica filtros
    if (state.viewMode === 'list') {
        renderListView();
    } else {
        renderKanbanView();
    }
}

function filterTasksLogic() {
    // Apenas filtra o array, renderização é separada
    return; 
    // Nota: Vou filtrar direto no render para ter acesso aos dados filtrados
}

function getFilteredTasks() {
    const s = state.filters;
    state.filters.status = document.getElementById('filterStatus')?.value || '';
    state.filters.priority = document.getElementById('filterPriority')?.value || '';
    state.filters.assignee = document.getElementById('filterAssignee')?.value || '';
    state.filters.search = document.getElementById('searchTasks')?.value.toLowerCase() || '';

    return state.tasks.filter(t => {
        if (state.filters.status && t.status !== state.filters.status) return false;
        if (state.filters.priority && t.priority !== state.filters.priority) return false;
        if (state.filters.assignee && t.assigned_to != state.filters.assignee) return false;
        if (state.filters.search) {
            const term = state.filters.search;
            return t.title.toLowerCase().includes(term) || 
                   (t.description && t.description.toLowerCase().includes(term));
        }
        return true;
    });
}

function renderListView() {
    const tasks = getFilteredTasks();
    const tbody = document.getElementById('tasksTableBody');
    document.getElementById('paginationInfo').innerText = `Mostrando ${tasks.length} tarefas`;
    
    if (tasks.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="px-6 py-10 text-center text-gray-500 bg-gray-50 rounded-lg border-2 border-dashed border-gray-200 m-4">
            <div class="flex flex-col items-center">
                <i class="fas fa-search text-3xl mb-3 text-gray-300"></i>
                <p>Nenhuma tarefa encontrada com os filtros atuais.</p>
            </div>
        </td></tr>`;
        return;
    }
    
    tbody.innerHTML = tasks.map(t => {
        const priorityClass = getPriorityBadgeClass(t.priority);
        const statusLabel = getStatusLabel(t.status);
        const assignee = state.meta.users.find(u => u.id == t.assigned_to)?.name || 'Ninguém';
        const project = state.meta.projects.find(p => p.id == t.project_id);
        const projectName = project ? project.name : 'Geral';
        const clientName = project ? project.client_name : '-';
        
        // Timer logic
        const hours = Math.floor(t.time_tracked / 3600);
        const mins = Math.floor((t.time_tracked % 3600) / 60);
        const timeDisplay = `${hours}h ${mins}m`;

        return `
            <tr class="hover:bg-gray-50 transition-colors group">
                <td class="px-6 py-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-600 font-bold text-sm">
                           ${projectName.substring(0,2).toUpperCase()}
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-bold text-gray-900 cursor-pointer hover:text-blue-600" onclick="editTask(${t.id})">${t.title}</div>
                            <div class="text-xs text-gray-500 truncate max-w-xs">${t.description ? t.description.substring(0, 50) + '...' : ''}</div>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4">
                    <div class="flex flex-col gap-1">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                            ${statusLabel}
                        </span>
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${priorityClass}">
                            ${getPriorityLabel(t.priority)}
                        </span>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <div class="flex items-center">
                        ${assignee !== 'Ninguém' ? `<img class="h-6 w-6 rounded-full mr-2" src="https://ui-avatars.com/api/?name=${assignee}&background=random" alt="">` : '<i class="fas fa-user-slash mr-2 text-gray-300"></i>'}
                        ${assignee}
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <div class="font-medium text-gray-900">${projectName}</div>
                    <div class="text-xs text-gray-400">${clientName}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    ${t.due_date ? new Date(t.due_date).toLocaleDateString() : '-'}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <button onclick="editTask(${t.id})" class="text-blue-600 hover:text-blue-900 mr-3 px-2 py-1 hover:bg-blue-50 rounded"><i class="fas fa-edit"></i></button>
                    <button onclick="deleteTask(${t.id})" class="text-red-600 hover:text-red-900 px-2 py-1 hover:bg-red-50 rounded"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `;
    }).join('');
}

function renderKanbanView() {
    const tasks = getFilteredTasks();
    const columns = ['not_started', 'in_progress', 'testing', 'awaiting_feedback', 'completed'];
    
    // Atualizar contadores
    columns.forEach(col => {
        const count = tasks.filter(t => t.status === col).length;
        document.querySelector(`.count-badge[data-status="${col}"]`).innerText = count;
        document.getElementById(`kanban-${col}`).innerHTML = ''; // Limpar
    });

    // Preencher colunas
    tasks.forEach(t => {
        const colEl = document.getElementById(`kanban-${t.status}`);
        if (colEl) {
            colEl.innerHTML += createKanbanCard(t);
        }
    });

}

function createKanbanCard(t) {
    const priorityClass = getPriorityBadgeClass(t.priority);
    const assignee = state.meta.users.find(u => u.id == t.assigned_to)?.name || 'N';
    const project = state.meta.projects.find(p => p.id == t.project_id);
    const projectName = project ? project.name.substring(0, 15) : 'Geral';
    
    return `
        <div class="bg-white p-3 rounded-lg border border-gray-200 shadow-sm task-card cursor-pointer transition-all hover:ring-2 hover:ring-blue-400 group relative" 
             onclick="window.editTask(${t.id})"
             draggable="true" 
             ondragstart="window.drag(event)" 
             ondragend="window.dragEnd(event)"
             id="task-card-${t.id}"
             data-task-id="${t.id}">
            <div class="flex justify-between items-start mb-2">
                <span class="text-xs font-semibold px-2 py-0.5 rounded ${priorityClass}">${getPriorityLabel(t.priority)}</span>
                ${t.due_date ? `<span class="text-xs text-red-500 flex items-center bg-red-50 px-1 rounded"><i class="far fa-clock mr-1"></i>${new Date(t.due_date).toLocaleDateString('pt-BR', {day:'2-digit', month:'2-digit'})}</span>` : ''}
            </div>
            <h4 class="text-sm font-bold text-gray-900 mb-1 leading-tight">${t.title}</h4>
            <div class="text-xs text-gray-500 mb-3 flex items-center">
                <i class="fas fa-project-diagram mr-1 text-gray-300"></i> ${projectName}
            </div>
            <div class="flex items-center justify-between mt-2 pt-2 border-t border-gray-100">
                <div class="flex items-center -space-x-2">
                     <img class="w-6 h-6 rounded-full border-2 border-white" src="https://ui-avatars.com/api/?name=${assignee}&background=random&size=24" title="${assignee}">
                </div>
                <div class="text-xs text-gray-400">#${t.id}</div>
            </div>
        </div>
    `;
}

// Stats e Gráficos
function updateStats() {
    const tasks = state.tasks;
    document.getElementById('statPending').innerText = tasks.filter(t => t.status === 'not_started').length;
    document.getElementById('statInProgress').innerText = tasks.filter(t => t.status === 'in_progress').length;
    document.getElementById('statCompleted').innerText = tasks.filter(t => t.status === 'completed').length;
    
    const overdue = tasks.filter(t => t.due_date && new Date(t.due_date) < new Date() && t.status !== 'completed').length;
    document.getElementById('statOverdue').innerText = overdue;
}


// Helpers de UI
function getPriorityBadgeClass(p) {
    switch(p) {
        case 'urgent': return 'badge-urgent bg-red-100 text-red-800';
        case 'high': return 'badge-high bg-orange-100 text-orange-800';
        case 'medium': return 'badge-medium bg-blue-100 text-blue-800';
        default: return 'badge-low bg-gray-100 text-gray-800';
    }
}

function getPriorityLabel(p) {
    switch(p) {
        case 'urgent': return 'Urgente';
        case 'high': return 'Alta';
        case 'medium': return 'Média';
        default: return 'Baixa';
    }
}

function getStatusLabel(s) {
    switch(s) {
        case 'not_started': return 'A Fazer';
        case 'in_progress': return 'Em Progresso';
        case 'testing': return 'Em Teste';
        case 'awaiting_feedback': return 'Aguardando';
        case 'completed': return 'Concluído';
        default: return s;
    }
}

function setViewMode(mode) {
    state.viewMode = mode;
    
    // UI update buttons
    if (mode === 'list') {
        document.getElementById('btnViewList').classList.add('bg-blue-50', 'text-blue-600');
        document.getElementById('btnViewList').classList.remove('text-gray-600');
        document.getElementById('btnViewKanban').classList.remove('bg-blue-50', 'text-blue-600');
        document.getElementById('btnViewList').classList.add('text-gray-600');
        
        document.getElementById('viewList').classList.remove('hidden');
        document.getElementById('viewKanban').classList.add('hidden');
    } else {
        document.getElementById('btnViewList').classList.remove('bg-blue-50', 'text-blue-600');
        document.getElementById('btnViewKanban').classList.add('bg-blue-50', 'text-blue-600');
        
        document.getElementById('viewList').classList.add('hidden');
        document.getElementById('viewKanban').classList.remove('hidden');
    }
    
    renderAll();
}

function filterTasks() {
    renderAll();
}

// Ações de Modal e CRUD
function openNewTaskModal() {
    document.getElementById('taskForm').reset();
    document.getElementById('taskId').value = '';
    document.getElementById('taskModalTitle').innerText = 'Nova Tarefa';
    document.getElementById('taskModal').classList.remove('hidden');
}

function editTask(id) {
    const task = state.tasks.find(t => t.id == id);
    if (!task) return;
    
    document.getElementById('taskId').value = task.id;
    document.getElementById('taskTitle').value = task.title;
    document.getElementById('taskProject').value = task.project_id || '';
    document.getElementById('taskStatus').value = task.status;
    document.getElementById('taskPriority').value = task.priority;
    document.getElementById('taskAssignedTo').value = task.assigned_to || '';
    document.getElementById('taskDueDate').value = task.due_date || '';
    document.getElementById('taskDescription').value = task.description || '';
    document.getElementById('taskTimeTracked').value = task.time_tracked || 0;
    
    document.getElementById('taskModalTitle').innerText = 'Editar Tarefa #' + id;
    document.getElementById('taskModal').classList.remove('hidden');
}

function closeTaskModal() {
    document.getElementById('taskModal').classList.add('hidden');
}

async function saveTask(e) {
    e.preventDefault();
    
    const id = document.getElementById('taskId').value;
    const isNew = !id;
    
    const payload = {
        id: id ? id : undefined,
        title: document.getElementById('taskTitle').value,
        project_id: document.getElementById('taskProject').value,
        status: document.getElementById('taskStatus').value,
        priority: document.getElementById('taskPriority').value,
        assigned_to: document.getElementById('taskAssignedTo').value,
        due_date: document.getElementById('taskDueDate').value,
        description: document.getElementById('taskDescription').value,
        time_tracked: document.getElementById('taskTimeTracked').value,
    };
    
    const action = isNew ? 'create' : 'update';
    
    try {
        const res = await fetch(`api_tasks.php?action=${action}`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        
        if (data.success) {
            closeTaskModal();
            fetchTasks(); // Reload global
            // Mostrar notificação toast
        } else {
            alert('Erro ao salvar: ' + data.message);
        }
    } catch (err) {
        console.error(err);
        alert('Erro de conexão ao salvar tarefa.');
    }
}

async function deleteTask(id) {
    if (!confirm('Tem certeza que deseja excluir esta tarefa?')) return;
    
    try {
        const res = await fetch('api_tasks.php?action=delete', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id})
        });
        
        if ((await res.json()).success) {
            fetchTasks();
        } else {
            alert('Erro ao excluir.');
        }
    } catch (err) {
        alert('Erro ao excluir.');
    }
}

// Timer Dummy UI Updater
function updateTimersUI() {
    // Implementar lógica visual
}

// Drag and Drop Logic Global
window.drag = function(ev) {
    window.draggedItem = ev.target;
    ev.dataTransfer.setData("text/plain", ev.target.dataset.taskId);
    ev.dataTransfer.effectAllowed = "move";
    setTimeout(() => ev.target.classList.add('dragging'), 0);
}

window.dragEnd = function(ev) {
    ev.target.classList.remove('dragging');
    document.querySelectorAll('.kanban-column').forEach(col => col.classList.remove('drag-over'));
}

window.allowDrop = function(ev) {
    ev.preventDefault();
    const col = ev.target.closest('.kanban-column');
    if (col) col.classList.add('drag-over');
}

window.dragLeave = function(ev) {
    const col = ev.target.closest('.kanban-column');
    if (col && ev.relatedTarget && !col.contains(ev.relatedTarget)) {
        col.classList.remove('drag-over');
    }
}

window.drop = async function(ev) {
    ev.preventDefault();
    const col = ev.target.closest('.kanban-column');
    if (!col) return;
    
    col.classList.remove('drag-over');
    const taskId = ev.dataTransfer.getData("text/plain");
    const newStatus = col.dataset.status;
    
    if (window.draggedItem) {
        col.appendChild(window.draggedItem);
        
        const task = state.tasks.find(t => t.id == taskId);
        if (task && task.status !== newStatus) {
            const oldStatus = task.status;
            task.status = newStatus;
            updateStats(); 
            
            try {
                const res = await fetch('api_tasks.php?action=move', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({id: taskId, status: newStatus, position: 0})
                });
                const data = await res.json();
                if (!data.success) throw new Error(data.message);
            } catch (err) {
                console.error(err);
                alert('Erro ao mover tarefa.');
                task.status = oldStatus; 
                renderAll(); 
            }
        }
    }
}

// Expose functions globally
window.editTask = editTask;
window.saveTask = saveTask;
window.deleteTask = deleteTask;
</script>

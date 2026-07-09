// ========== FUNÇÕES DO MODAL DETALHADO DE TAREFA ==========

let currentTaskDetail = null;
let taskTimerInterval = null;
let taskTimerSeconds = 0;
let taskTimerRunning = false;

// Abrir modal detalhado
async function openTaskDetail(taskId) {
    try {
        // Buscar dados da tarefa
        const response = await fetch(`api_tasks.php?action=get&id=${taskId}`);
        const data = await response.json();
        
        if (!data.success) {
            Swal.fire('Erro', data.message || 'Erro ao carregar tarefa', 'error');
            return;
        }
        
        currentTaskDetail = data.task;
        
        // Preencher modal
        document.getElementById('taskDetailId').textContent = currentTaskDetail.id;
        document.getElementById('taskDetailTitle').value = currentTaskDetail.title || '';
        document.getElementById('taskDetailProject').value = currentTaskDetail.project_id || '';
        document.getElementById('taskDetailStatus').value = currentTaskDetail.status || 'not_started';
        document.getElementById('taskDetailPriority').value = currentTaskDetail.priority || 'medium';
        document.getElementById('taskDetailStartDate').value = currentTaskDetail.start_date || '';
        document.getElementById('taskDetailDueDate').value = currentTaskDetail.due_date || '';
        document.getElementById('taskDetailBillable').checked = currentTaskDetail.is_billable == 1;
        document.getElementById('taskDetailHourlyRate').value = currentTaskDetail.hourly_rate || '0.00';
        document.getElementById('taskDetailEstimatedHours').value = currentTaskDetail.estimated_hours || '0.00';
        
        // Preencher descrição
        if (currentTaskDetail.description) {
            document.getElementById('taskDescriptionEditor').innerHTML = currentTaskDetail.description;
        }
        
        // Preencher informações de tempo
        updateTaskTimeDisplay();
        
        // Calcular custo
        calculateTaskCost();
        
        // Carregar checklist
        loadTaskChecklist();
        
        // Carregar comentários
        loadTaskComments();
        
        // Carregar anexos
        loadTaskAttachments();
        
        // Carregar tags
        loadTaskTags();
        
        // Mostrar modal
        document.getElementById('taskDetailModal').classList.remove('hidden');
        document.getElementById('taskDetailModal').classList.add('flex');
        
        // Verificar se timer está rodando
        checkTaskTimerStatus();
        
    } catch (error) {
        console.error('Erro ao abrir tarefa:', error);
        Swal.fire('Erro', 'Erro ao carregar detalhes da tarefa', 'error');
    }
}

// Fechar modal
function closeTaskDetailModal() {
    // Parar timer se estiver rodando
    if (taskTimerRunning) {
        stopTaskTimer();
    }
    
    document.getElementById('taskDetailModal').classList.add('hidden');
    document.getElementById('taskDetailModal').classList.remove('flex');
    currentTaskDetail = null;
    
    // Recarregar lista de tarefas
    loadTasks();
}

// Alternar abas
function switchTaskTab(tabName) {
    // Remover active de todas as abas
    document.querySelectorAll('.task-tab').forEach(tab => {
        tab.classList.remove('border-blue-600', 'text-blue-600');
        tab.classList.add('border-transparent', 'text-gray-600');
    });
    
    // Adicionar active na aba clicada
    const activeTab = document.querySelector(`[data-tab="${tabName}"]`);
    if (activeTab) {
        activeTab.classList.add('border-blue-600', 'text-blue-600');
        activeTab.classList.remove('border-transparent', 'text-gray-600');
    }
    
    // Esconder todos os conteúdos
    document.querySelectorAll('.task-tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    
    // Mostrar conteúdo da aba
    const tabContent = document.getElementById(`tab-${tabName}`);
    if (tabContent) {
        tabContent.classList.remove('hidden');
    }
}

// ========== TIMER ==========

async function toggleTaskTimer() {
    if (taskTimerRunning) {
        await stopTaskTimer();
    } else {
        await startTaskTimer();
    }
}

async function startTaskTimer() {
    try {
        const response = await fetch('api_task_timer.php?action=start', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ task_id: currentTaskDetail.id })
        });
        
        const data = await response.json();
        
        if (data.success) {
            taskTimerRunning = true;
            taskTimerSeconds = 0;
            
            // Atualizar botão
            const timerBtn = document.getElementById('taskDetailTimer');
            timerBtn.innerHTML = '<i class="fas fa-pause text-sm"></i>';
            timerBtn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
            timerBtn.classList.add('bg-red-600', 'hover:bg-red-700');
            
            // Iniciar contador
            taskTimerInterval = setInterval(() => {
                taskTimerSeconds++;
                updateTimerDisplay();
            }, 1000);
            
            Swal.fire({
                icon: 'success',
                title: 'Timer iniciado!',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2000
            });
        } else {
            Swal.fire('Erro', data.message, 'error');
        }
    } catch (error) {
        console.error('Erro ao iniciar timer:', error);
        Swal.fire('Erro', 'Erro ao iniciar timer', 'error');
    }
}

async function stopTaskTimer() {
    try {
        const response = await fetch('api_task_timer.php?action=pause', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ task_id: currentTaskDetail.id })
        });
        
        const data = await response.json();
        
        if (data.success) {
            taskTimerRunning = false;
            clearInterval(taskTimerInterval);
            
            // Atualizar botão
            const timerBtn = document.getElementById('taskDetailTimer');
            timerBtn.innerHTML = '<i class="fas fa-play text-sm"></i>';
            timerBtn.classList.remove('bg-red-600', 'hover:bg-red-700');
            timerBtn.classList.add('bg-blue-600', 'hover:bg-blue-700');
            
            // Atualizar tempo total
            updateTaskTimeDisplay();
            calculateTaskCost();
            
            Swal.fire({
                icon: 'success',
                title: `Timer pausado! ${formatSeconds(taskTimerSeconds)} registrados`,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        } else {
            Swal.fire('Erro', data.message, 'error');
        }
    } catch (error) {
        console.error('Erro ao parar timer:', error);
        Swal.fire('Erro', 'Erro ao parar timer', 'error');
    }
}

function updateTimerDisplay() {
    const display = document.getElementById('taskDetailTimerDisplay');
    display.textContent = formatSeconds(taskTimerSeconds);
}

function formatSeconds(seconds) {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = seconds % 60;
    return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
}

async function checkTaskTimerStatus() {
    try {
        const response = await fetch(`api_task_timer.php?action=get_status&task_id=${currentTaskDetail.id}`);
        const data = await response.json();
        
        if (data.success && data.is_running) {
            taskTimerRunning = true;
            taskTimerSeconds = data.current_duration || 0;
            
            // Atualizar botão
            const timerBtn = document.getElementById('taskDetailTimer');
            timerBtn.innerHTML = '<i class="fas fa-pause text-sm"></i>';
            timerBtn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
            timerBtn.classList.add('bg-red-600', 'hover:bg-red-700');
            
            // Iniciar contador
            taskTimerInterval = setInterval(() => {
                taskTimerSeconds++;
                updateTimerDisplay();
            }, 1000);
            
            updateTimerDisplay();
        }
    } catch (error) {
        console.error('Erro ao verificar status do timer:', error);
    }
}

// ========== TEMPO E CUSTO ==========

function updateTaskTimeDisplay() {
    if (!currentTaskDetail) return;
    
    const totalSeconds = currentTaskDetail.total_time_seconds || 0;
    const hours = (totalSeconds / 3600).toFixed(2);
    
    document.getElementById('taskDetailTotalTime').textContent = formatHours(hours);
    document.getElementById('taskDetailHoursWorked').textContent = hours;
    document.getElementById('taskDetailGrandTotalTime').textContent = formatHours(hours);
}

function formatHours(hours) {
    const h = Math.floor(hours);
    const m = Math.round((hours - h) * 60);
    return `${h}h${String(m).padStart(2, '0')}`;
}

function calculateTaskCost() {
    const hourlyRate = parseFloat(document.getElementById('taskDetailHourlyRate').value) || 0;
    const totalSeconds = currentTaskDetail?.total_time_seconds || 0;
    const hours = totalSeconds / 3600;
    const cost = hours * hourlyRate;
    
    document.getElementById('taskDetailTotalCost').textContent = `R$ ${cost.toFixed(2).replace('.', ',')}`;
}

function updateBillableStatus() {
    const isBillable = document.getElementById('taskDetailBillable').checked;
    
    if (!isBillable) {
        // Se não é faturável, zerar valores
        document.getElementById('taskDetailHourlyRate').value = '0.00';
        document.getElementById('taskDetailTotalCost').textContent = 'R$ 0,00';
    }
}

// ========== CHECKLIST ==========

function loadTaskChecklist() {
    const checklistData = currentTaskDetail.checklist ? JSON.parse(currentTaskDetail.checklist) : [];
    const container = document.getElementById('taskChecklist');
    
    if (checklistData.length === 0) {
        container.innerHTML = '<p class="text-gray-500 text-sm">Nenhum item adicionado</p>';
        return;
    }
    
    container.innerHTML = checklistData.map((item, index) => `
        <div class="flex items-center gap-2 p-2 hover:bg-gray-50 rounded">
            <input type="checkbox" ${item.completed ? 'checked' : ''} onchange="toggleChecklistItem(${index})" class="w-4 h-4">
            <span class="${item.completed ? 'line-through text-gray-400' : 'text-gray-700'} flex-1">${escapeHtml(item.text)}</span>
            <button onclick="deleteChecklistItem(${index})" class="text-red-600 hover:text-red-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `).join('');
    
    updateChecklistSummary(checklistData);
}

function updateChecklistSummary(checklistData) {
    const total = checklistData.length;
    const completed = checklistData.filter(item => item.completed).length;
    document.getElementById('taskDetailChecklistSummary').textContent = `${completed} de ${total} concluídos`;
}

async function addChecklistItem() {
    const { value: text } = await Swal.fire({
        title: 'Novo item',
        input: 'text',
        inputPlaceholder: 'Digite o item...',
        showCancelButton: true,
        cancelButtonText: 'Cancelar',
        confirmButtonText: 'Adicionar'
    });
    
    if (text) {
        const checklistData = currentTaskDetail.checklist ? JSON.parse(currentTaskDetail.checklist) : [];
        checklistData.push({ text, completed: false });
        currentTaskDetail.checklist = JSON.stringify(checklistData);
        loadTaskChecklist();
    }
}

function toggleChecklistItem(index) {
    const checklistData = JSON.parse(currentTaskDetail.checklist);
    checklistData[index].completed = !checklistData[index].completed;
    currentTaskDetail.checklist = JSON.stringify(checklistData);
    loadTaskChecklist();
}

function deleteChecklistItem(index) {
    const checklistData = JSON.parse(currentTaskDetail.checklist);
    checklistData.splice(index, 1);
    currentTaskDetail.checklist = JSON.stringify(checklistData);
    loadTaskChecklist();
}

// ========== COMENTÁRIOS ==========

async function loadTaskComments() {
    // TODO: Implementar carregamento de comentários
    document.getElementById('taskCommentsCount').textContent = '0';
}

async function addComment() {
    const text = document.getElementById('newCommentText').value.trim();
    if (!text) return;
    
    // TODO: Implementar adição de comentário
    document.getElementById('newCommentText').value = '';
}

// ========== ANEXOS ==========

async function loadTaskAttachments() {
    const attachments = currentTaskDetail.attachments ? JSON.parse(currentTaskDetail.attachments) : [];
    const container = document.getElementById('taskAttachmentsList');
    
    if (attachments.length === 0) {
        container.innerHTML = '';
        return;
    }
    
    container.innerHTML = attachments.map(att => `
        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
            <div class="flex items-center gap-3">
                <i class="fas fa-file text-gray-400"></i>
                <div>
                    <div class="text-sm font-medium">${escapeHtml(att.name)}</div>
                    <div class="text-xs text-gray-500">${att.size}</div>
                </div>
            </div>
            <button onclick="deleteAttachment('${att.id}')" class="text-red-600 hover:text-red-700">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `).join('');
}

async function uploadAttachments(files) {
    // TODO: Implementar upload de anexos
    console.log('Upload de arquivos:', files);
}

// ========== TAGS ==========

function loadTaskTags() {
    const tags = currentTaskDetail.tags ? JSON.parse(currentTaskDetail.tags) : [];
    const container = document.getElementById('taskDetailTags');
    
    if (tags.length === 0) {
        container.innerHTML = '<span class="text-gray-500 text-sm">Nenhuma tag</span>';
        return;
    }
    
    container.innerHTML = tags.map(tag => `
        <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded text-xs font-medium">
            ${escapeHtml(tag)}
            <button onclick="removeTag('${tag}')" class="ml-1 hover:text-blue-900">×</button>
        </span>
    `).join('');
}

async function addTag() {
    const { value: tag } = await Swal.fire({
        title: 'Nova tag',
        input: 'text',
        inputPlaceholder: 'Digite a tag...',
        showCancelButton: true,
        cancelButtonText: 'Cancelar',
        confirmButtonText: 'Adicionar'
    });
    
    if (tag) {
        const tags = currentTaskDetail.tags ? JSON.parse(currentTaskDetail.tags) : [];
        if (!tags.includes(tag)) {
            tags.push(tag);
            currentTaskDetail.tags = JSON.stringify(tags);
            loadTaskTags();
        }
    }
}

function removeTag(tag) {
    const tags = JSON.parse(currentTaskDetail.tags);
    const index = tags.indexOf(tag);
    if (index > -1) {
        tags.splice(index, 1);
        currentTaskDetail.tags = JSON.stringify(tags);
        loadTaskTags();
    }
}

// ========== SALVAR ==========

async function saveTaskDetails() {
    try {
        const taskData = {
            id: currentTaskDetail.id,
            title: document.getElementById('taskDetailTitle').value,
            description: document.getElementById('taskDescriptionEditor').innerHTML,
            project_id: document.getElementById('taskDetailProject').value,
            status: document.getElementById('taskDetailStatus').value,
            priority: document.getElementById('taskDetailPriority').value,
            start_date: document.getElementById('taskDetailStartDate').value,
            due_date: document.getElementById('taskDetailDueDate').value,
            is_billable: document.getElementById('taskDetailBillable').checked ? 1 : 0,
            hourly_rate: document.getElementById('taskDetailHourlyRate').value,
            estimated_hours: document.getElementById('taskDetailEstimatedHours').value,
            checklist: currentTaskDetail.checklist,
            tags: currentTaskDetail.tags,
            attachments: currentTaskDetail.attachments
        };
        
        const response = await fetch('api_tasks.php?action=update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(taskData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Tarefa atualizada!',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2000
            });
            
            closeTaskDetailModal();
        } else {
            Swal.fire('Erro', data.message, 'error');
        }
    } catch (error) {
        console.error('Erro ao salvar tarefa:', error);
        Swal.fire('Erro', 'Erro ao salvar alterações', 'error');
    }
}

async function deleteTaskFromModal() {
    const result = await Swal.fire({
        title: 'Deletar tarefa?',
        text: 'Esta ação não pode ser desfeita!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sim, deletar!',
        cancelButtonText: 'Cancelar'
    });
    
    if (result.isConfirmed) {
        try {
            const response = await fetch('api_tasks.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: currentTaskDetail.id })
            });
            
            const data = await response.json();
            
            if (data.success) {
                Swal.fire('Deletada!', 'Tarefa deletada com sucesso', 'success');
                closeTaskDetailModal();
            } else {
                Swal.fire('Erro', data.message, 'error');
            }
        } catch (error) {
            console.error('Erro ao deletar tarefa:', error);
            Swal.fire('Erro', 'Erro ao deletar tarefa', 'error');
        }
    }
}

// ========== UTILITÁRIOS ==========

function clearStartDate() {
    document.getElementById('taskDetailStartDate').value = '';
}

function clearDueDate() {
    document.getElementById('taskDetailDueDate').value = '';
}

function shareTask() {
    // TODO: Implementar compartilhamento
    Swal.fire('Em breve', 'Funcionalidade de compartilhamento em desenvolvimento', 'info');
}

function addFollower() {
    // TODO: Implementar adição de seguidores
    Swal.fire('Em breve', 'Funcionalidade de seguidores em desenvolvimento', 'info');
}

function addSubtask() {
    // TODO: Implementar subtarefas
    Swal.fire('Em breve', 'Funcionalidade de subtarefas em desenvolvimento', 'info');
}

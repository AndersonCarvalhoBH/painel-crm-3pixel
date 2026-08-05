// Funções para Notas Fiscais - Admin
// Data: 2026-01-30

// Formata data sem conversão de fuso horário (evita o bug de -1 dia)
function formatDateStr(dateString) {
    if (!dateString) return '-';
    // Pega apenas a parte YYYY-MM-DD (antes de qualquer 'T' ou ' ')
    const datePart = dateString.split('T')[0].split(' ')[0];
    const parts = datePart.split('-');
    if (parts.length === 3) {
        return parts[2] + '/' + parts[1] + '/' + parts[0];
    }
    return dateString;
}

// Carregar notas fiscais ao abrir a aba
function loadProjectInvoicesAdmin() {
    const projectId = <?= $projectId ?>;
    const tbody = document.getElementById('invoicesList');
    
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Carregando...</td></tr>';
    
    fetch(`api_project_invoices.php?action=list&project_id=${projectId}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success || !data.invoices || data.invoices.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-gray-500">Nenhuma nota fiscal cadastrada</td></tr>';
                return;
            }
            
            const html = data.invoices.map(inv => {
                const date = inv.upload_date ? formatDateStr(inv.upload_date) : '-';
                const issueDate = inv.issue_date ? formatDateStr(inv.issue_date) : '-';
                const amount = inv.amount ? 'R$ ' + parseFloat(inv.amount).toLocaleString('pt-BR', {minimumFractionDigits: 2}) : '-';
                const size = inv.file_size ? (inv.file_size / 1024).toFixed(1) + ' KB' : '-';
                
                return `
                    <tr class="border-t border-gray-200 hover:bg-gray-50">
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-file-pdf text-red-500"></i>
                                <div>
                                    <p class="font-medium text-gray-900 text-sm">${inv.file_name}</p>
                                    <p class="text-xs text-gray-500">${size}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-gray-700">${inv.invoice_number || '-'}</td>
                        <td class="px-3 py-3 text-gray-700">${issueDate}</td>
                        <td class="px-3 py-3 text-gray-700 font-semibold">${amount}</td>
                        <td class="px-3 py-3 text-gray-500 text-xs">${date}</td>
                        <td class="px-3 py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="api_project_invoices.php?action=download&id=${inv.id}" 
                                   class="px-3 py-1 bg-blue-100 text-blue-700 rounded hover:bg-blue-200 text-xs font-medium">
                                    <i class="fas fa-download mr-1"></i>Baixar
                                </a>
                                <button type="button" onclick='openEditInvoiceModal(${JSON.stringify(inv).replace(/'/g, "&apos;")})' 
                                        class="px-3 py-1 bg-yellow-100 text-yellow-700 rounded hover:bg-yellow-200 text-xs font-medium">
                                    <i class="fas fa-edit mr-1"></i>Editar
                                </button>
                                <button type="button" onclick="deleteInvoiceAdmin(${inv.id})" 
                                        class="px-3 py-1 bg-red-100 text-red-700 rounded hover:bg-red-200 text-xs font-medium">
                                    <i class="fas fa-trash mr-1"></i>Excluir
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
            
            tbody.innerHTML = html;
        })
        .catch(err => {
            console.error('Erro ao carregar notas fiscais:', err);
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-red-500">Erro ao carregar notas fiscais</td></tr>';
        });
}

// Upload de nota fiscal
function uploadInvoice(event) {
    event.preventDefault();
    
    const projectId = <?= $projectId ?>;
    const fileInput = document.getElementById('invoiceFile');
    const invoiceNumber = document.getElementById('invoiceNumber').value;
    const issueDate = document.getElementById('invoiceIssueDate').value;
    const amount = document.getElementById('invoiceAmount').value;
    const notes = document.getElementById('invoiceNotes').value;
    
    if (!fileInput.files || !fileInput.files[0]) {
        alert('Por favor, selecione um arquivo PDF');
        return;
    }
    
    const file = fileInput.files[0];
    
    // Validar tipo
    if (file.type !== 'application/pdf') {
        alert('Apenas arquivos PDF são permitidos');
        return;
    }
    
    // Validar tamanho (10MB)
    if (file.size > 10 * 1024 * 1024) {
        alert('Arquivo muito grande. Tamanho máximo: 10MB');
        return;
    }
    
    const formData = new FormData();
    formData.append('file', file);
    formData.append('project_id', projectId);
    formData.append('invoice_number', invoiceNumber);
    formData.append('issue_date', issueDate);
    formData.append('amount', amount);
    formData.append('notes', notes);
    
    const submitBtn = event.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Enviando...';
    
    fetch('api_project_invoices.php?action=upload', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Nota fiscal enviada com sucesso!');
            document.getElementById('invoiceUploadForm').reset();
            loadProjectInvoicesAdmin();
        } else {
            alert('Erro: ' + (data.message || 'Erro desconhecido'));
        }
    })
    .catch(err => {
        console.error('Erro:', err);
        alert('Erro ao enviar nota fiscal');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

// Excluir nota fiscal
function deleteInvoiceAdmin(invoiceId) {
    if (!confirm('Tem certeza que deseja excluir esta nota fiscal?')) {
        return;
    }
    
    fetch('api_project_invoices.php?action=delete', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `id=${invoiceId}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Nota fiscal removida com sucesso!');
            loadProjectInvoicesAdmin();
        } else {
            alert('Erro: ' + (data.message || 'Erro desconhecido'));
        }
    })
    .catch(err => {
        console.error('Erro:', err);
        alert('Erro ao excluir nota fiscal');
    });
}

// Editar nota fiscal
function openEditInvoiceModal(invoice) {
    document.getElementById('editInvoiceId').value = invoice.id;
    document.getElementById('editInvoiceNumber').value = invoice.invoice_number || '';
    
    // extrair YYYY-MM-DD da data issue
    let issueDate = '';
    if (invoice.issue_date) {
        issueDate = invoice.issue_date.split('T')[0];
    }
    document.getElementById('editInvoiceIssueDate').value = issueDate;
    
    document.getElementById('editInvoiceAmount').value = invoice.amount || '';
    document.getElementById('editInvoiceNotes').value = invoice.notes || '';
    document.getElementById('editInvoiceFile').value = '';
    
    document.getElementById('editInvoiceModal').classList.remove('hidden');
}

function closeEditInvoiceModal() {
    document.getElementById('editInvoiceForm').reset();
    document.getElementById('editInvoiceModal').classList.add('hidden');
}

function saveInvoiceEdit(event) {
    event.preventDefault();
    
    const id = document.getElementById('editInvoiceId').value;
    const invoiceNumber = document.getElementById('editInvoiceNumber').value;
    const issueDate = document.getElementById('editInvoiceIssueDate').value;
    const amount = document.getElementById('editInvoiceAmount').value;
    const notes = document.getElementById('editInvoiceNotes').value;
    const fileInput = document.getElementById('editInvoiceFile');
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('invoice_number', invoiceNumber);
    formData.append('issue_date', issueDate);
    formData.append('amount', amount);
    formData.append('notes', notes);
    
    if (fileInput.files && fileInput.files[0]) {
        const file = fileInput.files[0];
        if (file.type !== 'application/pdf') {
            alert('Apenas arquivos PDF são permitidos');
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            alert('Arquivo muito grande. Tamanho máximo: 10MB');
            return;
        }
        formData.append('file', file);
    }
    
    const submitBtn = event.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Salvando...';
    
    fetch('api_project_invoices.php?action=update', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Nota fiscal atualizada com sucesso!');
            closeEditInvoiceModal();
            loadProjectInvoicesAdmin();
        } else {
            alert('Erro: ' + (data.message || 'Erro desconhecido'));
        }
    })
    .catch(err => {
        console.error('Erro:', err);
        alert('Erro ao atualizar nota fiscal');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}


// Leitura e preenchimento automático a partir do PDF
function autoParsePdfInvoice(fileInput, isEdit = false) {
    if (!fileInput.files || !fileInput.files[0]) return;
    const file = fileInput.files[0];
    const name = (file.name || '').toLowerCase();
    if (!name.endsWith('.pdf')) return;

    const numberInput = document.getElementById(isEdit ? 'editInvoiceNumber' : 'invoiceNumber');
    const dateInput = document.getElementById(isEdit ? 'editInvoiceIssueDate' : 'invoiceIssueDate');
    const amountInput = document.getElementById(isEdit ? 'editInvoiceAmount' : 'invoiceAmount');
    const notesInput = document.getElementById(isEdit ? 'editInvoiceNotes' : 'invoiceNotes');

    let feedbackEl = document.getElementById(isEdit ? 'editPdfParseStatus' : 'pdfParseStatus');
    if (!feedbackEl) {
        feedbackEl = document.createElement('div');
        feedbackEl.id = isEdit ? 'editPdfParseStatus' : 'pdfParseStatus';
        feedbackEl.className = 'mt-1.5 text-xs text-purple-600 font-medium flex items-center gap-1 bg-purple-50 p-2 rounded border border-purple-200';
        fileInput.parentNode.appendChild(feedbackEl);
    }
    feedbackEl.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Lendo PDF e identificando dados automaticamente...';
    feedbackEl.classList.remove('hidden');

    const formData = new FormData();
    formData.append('file', file);

    fetch('api_project_invoices.php?action=parse_pdf', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success && data.data) {
            let filledCount = 0;
            if (data.data.invoice_number && numberInput) {
                numberInput.value = data.data.invoice_number;
                filledCount++;
            }
            if (data.data.issue_date && dateInput) {
                dateInput.value = data.data.issue_date;
                filledCount++;
            }
            if (data.data.amount && amountInput) {
                amountInput.value = data.data.amount;
                filledCount++;
            }
            if (data.data.notes && notesInput) {
                notesInput.value = data.data.notes;
                filledCount++;
            }

            if (filledCount > 0) {
                feedbackEl.className = 'mt-1.5 text-xs text-emerald-700 font-medium flex items-center gap-1 bg-emerald-50 p-2 rounded border border-emerald-200';
                feedbackEl.innerHTML = `<i class="fas fa-magic text-emerald-600 mr-1"></i> <strong>${filledCount} campo(s) preenchido(s) automaticamente!</strong> Confira os dados abaixo antes de salvar.`;
            } else {
                feedbackEl.className = 'mt-1.5 text-xs text-amber-700 font-medium flex items-center gap-1 bg-amber-50 p-2 rounded border border-amber-200';
                feedbackEl.innerHTML = '<i class="fas fa-info-circle text-amber-600 mr-1"></i> PDF carregado. Não foi possível identificar todos os campos automaticamente. Preencha os campos manualmente.';
            }
        } else {
            feedbackEl.className = 'mt-1.5 text-xs text-gray-600 font-medium flex items-center gap-1 bg-gray-50 p-2 rounded border border-gray-200';
            feedbackEl.innerHTML = '<i class="fas fa-file-pdf text-gray-500 mr-1"></i> PDF selecionado. Preencha os campos abaixo para salvar.';
        }
    })
    .catch(err => {
        console.error('Erro ao analisar PDF:', err);
        feedbackEl.className = 'mt-1.5 text-xs text-gray-600 font-medium flex items-center gap-1 bg-gray-50 p-2 rounded border border-gray-200';
        feedbackEl.innerHTML = '<i class="fas fa-file-pdf text-gray-500 mr-1"></i> PDF selecionado. Preencha os campos abaixo.';
    });
}

// Carregar quando a aba for aberta
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('invoiceFile');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            autoParsePdfInvoice(this, false);
        });
    }

    const editFileInput = document.getElementById('editInvoiceFile');
    if (editFileInput) {
        editFileInput.addEventListener('change', function() {
            autoParsePdfInvoice(this, true);
        });
    }

    // Observar mudanças de aba
    const tabs = document.querySelectorAll('.project-tab');
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const tabName = this.getAttribute('data-tab');
            if (tabName === 'invoices') {
                setTimeout(() => loadProjectInvoicesAdmin(), 100);
            }
        });
    });
    
    // Carregar se a aba já estiver ativa
    const activeTab = document.querySelector('.project-tab.bg-blue-600');
    if (activeTab && activeTab.getAttribute('data-tab') === 'invoices') {
        loadProjectInvoicesAdmin();
    }
});

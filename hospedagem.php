<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!userHasPermission('hospedagem')) {
    header('Location: admin.php');
    exit;
}

$pageTitle = 'Hospedagem';
$activeMenu = 'hospedagem';
include __DIR__ . '/partials/admin_layout_start.php';
?>

<div class="section-content">
    <header class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Hospedagem</h1>
                <p class="text-sm text-gray-500 mt-1">Contas importadas do WHM e vinculos com projetos</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="openCreateHostingModal()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm font-medium">
                    <i class="fas fa-plus mr-2"></i>Criar Hospedagem
                </button>
                <button onclick="importHospedagem()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                    <i class="fas fa-cloud-download-alt mr-2"></i>Importar do WHM
                </button>
                <button onclick="loadHospedagem()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium">
                    <i class="fas fa-sync-alt mr-2"></i>Atualizar
                </button>
            </div>
        </div>
    </header>

    <div class="p-8">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs text-gray-500 uppercase font-medium">Total</p>
                <p class="text-2xl font-bold text-gray-900 mt-2" id="hostingTotal">0</p>
                <p class="text-xs text-gray-400 mt-1">contas no WHM</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs text-gray-500 uppercase font-medium">Ativas</p>
                <p class="text-2xl font-bold text-green-600 mt-2" id="hostingActive">0</p>
                <p class="text-xs text-gray-400 mt-1">não suspensas</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs text-gray-500 uppercase font-medium">Suspensas</p>
                <p class="text-2xl font-bold text-red-600 mt-2" id="hostingSuspended">0</p>
                <p class="text-xs text-gray-400 mt-1">com bloqueio</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs text-gray-500 uppercase font-medium">Vinculadas</p>
                <p class="text-2xl font-bold text-indigo-600 mt-2" id="hostingLinked">0</p>
                <p class="text-xs text-gray-400 mt-1">com projeto</p>
            </div>
            <div class="bg-gradient-to-br from-blue-600 to-blue-700 rounded-xl border border-blue-700 p-5 text-white">
                <p class="text-xs uppercase font-medium opacity-90">Limites cPanel</p>
                <p class="text-2xl font-bold mt-2" id="cpanelLimitsDisplay">-</p>
                <p class="text-xs opacity-75 mt-1" id="cpanelLimitsText">Carregando...</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Lista de Contas</h3>
                    <p class="text-sm text-gray-500">Importadas do WHM e associadas aos projetos</p>
                </div>
                <div class="flex flex-col md:flex-row gap-3">
                    <input id="hostingSearch" type="text" placeholder="Buscar por usuario, dominio ou email" class="px-3 py-2 border border-gray-300 rounded-lg text-sm w-full md:w-64">
                    <select id="hostingStatus" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="">Todos</option>
                        <option value="active">Ativos</option>
                        <option value="suspended">Suspensos</option>
                    </select>
                    <button onclick="loadHospedagem()" class="px-4 py-2 bg-gray-900 text-white rounded-lg hover:bg-black transition text-sm font-medium">Filtrar</button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                            <th class="py-3">Usuario</th>
                            <th class="py-3">Dominio</th>
                            <th class="py-3">Plano</th>
                            <th class="py-3">Disco</th>
                            <th class="py-3">Status</th>
                            <th class="py-3">Projeto</th>
                            <th class="py-3">Acoes</th>
                        </tr>
                    </thead>
                    <tbody id="hostingTableBody" class="divide-y divide-gray-200">
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-500">Carregando...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Criar Hospedagem -->
    <div id="createHostingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 overflow-y-auto">
        <div class="bg-white w-full max-w-2xl mx-4 my-8 rounded-xl shadow-2xl">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-900">Criar Conta cPanel</h2>
                <button onclick="closeCreateHostingModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form id="createHostingForm" class="p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cliente *</label>
                        <select id="hostingClientId" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="">Selecione um cliente</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Usuário cPanel *</label>
                        <input type="text" id="hostingUsername" required maxlength="16" pattern="[a-z0-9]+" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="usuario123">
                        <p class="text-xs text-gray-500 mt-1">Apenas letras minúsculas e números, máx 16 caracteres</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Domínio *</label>
                        <input type="text" id="hostingDomain" required class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="exemplo.com.br">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Senha</label>
                        <input type="text" id="hostingPassword" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Gerada automaticamente se vazio">
                        <p class="text-xs text-gray-500 mt-1">Deixe vazio para gerar automaticamente</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Plano/Pacote *</label>
                        <select id="hostingPlan" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="">Carregando...</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email de Contato</label>
                        <input type="email" id="hostingEmail" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="contato@exemplo.com.br">
                        <p class="text-xs text-gray-500 mt-1">Email do cliente será usado se vazio</p>
                    </div>
                </div>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex items-start gap-3">
                        <i class="fas fa-info-circle text-blue-600 mt-0.5"></i>
                        <div class="text-sm text-blue-800">
                            <p class="font-semibold mb-1">Informações importantes:</p>
                            <ul class="list-disc list-inside space-y-1 text-xs">
                                <li>A conta será criada no servidor WHM configurado</li>
                                <li>O cliente será automaticamente vinculado à conta</li>
                                <li>As credenciais serão exibidas após a criação</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="border-t border-gray-200 px-6 py-4 flex items-center justify-between">
                    <button type="button" onclick="closeCreateHostingModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm font-medium">
                        Cancelar
                    </button>
                    <button type="button" onclick="submitCreateHosting()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium">
                        <i class="fas fa-check mr-2"></i>Criar Conta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 px-6 py-4 rounded-lg shadow-lg z-50 ${
            type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
        }`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
                <span>${message}</span>
            </div>
        `;
        document.body.appendChild(notification);
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    function loadHospedagem() {
        const search = document.getElementById('hostingSearch') ? document.getElementById('hostingSearch').value.trim() : '';
        const status = document.getElementById('hostingStatus') ? document.getElementById('hostingStatus').value : '';
        const params = new URLSearchParams();
        if (search) params.append('search', search);
        if (status) params.append('status', status);
        fetch(`api_hosting.php?action=list&${params.toString()}`)
            .then((res) => res.json())
            .then((data) => {
                if (!data || !data.success) {
                    throw new Error(data.message || 'Falha ao carregar hospedagem');
                }
                const summary = data.summary || { total: 0, active: 0, suspended: 0, linked: 0 };
                const accounts = data.accounts || [];
                const totalEl = document.getElementById('hostingTotal');
                const activeEl = document.getElementById('hostingActive');
                const suspendedEl = document.getElementById('hostingSuspended');
                const linkedEl = document.getElementById('hostingLinked');
                if (totalEl) totalEl.textContent = summary.total || 0;
                if (activeEl) activeEl.textContent = summary.active || 0;
                if (suspendedEl) suspendedEl.textContent = summary.suspended || 0;
                if (linkedEl) linkedEl.textContent = summary.linked || 0;
                renderHospedagem(accounts);
            })
            .catch((err) => {
                console.error(err);
                const tbody = document.getElementById('hostingTableBody');
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="7" class="py-6 text-center text-red-600">Erro ao carregar hospedagem</td></tr>';
                }
            });
    }

    function renderHospedagem(accounts) {
        const tbody = document.getElementById('hostingTableBody');
        if (!tbody) return;
        if (!accounts || accounts.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-6 text-center text-gray-500">Nenhuma conta encontrada</td></tr>';
            return;
        }
        tbody.innerHTML = accounts.map((acc) => {
            const isSuspended = Number(acc.suspended) === 1;
            const statusLabel = isSuspended ? 'Suspensa' : 'Ativa';
            const statusClass = isSuspended ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700';
            const diskInfo = [acc.disk_used, acc.disk_limit].filter(Boolean).join(' / ');
            const projectCount = Number(acc.project_count || 0);
            const projectSuffix = projectCount > 1 ? ` +${projectCount - 1}` : '';
            const projectLabel = acc.project_id ? `${acc.project_name || 'Projeto'} (ID ${acc.project_id})${projectSuffix}` : '-';
            return `
                <tr>
                    <td class="py-4 text-sm text-gray-900 font-medium">${acc.username || '-'}</td>
                    <td class="py-4 text-sm text-gray-700">
                        ${acc.domain ? `<a href="http://${acc.domain}" target="_blank" rel="noopener" class="text-blue-600 hover:text-blue-800 hover:underline">${acc.domain}</a>` : '-'}
                    </td>
                    <td class="py-4 text-sm text-gray-700">${acc.plan || '-'}</td>
                    <td class="py-4 text-sm text-gray-700">${diskInfo || '-'}</td>
                    <td class="py-4 text-sm">
                        <span class="px-2 py-1 rounded-full text-xs font-medium ${statusClass}">${statusLabel}</span>
                    </td>
                    <td class="py-4 text-sm text-gray-700">${projectLabel}</td>
                    <td class="py-4 text-sm">
                        ${isSuspended 
                            ? `<button onclick="toggleSuspendAccount(${acc.id}, 'unsuspend')" class="text-green-600 hover:text-green-700 mr-3" title="Reativar conta">
                                    <i class="fas fa-play"></i>
                               </button>`
                            : `<button onclick="toggleSuspendAccount(${acc.id}, 'suspend')" class="text-yellow-600 hover:text-yellow-700 mr-3" title="Suspender conta">
                                    <i class="fas fa-ban"></i>
                               </button>`
                        }
                        <button onclick="deleteHostingAccount(${acc.id})" class="text-red-600 hover:text-red-700" title="Excluir conta">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function deleteHostingAccount(id) {
        if (!confirm('Deseja excluir esta conta de hospedagem?')) {
            return;
        }
        fetch('api_hosting.php?action=delete', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id })
        })
        .then((res) => res.json())
        .then((data) => {
            if (!data || !data.success) {
                throw new Error(data.message || 'Falha ao excluir');
            }
            loadHospedagem();
        })
        .catch((err) => {
            alert('Erro ao excluir: ' + (err.message || 'Falha inesperada'));
        });
    }

    function toggleSuspendAccount(id, action) {
        const actionLabel = action === 'suspend' ? 'suspender' : 'reativar';
        if (!confirm(`Deseja realmente ${actionLabel} esta conta no WHM?`)) {
            return;
        }

        const btn = event.currentTarget;
        const oldHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        btn.disabled = true;

        fetch('api_hosting.php?action=' + action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showNotification(`Conta ${actionLabel === 'suspender' ? 'suspensa' : 'reativada'} com sucesso!`, 'success');
                loadHospedagem();
            } else {
                showNotification('Erro: ' + (data.message || 'Falha ao processar'), 'error');
            }
        })
        .catch(err => {
            showNotification('Erro de rede: ' + err.message, 'error');
        })
        .finally(() => {
            btn.innerHTML = oldHtml;
            btn.disabled = false;
        });
    }

    function importHospedagem() {
        const btn = event && event.currentTarget ? event.currentTarget : null;
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Importando...';
        }
        fetch('api_hosting.php?action=import')
            .then((res) => res.json())
            .then((data) => {
                if (!data || !data.success) {
                    const details = data ? [data.error, data.http_code, data.raw].filter(Boolean).join(' | ') : '';
                    const message = data && data.message ? data.message : 'Falha ao importar';
                    throw new Error(details ? `${message} (${details})` : message);
                }
                loadHospedagem();
            })
            .catch((err) => {
                alert('Erro ao importar: ' + (err.message || 'Falha inesperada'));
            })
            .finally(() => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-cloud-download-alt mr-2"></i>Importar do WHM';
                }
            });
    }

    function loadCpanelLimits() {
        fetch('api_whm.php?action=get_limits&client_id=1')
            .then(res => res.json())
            .then(data => {
                const display = document.getElementById('cpanelLimitsDisplay');
                const text = document.getElementById('cpanelLimitsText');
                
                console.log('Limites WHM:', data);
                
                if (data.success && data.result && data.result.data) {
                    const limits = data.result.data;
                    let used = 0;
                    let max = 'Ilimitado';
                    
                    // Formato 1
                    if (limits.account_count !== undefined) {
                        used = parseInt(limits.account_count) || 0;
                    }
                    if (limits.account_limit !== undefined) {
                        const limit = parseInt(limits.account_limit);
                        if (!isNaN(limit) && limit > 0) {
                            max = limit;
                        }
                    }
                    
                    // Formato 2
                    if (limits.accounts !== undefined) {
                        used = parseInt(limits.accounts) || 0;
                    }
                    if (limits.limit !== undefined) {
                        const limit = parseInt(limits.limit);
                        if (!isNaN(limit) && limit > 0) {
                            max = limit;
                        }
                    }
                    
                    if (display) {
                        if (max === 'Ilimitado') {
                            display.textContent = used.toString();
                        } else {
                            display.textContent = `${used} / ${max}`;
                        }
                    }
                    
                    if (text) {
                        if (max === 'Ilimitado') {
                            text.textContent = 'Contas ilimitadas';
                        } else {
                            const available = max - used;
                            text.textContent = `${available} disponíveis`;
                        }
                    }
                } else {
                    console.warn('Limites WHM não disponíveis:', data);
                    if (display) display.textContent = 'N/A';
                    if (text) text.textContent = 'Configure WHM nas Integrações';
                }
            })
            .catch(err => {
                console.error('Erro ao carregar limites:', err);
                const display = document.getElementById('cpanelLimitsDisplay');
                const text = document.getElementById('cpanelLimitsText');
                if (display) display.textContent = 'Erro';
                if (text) text.textContent = 'Falha ao carregar';
            });
    }

    async function openCreateHostingModal() {
        const modal = document.getElementById('createHostingModal');
        if (!modal) return;
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        
        // Carregar clientes
        try {
            const clientsRes = await fetch('api_clients.php?action=list');
            const clientsData = await clientsRes.json();
            const clientSelect = document.getElementById('hostingClientId');
            
            if (clientsData.success && clientsData.clients) {
                clientSelect.innerHTML = '<option value="">Selecione um cliente</option>' + 
                    clientsData.clients.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
            }
        } catch (err) {
            console.error('Erro ao carregar clientes:', err);
        }
        
        // Carregar pacotes WHM
        try {
            const packagesRes = await fetch('api_whm.php?action=list_packages&client_id=1');
            const packagesData = await packagesRes.json();
            const planSelect = document.getElementById('hostingPlan');
            
            if (packagesData.success && packagesData.result && packagesData.result.data && packagesData.result.data.package) {
                const packages = packagesData.result.data.package;
                planSelect.innerHTML = '<option value="">Selecione um pacote</option>' + 
                    packages.map(p => `<option value="${p.name}">${p.name}</option>`).join('');
            } else {
                planSelect.innerHTML = '<option value="">Nenhum pacote disponível</option>';
            }
        } catch (err) {
            console.error('Erro ao carregar pacotes:', err);
            document.getElementById('hostingPlan').innerHTML = '<option value="">Erro ao carregar pacotes</option>';
        }
    }

    function closeCreateHostingModal() {
        const modal = document.getElementById('createHostingModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('createHostingForm').reset();
        }
    }

    async function submitCreateHosting() {
        const clientId = document.getElementById('hostingClientId').value;
        const username = document.getElementById('hostingUsername').value.trim();
        const domain = document.getElementById('hostingDomain').value.trim();
        const password = document.getElementById('hostingPassword').value.trim();
        const plan = document.getElementById('hostingPlan').value;
        const email = document.getElementById('hostingEmail').value.trim();
        
        if (!clientId || !username || !domain || !plan) {
            showNotification('Preencha todos os campos obrigatórios', 'error');
            return;
        }
        
        if (!/^[a-z0-9]+$/.test(username) || username.length > 16) {
            showNotification('Usuário deve conter apenas letras minúsculas e números (máx 16 caracteres)', 'error');
            return;
        }
        
        const btn = event.currentTarget;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Criando...';
        
        try {
            const response = await fetch('api_whm.php?action=create_account', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    client_id: clientId,
                    username: username,
                    domain: domain,
                    password: password,
                    plan: plan,
                    contactemail: email
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('Conta cPanel criada com sucesso!', 'success');
                
                const credentials = `
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">
                        <h3 class="font-bold text-green-900 mb-2">Conta criada com sucesso!</h3>
                        <div class="text-sm text-green-800 space-y-1">
                            <p><strong>Usuário:</strong> ${username}</p>
                            <p><strong>Senha:</strong> ${data.password || password}</p>
                            <p><strong>Domínio:</strong> ${domain}</p>
                        </div>
                        <p class="text-xs text-green-700 mt-2">Salve estas credenciais em local seguro!</p>
                    </div>
                `;
                
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = credentials;
                document.body.appendChild(tempDiv);
                
                setTimeout(() => {
                    if (confirm('Credenciais exibidas. Deseja copiar para área de transferência?')) {
                        const text = `Usuário: ${username}\nSenha: ${data.password || password}\nDomínio: ${domain}`;
                        navigator.clipboard.writeText(text);
                    }
                    tempDiv.remove();
                }, 500);
                
                closeCreateHostingModal();
                loadHospedagem();
                loadCpanelLimits();
            } else {
                showNotification('Erro ao criar conta: ' + (data.message || 'Erro desconhecido'), 'error');
            }
        } catch (err) {
            console.error('Erro:', err);
            showNotification('Erro ao criar conta: ' + err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check mr-2"></i>Criar Conta';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadHospedagem();
        loadCpanelLimits();
    });
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>

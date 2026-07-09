<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// Seção de Hospedagem - Carregada via include no load_section.php
?>
<div class="mb-6 flex items-center justify-between">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Gerenciar Hospedagem</h2>
        <p class="text-sm text-gray-500 mt-1">Contas de hospedagem e servidores WHM</p>
    </div>
    <div class="flex items-center space-x-3">
        <button onclick="importarContasCpanel()" class="bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 transition">
            <i class="fas fa-file-import mr-2"></i>Importar do WHM
        </button>
    </div>
</div>

<!-- Filtros -->
<div class="bg-white rounded-xl border border-gray-200 p-4 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-gray-500 mb-1">Buscar</label>
            <div class="relative">
                <input type="text" id="searchHosting" onkeyup="filtrarHospedagemJS()" placeholder="Domínio, usuário ou status..." class="w-full px-4 py-2 pl-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            </div>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
            <select id="filterStatus" onchange="filtrarHospedagemJS()" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <option value="">Todos</option>
                <option value="active">Ativos</option>
                <option value="suspended">Suspensos</option>
            </select>
        </div>
    </div>
</div>

<!-- Tabela -->
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full" id="tabelaHosting">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Domínio / Usuário</th>
                    <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Plano</th>
                    <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Disco</th>
                    <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="text-left py-3 px-4 text-xs font-medium text-gray-500 uppercase">Cliente Vinculado</th>
                    <th class="text-right py-3 px-4 text-xs font-medium text-gray-500 uppercase">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200" id="listaHospedagem">
                 <tr>
                    <td colspan="6" class="py-8 text-center text-gray-500">
                        <i class="fas fa-spinner fa-spin mr-2"></i>Carregando dados...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
// Scripts da página de hospedagem
function carregarHospedagem() {
    fetch('api_hosting.php?action=list')
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                renderizarTabelaHospedagem(data.accounts);
            } else {
                alert('Erro ao carregar: ' + data.message);
                document.getElementById('listaHospedagem').innerHTML = '<tr><td colspan="6" class="text-center py-4 text-red-500">Erro ao carregar dados</td></tr>';
            }
        })
        .catch(err => {
            console.error(err);
            document.getElementById('listaHospedagem').innerHTML = '<tr><td colspan="6" class="text-center py-4 text-red-500">Erro de conexão</td></tr>';
        });
}

function renderizarTabelaHospedagem(accounts) {
    const tbody = document.getElementById('listaHospedagem');
    if(!tbody) return;
    
    tbody.innerHTML = '';
    
    // Armazenar dados para filtro local
    window.hospedagemAccounts = accounts;
    
    if(accounts.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-gray-500">Nenhuma conta encontrada. Importe do WHM.</td></tr>';
        return;
    }

    accounts.forEach(acc => {
        const tr = criarLinhaHospedagem(acc);
        tbody.appendChild(tr);
    });
}

function criarLinhaHospedagem(acc) {
    const statusClass = acc.suspended == 1 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700';
    const statusText = acc.suspended == 1 ? 'Suspenso' : 'Ativo';
    
    const usage = acc.disk_limit && acc.disk_limit != '0' && acc.disk_limit != 'unlimited' 
        ? Math.round((acc.disk_used / acc.disk_limit) * 100) + '%'
        : '0%';
        
    const diskInfo = acc.disk_limit == 'unlimited' 
        ? `${acc.disk_used} MB / ∞`
        : `${acc.disk_used} / ${acc.disk_limit} MB`;

    const clienteHtml = acc.client_name 
        ? `<a href="ficha_cliente.php?id=${acc.client_id}" class="text-blue-600 hover:underline">${acc.client_name}</a>`
        : '<span class="text-gray-400">Não vinculado</span>';

    const tr = document.createElement('tr');
    tr.className = 'hover:bg-gray-50 transition item-hospedagem';
    tr.dataset.domain = (acc.domain || '').toLowerCase();
    tr.dataset.username = (acc.username || '').toLowerCase();
    tr.dataset.status = acc.suspended == 1 ? 'suspended' : 'active';
    
    tr.innerHTML = `
        <td class="py-3 px-4">
            <div class="font-medium text-gray-900">${acc.domain}</div>
            <div class="text-xs text-gray-500">User: ${acc.username}</div>
        </td>
        <td class="py-3 px-4 text-sm text-gray-600">${acc.plan || '-'}</td>
        <td class="py-3 px-4">
            <div class="text-sm text-gray-900">${diskInfo}</div>
            <div class="w-full bg-gray-200 rounded-full h-1.5 mt-1">
                <div class="bg-blue-600 h-1.5 rounded-full" style="width: ${acc.disk_limit == 'unlimited' ? '0%' : usage}"></div>
            </div>
        </td>
        <td class="py-3 px-4">
            <span class="px-2 py-1 rounded-full text-xs font-medium ${statusClass}">
                ${statusText}
            </span>
        </td>
        <td class="py-3 px-4 text-sm">
            ${clienteHtml}
        </td>
        <td class="py-3 px-4 text-right">
            <!-- Ações futuras -->
        </td>
    `;
    return tr;
}

function filtrarHospedagemJS() {
    const termo = document.getElementById('searchHosting').value.toLowerCase();
    const status = document.getElementById('filterStatus').value;
    
    const rows = document.querySelectorAll('.item-hospedagem');
    
    rows.forEach(row => {
        const domain = row.dataset.domain;
        const username = row.dataset.username;
        const rowStatus = row.dataset.status;
        
        let mostrar = true;
        
        // Filtro texto
        if(termo && !domain.includes(termo) && !username.includes(termo)) {
            mostrar = false;
        }
        
        // Filtro status
        if(status && status !== rowStatus) {
            mostrar = false;
        }
        
        row.style.display = mostrar ? '' : 'none';
    });
}

function importarContasCpanel() {
    if(!confirm('Deseja importar contas do WHM? Isso pode demorar.')) return;
    
    const btn = event.target.closest('button');
    const oldHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Importando...';
    btn.disabled = true;
    
    fetch('api_hosting.php?action=import')
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                alert(`Importação concluída! ${data.imported} contas processadas.`);
                carregarHospedagem();
            } else {
                alert('Erro: ' + data.message);
            }
        })
        .catch(e => alert('Erro de rede: ' + e))
        .finally(() => {
            btn.innerHTML = oldHtml;
            btn.disabled = false;
        });
}

// Inicializar
carregarHospedagem();
</script>

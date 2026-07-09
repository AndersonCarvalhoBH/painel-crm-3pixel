<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// section_logs_new.php
// Professional Logs & Events Dashboard Section
?>
<div id="section-logs" class="section-content hidden bg-gray-50 min-h-screen">
    <header class="bg-white border-b border-gray-200 px-8 py-5 shadow-sm sticky top-0 z-10">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Auditoria e Logs</h1>
                <p class="text-sm text-gray-500 mt-1">Monitoramento detalhado de eventos e erros do sistema</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="logsManager.refresh()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium shadow-sm flex items-center">
                    <i class="fas fa-sync-alt mr-2"></i>Atualizar
                </button>
                <button onclick="logsManager.clearLogs()" class="px-4 py-2 bg-red-50 text-red-600 border border-red-200 rounded-lg hover:bg-red-100 transition text-sm font-medium shadow-sm flex items-center">
                    <i class="fas fa-trash-alt mr-2"></i>Limpar Logs
                </button>
            </div>
        </div>
    </header>

    <div class="p-8 max-w-7xl mx-auto space-y-6">
        <!-- Stats Widgets -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total (24h)</p>
                        <h3 class="text-3xl font-bold text-gray-900 mt-2" id="logStatTotal">0</h3>
                    </div>
                    <div class="p-2 bg-blue-50 rounded-lg">
                        <i class="fas fa-list-ul text-blue-600 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow cursor-pointer" onclick="logsManager.setFilter('type', 'error')">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Erros</p>
                        <h3 class="text-3xl font-bold text-red-600 mt-2" id="logStatErrors">0</h3>
                    </div>
                    <div class="p-2 bg-red-50 rounded-lg">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow cursor-pointer" onclick="logsManager.setFilter('type', 'warning')">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Alertas</p>
                        <h3 class="text-3xl font-bold text-orange-500 mt-2" id="logStatWarnings">0</h3>
                    </div>
                    <div class="p-2 bg-orange-50 rounded-lg">
                        <i class="fas fa-bell text-orange-500 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow cursor-pointer" onclick="logsManager.setFilter('type', 'success')">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Sucesso</p>
                        <h3 class="text-3xl font-bold text-green-600 mt-2" id="logStatSuccess">0</h3>
                    </div>
                    <div class="p-2 bg-green-50 rounded-lg">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Bar -->
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-700 mb-1.5 ml-1">Buscar</label>
                    <div class="relative">
                        <input type="text" id="logSearch" placeholder="Mensagem, usuário ou categoria..." class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5 ml-1">Tipo</label>
                    <select id="logTypeFilter" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="all">Todos</option>
                        <option value="info">Info</option>
                        <option value="success">Sucesso</option>
                        <option value="warning">Alerta</option>
                        <option value="error">Erro</option>
                        <option value="debug">Debug</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5 ml-1">Período</label>
                    <select id="logPeriodFilter" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="24h">Últimas 24h</option>
                        <option value="7d">Últimos 7 dias</option>
                        <option value="30d">Últimos 30 dias</option>
                        <option value="all">Todo o período</option>
                    </select>
                </div>
                <div>
                    <button onclick="logsManager.applyFilters()" class="w-full px-4 py-2.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium shadow-sm">
                        Filtrar Resultados
                    </button>
                </div>
            </div>
        </div>

        <!-- Logs Table -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200">
                            <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Horário</th>
                            <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Tipo</th>
                            <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Categoria</th>
                            <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Mensagem</th>
                            <th class="text-left py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Usuário</th>
                            <th class="text-right py-3 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Detalhes</th>
                        </tr>
                    </thead>
                    <tbody id="logsTableBody" class="divide-y divide-gray-200">
                        <!-- Content via JS -->
                    </tbody>
                </table>
            </div>
            <!-- Pagination -->
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex items-center justify-between">
                <span class="text-sm text-gray-600" id="logsPaginationInfo">Mostrando 0 de 0</span>
                <div class="flex gap-2">
                    <button id="btnPrevPage" onclick="logsManager.prevPage()" class="px-3 py-1 bg-white border border-gray-300 rounded-md text-sm text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">Anterior</button>
                    <button id="btnNextPage" onclick="logsManager.nextPage()" class="px-3 py-1 bg-white border border-gray-300 rounded-md text-sm text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">Próxima</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detalhes do Log -->
<div id="logDetailModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-50 hidden items-center justify-center backdrop-blur-sm">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl mx-4 transform transition-all scale-100 p-0 overflow-hidden">
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900">Detalhes do Evento</h3>
            <button onclick="document.getElementById('logDetailModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 transition">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="p-6 overflow-y-auto max-h-[80vh]">
            <div class="grid grid-cols-2 gap-4 mb-6">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">ID do Evento</label>
                    <p id="detailId" class="text-sm text-gray-900 font-mono">#</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Data/Hora</label>
                    <p id="detailDate" class="text-sm text-gray-900"></p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Tipo</label>
                    <span id="detailType" class="px-2 py-1 rounded text-xs font-bold inline-block"></span>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Categoria</label>
                    <p id="detailCategory" class="text-sm text-gray-900"></p>
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Usuário / IP</label>
                    <p id="detailUser" class="text-sm text-gray-900"></p>
                </div>
            </div>
            
            <div class="mb-6">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Mensagem</label>
                <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 text-sm text-gray-800 font-medium" id="detailMessage"></div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Metadata (JSON)</label>
                <pre id="detailMetadata" class="bg-gray-900 text-green-400 p-4 rounded-lg text-xs font-mono overflow-x-auto">{}</pre>
            </div>
        </div>
        <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-end">
            <button onclick="document.getElementById('logDetailModal').classList.add('hidden')" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 font-medium text-sm transition">
                Fechar
            </button>
        </div>
    </div>
</div>

<script>
// Use window.logsManager to avoid redeclaration errors
if (typeof window.logsManager === 'undefined') {
    window.logsManager = {
        currentPage: 1,
        totalPages: 1,

        init: function() {
            this.applyFilters();
        },

    setFilter: function(key, value) {
        if(key === 'type') document.getElementById('logTypeFilter').value = value;
        this.applyFilters();
    },

    applyFilters: function() {
        this.currentPage = 1;
        this.loadLogs();
    },

    prevPage: function() {
        if(this.currentPage > 1) {
            this.currentPage--;
            this.loadLogs();
        }
    },

    nextPage: function() {
        if(this.currentPage < this.totalPages) {
            this.currentPage++;
            this.loadLogs();
        }
    },

    refresh: function() {
        this.loadLogs();
    },

    clearLogs: function() {
        if(!confirm('Tem certeza que deseja apagar TODOS os logs do sistema? Esta ação é irreversível.')) return;
        
        fetch('api_logs.php?action=clear')
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    Swal.fire('Limpo!', 'Logs apagados com sucesso.', 'success');
                    this.loadLogs();
                } else {
                    Swal.fire('Erro', data.message, 'error');
                }
            });
    },

    loadLogs: function() {
        const type = document.getElementById('logTypeFilter').value;
        const period = document.getElementById('logPeriodFilter').value;
        const search = document.getElementById('logSearch').value;
        
        const tbody = document.getElementById('logsTableBody');
        tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center"><i class="fas fa-spinner fa-spin text-2xl text-blue-500"></i><p class="mt-2 text-gray-500">Carregando logs...</p></td></tr>';

        fetch(`api_logs.php?action=list&page=${this.currentPage}&type=${type}&period=${period}&search=${encodeURIComponent(search)}`)
            .then(res => res.json())
            .then(data => {
                if(!data.success) throw new Error(data.message);
                
                // Update Stats
                this.animateValue('logStatTotal', data.stats.total);
                this.animateValue('logStatErrors', data.stats.errors);
                this.animateValue('logStatWarnings', data.stats.warnings);
                this.animateValue('logStatSuccess', data.stats.success);

                // Update Pagination
                this.currentPage = data.pagination.current_page;
                this.totalPages = data.pagination.total_pages;
                document.getElementById('logsPaginationInfo').innerText = `Página ${this.currentPage} de ${this.totalPages} (${data.stats.total} registros)`;
                document.getElementById('btnPrevPage').disabled = this.currentPage <= 1;
                document.getElementById('btnNextPage').disabled = this.currentPage >= this.totalPages;

                // Render Logs
                if(data.logs.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-gray-500"><i class="fas fa-search text-3xl mb-3 opacity-30"></i><p>Nenhum log encontrado para os filtros selecionados.</p></td></tr>';
                    return;
                }

                tbody.innerHTML = data.logs.map(log => this.renderRow(log)).join('');
            })
            .catch(err => {
                console.error(err);
                tbody.innerHTML = `<tr><td colspan="6" class="p-8 text-center text-red-500">Erro ao carregar logs: ${err.message}</td></tr>`;
            });
    },

    renderRow: function(log) {
        let typeBadge = '';
        let rowClass = 'hover:bg-gray-50 transition-colors';
        
        switch(log.type) {
            case 'error': 
                typeBadge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800"><i class="fas fa-times-circle mr-1"></i>Erro</span>'; 
                rowClass += ' border-l-4 border-red-500';
                break;
            case 'warning': 
                typeBadge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800"><i class="fas fa-exclamation-circle mr-1"></i>Alerta</span>';
                rowClass += ' border-l-4 border-orange-500'; 
                break;
            case 'success': 
                typeBadge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800"><i class="fas fa-check-circle mr-1"></i>Sucesso</span>'; 
                break;
            default: 
                typeBadge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800"><i class="fas fa-info-circle mr-1"></i>Info</span>';
        }

        const date = new Date(log.created_at).toLocaleString('pt-BR');
        const user = log.user_name ? `<div class="flex items-center"><div class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-xs font-bold text-gray-600 mr-2">${log.user_name.charAt(0)}</div>${log.user_name}</div>` : '<span class="text-gray-400 italic">Sistema</span>';

        // Escaping for HTML safety in onclick
        const logDataSafe = encodeURIComponent(JSON.stringify(log));

        return `
            <tr class="${rowClass}">
                <td class="px-6 py-4 text-sm text-gray-500 font-mono">${date}</td>
                <td class="px-6 py-4">${typeBadge}</td>
                <td class="px-6 py-4 text-sm font-semibold text-gray-700">${log.category}</td>
                <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate" title="${log.message}">${log.message}</td>
                <td class="px-6 py-4 text-sm text-gray-700">${user}</td>
                <td class="px-6 py-4 text-right">
                    <button onclick="logsManager.showDetails('${logDataSafe}')" class="text-blue-600 hover:text-blue-800 text-sm font-medium focus:outline-none">
                        Ver <i class="fas fa-chevron-right ml-1 text-xs"></i>
                    </button>
                </td>
            </tr>
        `;
    },

    showDetails: function(logDataEncoded) {
        const log = JSON.parse(decodeURIComponent(logDataEncoded));
        
        document.getElementById('detailId').innerText = '#' + log.id;
        document.getElementById('detailDate').innerText = new Date(log.created_at).toLocaleString('pt-BR');
        document.getElementById('detailCategory').innerText = log.category;
        document.getElementById('detailMessage').innerText = log.message;
        document.getElementById('detailUser').innerText = (log.user_name || 'Sistema') + (log.ip_address ? ` (${log.ip_address})` : '');
        
        const typeEl = document.getElementById('detailType');
        typeEl.innerText = log.type.toUpperCase();
        typeEl.className = 'px-2 py-1 rounded text-xs font-bold inline-block text-white ' + 
            (log.type === 'error' ? 'bg-red-500' : 
             log.type === 'warning' ? 'bg-orange-500' : 
             log.type === 'success' ? 'bg-green-500' : 'bg-blue-500');

        let metaHtml = '{}';
        if(log.metadata) {
            try {
                // If it's a string, try to parse it first
                const meta = typeof log.metadata === 'string' ? JSON.parse(log.metadata) : log.metadata;
                metaHtml = JSON.stringify(meta, null, 2);
            } catch(e) {
                metaHtml = log.metadata;
            }
        }
        document.getElementById('detailMetadata').innerText = metaHtml;

        document.getElementById('logDetailModal').classList.remove('hidden');
        document.getElementById('logDetailModal').classList.add('flex');
    },

    animateValue: function(id, end) {
        const obj = document.getElementById(id);
        if(!obj) return;
        // Simple instant update for now, can add animation later
        obj.innerText = end;
    }
    };
}

// Initialize when section is shown
// We can hook into the existing showSection logic or just init on load if visible
document.addEventListener('DOMContentLoaded', () => {
    // If active section is logs
    // window.logsManager.init();
});
</script>

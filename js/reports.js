/**
 * Reports Module - Professional Reports System
 * 3 Pixel Design - Painel CRM
 */

class ReportsModule {
    constructor() {
        this.manifest = window.REPORT_MANIFEST || {};
        this.currentType = '';
        this.currentData = null;
        this.loading = false;
        this.datePicker = null;
        this.selectInstances = []; // TomSelect ref

        this.init();
    }

    init() {
        this.bindEvents();
        this.setupPeriodPreset();
        this.loadInitialReport();
    }

    bindEvents() {
        // Inicializar Tom Select Principal (Tipo Relatorio)
        if (window.TomSelect && document.getElementById('relatorioTipo')) {
            new TomSelect('#relatorioTipo', {
                create: false,
                sortField: { field: "text", direction: "asc" },
                placeholder: 'Selecione o tipo...',
            });
        }

        // Tipo de relatório (mudança agora precisa checar se no tomselect)
        document.getElementById('relatorioTipo')?.addEventListener('change', (e) => {
            this.currentType = e.target.value;
            this.renderSpecificFilters();
        });

        // Configurar o Flatpickr
        this.setupDatePicker();

        // Botões
        document.getElementById('btn-gerar-relatorio')?.addEventListener('click', () => {
            this.generateReport();
        });

        document.getElementById('btn-limpar-filtros')?.addEventListener('click', () => {
            this.clearFilters();
        });

        document.getElementById('btn-exportar-pdf')?.addEventListener('click', () => {
            this.exportReport('pdf');
        });

        document.getElementById('btn-exportar-excel')?.addEventListener('click', () => {
            this.exportReport('excel');
        });

        // Autocomplete cliente
        this.setupClientAutocomplete();
    }

    setupDatePicker() {
        const input = document.getElementById('relatorioDateRange');
        if (!input) return;

        this.datePicker = flatpickr(input, {
            mode: 'range',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            locale: 'pt',
            maxDate: 'today',
            onChange: (selectedDates) => {
                const dataInicio = document.getElementById('relatorioDataInicio');
                const dataFim = document.getElementById('relatorioDataFim');

                if (selectedDates.length === 2) {
                    // Formata as datas para YYYY-MM-DD local
                    const formatDate = (date) => {
                        const d = new Date(date);
                        d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
                        return d.toISOString().split('T')[0];
                    };

                    dataInicio.value = formatDate(selectedDates[0]);
                    dataFim.value = formatDate(selectedDates[1]);
                } else {
                    dataInicio.value = '';
                    dataFim.value = '';
                }
            }
        });

        // Setup default to current month
        const hoje = new Date();
        const inicioMês = new Date(hoje.getFullYear(), hoje.getMonth(), 1);
        this.datePicker.setDate([inicioMês, hoje], true);
    }

    setupClientAutocomplete() {
        const input = document.getElementById('relatorioClienteId');
        if (!input) return;

        let timeout;
        input.addEventListener('input', (e) => {
            clearTimeout(timeout);
            const query = e.target.value.trim();

            if (query.length < 2) {
                this.hideClientSuggestions();
                return;
            }

            timeout = setTimeout(() => {
                this.searchClients(query);
            }, 300);
        });

        input.addEventListener('blur', () => {
            setTimeout(() => this.hideClientSuggestions(), 200);
        });
    }

    async searchClients(query) {
        try {
            const response = await fetch(`api_clients.php?action=search&q=${encodeURIComponent(query)}`);
            const result = await response.json();

            if (result.success && result.data) {
                this.showClientSuggestions(result.data);
            }
        } catch (error) {
            console.error('Erro ao buscar clientes:', error);
        }
    }

    showClientSuggestions(clients) {
        const input = document.getElementById('relatorioClienteId');
        if (!input) return;

        // Remover sugestões anteriores
        this.hideClientSuggestions();

        const container = document.createElement('div');
        container.className = 'absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto';
        container.id = 'client-suggestions';

        clients.forEach(client => {
            const item = document.createElement('div');
            item.className = 'px-4 py-2 hover:bg-gray-100 cursor-pointer flex items-center justify-between';
            item.innerHTML = `
                <div>
                    <div class="font-medium text-sm">${this.escapeHtml(client.name)}</div>
                    <div class="text-xs text-gray-500">${this.escapeHtml(client.email || '')}</div>
                </div>
                <div class="text-xs text-gray-400">#${client.id}</div>
            `;

            item.addEventListener('click', () => {
                input.value = `${client.name} (#${client.id})`;
                input.dataset.clientId = client.id;
                this.hideClientSuggestions();
            });

            container.appendChild(item);
        });

        input.parentElement.style.position = 'relative';
        input.parentElement.appendChild(container);
    }

    hideClientSuggestions() {
        const container = document.getElementById('client-suggestions');
        if (container) {
            container.remove();
        }
    }

    renderSpecificFilters() {
        const container = document.getElementById('reports-filtros-especificos');
        if (!container) return;

        const config = this.manifest[this.currentType];
        if (!config || !config.filters?.specific) {
            container.innerHTML = '';
            container.classList.add('hidden');
            return;
        }

        container.classList.remove('hidden');
        let html = '';
        config.filters.specific.forEach(filter => {
            html += this.renderFilter(filter);
        });

        // Esvazia as instâncias antigas de Select2/TomSelect
        this.selectInstances.forEach(ts => {
            if (ts && typeof ts.destroy === 'function') ts.destroy();
        });
        this.selectInstances = [];

        container.innerHTML = html;

        // Inicializar TomSelects dinâmicos pós-render e Flatpickrs para filtros de data!
        setTimeout(() => {
            const newSelects = container.querySelectorAll('.ts-filter');
            newSelects.forEach(selectEl => {
                if (window.TomSelect) {
                    const ts = new TomSelect(selectEl, {
                        create: false,
                        sortField: { field: "text", direction: "asc" },
                        placeholder: selectEl.getAttribute('placeholder') || 'Selecione ou busque...',
                        allowEmptyOption: true
                    });
                    this.selectInstances.push(ts);
                }
            });

            // Date Pickers Dinâmicos (Para filtros que tem date)
            const newDates = container.querySelectorAll('.fp-filter');
            newDates.forEach(dateInput => {
                flatpickr(dateInput, {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'd/m/Y',
                    locale: 'pt'
                });
            });
        }, 50);
    }

    renderFilter(filterKey) {
        const filterConfigs = {
            'status': {
                'label': 'Status',
                'type': 'select',
                'options': {
                    'financeiro': [
                        { value: 'paid', label: 'Pago' },
                        { value: 'pending', label: 'Pendente' },
                        { value: 'overdue', label: 'Vencido' }
                    ],
                    'clientes': [
                        { value: 'active', label: 'Ativo' },
                        { value: 'inactive', label: 'Inativo' },
                        { value: 'cancelled', label: 'Cancelado' }
                    ],
                    'projetos': [
                        { value: 'active', label: 'Ativo' },
                        { value: 'completed', label: 'Concluído' },
                        { value: 'paused', label: 'Pausado' }
                    ],
                    'tarefas': [
                        { value: 'pending', label: 'Pendente' },
                        { value: 'in_progress', label: 'Em Andamento' },
                        { value: 'completed', label: 'Concluída' }
                    ],
                    'chamados': [
                        { value: 'open', label: 'Aberto' },
                        { value: 'in_progress', label: 'Em Atendimento' },
                        { value: 'resolved', label: 'Resolvido' }
                    ],
                    'assinaturas': [
                        { value: 'active', label: 'Ativa' },
                        { value: 'suspended', label: 'Suspensa' },
                        { value: 'cancelled', label: 'Cancelada' }
                    ]
                }
            },
            'prioridade': {
                'label': 'Prioridade',
                'type': 'select',
                'options': [
                    { value: 'low', label: 'Baixa' },
                    { value: 'medium', label: 'Média' },
                    { value: 'high', label: 'Alta' }
                ]
            },
            'tipo_mov': {
                'label': 'Tipo de Movimentação',
                'type': 'select',
                'options': [
                    { value: 'receita', label: 'Receita' },
                    { value: 'despesa', label: 'Despesa' }
                ]
            },
            'tipo': {
                'label': 'Tipo de Cliente',
                'type': 'select',
                'options': [
                    { value: 'pf', label: 'Pessoa Física' },
                    { value: 'pj', label: 'Pessoa Jurídica' }
                ]
            },
            'tipo_projeto': {
                'label': 'Tipo de Projeto',
                'type': 'text',
                'placeholder': 'Ex: Web, Logo, etc.'
            },
            'assinatura_ativa': {
                'label': 'Assinatura Ativa',
                'type': 'select',
                'options': [
                    { value: '1', label: 'Sim' },
                    { value: '0', label: 'Não' }
                ]
            },
            'hospedagem_ativa': {
                'label': 'Hospedagem Ativa',
                'type': 'select',
                'options': [
                    { value: '1', label: 'Sim' },
                    { value: '0', label: 'Não' }
                ]
            },
            'categoria': {
                'label': 'Categoria',
                'type': 'text',
                'placeholder': 'Digite a categoria'
            },
            'forma_pagamento': {
                'label': 'Forma de Pagamento',
                'type': 'select',
                'options': [
                    { value: 'BOLETO', label: 'Boleto' },
                    { value: 'CREDIT_CARD', label: 'Cartão de Crédito' },
                    { value: 'PIX', label: 'PIX' },
                    { value: 'UNDEFINED', label: 'Outro' }
                ]
            },
            // Campos de ID dinâmicos abastecidos pelo relatorios.php
            'plano_id': { 'label': 'Plano', 'type': 'select', 'options': window.REPORT_SELECT_DATA['plano_id'] || [] },
            'categoria_id': { 'label': 'Categoria', 'type': 'select', 'options': window.REPORT_SELECT_DATA['categoria_id'] || [] },
            'responsavel_id': { 'label': 'Responsável', 'type': 'select', 'options': window.REPORT_SELECT_DATA['responsavel_id'] || [] },
            'projeto_id': { 'label': 'Projeto', 'type': 'select', 'options': window.REPORT_SELECT_DATA['projeto_id'] || [] },

            // Campos de Texto
            'cidade': { 'label': 'Cidade', 'type': 'text', 'placeholder': 'Nome da cidade' },
            'estado': { 'label': 'Estado', 'type': 'text', 'placeholder': 'UF (ex: SP)' },
            'tipo_tarefa': { 'label': 'Tipo de Tarefa', 'type': 'text', 'placeholder': 'Ex: Bug, Feature' },

            // Datas Específicas
            'data_cadastro_ini': { 'label': 'Cadastro (Início)', 'type': 'date' },
            'data_cadastro_fim': { 'label': 'Cadastro (Fim)', 'type': 'date' },
            'vencimento_ini': { 'label': 'Vencimento (Início)', 'type': 'date' },
            'vencimento_fim': { 'label': 'Vencimento (Fim)', 'type': 'date' },
            'inicio_ini': { 'label': 'Início (De)', 'type': 'date' },
            'inicio_fim': { 'label': 'Início (Até)', 'type': 'date' },
            'conclusao_ini': { 'label': 'Conclusão (De)', 'type': 'date' },
            'conclusao_fim': { 'label': 'Conclusão (Até)', 'type': 'date' },
            'renovacao_ini': { 'label': 'Renovação (De)', 'type': 'date' },
            'renovacao_fim': { 'label': 'Renovação (Até)', 'type': 'date' }
        };

        const config = filterConfigs[filterKey];
        if (!config) return '';

        let html = '<div>';
        html += `<label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">${config.label}</label>`;

        if (config.type === 'select') {
            html += `<select name="${filterKey}" class="ts-filter w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">`;
            html += '<option value="">Todos (buscar)</option>';

            let options = config.options;
            if (typeof options === 'object' && options[this.currentType]) {
                options = options[this.currentType];
            }

            if (Array.isArray(options)) {
                options.forEach(opt => {
                    html += `<option value="${opt.value}">${opt.label}</option>`;
                });
            }

            html += '</select>';
        } else if (config.type === 'date') {
            html += `<input type="date" name="${filterKey}" class="fp-filter w-full px-3 py-2 bg-white cursor-pointer border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Selecione">`;
        } else {
            html += `<input type="${config.type || 'text'}" name="${filterKey}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="${config.placeholder || ''}">`;
        }

        html += '</div>';
        return html;
    }

    async loadInitialReport() {
        const tipoSelect = document.getElementById('relatorioTipo');
        if (tipoSelect) {
            this.currentType = tipoSelect.value;
            this.renderSpecificFilters();
            await this.generateReport();
        }
    }

    async generateReport() {
        if (this.loading) return;

        const filtros = this.collectFilters();
        if (!filtros) return;

        this.setLoading(true);

        try {
            const params = new URLSearchParams({
                tipo: this.currentType,
                acao: 'gerar',
                ...filtros
            });

            const response = await fetch(`api/reports.php?${params.toString()}`);
            const result = await response.json();

            if (result.success) {
                this.currentData = result.data;
                this.renderKPIs(result.data.kpis);
                this.renderCharts(result.data.charts);
                this.renderTable(result.data.dados);
                this.generateSmartInsights(result.data); // Gera os insights com IA simulada ou heuristica
                showNotification('Relatório gerado com sucesso!', 'success');
            } else {
                showNotification(result.message || 'Erro ao gerar relatório', 'error');
            }
        } catch (error) {
            console.error('Erro ao gerar relatório:', error);
            showNotification('Erro ao gerar relatório', 'error');
        } finally {
            this.setLoading(false);
        }
    }

    collectFilters() {
        const dataInicio = document.getElementById('relatorioDataInicio')?.value;
        const dataFim = document.getElementById('relatorioDataFim')?.value;
        const clienteInput = document.getElementById('relatorioClienteId');

        if (!dataInicio || !dataFim || dataInicio === '' || dataFim === '') {
            showNotification('Selecione o período do relatório', 'warning');
            return null;
        }

        const filtros = {
            data_inicio: dataInicio,
            data_fim: dataFim,
            preset: 'custom' // Desativado o select antigo
        };

        if (clienteInput?.dataset.clientId) {
            filtros.cliente_id = clienteInput.dataset.clientId;
        } else if (clienteInput?.value && !clienteInput.value.includes('(#')) {
            // Fallback se digitou algo manual no input sem autocomplete
            filtros.cliente_busca = clienteInput.value;
        }

        // Coletar filtros específicos
        const specificFilters = {};
        const container = document.getElementById('reports-filtros-especificos');
        if (container) {
            // Pegar os inputs text, os selects (ignorando os hidden clones do tomselect se houver) e flatpickers
            const inputs = container.querySelectorAll('select.ts-filter, input:not(.form-control):not(.tomselected)');
            inputs.forEach(input => {
                // O tom select mantém o input nativo, mas podemos pegar do value final
                // O flat pickr usa "altInput" invisiveis, temos que ignorar o "form-control" que ele cria pros text
                if (input.name && input.value && !input.classList.contains('form-control')) {
                    specificFilters[input.name] = input.value;
                }
            });
        }

        if (Object.keys(specificFilters).length > 0) {
            filtros.filtros = JSON.stringify(specificFilters);
        }

        return filtros;
    }

    renderKPIs(kpis) {
        const container = document.getElementById('reports-kpis');
        if (!container) return;

        if (!kpis || kpis.length === 0) {
            container.innerHTML = '<p class="text-gray-500 text-center col-span-full py-8">Nenhum indicador disponível para este tipo</p>';
            return;
        }

        let html = '';
        kpis.forEach((kpi, index) => {
            const value = this.formatValue(kpi.value, kpi.format);
            const colorClass = this.getColorClass(kpi.color);
            const icon = this.getKPIIcon(kpi.label);

            // Variar as cores de fundo do ícone pra ficar mais chique
            const bgColors = ['bg-blue-50 text-blue-500', 'bg-emerald-50 text-emerald-500', 'bg-purple-50 text-purple-500', 'bg-orange-50 text-orange-500', 'bg-pink-50 text-pink-500'];
            const iconTheme = bgColors[index % bgColors.length];

            html += `
                <div class="bg-white rounded-xl border border-gray-100 p-5 hover:shadow-lg transition-all duration-300 shadow-sm group transform hover:-translate-y-1 relative overflow-hidden">
                    <div class="absolute top-0 right-0 -mr-4 -mt-4 w-16 h-16 rounded-full bg-gradient-to-br from-gray-50 to-gray-100 opacity-50 group-hover:scale-150 transition-transform duration-500"></div>
                    <div class="flex items-start justify-between relative z-10">
                        <div>
                            <p class="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">${this.escapeHtml(kpi.label)}</p>
                            <p class="text-2xl font-black text-gray-800 tracking-tight">${value}</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl flex items-center justify-center ${iconTheme} shadow-sm group-hover:rotate-12 transition-transform">
                            <i class="fas ${icon} text-xl"></i>
                        </div>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
    }

    generateSmartInsights(data) {
        const wrapper = document.getElementById('reports-insights-wrapper');
        const textEl = document.getElementById('smart-insight-text');

        if (!wrapper || !textEl || !data || !data.kpis) {
            if (wrapper) wrapper.classList.add('hidden');
            return;
        }

        let insight = '';

        // Regras heurísticas simples baseadas no tipo de relatório (para parecer IA)
        if (this.currentType === 'financeiro') {
            const receitas = data.kpis.find(k => k.label.toLowerCase().includes('receita'));
            const saldo = data.kpis.find(k => k.label.toLowerCase().includes('saldo'));
            const inadimplencia = data.kpis.find(k => k.label.toLowerCase().includes('inadimpl')) || data.kpis.find(k => k.label.toLowerCase().includes('aberto'));

            if (receitas && saldo) {
                insight = `Neste período selecionado, a empresa gerou <strong>${this.formatValue(receitas.value, 'currency')}</strong> em receitas. `;
                if (saldo.value > 0) insight += `Temos um saldo líquido positivo de <span class="text-emerald-600 font-bold">${this.formatValue(saldo.value, 'currency')}</span>, indicando boa saúde financeira no período. `;
                else insight += `O saldo líquido está negativo, indicando despesas maiores que as entradas. `;
            }
            if (inadimplencia && inadimplencia.value > 0) {
                insight += `<br>Atenção à taxa de valores em aberto/inadimplência que totaliza <span class="text-red-600 font-semibold">${this.formatValue(inadimplencia.value, inadimplencia.format)}</span>.`;
            }
            if (!insight) insight = "Foram gerados os dados financeiros do período. Veja os detalhes nos gráficos abaixo.";

        } else if (this.currentType === 'clientes' || this.currentType === 'assinaturas') {
            const ativos = data.kpis.find(k => k.label.toLowerCase().includes('ativo'));
            const novos = data.kpis.find(k => k.label.toLowerCase().includes('novo'));

            insight = `Sua base de clientes/assinaturas está processada. `;
            if (ativos) insight += `Você possui atualmente <strong>${ativos.value}</strong> registros ativos listados. `;
            if (novos && novos.value > 0) insight += `Destes, <span class="text-emerald-600 font-bold">${novos.value}</span> são novas inscrições neste período específico. Ótimo trabalho! `;
        } else if (this.currentType === 'projetos' || this.currentType === 'tarefas') {
            const concluidos = data.kpis.find(k => k.label.toLowerCase().includes('conclu'));
            const ativos = data.kpis.find(k => k.label.toLowerCase().includes('ativo') || k.label.toLowerCase().includes('pendente') || k.label.toLowerCase().includes('aberto'));

            if (concluidos && concluídos.value) {
                insight = `A equipe concluiu <strong>${concluidos.value}</strong> itens neste período. `;
            } else {
                insight = `Análise de produtividade do período concluída. `;
            }
            if (ativos) insight += `Ainda temos ${ativos.value} registros aguardando ação na linha do tempo filtrada. `;
        } else {
            insight = `Os dados para <strong>${this.manifest[this.currentType]?.label || this.currentType}</strong> foram carregados com sucesso. Utilize a tabela e os gráficos abaixo para analisar em detalhes o período selecionado.`;
        }

        textEl.innerHTML = insight;
        wrapper.classList.remove('hidden');

        // Animação de entrada
        wrapper.style.opacity = '0';
        wrapper.style.transform = 'translateY(-10px)';
        setTimeout(() => {
            wrapper.style.transition = 'all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
            wrapper.style.opacity = '1';
            wrapper.style.transform = 'translateY(0)';
        }, 100);
    }

    renderTable(data) {
        const container = document.getElementById('reports-table');
        const countSpan = document.getElementById('rowCount');
        if (!container) return;

        if (!data || data.length === 0) {
            container.innerHTML = `
                <div class="flex flex-col items-center justify-center py-20 text-gray-400">
                    <i class="fas fa-search text-4xl mb-3 opacity-20"></i>
                    <p>Nenhum dado encontrado para o período selecionado.</p>
                </div>
            `;
            if (countSpan) countSpan.classList.add('hidden');
            return;
        }

        if (countSpan) {
            countSpan.innerText = `${data.length} registros encontrados`;
            countSpan.classList.remove('hidden');
        }

        const columns = Object.keys(data[0]);

        let html = `
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="bg-gray-50 text-gray-500 uppercase text-[10px] font-bold tracking-widest border-b border-gray-100">
        `;

        columns.forEach(col => {
            html += `<th class="px-6 py-4 font-bold">${this.formatColumnName(col)}</th>`;
        });

        html += `
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
        `;

        data.forEach(row => {
            html += '<tr class="hover:bg-gray-50 transition-colors">';
            columns.forEach(col => {
                const value = row[col] ?? '-';
                const formattedValue = this.formatTableValue(value, col);
                html += `<td class="px-6 py-4 text-gray-700 font-medium">${formattedValue}</td>`;
            });
            html += '</tr>';
        });

        html += `
                </tbody>
            </table>
        `;

        container.innerHTML = html;
    }

    formatValue(value, format) {
        if (value === null || value === undefined) return '-';

        switch (format) {
            case 'currency':
                return new Intl.NumberFormat('pt-BR', {
                    style: 'currency',
                    currency: 'BRL'
                }).format(value);
            case 'percent':
                return `${Number(value).toFixed(2)}%`;
            case 'hours':
                return `${Number(value).toFixed(1)}h`;
            case 'number':
            default:
                return new Intl.NumberFormat('pt-BR').format(value);
        }
    }

    formatTableValue(value, column) {
        if (value === null || value === undefined) return '-';

        // Formatar colunas específicas
        const colLower = column.toLowerCase();

        if (colLower.includes('data') || colLower.includes('date') || colLower.includes('atualizacao')) {
            return this.formatDate(value);
        }

        if (colLower.includes('valor') || colLower.includes('amount') || colLower.includes('value')) {
            return this.formatValue(value, 'currency');
        }

        if (colLower.includes('percent') || colLower.includes('rate')) {
            return this.formatValue(value, 'percent');
        }

        if (colLower === 'status') {
            return this.renderStatusBadge(value);
        }

        return this.escapeHtml(String(value));
    }

    renderStatusBadge(status) {
        let cls = 'bg-gray-100 text-gray-600';
        const s = String(status).toLowerCase();

        if (['paid', 'concluido', 'active', 'ativo', 'sim', 'resolved'].includes(s)) cls = 'bg-green-50 text-green-700 border-green-100';
        else if (['pending', 'pendente', 'em_andamento', 'waiting'].includes(s)) cls = 'bg-yellow-50 text-yellow-700 border-yellow-100';
        else if (['overdue', 'atrasado', 'cancelled', 'cancelado', 'nao', 'failed'].includes(s)) cls = 'bg-red-50 text-red-700 border-red-100';

        return `<span class="px-2 py-1 rounded text-[10px] font-bold uppercase border ${cls}">${status}</span>`;
    }

    formatDate(dateStr) {
        if (!dateStr) return '-';
        if (dateStr.length === 10) { // YYYY-MM-DD
            const [y, m, d] = dateStr.split('-');
            return `${d}/${m}/${y}`;
        }
        try {
            const date = new Date(dateStr);
            if (isNaN(date.getTime())) return dateStr;
            return date.toLocaleDateString('pt-BR');
        } catch {
            return dateStr;
        }
    }

    formatColumnName(column) {
        const labels = {
            'data': 'Data',
            'tipo': 'Tipo',
            'categoria': 'Categoria',
            'forma_pagamento': 'Pagto',
            'status': 'Status',
            'cliente': 'Cliente',
            'plano': 'Plano',
            'valor': 'Valor',
            'nome': 'Nome',
            'email': 'E-mail',
            'documento': 'CPF/CNPJ',
            'responsavel': 'ResponsĂĄvel',
            'prazo': 'Prazo',
            'assunto': 'Assunto',
            'sla': 'SLA'
        };
        return labels[column.toLowerCase()] || column.replace(/_/g, ' ').toUpperCase();
    }

    getColorClass(color) {
        const colorMap = {
            'green': 'text-green-600',
            'blue': 'text-blue-600',
            'yellow': 'text-yellow-600',
            'red': 'text-red-600',
            'purple': 'text-purple-600'
        };
        return colorMap[color] || 'text-gray-900';
    }

    renderCharts(charts) {
        const wrapper = document.getElementById('reports-charts-container');
        const container = document.getElementById('reports-charts');

        if (!container || !wrapper) return;

        container.innerHTML = '';
        if (!charts || charts.length === 0) {
            wrapper.classList.add('hidden');
            return;
        }

        wrapper.classList.remove('hidden');

        charts.forEach((chartData, chartIndex) => {
            const chartWrapper = document.createElement('div');
            chartWrapper.className = 'w-full h-full relative';
            const canvas = document.createElement('canvas');
            chartWrapper.appendChild(canvas);

            // Container do chart com design Vercel
            const containerDiv = document.createElement('div');
            containerDiv.className = 'bg-white rounded-xl border border-gray-100 p-6 shadow-sm flex flex-col items-center justify-center';
            containerDiv.appendChild(chartWrapper);
            container.appendChild(containerDiv);

            // Format labels and datasets
            const labels = chartData.data.map(d => d.dia || d.label || d.x);
            const isPie = ['pie', 'doughnut'].includes(chartData.type || 'line');
            const isBar = chartData.type === 'bar';

            const datasets = chartData.series.map((serie, index) => {
                const colorBase = this.getGlobalColor(chartIndex + index);

                return {
                    label: this.formatColumnName(serie),
                    data: chartData.data.map(d => d[serie] || d.value || d.y),
                    borderColor: isPie ? chartData.data.map((_, i) => this.getChartColor(i, 1)) : colorBase,
                    backgroundColor: (context) => {
                        if (isPie) return chartData.data.map((_, i) => this.getChartColor(i, 0.8));
                        if (isBar) return colorBase + 'CC'; // Hex opacity

                        // Gradiente para Line Chart (Estilo Vercel/Stripe)
                        if (!context.chart.chartArea) return colorBase + '33';
                        const ctx = context.chart.ctx;
                        const gradient = ctx.createLinearGradient(0, 0, 0, context.chart.chartArea.bottom);
                        gradient.addColorStop(0, colorBase + '66'); // 40% opacity
                        gradient.addColorStop(1, colorBase + '00'); // Trasparente
                        return gradient;
                    },
                    borderWidth: isPie ? 0 : 2.5,
                    tension: 0.4, // Curvas Suaves
                    fill: !isPie,
                    pointBackgroundColor: colorBase,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    borderRadius: isBar ? 4 : 0 // Bordas arredondadas nos graficos de barra
                };
            });

            // Configuração customizada rica
            Chart.defaults.font.family = "'Inter', sans-serif";
            Chart.defaults.color = '#94a3b8'; // text-slate-400

            new Chart(canvas, {
                type: chartData.type || 'line',
                data: {
                    labels: labels,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index',
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                padding: 20,
                                font: { weight: '600', size: 11 }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.95)', // Slate 900
                            titleFont: { size: 13, weight: '700' },
                            bodyFont: { size: 13 },
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: true,
                            boxPadding: 4,
                            usePointStyle: true,
                            callbacks: {
                                label: (context) => {
                                    let label = context.dataset.label || '';
                                    if (label) { label += ': '; }
                                    if (context.parsed.y !== null) {
                                        // Formatar moeda se for valor auto-detectado (ou se for o grafico 0 assumidamente dinheito)
                                        if (label.toLowerCase().includes('receita') || label.toLowerCase().includes('despesa') || label.toLowerCase().includes('valor')) {
                                            label += new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(context.parsed.y);
                                        } else {
                                            label += new Intl.NumberFormat('pt-BR').format(context.parsed.y);
                                        }
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: isPie ? {} : {
                        x: {
                            grid: { display: false, drawBorder: false },
                            ticks: { maxTicksLimit: 7 }
                        },
                        y: {
                            border: { dash: [4, 4], display: false },
                            grid: { color: '#f1f5f9', tickLength: 0 },
                            beginAtZero: true
                        }
                    }
                }
            });
        });
    }

    getGlobalColor(index) {
        const colors = [
            '#3b82f6', // blue-500
            '#10b981', // emerald-500
            '#8b5cf6', // violet-500
            '#f59e0b', // amber-500
            '#ef4444', // red-500
            '#ec4899', // pink-500
            '#06b6d4', // cyan-500
        ];
        return colors[index % colors.length];
    }

    getChartColor(index, opacity = 1) {
        const colors = [
            `rgba(37, 99, 235, ${opacity})`,   // Blue
            `rgba(22, 163, 74, ${opacity})`,   // Green
            `rgba(220, 38, 38, ${opacity})`,   // Red
            `rgba(234, 179, 8, ${opacity})`,   // Yellow
            `rgba(147, 51, 234, ${opacity})`   // Purple
        ];
        return colors[index % colors.length];
    }

    getKPIIcon(label) {
        const iconMap = {
            'Total Receitas': 'fa-dollar-sign',
            'Valor em Aberto': 'fa-hand-holding-usd',
            'Inadimplência': 'fa-user-clock',
            'Ticket Médio': 'fa-receipt',
            'Clientes Ativos': 'fa-users-check',
            'Novos Clientes': 'fa-user-plus',
            'Churn Rate': 'fa-user-slash',
            'Projetos Ativos': 'fa-project-diagram',
            'Concluídos': 'fa-check-double',
            'Atrasados': 'fa-exclamation-circle',
            'Tarefas Concluídas': 'fa-tasks',
            'Tarefas Atrasadas': 'fa-history',
            'Total Chamados': 'fa-headset',
            'TMR Resposta': 'fa-clock',
            'TMR Resolução': 'fa-check-circle',
            'MRR': 'fa-chart-line',
            'Assinaturas Ativas': 'fa-sync',
            'ARPU': 'fa-funnel-dollar'
        };
        return iconMap[label] || 'fa-chart-bar';
    }

    async exportReport(format) {
        if (!this.currentData) {
            showNotification('Gere um relatório antes de exportar', 'warning');
            return;
        }

        const btn = document.getElementById(`btn-exportar-${format}`);
        if (btn) {
            btn.dataset.originalHtml = btn.innerHTML;
            btn.innerHTML = `<div class="animate-spin rounded-full h-4 w-4 border-2 border-white border-t-transparent mr-2 inline-block align-middle"></div><span class="align-middle">Exportando...</span>`;
            btn.disabled = true;
            btn.classList.add('opacity-80', 'cursor-not-allowed');

            // Start Topbar fake progress
            this.startTopBarProgress();
        }

        const filtros = this.collectFilters();
        if (!filtros) {
            if (btn) this.resetExportBtn(btn);
            this.stopTopBarProgress();
            return;
        }

        try {
            const params = new URLSearchParams({
                tipo: this.currentType,
                acao: 'exportar',
                formato: format,
                ...filtros
            });

            // Adiciona pequeno delay de UX para mostrar que ta "preparando o build"
            setTimeout(() => {
                showNotification(`Pronto! Seu arquivo ${format.toUpperCase()} está sendo baixado.`, 'success');

                // Abrir em nova aba para download
                window.open(`api/reports.php?${params.toString()}`, '_blank');

                if (btn) this.resetExportBtn(btn);
                this.stopTopBarProgress();
            }, 1200);

        } catch (error) {
            console.error('Erro ao exportar relatório:', error);
            showNotification('Erro ao exportar relatório', 'error');
            if (btn) this.resetExportBtn(btn);
            this.stopTopBarProgress();
        }
    }

    resetExportBtn(btn) {
        if (btn && btn.dataset.originalHtml) {
            btn.innerHTML = btn.dataset.originalHtml;
            btn.disabled = false;
            btn.classList.remove('opacity-80', 'cursor-not-allowed');
        }
    }

    startTopBarProgress() {
        let bar = document.getElementById('report-export-progress');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'report-export-progress';
            bar.className = 'fixed top-0 left-0 h-1 bg-blue-500 z-[9999] transition-all duration-300 ease-out';
            bar.style.width = '0%';
            bar.style.boxShadow = '0 0 10px #3b82f6, 0 0 5px #3b82f6';
            document.body.appendChild(bar);
        }

        bar.style.opacity = '1';
        bar.style.width = '15%';

        // Simular progresso
        clearInterval(this.progressInterval);
        this.progressInterval = setInterval(() => {
            const currentWidth = parseFloat(bar.style.width);
            if (currentWidth < 90) {
                bar.style.width = (currentWidth + (Math.random() * 10)) + '%';
            }
        }, 200);
    }

    stopTopBarProgress() {
        const bar = document.getElementById('report-export-progress');
        if (bar) {
            clearInterval(this.progressInterval);
            bar.style.width = '100%';
            setTimeout(() => {
                bar.style.opacity = '0';
                setTimeout(() => {
                    bar.style.width = '0%';
                }, 300);
            }, 400);
        }
    }

    clearFilters() {
        if (this.datePicker) {
            const hoje = new Date();
            const inicioMês = new Date(hoje.getFullYear(), hoje.getMonth(), 1);
            this.datePicker.setDate([inicioMês, hoje], true);
        }

        document.getElementById('relatorioClienteId').value = '';
        delete document.getElementById('relatorioClienteId').dataset.clientId;

        this.renderSpecificFilters();

        showNotification('Filtros reiniciados', 'info');
    }

    setLoading(loading) {
        this.loading = loading;
        const loadingEl = document.getElementById('reports-loading');
        const generateBtn = document.getElementById('btn-gerar-relatorio');
        const kpiContainer = document.getElementById('reports-kpis');
        const wrapper = document.getElementById('reports-insights-wrapper');

        if (loadingEl) {
            loadingEl.classList.toggle('hidden', !loading);
        }

        // Skelton UI for KPIs
        if (loading && kpiContainer) {
            let skelHtml = '';
            for (let i = 0; i < 4; i++) {
                skelHtml += `
                 <div class="bg-white rounded-xl border border-gray-100 p-5 shadow-sm skeleton-kpi relative overflow-hidden h-28">
                     <div class="skeleton-text w-1/2"></div>
                     <div class="skeleton-value"></div>
                 </div>
                `;
            }
            kpiContainer.innerHTML = skelHtml;
            if (wrapper) wrapper.classList.add('hidden');
        }

        if (generateBtn) {
            generateBtn.disabled = loading;
            generateBtn.innerHTML = loading ?
                '<div class="animate-spin rounded-full h-4 w-4 border-2 border-white border-t-transparent mr-2"></div>Gerando...' :
                '<i class="fas fa-play mr-2"></i>Gerar Relatório';
            generateBtn.classList.toggle('opacity-80', loading);
            generateBtn.classList.toggle('cursor-not-allowed', loading);
        }
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Inicializar módulo
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('relatorioTipo')) {
        window.reportsModule = new ReportsModule();
    }
});

// Helper interno para notificações
function internalReportNotification(message, type = 'info') {
    // Tenta usar a notificação global do sistema se existir 
    // IMPORTANTE: Não chamamos window.showNotification aqui para evitar recursão se ela apontar de volta pra cá

    if (window.Swal) {
        // Fallback para SweetAlert
        const iconMap = { 'success': 'success', 'error': 'error', 'warning': 'warning', 'info': 'info' };
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: iconMap[type] || 'info',
            title: message,
            showConfirmButton: false,
            timer: 3000
        });
    } else {
        // Fallback simples
        console.log(`[${type.toUpperCase()}] ${message}`);
        if (type === 'error') alert(message);
    }
}

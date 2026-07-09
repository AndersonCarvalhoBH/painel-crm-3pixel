# dashboard_cliente_enhanced.php

**Arquivo:** dashboard_cliente_enhanced.php

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_briefings.php
- api_notifications.php
- api_payments.php
- api_profile.php
- api_project_invoices.php
- api_projects.php
- api_tickets.php

## Tabelas (heuristica via SQL no arquivo)

- app_settings
- array
- badge
- clients
- details
- kpis
- mostly
- support_tickets

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button |  |  | button | toggleMenu() |  | text-slate-400 hover:text-white transition ml-auto |
| button |  |  | button | toggleMenu() |  | text-slate-600 text-xl |
| button | Meus Projetos |  | button | nav('projects') |  | hidden md:flex bg-white/5 hover:bg-white/10 text-white border border-white/10 px-6 py-3 rounded-2xl backdrop-blur-md transition-all font-medium text-sm items-center gap-2 group |
| button | Novo Chamado |  | button | openTicketModalV2() |  | bg-blue-500 hover:bg-blue-400 text-white px-6 py-3 rounded-2xl shadow-lg shadow-blue-900/50 hover:shadow-blue-500/30 transition-all font-bold text-sm flex items-center gap-2 transform hover:-translate-y-0.5 |
| button | 0 |  | button | toggleNotificationPanel() |  | relative bg-white/10 hover:bg-white/20 text-white w-12 h-12 rounded-2xl backdrop-blur-md transition-all flex items-center justify-center group border border-white/10 |
| button |  |  | button | openModal('profileModal') |  | bg-white/10 hover:bg-white/20 text-white w-12 h-12 rounded-2xl backdrop-blur-md transition-all flex items-center justify-center group border border-white/10 |
| button | Ver todos |  | button | nav('projects') |  | text-blue-600 font-bold hover:bg-blue-50 px-3 py-1 rounded-lg transition text-sm |
| button | Pagar Agora |  | button | openCheckout('R$ 719,10') |  | w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 rounded-xl transition-all shadow-lg shadow-blue-900/50 flex justify-center items-center gap-2 group-hover:scale-[1.02] |
| button | PDF |  | button | exportFinance('pdf') |  | bg-white/10 hover:bg-white/20 border border-white/20 backdrop-blur-md px-4 py-2 rounded-lg font-bold text-sm transition flex items-center gap-2 |
| button | Excel |  | button | exportFinance('excel') |  | bg-white/10 hover:bg-white/20 border border-white/20 backdrop-blur-md px-4 py-2 rounded-lg font-bold text-sm transition flex items-center gap-2 |
| button | Novo Chamado | btn-banner-novo-chamado | button |  |  | bg-white/20 hover:bg-white/30 text-white px-5 py-2.5 rounded-lg backdrop-blur-sm font-bold transition flex items-center gap-2 text-sm shadow-lg shadow-black/10 border border-white/10 group |
| button | Abrir Novo Chamado |  | button | openTicketModalV2() |  | bg-blue-600 hover:bg-blue-700 text-white p-6 rounded-2xl shadow-lg shadow-blue-600/30 transition flex flex-col items-center justify-center gap-2 group |
| button |  |  | button | closeModal('projectModal') |  | w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 hover:bg-red-100 hover:text-red-500 transition |
| button | Fechar Detalhes |  | button | closeModal('projectModal') |  | px-6 py-2 bg-gray-200 text-gray-700 font-bold rounded-lg hover:bg-gray-300 |
| button | Pix | tab-pix | button | switchTab('pix') |  | flex-1 py-2.5 rounded-lg text-sm font-bold shadow bg-white text-gray-800 transition-all flex justify-center items-center gap-2 |
| button | Cartão | tab-card | button | switchTab('card') |  | flex-1 py-2.5 rounded-lg text-sm font-bold text-gray-500 hover:text-gray-700 transition-all flex justify-center items-center gap-2 |
| button | Boleto | tab-boleto | button | switchTab('boleto') |  | flex-1 py-2.5 rounded-lg text-sm font-bold text-gray-500 hover:text-gray-700 transition-all flex justify-center items-center gap-2 |
| button |  |  | button | copyPixCode() |  | absolute right-2 top-2 p-1.5 text-blue-600 hover:bg-blue-50 rounded transition |
| button | Pagar com Cartão | btnPayCard | submit |  |  | w-full py-4 bg-gray-900 text-white font-bold rounded-xl shadow-lg hover:bg-black transition flex justify-center items-center gap-2 |
| button | PDF |  | button | downloadBoleto() |  | flex-1 py-3 border border-gray-200 rounded-xl text-gray-600 font-bold hover:bg-gray-50 transition |
| button | Copiar |  | button | copyBoletoCode() |  | flex-1 py-3 bg-blue-100 text-blue-700 rounded-xl font-bold hover:bg-blue-200 transition |
| button | Cancelar Pagamento |  | button | closeModal('checkoutModal') |  | w-full mt-6 py-3 text-gray-400 font-bold text-sm hover:text-gray-600 transition |
| button | Voltar para Projetos |  | button | nav('projects') |  | mb-4 text-slate-500 hover:text-slate-800 font-bold flex items-center gap-2 |
| button | Visão Geral | ptab-overview | button | switchProjTab('overview') |  | py-4 border-b-2 border-blue-600 text-blue-600 font-bold text-sm transition whitespace-nowrap |
| button | Cobrança | ptab-financial | button | switchProjTab('financial') |  | py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap |
| button | Tarefas | ptab-tasks | button | switchProjTab('tasks') |  | py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap |
| button | Comentários | ptab-comments | button | switchProjTab('comments') |  | py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap |
| button | Arquivos | ptab-files | button | switchProjTab('files') |  | py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap |
| button | Notas | ptab-notes | button | switchProjTab('notes') |  | py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap |
| button | Briefing | ptab-briefing | button | switchProjTab('briefing') |  | py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap |
| button | Contratos | ptab-contracts | button | switchProjTab('contracts') |  | py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap |
| button | Propostas | ptab-proposals | button | switchProjTab('proposals') |  | py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap |
| button | Notas Fiscais | ptab-invoices | button | switchProjTab('invoices') |  | py-4 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition whitespace-nowrap |
| button | Nova Tarefa |  | button |  |  | bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition |
| button |  | btn-close-ticket-modal | button |  |  | w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center text-slate-500 hover:bg-red-100 hover:text-red-500 transition |
| button | Salvar |  | submit |  |  | w-full py-3 bg-slate-900 text-white font-bold rounded-lg hover:bg-slate-800 transition shadow-lg |
| button |  |  | button | toggleNotificationPanel() |  | w-8 h-8 rounded-full bg-white text-slate-500 hover:text-red-500 shadow-sm flex items-center justify-center transition |
| button | Marcar todas como lidas |  | button | markAllRead() |  | w-full py-3 bg-blue-50 text-blue-600 font-bold rounded-xl hover:bg-blue-100 transition shadow-sm |
| button |  |  | button | closeModal('profileModal') |  | relative z-10 text-slate-400 hover:text-white transition bg-white/10 w-10 h-10 rounded-full flex items-center justify-center hover:bg-white/20 |
| button | Dados Pessoais | tab-prof-info | button | switchProfileTab('info') |  | flex-1 py-4 text-sm font-bold text-blue-600 border-b-2 border-blue-600 hover:bg-blue-50 transition |
| button | Endereço | tab-prof-address | button | switchProfileTab('address') |  | flex-1 py-4 text-sm font-bold text-gray-500 border-b-2 border-transparent hover:bg-gray-50 transition |
| button | Segurança | tab-prof-security | button | switchProfileTab('security') |  | flex-1 py-4 text-sm font-bold text-gray-500 border-b-2 border-transparent hover:bg-gray-50 transition |
| button | Cancelar |  | button | closeModal('profileModal') |  | px-6 py-3 text-slate-500 hover:text-slate-700 font-bold transition |
| button | Salvar Alterações | btn-save-profile | submit |  |  | px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-lg transition flex items-center gap-2 |
| button |  |  | button | removeFile(${index}) |  | text-red-500 hover:text-red-700 |
| button | Visualizar |  | button | viewClientBriefing(${briefing.id}) |  | px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-xs font-bold transition flex items-center gap-2 |
| button |  |  | button | closeTicketView() |  | w-10 h-10 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center transition |
| button | Enviar Resposta |  | submit |  |  | w-full py-3 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition |
| a | Dashboard | nav-dashboard |  | nav('dashboard') |  | sidebar-link active flex items-center gap-4 px-4 py-3.5 rounded-xl cursor-pointer text-slate-300 hover:bg-slate-800 hover:text-white |
| a | Projetos | nav-projects |  | nav('projects') |  | sidebar-link flex items-center gap-4 px-4 py-3.5 rounded-xl cursor-pointer text-slate-300 hover:bg-slate-800 hover:text-white group relative |
| a | Financeiro | nav-invoices |  | nav('invoices') |  | sidebar-link flex items-center gap-4 px-4 py-3.5 rounded-xl cursor-pointer text-slate-300 hover:bg-slate-800 hover:text-white group relative |
| a | Suporte 0): ?> | nav-tickets |  | nav('tickets') |  | sidebar-link flex items-center gap-4 px-4 py-3.5 rounded-xl cursor-pointer text-slate-300 hover:bg-slate-800 hover:text-white group relative |
| a | Suporte |  |  | event.preventDefault(); openTicketModalV2() | # | flex flex-col items-center justify-center p-4 rounded-2xl bg-blue-50 text-blue-700 hover:bg-blue-100 transition cursor-pointer |
| a | 2ª Via |  |  | nav('invoices') | # | flex flex-col items-center justify-center p-4 rounded-2xl bg-purple-50 text-purple-700 hover:bg-purple-100 transition cursor-pointer |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input |  |  | text |  | Carregando Pix... |
| input |  |  | text | 0000 0000 0000 0000 |  |
| input |  |  | text | MM/AA |  |
| input |  |  | text | 123 |  |
| input |  |  | text | COMO NO CARTAO |  |
| input | recurrence |  | checkbox |  |  |
| input | input-ticket-subject |  | text | Ex: Erro no login |  |
| select | input-ticket-project |  |  |  |  |
| select | input-ticket-department |  |  |  |  |
| select | input-ticket-priority |  |  |  |  |
| select | input-ticket-service |  |  |  |  |
| textarea | input-ticket-message |  |  | Descreva o problema... |  |
| input | input-ticket-files |  | file |  |  |
| input | prof-user-name |  | text |  |  |
| input | prof-user-email |  | email |  |  |
| input | prof-client-name |  | text |  |  |
| input | prof-client-doc |  | text |  |  |
| input | prof-client-phone |  | text |  |  |
| input | prof-client-address |  | text | Rua, Número, Bairro |  |
| input | prof-client-city |  | text |  |  |
| input | prof-current-pass |  | password | Obrigatório para confirmar alterações |  |
| input | prof-new-pass |  | password | Mínimo 6 caracteres |  |
| textarea | ticketReplyMessage |  |  | Digite sua resposta... |  |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


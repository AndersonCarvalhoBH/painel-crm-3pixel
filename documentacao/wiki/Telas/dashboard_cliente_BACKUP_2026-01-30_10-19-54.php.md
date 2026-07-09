# dashboard_cliente_BACKUP_2026-01-30_10-19-54.php

**Arquivo:** dashboard_cliente_BACKUP_2026-01-30_10-19-54.php

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_client_projects.php
- api_notifications.php
- api_profile.php
- api_support.php

## Tabelas (heuristica via SQL no arquivo)

- clients
- notifications
- plans
- subscriptions
- support_tickets
- users

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button |  |  | button | toggleSidebar() |  | p-2 text-gray-600 hover:bg-gray-100 rounded-lg |
| button |  |  | button | toggleSidebar() |  | toggle-btn p-2 hover:bg-gray-100 rounded-lg transition |
| button | Novo Chamado Precisa de ajuda? |  | button | openTicketModal() |  | bg-white p-6 rounded-xl shadow-sm border border-gray-200 hover:shadow-md hover:border-blue-300 transition-all text-left flex flex-col items-start group |
| button | Minhas Faturas 2ª via e histórico |  | button | showSection('invoices') |  | bg-white p-6 rounded-xl shadow-sm border border-gray-200 hover:shadow-md hover:border-green-300 transition-all text-left flex flex-col items-start group |
| button | Meus Projetos Acompanhe entregas |  | button | showSection('projects') |  | bg-white p-6 rounded-xl shadow-sm border border-gray-200 hover:shadow-md hover:border-purple-300 transition-all text-left flex flex-col items-start group |
| button | Ver todos |  | button | showSection('projects') |  | text-sm text-blue-600 hover:underline |
| button | Ver Histórico |  | button | showSection('invoices') |  | w-full py-3 bg-gray-900 text-white rounded-lg hover:bg-black transition flex items-center justify-center text-sm font-medium |
| button | Abrir Chamado |  | button | openTicketModal() |  | bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition |
| button | Todos |  | button | filterTickets('all') |  | ticket-filter px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium |
| button | Abertos |  | button | filterTickets('open') |  | ticket-filter px-4 py-2 rounded-lg bg-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-200 |
| button | Em Andamento |  | button | filterTickets('in_progress') |  | ticket-filter px-4 py-2 rounded-lg bg-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-200 |
| button | Resolvidos |  | button | filterTickets('resolved') |  | ticket-filter px-4 py-2 rounded-lg bg-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-200 |
| button | Abrir Chamado |  | button | openTicketModal() |  | bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition |
| button |  |  | button |  |  | text-gray-400 hover:text-gray-600 |
| button | Novo Ticket |  | button | openTicketModal() |  | bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 |
| button | Alterar Senha |  | button | openChangePasswordModal() |  | bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 |
| button | Enviar |  | submit |  |  | flex-1 bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 |
| button | Cancelar |  | button | closeTicketModal() |  | flex-1 bg-gray-200 text-gray-700 py-2 rounded-lg hover:bg-gray-300 |
| button | Criar Meta |  | submit |  |  | flex-1 bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 |
| button | Cancelar |  | button | closeGoalModal() |  | flex-1 bg-gray-200 text-gray-700 py-2 rounded-lg hover:bg-gray-300 |
| button | Alterar |  | submit |  |  | flex-1 bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 |
| button | Cancelar |  | button | closeChangePasswordModal() |  | flex-1 bg-gray-200 text-gray-700 py-2 rounded-lg hover:bg-gray-300 |
| button | Marcar como lida |  | button | markAsRead(' + notif.id + ') |  | text-blue-600 hover:text-blue-700 text-sm |
| a | Dashboard |  |  | showSection('dashboard'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 bg-blue-600 text-white rounded-lg font-medium text-sm |
| a | Meus Projetos |  |  | showSection('projects'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Faturas |  |  | showSection('invoices'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Relatório de Pagamentos |  |  | showSection('payments'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Chamados 0): ?> |  |  | showSection('tickets'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Meu Perfil |  |  | showSection('profile'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input |  |  | text |  |  |
| input |  |  | email |  |  |
| input |  |  | text |  |  |
| input |  |  | text |  |  |
| input | ticketSubject |  | text |  |  |
| select | ticketPriority |  |  |  |  |
| textarea | ticketMessage |  |  |  |  |
| input | goalTitle |  | text |  |  |
| textarea | goalDescription |  |  |  |  |
| input | goalTarget |  | number |  |  |
| input | goalDate |  | date |  |  |
| input | currentPassword |  | password |  |  |
| input | newPassword |  | password |  |  |
| input | confirmNewPassword |  | password |  |  |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


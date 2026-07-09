# tickets_admin.php

**Arquivo:** tickets_admin.php

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_clientes.php
- api_clients.php
- api_projects.php
- api_tickets.php
- api_users.php

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Novo Ticket |  | button | openCreateModal() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition |
| button | Atualizar |  | button | refreshTickets() |  | px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition |
| button |  |  | button | closeTicketModal() |  | w-10 h-10 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center transition |
| button | Salvar Alterações |  | button | updateTicketSettings() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Resposta Rápida |  | button | showTemplates() |  | px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition text-sm font-medium |
| button | Enviar Resposta |  | submit |  |  | px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-medium text-sm |
| button |  |  | button | closeCreateModal() |  | text-gray-500 hover:text-gray-700 |
| button | Cancelar |  | button | closeCreateModal() |  | mr-3 px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg |
| button | Criar Ticket |  | submit |  |  | px-6 py-2 bg-blue-600 text-white font-bold rounded-lg hover:bg-blue-700 transition |
| button | Ver |  | button | event.stopPropagation(); viewTicket(${ticket.id}) |  | text-blue-600 hover:text-blue-700 text-sm font-medium |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| select | filterStatus |  |  |  |  |
| select | filterPriority |  |  |  |  |
| select | filterAssigned |  |  |  |  |
| select | modalStatus |  |  |  |  |
| select | modalPriority |  |  |  |  |
| select | modalAssigned |  |  |  |  |
| textarea | modalReplyMessage |  |  | Digite sua resposta... |  |
| input | modalIsInternal |  | checkbox |  |  |
| select | createClient |  |  |  |  |
| input | createSubject |  | text |  |  |
| select | createProject |  |  |  |  |
| select | createDepartment |  |  |  |  |
| select | createPriority |  |  |  |  |
| select | createService |  |  |  |  |
| textarea | createMessage |  |  |  |  |
| input | createFiles |  | file |  |  |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


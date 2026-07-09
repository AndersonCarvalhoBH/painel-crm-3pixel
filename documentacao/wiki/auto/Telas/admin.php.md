# admin.php

**Arquivo:** admin.php

## Acesso / roles

- client

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_backup.php
- api_briefing_templates.php
- api_client_users.php
- api_clientes.php
- api_clients.php
- api_coupons.php
- api_departments.php
- api_emails.php
- api_financeiro.php
- api_hosting.php
- api_logs.php
- api_planos.php
- api_projects.php
- api_projects_admin.php
- api_relatorios.php
- api_support.php
- api_task_timer.php
- api_tasks.php
- api_users.php
- api_whm.php

**Outros endpoints (*.php)**

- save_billing_settings.php
- save_recaptcha.php
- save_smtp.php
- save_whm.php
- sync_asaas.php
- test_asaas_connection.php
- test_smtp.php
- test_whm_connection.php

## Tabelas (heuristica via SQL no arquivo)

- app_settings
- clients
- menu
- plans
- project_billing
- projects
- users

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button |  |  | button | toggleSidebar() |  | p-2 text-gray-600 hover:bg-gray-100 rounded-lg |
| button |  |  | button | toggleSidebar() |  | toggle-btn p-2 hover:bg-gray-100 rounded-lg transition |
| button | Clientes |  | button | toggleMenuGroup('clientes') |  | menu-group-toggle flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm w-full |
| button | Financeiro |  | button | toggleSubmenu('financeiro') |  | menu-item flex items-center justify-between w-full px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm hover:bg-gray-100 transition-colors |
| button | Sincronizar Asaas |  | button | sincronizarAsaas() |  | px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition text-sm font-medium |
| button | Novo Cliente |  | button | showModalNovoCliente() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Limpar filtro |  | button | limparFiltro() |  | text-sm text-blue-600 hover:text-blue-800 font-medium |
| button | Filtrar |  | button | applyClientFilters() |  | px-4 py-2 bg-blue-600 text-white rounded-lg text-sm |
| button | Limpar |  | button | resetClientFilters() |  | px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm |
| button | , )" class="text-green-600 hover:text-green-700 mr-2" title="Criar usuário"> |  | button |  |  |  |
| button |  |  | button |  |  | text-gray-400 mr-2 |
| button | , )" class="text-red-600 hover:text-red-700" title="Excluir cliente"> |  | button |  |  |  |
| button | Atualizar |  | button | loadProjectsAdmin() |  | px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium |
| button | Filtrar |  | button | applyProjectsAdminFilters() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium w-full |
| button | Limpar |  | button | resetProjectsAdminFilters() |  | px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm font-medium w-full |
| button |  |  | button | closeDepartmentModal() |  | text-gray-500 hover:text-gray-700 |
| button | Cancelar |  | button | closeDepartmentModal() |  | mr-2 px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 |
| button | Salvar |  | submit |  |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium |
| button |  |  | button | editDepartment(${d.id}, '${d.name}', '${d.email}', '${d.phone\\|\\|''}') |  | text-blue-600 hover:text-blue-800 mr-3 |
| button |  |  | button | deleteDepartment(${d.id}) |  | text-red-600 hover:text-red-800 |
| button | Lista | btnListView | button | switchTaskView('list') |  | px-3 py-1.5 rounded-md text-sm font-medium bg-white text-gray-900 shadow-sm |
| button | Kanban | btnKanbanView | button | switchTaskView('kanban') |  | px-3 py-1.5 rounded-md text-sm font-medium text-gray-600 hover:text-gray-900 |
| button | Nova Tarefa |  | button | openNewTaskModal() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button | Nova Tarefa |  | button | openNewTaskModal() |  | w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button | Novo Usuario |  | button | openUserModal() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Novo Tipo |  | button | openUserTypeModal() |  | px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm font-medium |
| button | Usuarios |  | button | showUserTab('usuarios') |  | user-tab px-4 py-2 rounded-lg text-sm font-medium bg-blue-600 text-white |
| button | Tipos de usuario |  | button | showUserTab('tipos') |  | user-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 |
| button | Atualizar |  | button | loadUsers() |  | px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm |
| button | Atualizar |  | button | loadUserTypes() |  | px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm |
| button |  |  | button | closeUserModal() |  | text-gray-400 hover:text-gray-600 |
| button | Salvar |  | button | saveUser() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm |
| button |  |  | button | closeUserTypeModal() |  | text-gray-400 hover:text-gray-600 |
| button | Salvar |  | button | saveUserType() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm |
| button | Criar Novo Plano |  | button | showModalNovoPlano() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Novo Cupom |  | button | openCouponModal() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button | Criar Hospedagem |  | button | openCreateHostingModal() |  | px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm font-medium |
| button | Importar do WHM |  | button | importHospedagem() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Atualizar |  | button | loadHospedagem() |  | px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium |
| button | Filtrar |  | button | loadHospedagem() |  | px-4 py-2 bg-gray-900 text-white rounded-lg hover:bg-black transition text-sm font-medium |
| button |  |  | button | closeCreateHostingModal() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | closeCreateHostingModal() |  | px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm font-medium |
| button | Criar Conta |  | button | submitCreateHosting() |  | px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium |
| button | Atualizar |  | button | atualizarRelatorios() |  | w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 |
| button | PDF |  | button | exportarRelatorio('financeiro', 'pdf') |  | flex-1 px-3 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm |
| button | Excel |  | button | exportarRelatorio('financeiro', 'excel') |  | flex-1 px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm |
| button | PDF |  | button | exportarRelatorio('clientes', 'pdf') |  | flex-1 px-3 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm |
| button | Excel |  | button | exportarRelatorio('clientes', 'excel') |  | flex-1 px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm |
| button | PDF |  | button | exportarRelatorio('projetos', 'pdf') |  | flex-1 px-3 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm |
| button | Excel |  | button | exportarRelatorio('projetos', 'excel') |  | flex-1 px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm |
| button | PDF |  | button | exportarRelatorio('tarefas', 'pdf') |  | flex-1 px-3 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm |
| button | Excel |  | button | exportarRelatorio('tarefas', 'excel') |  | flex-1 px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm |
| button | PDF |  | button | exportarRelatorio('chamados', 'pdf') |  | flex-1 px-3 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm |
| button | Excel |  | button | exportarRelatorio('chamados', 'excel') |  | flex-1 px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm |
| button | PDF |  | button | exportarRelatorio('assinaturas', 'pdf') |  | flex-1 px-3 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm |
| button | Excel |  | button | exportarRelatorio('assinaturas', 'excel') |  | flex-1 px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm |
| button |  |  | button | closeEmailEditor() |  | text-gray-400 hover:text-gray-600 transition |
| button | Atualizar |  | button | updateEmailPreview() |  | text-xs text-blue-500 hover:text-blue-700 font-medium |
| button | Ver Preview |  | button | previewEmailModal() |  | lg:hidden px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 text-sm font-medium |
| button | Enviar Teste |  | button | sendTestEmailFromEditor() |  | px-4 py-2 bg-purple-100 text-purple-700 border border-purple-200 rounded-lg hover:bg-purple-200 text-sm font-medium |
| button | Salvar Rascunho |  | button | saveEmailTemplate('draft') |  | px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 text-sm font-medium shadow-sm |
| button | Publicar |  | button | saveEmailTemplate('published') |  | px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium shadow-sm transition transform hover:scale-105 |
| button |  |  | button | closeAutomationModal() |  | text-gray-400 hover:text-gray-600 |
| button | Salvar |  | button | saveAutomation() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm |
| button | Lista | ticketViewListBtn | button | setTicketView('list') |  | px-3 py-2 bg-blue-600 text-white rounded-lg text-sm |
| button | Kanban | ticketViewKanbanBtn | button | setTicketView('kanban') |  | px-3 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm |
| button | Novo chamado |  | button | openTicketModal() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Atualizar |  | button | loadTickets() |  | px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium |
| button | Filtrar |  | button | loadTickets() |  | px-4 py-2 bg-blue-600 text-white rounded-lg text-sm |
| button | Limpar |  | button | resetTicketFilters() |  | px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm |
| button |  |  | button | closeTicketModal() |  | text-gray-400 hover:text-gray-600 |
| button | Criar chamado |  | button | createTicket() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm |
| button |  |  | button | closeTicketDrawer() |  | text-gray-400 hover:text-gray-600 |
| button | Salvar |  | button | saveTicketDetails() |  | px-3 py-2 bg-blue-600 text-white rounded-lg text-sm |
| button | Enviar resposta |  | button | sendTicketReply() |  | px-4 py-2 bg-blue-600 text-white rounded-lg text-sm |
| button |  |  | button | fecharModalNovoCliente() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | fecharModalNovoCliente() |  | px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium |
| button | Criar Cliente |  | submit |  |  | px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button |  |  | button | closePlanoModal() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | closePlanoModal() |  | px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition text-sm font-medium |
| button | Salvar Plano |  | submit |  |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button |  |  | button | fecharModalAssinaturasAtivas() |  | text-white hover:text-purple-200 transition |
| button |  |  | button | fecharModalProjetosPlan() |  | text-white hover:text-blue-200 transition |
| button | Ver Todos os Planos |  | button | filterPlanosByStatus('all') |  | mt-4 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition text-sm font-medium |
| button | Criar Primeiro Plano |  | button | showModalNovoPlano() |  | mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Copiar Link |  | button | copyCheckoutLink('${plano.checkout_url}') |  | flex-1 px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-xs font-medium |
| button |  |  | button | showCheckoutQRCode('${plano.checkout_url}', '${plano.name}') |  | px-3 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition text-xs font-medium |
| button | Editar |  | button | editPlano(${plano.id}) |  | flex-1 px-3 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium |
| button |  |  | button | deletePlano(${plano.id}) |  | px-3 py-2 border border-red-300 text-red-600 rounded-lg hover:bg-red-50 transition text-sm font-medium |
| button |  |  | button | closePlanoEditModal() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | closePlanoEditModal() |  | px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition text-sm font-medium |
| button | Salvar Alterações |  | submit |  |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Copiar Link |  | button | copyCheckoutLink('${checkoutUrl}') |  |  |
| button |  |  | button | deleteHostingAccount(${acc.id}) |  | text-red-600 hover:text-red-700 |
| button | Baixar ZIP |  | button | downloadBackup(this.getAttribute('data-file')) |  | px-3 py-1.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-xs font-medium |
| button | Restaurar |  | button | restoreBackup(this.getAttribute('data-file')) |  | px-3 py-1.5 bg-red-600 text-white rounded-lg hover:bg-red-700 transition text-xs font-medium |
| button | Editar |  | button | editEmailTemplate(${tpl.id}) |  | px-3 py-1 bg-gray-100 rounded |
| button | Preview |  | button | previewEmailTemplateRow(${tpl.id}) |  | px-3 py-1 bg-blue-100 rounded |
| button | Teste |  | button | sendTestEmailTemplate(${tpl.id}) |  | px-3 py-1 bg-purple-100 rounded |
| button | ${toggleLabel} |  | button | toggleEmailTemplate(${tpl.id}, ${isActive ? 'false' : 'true'}) |  | px-3 py-1 ${toggleClass} rounded |
| button | Editar |  | button | editAutomation(${row.id}) |  | px-3 py-1 bg-gray-100 rounded |
| button | Reenviar |  | button | retryQueue(${row.id}) |  | px-3 py-1 bg-gray-100 rounded |
| button | Cancelar |  | button | cancelQueue(${row.id}) |  | px-3 py-1 bg-red-100 rounded |
| button | Ver |  | button | openTicketDrawer(${ticket.id}) |  | px-3 py-1 bg-gray-100 rounded hover:bg-gray-200 |
| button |  |  | button | convertTicketToTask(${ticket.id}) |  | px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 |
| button |  |  | button | event.stopPropagation(); convertTicketToTask(${ticket.id}) |  | text-blue-600 hover:text-blue-800 |
| button | Editar |  | button | editUser(${user.id}) |  | px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 text-xs font-medium |
| button | Permissões |  | button | editClientPermissions(${user.id}) |  | px-3 py-1.5 bg-indigo-100 text-indigo-700 rounded-lg hover:bg-indigo-200 text-xs font-medium |
| button | Resetar |  | button | resetUserPassword(${user.id}) |  | px-3 py-1.5 bg-purple-100 text-purple-700 rounded-lg hover:bg-purple-200 text-xs font-medium |
| button | ${user.status === 'active' ? 'Desativar' : 'Ativar'} |  | button | toggleUserStatus(${user.id}, '${user.status === 'active' ? 'inactive' : 'active'}') |  | px-3 py-1.5 ${user.status === 'active' ? 'bg-yellow-100 text-yellow-700 hover:bg-yellow-200' : 'bg-green-100 text-green-700 hover:bg-green-200'} rounded-lg text-xs font-medium |
| button | Excluir |  | button | deleteUser(${user.id}) |  | px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 text-xs font-medium |
| button | Editar |  | button | editUserType(${row.id}) |  | px-3 py-1 bg-gray-100 rounded |
| button | Excluir |  | button | deleteUserType(${row.id}) |  | px-3 py-1 bg-gray-200 rounded |
| button | Iniciar |  | button | event.stopPropagation(); startTimer(${task.id}) |  | text-xs text-blue-600 hover:text-blue-700 mt-1 |
| button |  |  | button | event.stopPropagation(); editTask(${task.id}) |  | text-blue-600 hover:text-blue-700 mr-2 |
| button |  |  | button | event.stopPropagation(); deleteTaskConfirm(${task.id}) |  | text-red-600 hover:text-red-700 |
| button |  |  | button | deleteChecklistItem(${index}) |  | text-red-600 hover:text-red-700 |
| button |  |  | button | deleteAttachment('${att.id}') |  | text-red-600 hover:text-red-700 |
| button | × |  | button | removeTag('${tag}') |  | ml-1 hover:text-blue-900 |
| button | Iniciar |  | button | startTaskTimer(${task.id}) |  | flex-1 px-2 py-1.5 bg-green-600 text-white rounded text-xs font-medium hover:bg-green-700 transition |
| button | Pausar |  | button | pauseTaskTimer(${task.id}) |  | flex-1 px-2 py-1.5 bg-yellow-600 text-white rounded text-xs font-medium hover:bg-yellow-700 transition |
| button |  |  | button | viewTimeLogs(${task.id}) |  | px-2 py-1.5 bg-gray-200 text-gray-700 rounded text-xs hover:bg-gray-300 transition |
| button | Editar |  | button | editTask(${task.id}) |  | flex-1 text-xs text-blue-600 hover:text-blue-700 |
| button |  |  | button | deleteTaskConfirm(${task.id}) |  | text-xs text-red-600 hover:text-red-700 |
| button |  |  | button | closeTaskModal() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | closeTaskModal() |  | px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg |
| button | Salvar Tarefa |  | submit |  |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 |
| button | Criar primeiro template |  | button | showModalNovoTemplate() |  | mt-4 text-blue-600 hover:text-blue-700 |
| button |  |  | button | viewTemplate(${template.id}) |  | text-blue-600 hover:text-blue-700 mr-2 |
| button |  |  | button | editTemplate(${template.id}) |  | text-yellow-600 hover:text-yellow-700 mr-2 |
| button |  |  | button | toggleTemplateStatus(${template.id}, ${!template.is_active}) |  | text-${template.is_active ? 'orange' : 'green'}-600 hover:text-${template.is_active ? 'orange' : 'green'}-700 mr-2 |
| button |  |  | button | deleteTemplate(${template.id}) |  | text-red-600 hover:text-red-700 |
| button |  |  | button | moveFieldUp(${index}) |  | text-gray-600 hover:text-gray-800 |
| button |  |  | button | moveFieldDown(${index}) |  | text-gray-600 hover:text-gray-800 |
| button |  |  | button | removeTemplateField(${index}) |  | text-red-600 hover:text-red-800 |
| button | Fechar |  | button | this.closest('.fixed').remove() |  | mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 |
| button |  |  | button | closeModalNovoTemplate() |  | text-gray-400 hover:text-gray-600 |
| button | Adicionar Campo |  | button | addTemplateField() |  | w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 |
| button | Cancelar |  | button | closeModalNovoTemplate() |  | px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg |
| button | Salvar Template |  | button | saveTemplate() |  | px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 |
| button |  |  | button | closeModalImportarTemplate() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | closeModalImportarTemplate() |  | px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg |
| button | Importar Template |  | button | importarTemplateJSON() |  | px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 |
| button |  |  | button | closeCouponModal() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | closeCouponModal() |  | px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 text-sm font-medium |
| button | Salvar Cupom |  | submit |  |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button |  |  | button | editCoupon(${coupon.id}) |  | text-blue-600 hover:text-blue-700 |
| button |  |  | button | viewCouponStats(${coupon.id}) |  | text-purple-600 hover:text-purple-700 |
| button |  |  | button | deleteCouponConfirm(${coupon.id}) |  | text-red-600 hover:text-red-700 |
| a | Dashboard |  |  | loadSection('dashboard'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 bg-blue-600 text-white rounded-lg font-medium text-sm |
| a | Todos os clientes |  |  | loadSection('clientes'); return false; | # | menu-subitem flex items-center px-3 py-2 text-gray-700 rounded-lg text-sm font-medium |
| a | Projetos |  |  | loadSection('projetos'); return false; | # | menu-subitem flex items-center px-3 py-2 text-gray-700 rounded-lg text-sm font-medium |
| a | Templates Briefing |  |  | loadSection('briefing-templates'); return false; | # | menu-subitem flex items-center px-3 py-2 text-gray-700 rounded-lg text-sm font-medium |
| a | Template de Docs |  |  | loadSection('documents'); return false; | # | menu-subitem flex items-center px-3 py-2 text-gray-700 rounded-lg text-sm font-medium |
| a | Tarefas |  |  | loadSection('tarefas'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Usuários |  |  | loadSection('usuarios'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Planos |  |  | loadSection('planos'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Cupons |  |  | loadSection('cupons'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Hospedagem |  |  | loadSection('hospedagem'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Dashboard |  |  | loadSection('financeiro'); return false; | # | submenu-item flex items-center space-x-2 px-4 py-2 text-gray-600 rounded-lg text-sm hover:bg-gray-100 transition-colors |
| a | Criar Cobrança |  |  | loadSection('criar-cobranca'); return false; | # | submenu-item flex items-center space-x-2 px-4 py-2 text-gray-600 rounded-lg text-sm hover:bg-gray-100 transition-colors |
| a | Histórico |  |  | loadSection('historico-cobrancas'); return false; | # | submenu-item flex items-center space-x-2 px-4 py-2 text-gray-600 rounded-lg text-sm hover:bg-gray-100 transition-colors |
| a | E-mails |  |  | loadSection('emails'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Chamados |  |  | loadSection('chamados'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Relatórios |  |  | loadSection('relatorios'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a | Configurações |  |  | loadSection('configuracoes'); return false; | # | menu-item flex items-center space-x-3 px-4 py-2.5 text-gray-700 rounded-lg font-medium text-sm |
| a |  |  |  | openCPanel(${row.id}) | javascript:void(0) | text-orange-600 hover:text-orange-700 |
| a |  |  |  | openWebmail(${row.id}) | javascript:void(0) | text-green-600 hover:text-green-700 |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input | clientSearch |  | text | Nome, email ou CPF/CNPJ |  |
| select | clientStatusFilter |  |  |  |  |
| select | clientOriginFilter |  |  |  |  |
| input | projectsAdminSearch |  | text | Nome do projeto, cliente ou domínio |  |
| select | projectsAdminStatus |  |  |  |  |
| input | deptId |  | hidden |  |  |
| input | deptName |  | text |  |  |
| input | deptEmail |  | email |  |  |
| input | deptPhone |  | text |  |  |
| select | filterStatus |  |  |  |  |
| select | filterPriority |  |  |  |  |
| input | searchTasks |  | text | Título da tarefa... |  |
| input | userId |  | hidden |  |  |
| input | userName |  | text |  |  |
| input | userEmail |  | email |  |  |
| select | userType |  |  |  |  |
| select | userStatus |  |  |  |  |
| input | userPassword |  | text | Gerada automaticamente se vazio |  |
| input | userAvatar |  | file |  |  |
| textarea | userSignature |  |  |  |  |
| input | userTypeId |  | hidden |  |  |
| input | userTypeName |  | text |  |  |
| input | userTypeSlug |  | text | ex: financeiro |  |
| input | userTypeDescription |  | text |  |  |
| input | userTypeActive |  | checkbox |  |  |
| input | hostingSearch |  | text | Buscar por usuario, dominio ou email |  |
| select | hostingStatus |  |  |  |  |
| select | hostingClientId |  |  |  |  |
| input | hostingUsername |  | text | usuario123 |  |
| input | hostingDomain |  | text | exemplo.com.br |  |
| input | hostingPassword |  | text | Gerada automaticamente se vazio |  |
| select | hostingPlan |  |  |  |  |
| input | hostingEmail |  | email | contato@exemplo.com.br |  |
| input | relatorioDataInicio |  | date |  |  |
| input | relatorioDataFim |  | date |  |  |
| select | relatorioPeriodo |  |  |  |  |
| input | emailTemplateId |  | hidden |  |  |
| input | emailTemplateName |  | text |  |  |
| select | emailTemplateCategory |  |  |  |  |
| input | emailTemplateSubject |  | text | Ex: Sua fatura venceu |  |
| textarea | emailTemplateHtml |  |  |  |  |
| input | automationId |  | hidden |  |  |
| select | automationEvent |  |  |  |  |
| select | automationTemplate |  |  |  |  |
| input | automationDelay |  | number |  | 0 |
| input | automationAttempts |  | number |  | 3 |
| input | automationToClient |  | checkbox |  |  |
| input | automationToAdmin |  | checkbox |  |  |
| input | automationToResp |  | checkbox |  |  |
| textarea | automationConditions |  |  | [{"field":"ticket.status","operator":"equals","value":"open"}] |  |
| input | automationActive |  | checkbox |  |  |
| input | ticketSearch |  | text | Assunto ou cliente |  |
| select | ticketStatusFilter |  |  |  |  |
| select | ticketPriorityFilter |  |  |  |  |
| select | ticketClientFilter |  |  |  |  |
| select | ticketAssigneeFilter |  |  |  |  |
| select | ticketClientInput |  |  |  |  |
| select | ticketPriority |  |  |  |  |
| input | ticketCategory |  | text | Ex: Suporte tecnico |  |
| select | ticketAssignee |  |  |  |  |
| select | ticketChannel |  |  |  |  |
| input | ticketSubject |  | text |  |  |
| textarea | ticketMessage |  |  |  |  |
| select | ticketDetailStatus |  |  |  |  |
| select | ticketDetailPriority |  |  |  |  |
| select | ticketDetailAssignee |  |  |  |  |
| input | ticketDetailCategory |  | text |  |  |
| textarea | ticketReplyMessage |  |  | Digite sua resposta |  |
| input | ticketReplyInternal |  | checkbox |  |  |
| select | ticketReplyStatus |  |  |  |  |
| input |  | personType | radio |  | FISICA |
| input |  | personType | radio |  | JURIDICA |
| input | clientName |  | text |  |  |
| input | clientCpfCnpj |  | text |  |  |
| input | clientEmail |  | email |  |  |
| input | clientPhone |  | text |  |  |
| input | clientMobile |  | text |  |  |
| input | clientCep |  | text |  |  |
| input | clientAddress |  | text |  |  |
| input | clientAddressNumber |  | text |  |  |
| input | clientComplement |  | text |  |  |
| input | clientProvince |  | text |  |  |
| input | clientCity |  | text |  |  |
| input | clientState |  | text |  |  |
| input |  | name | text |  |  |
| input |  | price | number |  |  |
| textarea |  | description |  |  |  |
| select |  | billing_cycle |  |  |  |
| textarea |  | features |  | Ex:&#10;10GB Espaço&#10;100GB Tráfego&#10;5 Domínios |  |
| input |  | name | text |  | ${plano.name} |
| input |  | price | number |  | ${plano.price} |
| textarea |  | description |  |  |  |
| select |  | billing_cycle |  |  |  |
| textarea |  | features |  | Ex:&#10;10GB Espaço&#10;100GB Tráfego&#10;5 Domínios |  |
| input |  |  | checkbox |  | ${perm.key} |
| input |  |  | checkbox |  |  |
| input | taskId |  | hidden |  |  |
| input | taskProjectId |  | hidden |  |  |
| input | taskTitle |  | text |  |  |
| input | taskHourlyRate |  | number | 0 |  |
| input | taskStartDate |  | date |  |  |
| input | taskDueDate |  | date |  |  |
| select | taskPriority |  |  |  |  |
| select | taskRepeat |  |  |  |  |
| select | taskClientId |  |  |  |  |
| select | taskProjectIdSelect |  |  |  |  |
| select | taskAssignedTo |  |  |  |  |
| select | taskFollowers |  |  |  |  |
| input | taskTags |  | text | Separadas por vírgula |  |
| textarea | taskDescription |  |  | Adicionar descrição |  |
| input | taskPublic |  | checkbox |  |  |
| input | taskBillable |  | checkbox |  |  |
| input | templateName |  | text | Ex: Website Corporativo |  |
| input | templateSlug |  | text | Ex: website-corporativo |  |
| textarea | templateDescription |  |  | Descreva o propósito deste template |  |
| input | fieldKey |  | text | Ex: company_name |  |
| input | fieldLabel |  | text | Ex: Nome da Empresa |  |
| select | fieldType |  |  |  |  |
| input | fieldPlaceholder |  | text | Ex: Digite aqui... |  |
| input | fieldOptions |  | text | Ex: Opção 1, Opção 2, Opção 3 |  |
| input | fieldRequired |  | checkbox |  |  |
| textarea | jsonTemplateInput |  |  | Cole o JSON aqui... |  |
| input | couponId | id | hidden |  |  |
| input | couponCode | code | text | Ex: BEMVINDO10 |  |
| input | couponDescription | description | text | Ex: Cupom de boas-vindas |  |
| select | couponDiscountType | discount_type |  |  |  |
| input | couponDiscountValue | discount_value | number | Ex: 10 |  |
| input | couponValidFrom | valid_from | datetime-local |  |  |
| input | couponValidUntil | valid_until | datetime-local |  |  |
| input | couponMaxUses | max_uses | number | Deixe vazio para ilimitado |  |
| input | couponMaxUsesPerUser | max_uses_per_user | number |  | 1 |
| input | couponMinPurchase | min_purchase_amount | number | Deixe vazio para sem mínimo |  |
| select | couponApplicablePlans | applicable_plans |  |  |  |
| input | couponIsActive | is_active | checkbox |  |  |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


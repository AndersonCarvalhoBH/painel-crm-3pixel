# project_admin.php

**Arquivo:** project_admin.php

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_briefing.php
- api_briefings.php
- api_client_documents.php
- api_comments.php
- api_document_templates.php
- api_files.php
- api_hosting.php
- api_notes.php
- api_project_briefing.php
- api_project_contracts.php
- api_project_proposals.php
- api_project_settings.php
- api_projects.php
- api_tasks.php
- api_users.php

## Tabelas (heuristica via SQL no arquivo)

- api_briefing
- clients
- hosting_accounts
- php
- plans
- project_billing
- project_members
- projects
- savebriefingwithstatus
- sidebar
- users
- whm_servers

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Excluir |  | button | deleteProjectFromPage() |  | px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm font-medium |
| button | Ativar |  | button | activateProject() |  | px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium |
| button | Desativar |  | button | deactivateProject() |  | px-3 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 text-sm font-medium |
| button | Regularizar |  | button | markProjectPaid() |  | px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button | "> ')" class="absolute right-1 top-1/2 -translate-y-1/2 p-1.5 rounded-md hover:bg-gray-200 transition-colors z-20" title=" "> text-xs"> |  | button |  |  | project-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 relative pr-9 transition-all group border border-transparent |
| button | Salvar alteracoes |  | submit |  |  | px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button | Suspender Conta | whmSuspendBtn | button | whmSuspendProjectAdmin() |  | w-full px-4 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-medium text-sm |
| button | Reativar Conta | whmUnsuspendBtn | button | whmUnsuspendProjectAdmin() |  | w-full px-4 py-2.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-medium text-sm |
| button | Atualizar Plano e Assinatura |  | button | changeProjectPlanAdmin() |  | w-full px-4 py-2.5 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition font-medium text-sm |
| button | Regularizar |  | button | markProjectPaid() |  | px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium |
| button | Salvar cobranca |  | submit |  |  | px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button | Nova Tarefa |  | button | showNewTaskModal() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button | Nova Nota |  | button | addNote() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button | Enviar |  | button | addComment() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button | Fazer Upload |  | button | uploadFiles() |  | px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium |
| button | Novo Briefing |  | button | showNewBriefingModal() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Novo Contrato |  | button | openProjectDocModal('CONTRACT') |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium flex items-center gap-2 |
| button | Nova Proposta |  | button | openProjectDocModal('PROPOSAL') |  | px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 text-sm font-medium flex items-center gap-2 |
| button | Enviar Nota Fiscal |  | submit |  |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button |  |  | button | closeNoteModal() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | closeNoteModal() |  | px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg |
| button | Salvar Nota |  | submit |  |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 |
| button |  |  | button | closeTaskModal() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | closeTaskModal() |  | px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg |
| button | Salvar Tarefa |  | submit |  |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 |
| button | Excluir |  | button | deleteContract(${row.id}) |  | text-red-600 hover:text-red-700 |
| button | Excluir |  | button | deleteProposal(${row.id}) |  | text-red-600 hover:text-red-700 |
| button |  |  | button | event.stopPropagation(); editTask(${task.id}) |  | text-blue-600 hover:text-blue-800 |
| button |  |  | button | event.stopPropagation(); deleteTask(${task.id}) |  | text-red-600 hover:text-red-800 |
| button |  |  | button | deleteNote(${note.id}) |  | text-red-500 hover:text-red-700 |
| button |  |  | button | deleteFile(${file.id}) |  | text-red-500 hover:text-red-700 |
| button | Visualizar |  | button | viewBriefing(${briefing.id}) |  | flex-1 px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button |  |  | button | generateBriefingLink(${briefing.id}) |  | px-3 py-2 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 text-sm |
| button |  |  | button | editBriefing(${briefing.id}) |  | px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm |
| button |  |  | button | deleteBriefing(${briefing.id}) |  | px-3 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 text-sm |
| button | alert('Link copiado para área de transferência!'))" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium"> Copiar Link |  | button |  |  |  |
| button | Fechar |  | button | this.closest('.fixed').remove() |  | px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 |
| button |  |  | button | closeBriefingModal() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | closeBriefingModal() |  | px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg |
| button | Salvar Rascunho |  | button | saveBriefingWithStatus('draft') |  | px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 |
| button | Concluir |  | button | saveBriefingWithStatus('sent') |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 |
| button | Exportar PDF |  | button | exportBriefingPDF() |  | w-full px-3 py-2 text-sm bg-red-600 text-white rounded-lg hover:bg-red-700 mb-2 |
| button | Duplicar |  | button | duplicateBriefing() |  | w-full px-3 py-2 text-sm bg-gray-600 text-white rounded-lg hover:bg-gray-700 |
| button | Gerar Documento |  | button | generateProjectDocument() |  | w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm |
| button | Cancelar |  | button | closeProjectDocModal() |  | mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm |
| button |  |  | button | copyToClipboard('${window.location.origin}/view_document.php?h=${doc.hash}') |  | text-gray-400 hover:text-blue-600 |
| button |  |  | button | closeViewBriefingModal() |  | text-gray-400 hover:text-gray-600 |
| button | Exportar PDF |  | button | exportBriefingPDF() |  | px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 |
| button | Fechar |  | button | closeViewBriefingModal() |  | px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg |
| button | Salvar Alterações |  | button | saveBriefingWithStatus('${briefing.status}') |  | flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium |
| button | Cancelar |  | button | closeBriefingModal() |  | px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-medium |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input | projectName |  | text |  |  |
| select | projectStatus |  |  |  |  |
| select | projectLifecycle |  |  |  |  |
| input | projectStartDate |  | date |  |  |
| input | projectDueDate |  | date |  |  |
| input | projectDomain |  | text | ex: meusite.com.br |  |
| input | projectMainUrl |  | url | https://site.com.br |  |
| input | projectRepository |  | url | https://github.com/... |  |
| select | projectMaintenance |  |  |  |  |
| select | projectSla |  |  |  |  |
| textarea | projectDescription |  |  |  |  |
| input | projectWhmAccount |  | text | ex: cliente123 |  |
| select | projectWhmServer |  |  |  |  |
| select | projectWhmPlan |  |  |  |  |
| input | projectMembersSearch |  | text | Buscar usuario... |  |
| select | projectMembers |  |  |  |  |
| select | changePlanSelect |  |  |  |  |
| select | billingMode |  |  |  |  |
| input | billingActive |  | checkbox |  |  |
| select | billingPlanId |  |  |  |  |
| input | billingManualAmount |  | number |  |  |
| select | billingCycle |  |  |  |  |
| input | billingNextDate |  | date |  |  |
| input | billingGraceDays |  | number |  | 0 |
| textarea | newCommentText |  |  | Digite seu comentário... |  |
| input | commentIsInternal |  | checkbox |  |  |
| input | fileInput |  | file |  |  |
| input | fileIsPublic |  | checkbox |  |  |
| input | invoiceNumber |  | text | Ex: 12345 |  |
| input | invoiceIssueDate |  | date |  |  |
| input | invoiceAmount |  | number | 0.00 |  |
| input | invoiceFile |  | file |  |  |
| textarea | invoiceNotes |  |  | Observações adicionais... |  |
| input | noteId |  | hidden |  |  |
| input | noteTitle |  | text |  |  |
| textarea | noteContent |  |  |  |  |
| input | taskId |  | hidden |  |  |
| input | taskProjectId |  | hidden |  |  |
| input | taskTitle |  | text |  |  |
| input | taskStartDate |  | date |  |  |
| input | taskDueDate |  | date |  |  |
| select | taskPriority |  |  |  |  |
| select | taskAssignedTo |  |  |  |  |
| textarea | taskDescription |  |  |  |  |
| input |  | ${field.field_key} | radio |  | ${opt} |
| input |  | ${field.field_key}[] | checkbox |  | ${opt} |
| input | briefingId | id | hidden |  |  |
| input | briefingProjectId | project_id | hidden |  |  |
| select | briefingTemplateSelect |  |  |  |  |
| select | briefingStatus |  |  |  |  |
| select | briefingStatusView |  |  |  |  |
| input | projDocType | type | hidden |  |  |
| input | projDocProjectId | project_id | hidden |  |  |
| input | projDocClientId | client_id | hidden |  |  |
| select | projDocTemplateId | template_id |  |  |  |
| input |  | title | text | Ex: Contrato Site Institucional |  |
| input |  | amount | number |  |  |
| input |  | valid_until | date |  |  |
| input |  |  | text |  | ${window.location.origin}/view_document.php?h=${doc.hash} |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


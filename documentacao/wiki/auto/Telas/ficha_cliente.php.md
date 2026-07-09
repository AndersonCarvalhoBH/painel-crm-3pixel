# ficha_cliente.php

**Arquivo:** ficha_cliente.php

## Acesso / roles

- client

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_briefing.php
- api_briefings.php
- api_client_documents.php
- api_client_users.php
- api_clients.php
- api_document_templates.php
- api_hosting.php
- api_projects.php

## Tabelas (heuristica via SQL no arquivo)

- app_settings
- client_users
- clients
- plans
- project_billing
- projects
- subscriptions
- users
- whm_servers

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Resetar Senha |  | button | resetPassword() |  | px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 transition text-sm font-medium |
| button | Imprimir |  | button | window.print() |  | px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition text-sm font-medium |
| button | Editar |  | button | toggleEditForm() |  | text-blue-600 hover:text-blue-700 |
| button | Salvar Alterações |  | submit |  |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Cancelar |  | button | toggleEditForm() |  | px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition text-sm font-medium |
| button | Novo Contato |  | button | showModalNovoSubUsuario() |  | text-blue-600 hover:text-blue-700 |
| button | )" class="text-indigo-600 hover:text-indigo-700 text-lg p-2 rounded-full hover:bg-indigo-50 transition" title="Editar contato"> |  | button |  |  |  |
| button | , )" class="text-blue-600 hover:text-blue-700 text-lg p-2 rounded-full hover:bg-blue-50 transition" title="Editar foto"> |  | button |  |  |  |
| button | , )" class="text-orange-600 hover:text-orange-700 text-lg p-2 rounded-full hover:bg-orange-50 transition" title="Resetar senha"> |  | button |  |  |  |
| button | , )" class="text-gray-600 hover:text-gray-700 text-lg p-2 rounded-full hover:bg-gray-100 transition" title=" "> "> |  | button |  |  |  |
| button | , )" class="text-red-600 hover:text-red-700 text-lg p-2 rounded-full hover:bg-red-50 transition" title="Excluir"> |  | button |  |  |  |
| button | Novo Projeto |  | button | showModalNovoProjeto() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | "> "> |  | button | toggleClientStatus() |  | text-gray-600 hover:text-gray-700 text-sm p-1 rounded hover:bg-gray-100 |
| button | Novo Projeto |  | button | showModalNovoProjeto() |  | text-blue-600 hover:text-blue-700 text-sm |
| button | Criar primeiro projeto |  | button | showModalNovoProjeto() |  | mt-2 text-blue-600 hover:text-blue-700 text-sm |
| button | Atualizar Assinatura Asaas |  | button | syncAsaasSubscription() |  | w-full px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 transition text-sm font-medium mb-2 |
| button | Enviar E-mail |  | button | sendEmail() |  | w-full px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition text-sm font-medium |
| button | Novo Contrato |  | button | openClientDocModal('CONTRACT') |  | px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition text-sm font-medium |
| button | Nova Proposta |  | button | openClientDocModal('PROPOSAL') |  | px-3 py-1.5 bg-purple-100 text-purple-700 rounded-lg hover:bg-purple-200 transition text-sm font-medium |
| button |  |  | button | copyLink('${doc.hash}') |  | p-2 text-gray-500 hover:text-green-600 |
| button |  |  | button |  |  | p-2 text-red-400 hover:text-red-600 |
| button |  |  | button | fecharModalNovoProjeto() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | fecharModalNovoProjeto() |  | px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition |
| button | Salvar Projeto |  | submit |  |  | px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition |
| button |  |  | button | fecharModalAlterarPlano() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | fecharModalAlterarPlano() |  | px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition |
| button | Atualizar |  | submit |  |  | px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition |
| button |  |  | button | fecharModalNovoSubUsuario() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | fecharModalNovoSubUsuario() |  | px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition |
| button | Criar Contato |  | submit |  |  | px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition |
| button |  |  | button | fecharModalEditarContato() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | fecharModalEditarContato() |  | px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition |
| button | Salvar Alterações |  | submit |  |  | px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition |
| button |  |  | button | fecharModalFotoContato() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | fecharModalFotoContato() |  | px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition |
| button | Salvar Foto |  | submit |  |  | px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition |
| button |  |  | button | fecharModalBilling() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | fecharModalBilling() |  | px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition |
| button | Salvar |  | submit |  |  | px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition |
| button |  |  | button | fecharModalBriefing() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | fecharModalBriefing() |  | px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition |
| button | Salvar Rascunho |  | button | saveDraftBriefing() |  | px-6 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition |
| button | Concluir |  | button | createAndSendBriefing() |  | px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition |
| button |  |  | button | fecharModalContracts() |  | text-gray-400 hover:text-gray-600 |
| button | Adicionar |  | submit |  |  | px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition |
| button |  |  | button | fecharModalProposals() |  | text-gray-400 hover:text-gray-600 |
| button | Adicionar |  | submit |  |  | px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition |
| button | Gerar Documento |  | button | generateClientDocument() |  | w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm |
| button | Cancelar |  | button | closeClientDocModal() |  | mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm |
| button |  |  | button | closeEditProjectModal() |  | text-gray-400 hover:text-gray-600 |
| button | Reativar Conta |  | button | whmUnsuspendProject(${projectId}) |  | flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-medium |
| button | Suspender Conta |  | button | whmSuspendProject(${projectId}) |  | flex-1 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-medium |
| button | Atualizar Plano e Assinatura Asaas |  | button | changeProjectPlan(${projectId}) |  | w-full px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition font-medium |
| button | Abrir Projeto |  | button | goToProjectTab(${projectId}, 'overview') |  | flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition |
| button |  |  | button | showEditProjectModal(${project.id}) |  | text-blue-600 hover:text-blue-700 mr-2 |
| button |  |  | button | deleteProject(${project.id}, ${safeProjectName}) |  | text-red-600 hover:text-red-700 |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input |  | action | hidden |  | update_client |
| input |  | logo | file |  |  |
| input |  | name | text |  |  |
| input |  | email | email |  |  |
| input | cpf_cnpj | cpf_cnpj | text |  |  |
| input | phone | phone | text |  |  |
| input | mobile_phone | mobile_phone | text |  |  |
| input |  | whm_account_ref | text |  |  |
| input | postal_code | postal_code | text |  |  |
| input | address | address | text |  |  |
| input | address_number | address_number | text |  |  |
| input | complement | complement | text |  |  |
| input | neighborhood | neighborhood | text |  |  |
| input | city | city | text |  |  |
| select | state | state |  |  |  |
| input |  | name | text |  |  |
| select |  | lifecycle_status |  |  |  |
| input |  | start_date | date |  |  |
| input |  | due_date | date |  |  |
| textarea |  | description |  |  |  |
| input |  | domain | text | ex: meusite.com.br |  |
| input |  | main_url | url | https://site.com.br |  |
| input |  | repository_url | url | https://github.com/... |  |
| select |  | maintenance_plan_type |  |  |  |
| select |  | sla_priority |  |  |  |
| input | projectMembersSearch |  | text | Buscar usuario... |  |
| select | projectMembers | members |  |  |  |
| input |  | whm_account_ref | text | ex: cliente123 |  |
| select | projectWhmServer | whm_server_id |  |  |  |
| select | projectWhmPlan | whm_plan |  |  |  |
| select | projectBillingMode | billing_mode |  |  |  |
| select | projectPlanId | plan_id |  |  |  |
| input | projectManualAmount | manual_amount | number |  |  |
| select | projectBillingCycle | billing_cycle |  |  |  |
| input | projectNextBillingDate | next_billing_date | date |  |  |
| input | projectGraceDays | grace_period_days | number |  |  |
| input | projectBillingActive |  | checkbox |  |  |
| input | alterProjectId | project_id | hidden |  |  |
| select | alterPlanId | plan_id |  |  |  |
| input |  | avatar | file |  |  |
| input |  | name | text |  |  |
| input |  | email | email |  |  |
| input | sub_user_phone | phone | text |  |  |
| input | sub_user_mobile | mobile_phone | text |  |  |
| select |  | role |  |  |  |
| input | editContactId |  | hidden |  |  |
| input | editContactName |  | text |  |  |
| input | editContactEmail |  | email |  |  |
| input | editContactPhone |  | text |  |  |
| input | editContactMobile |  | text |  |  |
| input | editContactRole |  | text |  |  |
| input | fotoContatoId | id | hidden |  |  |
| input |  | avatar | file |  |  |
| input | billingProjectId | project_id | hidden |  |  |
| select | billingMode | mode |  |  |  |
| select | billingPlanId | plan_id |  |  |  |
| input | billingManualAmount | manual_amount | number |  |  |
| select | billingCycle | billing_cycle |  |  |  |
| input | billingNextDate | next_billing_date | date |  |  |
| input | billingGraceDays | grace_period_days | number |  | 0 |
| input | billingIsActive |  | checkbox |  |  |
| select | briefingTemplateSelect |  |  |  |  |
| input | contractProjectId | project_id | hidden |  |  |
| input |  | title | text |  |  |
| select |  | status |  |  |  |
| input |  | file | file |  |  |
| input |  | start_date | date |  |  |
| input |  | end_date | date |  |  |
| input | proposalProjectId | project_id | hidden |  |  |
| input |  | title | text |  |  |
| select |  | status |  |  |  |
| input |  | amount | number |  |  |
| input |  | valid_until | date |  |  |
| input |  | file | file |  |  |
| textarea |  | content_html |  |  |  |
| input | clientDocType | type | hidden |  |  |
| input |  | client_id | hidden |  |  |
| select | clientDocProjectId | project_id |  |  |  |
| select | clientDocTemplateId | template_id |  |  |  |
| input |  | title | text | Ex: Contrato Site Institucional |  |
| input |  | amount | number |  |  |
| input |  | valid_until | date |  |  |
| select | editProjectNewPlan |  |  |  |  |
| input |  | action | hidden |  | reset_password |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


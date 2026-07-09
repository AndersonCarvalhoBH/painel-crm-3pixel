# Admin - Secao relatorios

**Secao:** section-relatorios (dentro de admin.php)

## Botoes / acoes (extraido do HTML da secao)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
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

## Inputs (extraido do HTML da secao)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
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

## KPIs (TODO)

- Para documentar KPI por KPI, mapear os cards/valores exibidos nesta secao e quais consultas/APIs os alimentam.


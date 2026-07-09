# Admin - Secao projetos

**Secao:** section-projetos (dentro de admin.php)

## Botoes / acoes (extraido do HTML da secao)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Atualizar |  | button | loadProjectsAdmin() |  | px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium |
| button | Filtrar |  | button | applyProjectsAdminFilters() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium w-full |
| button | Limpar |  | button | resetProjectsAdminFilters() |  | px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm font-medium w-full |

## Inputs (extraido do HTML da secao)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input | projectsAdminSearch |  | text | Nome do projeto, cliente ou domínio |  |
| select | projectsAdminStatus |  |  |  |  |

## KPIs (TODO)

- Para documentar KPI por KPI, mapear os cards/valores exibidos nesta secao e quais consultas/APIs os alimentam.


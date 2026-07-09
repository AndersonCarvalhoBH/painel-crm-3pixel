# Admin - Secao tarefas

**Secao:** section-tarefas (dentro de admin.php)

## Botoes / acoes (extraido do HTML da secao)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Lista | btnListView | button | switchTaskView('list') |  | px-3 py-1.5 rounded-md text-sm font-medium bg-white text-gray-900 shadow-sm |
| button | Kanban | btnKanbanView | button | switchTaskView('kanban') |  | px-3 py-1.5 rounded-md text-sm font-medium text-gray-600 hover:text-gray-900 |
| button | Nova Tarefa |  | button | openNewTaskModal() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |
| button | Nova Tarefa |  | button | openNewTaskModal() |  | w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium |

## Inputs (extraido do HTML da secao)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| select | filterStatus |  |  |  |  |
| select | filterPriority |  |  |  |  |
| input | searchTasks |  | text | Título da tarefa... |  |

## KPIs (TODO)

- Para documentar KPI por KPI, mapear os cards/valores exibidos nesta secao e quais consultas/APIs os alimentam.


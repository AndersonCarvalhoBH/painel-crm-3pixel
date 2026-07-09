# Admin - Secao backup

**Secao:** section-backup (dentro de admin.php)

## Botoes / acoes (extraido do HTML da secao)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button |  |  | button | closeDepartmentModal() |  | text-gray-500 hover:text-gray-700 |
| button | Cancelar |  | button | closeDepartmentModal() |  | mr-2 px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 |
| button | Salvar |  | submit |  |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium |
| button |  |  | button | editDepartment(${d.id}, '${d.name}', '${d.email}', '${d.phone\\|\\|''}') |  | text-blue-600 hover:text-blue-800 mr-3 |
| button |  |  | button | deleteDepartment(${d.id}) |  | text-red-600 hover:text-red-800 |

## Inputs (extraido do HTML da secao)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input | deptId |  | hidden |  |  |
| input | deptName |  | text |  |  |
| input | deptEmail |  | email |  |  |
| input | deptPhone |  | text |  |  |

## KPIs (TODO)

- Para documentar KPI por KPI, mapear os cards/valores exibidos nesta secao e quais consultas/APIs os alimentam.


# Admin - Secao clientes

**Secao:** section-clientes (dentro de admin.php)

## Botoes / acoes (extraido do HTML da secao)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Sincronizar Asaas |  | button | sincronizarAsaas() |  | px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition text-sm font-medium |
| button | Novo Cliente |  | button | showModalNovoCliente() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Limpar filtro |  | button | limparFiltro() |  | text-sm text-blue-600 hover:text-blue-800 font-medium |
| button | Filtrar |  | button | applyClientFilters() |  | px-4 py-2 bg-blue-600 text-white rounded-lg text-sm |
| button | Limpar |  | button | resetClientFilters() |  | px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm |
| button | , )" class="text-green-600 hover:text-green-700 mr-2" title="Criar usuário"> |  | button |  |  |  |
| button |  |  | button |  |  | text-gray-400 mr-2 |
| button | , )" class="text-red-600 hover:text-red-700" title="Excluir cliente"> |  | button |  |  |  |

## Inputs (extraido do HTML da secao)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input | clientSearch |  | text | Nome, email ou CPF/CNPJ |  |
| select | clientStatusFilter |  |  |  |  |
| select | clientOriginFilter |  |  |  |  |

## KPIs (TODO)

- Para documentar KPI por KPI, mapear os cards/valores exibidos nesta secao e quais consultas/APIs os alimentam.


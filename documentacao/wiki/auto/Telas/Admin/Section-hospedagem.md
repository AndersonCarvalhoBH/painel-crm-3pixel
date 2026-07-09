# Admin - Secao hospedagem

**Secao:** section-hospedagem (dentro de admin.php)

## Botoes / acoes (extraido do HTML da secao)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Criar Hospedagem |  | button | openCreateHostingModal() |  | px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm font-medium |
| button | Importar do WHM |  | button | importHospedagem() |  | px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium |
| button | Atualizar |  | button | loadHospedagem() |  | px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium |
| button | Filtrar |  | button | loadHospedagem() |  | px-4 py-2 bg-gray-900 text-white rounded-lg hover:bg-black transition text-sm font-medium |
| button |  |  | button | closeCreateHostingModal() |  | text-gray-400 hover:text-gray-600 |
| button | Cancelar |  | button | closeCreateHostingModal() |  | px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm font-medium |
| button | Criar Conta |  | button | submitCreateHosting() |  | px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium |

## Inputs (extraido do HTML da secao)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input | hostingSearch |  | text | Buscar por usuario, dominio ou email |  |
| select | hostingStatus |  |  |  |  |
| select | hostingClientId |  |  |  |  |
| input | hostingUsername |  | text | usuario123 |  |
| input | hostingDomain |  | text | exemplo.com.br |  |
| input | hostingPassword |  | text | Gerada automaticamente se vazio |  |
| select | hostingPlan |  |  |  |  |
| input | hostingEmail |  | email | contato@exemplo.com.br |  |

## KPIs (TODO)

- Para documentar KPI por KPI, mapear os cards/valores exibidos nesta secao e quais consultas/APIs os alimentam.


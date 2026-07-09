# Admin - Secao usuarios

**Secao:** section-usuarios (dentro de admin.php)

## Botoes / acoes (extraido do HTML da secao)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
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

## Inputs (extraido do HTML da secao)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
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

## KPIs (TODO)

- Para documentar KPI por KPI, mapear os cards/valores exibidos nesta secao e quais consultas/APIs os alimentam.


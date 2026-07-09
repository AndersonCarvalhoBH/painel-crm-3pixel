# clientes.php

**Arquivo:** clientes.php

## Documentacao manual (curada)

- Leia tambem: `documentacao/wiki/manual/Telas/clientes.php.md`

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_client_users.php

**Outros endpoints (*.php)**

- sync_asaas.php

## Tabelas (heuristica via SQL no arquivo)

- clients

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Sincronizar com Asaas |  | button | sincronizarAsaas() |  | bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition |
| button | Novo Cliente |  | button | document.getElementById('modalNovoCliente').classList.remove('hidden') |  | bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-3 rounded-lg hover:from-blue-600 hover:to-purple-700 transition font-semibold |
| button | Buscar |  | submit |  |  | bg-blue-500 text-white px-6 py-3 rounded-lg hover:bg-blue-600 transition |
| button | , ' ', ' ')" class="text-purple-600 hover:text-purple-800 mr-3" title="Criar usuário de acesso"> |  | button |  |  |  |
| button |  |  | button | document.getElementById('modalNovoCliente').classList.add('hidden') |  | text-gray-500 hover:text-gray-700 |
| button | Criar Cliente |  | submit |  |  | flex-1 bg-gradient-to-r from-blue-500 to-purple-600 text-white font-semibold py-3 rounded-lg hover:from-blue-600 hover:to-purple-700 transition |
| button | Cancelar |  | button | document.getElementById('modalNovoCliente').classList.add('hidden') |  | flex-1 bg-gray-200 text-gray-700 font-semibold py-3 rounded-lg hover:bg-gray-300 transition |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input |  | search | text |  |  |
| input |  | action | hidden |  | create |
| input |  | name | text |  |  |
| input |  | email | email |  |  |
| input |  | cpf_cnpj | text |  |  |
| input |  | phone | text |  |  |
| input |  | mobile_phone | text |  |  |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


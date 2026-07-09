# cobrancas.php

**Arquivo:** cobrancas.php

## Tabelas (heuristica via SQL no arquivo)

- clients

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Nova Cobrança |  | button | document.getElementById('modalNovaCobranca').classList.remove('hidden') |  | bg-gradient-to-r from-green-500 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-green-600 hover:to-blue-700 transition font-semibold |
| button |  |  | button | document.getElementById('modalNovaCobranca').classList.add('hidden') |  | text-gray-500 hover:text-gray-700 |
| button | Criar Cobrança |  | submit |  |  | flex-1 bg-gradient-to-r from-green-500 to-blue-600 text-white font-semibold py-3 rounded-lg hover:from-green-600 hover:to-blue-700 transition |
| button | Cancelar |  | button | document.getElementById('modalNovaCobranca').classList.add('hidden') |  | flex-1 bg-gray-200 text-gray-700 font-semibold py-3 rounded-lg hover:bg-gray-300 transition |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input |  | action | hidden |  | create_charge |
| input |  | description | text | Ex: Mensalidade Janeiro/2026 |  |
| input |  | value | number | 0.00 |  |
| input |  | due_date | date |  |  |
| select |  | billing_type |  |  |  |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


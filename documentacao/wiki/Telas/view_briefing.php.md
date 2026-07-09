# view_briefing.php

**Arquivo:** view_briefing.php

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_briefing.php

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | OK |  | button | window.location.reload() |  | bg-blue-600 text-white px-6 py-2 rounded-lg w-full font-medium hover:bg-blue-700 |
| button | Baixar PDF |  | button | exportPDF() |  | bg-purple-600 hover:bg-purple-700 text-white px-8 py-3 rounded-xl shadow-lg flex items-center text-lg font-medium transition transform hover:-translate-y-1 |
| button | Salvar Rascunho |  | button | submitForm(false) |  | bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-3 rounded-xl font-medium transition |
| button | Finalizar Briefing |  | button | submitForm(true) |  | bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-xl shadow-lg flex items-center text-lg font-medium transition transform hover:-translate-y-1 |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| textarea |  | ${field.id} |  | ${field.placeholder \\|\\| ''} |  |
| select |  | ${field.id} |  |  |  |
| input |  | ${field.id}[] | checkbox |  | ${opt} |
| input |  | ${field.id} | text | ${field.placeholder \\|\\| ''} | ${value} |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


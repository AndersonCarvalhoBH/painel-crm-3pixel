# view_document.php

**Arquivo:** view_document.php

## Acesso / roles

- ACCEPTED
- SIGNED

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_public_document.php

## Tabelas (heuristica via SQL no arquivo)

- clients
- project_contracts
- project_proposals
- projects

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Aceitar Documento |  | button | acceptDocument() |  | w-full py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg shadow-lg font-semibold transition transform hover:-translate-y-0.5 flex justify-center items-center gap-2 |
| button | Recusar |  | button | rejectDocument() |  | w-full py-2 bg-white border border-red-200 text-red-600 hover:bg-red-50 rounded-lg font-medium transition flex justify-center items-center gap-2 |
| button | Baixar PDF |  | button | downloadPDF() |  | w-full py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg font-medium transition flex justify-center items-center gap-2 mt-4 |

## Inputs (extraido do HTML)

_(nenhum)_

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


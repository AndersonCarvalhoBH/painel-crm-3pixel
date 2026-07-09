# login.php

**Arquivo:** login.php

## Tabelas (heuristica via SQL no arquivo)

- app_settings
- users

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button |  |  | button | togglePassword() |  | absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition |
| button | Entrar no Sistema |  | submit |  |  | w-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-semibold py-3 rounded-lg hover:from-blue-700 hover:to-indigo-700 transition duration-200 shadow-lg hover:shadow-xl |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input | recaptcha_token | recaptcha_token | hidden |  |  |
| input | email | email | email | seu@email.com |  |
| input | password | password | password | •••••••• |  |
| input |  | remember | checkbox |  |  |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


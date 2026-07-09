# reset_password.php

**Arquivo:** reset_password.php

## Tabelas (heuristica via SQL no arquivo)

- users

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button |  |  | button | togglePassword('password', 'toggleIcon1') |  | absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 |
| button |  |  | button | togglePassword('confirm_password', 'toggleIcon2') |  | absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 |
| button | Redefinir Senha |  | submit |  |  | w-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-semibold py-3 rounded-lg hover:from-blue-700 hover:to-indigo-700 transition duration-200 shadow-lg hover:shadow-xl |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input | recaptcha_token | recaptcha_token | hidden |  |  |
| input | password | password | password | Mínimo 6 caracteres |  |
| input | confirm_password | confirm_password | password | Digite a senha novamente |  |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


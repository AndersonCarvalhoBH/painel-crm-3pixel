# index.php

**Arquivo:** checkout\index.php

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_coupons.php

## Tabelas (heuristica via SQL no arquivo)

- app_settings
- plans

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Aplicar | applyCouponBtn | button | applyCoupon() |  | px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 text-sm font-medium whitespace-nowrap |
| button | Finalizar Compra - R$ |  | submit |  |  | w-full bg-blue-600 text-white py-4 rounded-lg font-semibold text-lg hover:bg-blue-700 transition flex items-center justify-center |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input | couponCode |  | text | Digite o código |  |
| input | appliedCouponId | coupon_id | hidden |  |  |
| input | appliedDiscountAmount | discount_amount | hidden |  |  |
| input |  | plan_id | hidden |  |  |
| input |  | checkout_token | hidden |  |  |
| input |  | name | text | João Silva |  |
| input |  | email | email | joao@email.com |  |
| input |  | phone | tel | (11) 99999-9999 |  |
| input |  | cpf_cnpj | text | 000.000.000-00 |  |
| input | cep | cep | text | 00000-000 |  |
| input | street | street | text | Rua Exemplo |  |
| input |  | number | text | 123 |  |
| input |  | complement | text | Apto 45 |  |
| input | neighborhood | neighborhood | text | Centro |  |
| input | city | city | text | São Paulo |  |
| select | state | state |  |  |  |
| input | password | password | password | Mínimo 8 caracteres |  |
| input | password_confirm | password_confirm | password | Digite novamente |  |
| input |  | payment_method | radio |  | pix |
| input |  | payment_method | radio |  | credit_card |
| input |  | payment_method | radio |  | boleto |
| input |  | terms | checkbox |  |  |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


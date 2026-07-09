# checkout.php

**Arquivo:** checkout.php

## Chamadas (frontend -> backend)

**API (api_*.php)**

- api_coupons.php

**Outros endpoints (*.php)**

- checkout_process.php

## Tabelas (heuristica via SQL no arquivo)

- app_settings
- plans

## Botoes / acoes (extraido do HTML)

| tag | text | id | type | onclick | href | class |
| --- | --- | --- | --- | --- | --- | --- |
| button | Aplicar | applyCouponBtn | button | applyCoupon() |  | px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 text-sm font-medium whitespace-nowrap |
| button | Finalizar Compra Segura | submitBtn | submit |  |  | w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-4 rounded-lg font-bold text-lg hover:from-purple-700 hover:to-indigo-700 transition shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 duration-200 |

## Inputs (extraido do HTML)

| tag | id | name | type | placeholder | value |
| --- | --- | --- | --- | --- | --- |
| input | couponCode |  | text | Digite o código |  |
| input | appliedCouponId | coupon_id | hidden |  |  |
| input | appliedDiscountAmount | discount_amount | hidden |  |  |
| input |  | plan_id | hidden |  |  |
| input |  | person_type | radio |  | individual |
| input |  | person_type | radio |  | company |
| input |  | name | text | Seu nome completo |  |
| input |  | email | email | seu@email.com |  |
| input | documentInput | document | text | 000.000.000-00 |  |
| input | phoneInput | phone | tel | (00) 00000-0000 |  |
| input | postalCodeInput | postal_code | text | 00000-000 |  |
| input |  | city | text | Sua cidade |  |
| input |  | address | text | Rua, número |  |
| select |  | state |  |  |  |
| input |  | payment_method | radio |  | boleto |
| input |  | payment_method | radio |  | pix |
| input |  | payment_method | radio |  | credit_card |
| input |  | terms | checkbox |  |  |

## Notas

- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.


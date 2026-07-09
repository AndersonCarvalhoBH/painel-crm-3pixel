# Admin - Cupons

**Secao:** `#section-cupons` (no `admin.php`)

## Objetivo

Gerenciar cupons de desconto usados no checkout/cobrancas.

## Acesso e Permissao

- Requer sessao `role=admin`.
- (No menu, "Cupons" aparece junto de Planos; validar se ha permissao dedicada.)

## Endpoints Relacionados

- `api_coupons.php`

## TODO (detalhamento completo)

- Documentar tipos de cupom (percentual/fixo), validade, limite de uso e regras de aplicacao.
- Mapear integracao com checkout (arquivos em `checkout/` e scripts `coupon_functions.js`).


# Admin - Hospedagem

**Secao:** `#section-hospedagem` (no `admin.php`)

## Objetivo

Gerenciar contas de hospedagem/servidores e integracao com WHM/cPanel:

- listar contas
- importar/criar conta
- ver limites (cPanel)
- deletar/gerenciar

## Acesso e Permissao

- Requer sessao `role=admin`.
- Item de menu controlado por `userHasPermission('hospedagem')`.

## Fluxo de Carregamento

Ao abrir a secao via `loadSection('hospedagem')`, o `admin.php` chama:

- `loadHospedagem()`
- `loadCpanelLimits()`

## Endpoints Relacionados (observados no admin)

- `api_hosting.php`
- `api_whm.php`
- `save_whm.php` / `test_whm_connection.php`

## TODO (detalhamento completo)

- Documentar campos de criacao de conta (server, pacote, usuario, dominio).
- Documentar quais acoes chamam WHM e quais sao apenas CRUD no banco.


# Admin - Financeiro

**Secao:** `#section-financeiro` (carregada via `load_section_financeiro.php`, include no `admin.php`)

## Objetivo

Painel financeiro com integracao Asaas:

- consultar cobrancas/pagamentos
- visualizar totals e listas
- filtros por data/status

## Acesso e Permissao

- Requer sessao `role=admin`.
- Item de menu controlado por `userHasPermission('financeiro')`.

## Endpoints Relacionados

- `api_financeiro.php`
- `api_charges.php` (cobrancas avulsas / assinaturas, dependendo da implementacao)

## TODO (detalhamento completo)

- Documentar KPIs exibidos no financeiro e como sao calculados.
- Documentar filtros/colunas e exportacoes (se houver).


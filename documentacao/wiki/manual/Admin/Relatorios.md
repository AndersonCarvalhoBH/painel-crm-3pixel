# Admin - Relatorios

**Secao:** `#section-relatorios` (no `admin.php`)

## Objetivo

Gerar relatorios (com filtros por data) e exportar.

## Acesso e Permissao

- Requer sessao `role=admin`.
- No menu, "Relatorios" aparece sem `userHasPermission('relatorios')` explicito (validar no `admin.php`).

## Componentes Principais (observados)

- Filtros:
  - `#relatorioDataInicio`
  - `#relatorioDataFim`
  - `#relatorioPeriodo` (atalhos de periodo)

## Endpoint Relacionado

- `api_relatorios.php`

## TODO (detalhamento completo)

- Listar os tipos de relatorio suportados e quais tabelas eles consultam.
- Mapear botoes de exportacao (PDF/Excel) e formato dos arquivos.


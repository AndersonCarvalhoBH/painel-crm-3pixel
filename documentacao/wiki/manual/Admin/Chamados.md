# Admin - Chamados (Suporte)

**Secao:** `#section-chamados` (no `admin.php`)

## Objetivo

Gestao de tickets/chamados de suporte:

- listar chamados
- abrir novo chamado (admin)
- responder
- alterar status/prioridade
- converter para tarefa (se suportado)

## Acesso e Permissao

- Requer sessao `role=admin`.
- Item de menu controlado por `userHasPermission('chamados')`.

## Fluxo de Carregamento

Ao abrir `loadSection('chamados')`, o `admin.php` chama:

- `setTicketView('list')`
- `loadTickets()`

## Endpoints Relacionados

- `api_support.php`
- `api_tickets.php` (se existir modulo paralelo)

## TODO (detalhamento completo)

- Documentar telas internas: lista, detalhe, replies, anexos.
- Documentar SLA e regras de notificacao (se existir).


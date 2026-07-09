# Admin - Planos

**Secao:** `#section-planos` (no `admin.php`)

## Objetivo

Gerenciar planos/assinaturas do sistema:

- CRUD de planos
- metricas (MRR, assinaturas, distribuicao)
- vinculos plano -> projetos/clientes

## Acesso e Permissao

- Requer sessao `role=admin`.
- Item de menu controlado por `userHasPermission('planos')`.

## Endpoints Relacionados

- `api_planos.php`
  - `action=list`
  - `action=get`
  - `action=create`
  - `action=update`
  - `action=toggle_status`
  - `action=delete`
  - `action=metrics`
  - `action=list_subscriptions`
  - `action=list_plan_projects`

## TODO (detalhamento completo)

- Documentar cada campo do plano (ciclo, preco, status, descricao).
- Documentar como "assinaturas" sao definidas (tabela `subscriptions` vs `clients.plan_id`).


# Admin - Tarefas

**Secao:** `#section-tarefas` (no `admin.php`)

## Objetivo

Gerenciar tarefas de projetos (kanban/lista), incluindo:

- criar tarefa
- atribuir responsavel
- mudar status
- acompanhar prazos e atrasos
- (possivel) controle de tempo (`api_task_timer.php`)

## Acesso e Permissao

- Requer sessao `role=admin`.
- Item de menu controlado por `userHasPermission('tarefas')`.

## Endpoints Relacionados (observados no admin)

- `api_tasks.php`
- `api_task_timer.php`
- `api_users.php?action=list` (para carregar usuarios/assignees)
- `api_projects.php?action=list` (para selecionar projeto/cliente)

## TODO (detalhamento completo)

- Documentar colunas do kanban, status suportados, prioridades e regras de ordenacao.
- Mapear todos os botoes/modais (criar, editar, concluir, mover, anexos, comentarios).


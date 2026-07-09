# Admin - Projetos

**Secao:** `#section-projetos` (no `admin.php`)

## Objetivo

Visao administrativa de todos os projetos, com estatisticas e tabela para abrir cada projeto no painel detalhado.

## Acesso e Permissao

- Requer sessao `role=admin`.
- Item de menu aparece no grupo de Clientes/Projetos (sem um `userHasPermission('projetos')` explicito no menu; validar no `admin.php`).

## Componentes Principais

- Botao **Atualizar**: `loadProjectsAdmin()`
- Cards de estatisticas:
  - `#projectsAdminStatTotal`
  - `#projectsAdminStatActive`
  - `#projectsAdminStatSuspended`
- Tabela:
  - corpo: `#projectsAdminTableBody`

## Fluxo de Dados

- Frontend chama `loadProjectsAdmin()` (JS dentro do `admin.php`)
- Backend: `api_projects_admin.php?action=list`
  - Retorna lista de projetos com dados de cliente e plano (JOIN em `clients` e `plans`)
  - Observacao: este endpoint parece ser uma "API simplificada para teste (ADMIN)" e hoje implementa apenas `action=list`.

## Navegacao

- O dashboard (Admin) tambem linka para projetos via `project_admin.php?project_id=<id>&tab=overview`.

## TODO (detalhamento completo)

- Documentar todas as colunas, filtros e acoes da tabela de projetos.
- Mapear quais campos sao exibidos, e como os status sao calculados no frontend.


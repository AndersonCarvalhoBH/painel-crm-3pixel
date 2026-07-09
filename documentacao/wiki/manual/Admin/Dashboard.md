# Admin - Dashboard

**Arquivo principal:** `admin.php` (secao `#section-dashboard`)

O conteudo do Dashboard eh carregado via `load_section_dashboard.php` (include no `admin.php`).

## Objetivo

Painel executivo (command center) do Admin, com:

- KPIs financeiros (Asaas) e de operacao (clientes, tarefas, projetos, suporte)
- 3 colunas de acompanhamento (projetos, tarefas, chamados)
- Calendario executivo (faturas + tarefas + chamados)
- Grafico financeiro (30 dias)
- Kanban resumido de tarefas
- Timeline de atividades recentes
- Acoes rapidas para navegar para secoes-chave

## Acesso e Permissao

- Requer sessao `role=admin` (no topo de `admin.php` e nas APIs).
- O item de menu do Dashboard eh controlado por `userHasPermission('dashboard')` (`config/permissions.php`).

## Fontes de Dados (backend)

O dashboard faz chamadas AJAX/`fetch()` para:

- `api_dashboard.php`
  - retorna `financeiro`, `clientes`, `tarefas`, `projetos`, `suporte`, listas para as 3 colunas e `atividades` (timeline), alem de `grafico_financeiro`.
- `api_calendar.php?month=<1-12>&year=<YYYY>`
  - retorna `eventos_por_dia` e `stats` para montar o calendario.
- `api_notifications.php?action=list` (componente de notificacoes do header)

## Atualizacao / Refresh

- O dashboard chama `loadDashboardData()` na inicializacao.
- Ele faz auto-refresh a cada 60s: `setInterval(loadDashboardData, 60000)`.
- Existe o botao **Atualizar** no header que tambem chama `loadDashboardData()`.

## KPIs (o que aparece e de onde vem)

KPIs principais (cards no topo, atualizados pela funcao `updateDashboard()`):

- **Recebido Hoje** (`#kpi-recebido-hoje`)
  - Origem: `api_dashboard.php` -> `data.financeiro.recebido_hoje`
  - Regra: soma de pagamentos do Asaas com `paymentDate=hoje` e `status in (RECEIVED, CONFIRMED)`.
- **MRR Mensal** (`#kpi-mrr`) + texto de apoio (`#kpi-clientes-ativos`)
  - Origem: `api_dashboard.php` -> `data.clientes.mrr` e `data.clientes.ativos`
  - Regra (por codigo): tenta somar `SUM(plans.price)` dos `clients` ativos via `clients.plan_id`.
  - Fallbacks: se MRR = 0, tenta calcular via `projects.maintenance_plan` (valores fixos); se falhar, estima `clientes_ativos * 29.90`.
- **Tarefas (Mes)** (`#kpi-tarefas-concluidas`) e **em progresso** (`#kpi-tarefas-progresso`)
  - Origem: `api_dashboard.php` -> `data.tarefas.concluidas_mes` e `data.tarefas.em_progresso`
  - Regra: contagens na tabela `project_tasks` por `status` (e para "concluidas_mes" o codigo usa `MONTH(created_at) = MONTH(CURRENT_DATE)`).
- **Recebido (Mes)** (`#kpi-recebido-mes`)
  - Origem: `api_dashboard.php` -> `data.financeiro.recebido_mes`
  - Regra: soma no Asaas dos pagamentos do mes (data entre `Y-m-01` e `Y-m-t`) com `status in (RECEIVED, CONFIRMED)`.

## 3 Colunas (listas)

Os containers sao preenchidos por:

- **Projetos em Andamento** (`#projetos-list`, contador `#projetos-count`)
  - Origem: `api_dashboard.php` -> `data.projetos_ativos`
  - Query (por codigo): `projects` com `lifecycle_status` nulo ou diferente de `COMPLETED/CANCELED`, ordenado por `updated_at`, limit 10.
  - Click: cada item abre `project_admin.php?project_id=<id>&tab=overview`.
- **Tarefas em Aberto** (`#tarefas-list`, contador `#tarefas-count`)
  - Origem: `api_dashboard.php` -> `data.tarefas_abertas`
  - Query (por codigo): `project_tasks` com status `not_started/in_progress/pending`, ordenado por prioridade e `due_date`.
  - Click: leva para `?section=tarefas`.
- **Chamados em Aberto** (`#chamados-list`, contador `#chamados-count`)
  - Origem: `api_dashboard.php` -> `data.chamados_abertos`
  - Query (por codigo): `support_tickets` status `open/pending/in_progress`, ordenado por prioridade e `created_at`.
  - Click: leva para `?section=chamados`.

## Calendario Executivo

Carrega `api_calendar.php` e monta:

- Grid do mes em `#calendar-grid`
- Resumo do mes em:
  - `#cal-stat-pago` (faturas pagas)
  - `#cal-stat-pendente` (faturas pendentes)
  - `#cal-stat-vencido` (faturas vencidas)
  - `#cal-stat-tarefa` (tarefas no periodo)
  - `#cal-stat-chamado` (chamados no periodo)

Tipos de evento usados no calendario (por codigo):

- `fatura_paga` (verde)
- `fatura_pendente` (amarelo)
- `fatura_vencida` (vermelho)
- `tarefa` (azul)
- `chamado` (roxo)

Click em um dia com eventos abre o modal `#dayDetailModal` e lista os eventos.

## Grafico Financeiro (30 dias)

- Canvas: `#chartFinanceiro`
- Dados: `api_dashboard.php` -> `data.grafico_financeiro` (labels, recebido, a_receber)
- Biblioteca: Chart.js (carregado no `admin.php`)

## Kanban Resumido

IDs:

- `#kanban-pending` (pendentes)
- `#kanban-progress` (em progresso)
- `#kanban-testing` (em teste)
- `#kanban-completed` (concluidas do mes)
- `#kanban-atrasadas-box` (alerta quando `tarefas.atrasadas > 0`)

## Acoes Rapidas (botoes)

No card "Acoes Rapidas", os botoes fazem navegacao via `window.location='?section=<secao>'`:

- `clientes`, `projetos`, `tarefas`, `criar-cobranca`, `email-marketing` (ver observacao abaixo), `relatorios`

Observacao:

- No menu principal, a secao de emails parece estar em `section-emails` (via `section_emails_new.php`) e nao em `email-marketing`.

## Erros / Debug

Onde olhar quando algo nao carrega:

- Console do navegador: mensagens "Erro ao carregar dashboard" ou "Erro ao carregar calendario".
- Network:
  - `api_dashboard.php` deve retornar `{ success: true, data: ... }`
  - `api_calendar.php` deve retornar `{ success: true, data: ... }`
- Dependencia: Chart.js precisa estar carregado (script no `admin.php`).


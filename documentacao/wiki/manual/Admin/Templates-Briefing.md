# Admin - Templates de Briefing

**Secao:** `#section-briefing-templates` (injetada via `section_briefing_templates.php`, incluido no `admin.php`)

## Objetivo

Gerenciar modelos de briefing (perguntas) usados para coletar informacoes dos clientes.

## Acesso e Permissao

- O backend de templates exige perfil interno (ex: `admin`, `atendimento`, `vendedor`).
- Existem duas implementacoes no codigo:
  - **Legacy** via `api_briefing.php?action=list_templates` (usada em `section_briefing_templates.php`)
  - **CRUD novo** via `api_briefing_templates.php` (chamado em outras partes do `admin.php`)

## UI (o que existe na tela)

- Header "Templates de Briefing"
  - Recarregar lista: `loadBriefingTemplates()`
  - Novo Template: `openBriefingEditor()`
  - Importar: placeholder (alert "Em breve")
- Lista: `#briefing-templates-list`
- Modal editor: `#briefing-editor-modal`
  - `#template-title`, `#template-desc`, `#template-json`
  - Salvar: `saveTemplate()`

## Fluxo Atual (Legacy)

- Carregar lista:
  - `fetch('api_briefing.php?action=list_templates')`
- Acoes na lista (botoes por template):
  - `previewTemplate(id)`
  - `generateLink(id, slug)`
  - `editTemplate(id)`
  - `deleteTemplate(id)`

## TODO (detalhamento completo)

- Documentar os campos do JSON do template (tipos suportados, required, opcoes).
- Mapear como o link publico de briefing eh gerado e consumido (`briefing_publico.php`, `api_briefings.php`, `view_briefing.php`).
- Consolidar a documentacao entre `api_briefing.php` e `api_briefing_templates.php` (qual eh a fonte de verdade).


# Admin - Emails (Central de Comunicacao)

**Secao:** `#section-emails` (injetada via `section_emails_new.php`, incluido no `admin.php`)

## Objetivo

Central para gerenciar:

- templates de email
- fila de envio
- automacoes
- layout de email
- configuracao de servidor (SMTP)
- notificacoes (admin)

## Acesso e Permissao

- Requer sessao `role=admin`.
- Item de menu controlado por `userHasPermission('emails')`.

## Observacoes de Implementacao

- O arquivo `section_emails_new.php` injeta templates via PHP em `window.initialTemplates` (busca em `email_templates`).
- A UI tem abas internas (overview, notifications, templates, automations, layout, queue, smtp).

## Endpoints Relacionados (provaveis, confirmar no JS)

- `api_emails.php`
- `api_notifications.php`
- `api_comms.php`
- `save_smtp.php` / `test_smtp.php`

## TODO (detalhamento completo)

- Mapear botoes/acoes por aba e seus endpoints:
  - criar/editar template
  - disparar email de teste
  - logs de email
  - automacoes (eventos e delays)
  - fila (reprocessar, marcar falha, etc)


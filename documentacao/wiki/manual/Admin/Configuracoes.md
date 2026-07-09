# Admin - Configuracoes

**Secao:** `#section-configuracoes` (injetada via `section_settings_new.php`, incluido no `admin.php`)

## Objetivo

Central de configuracoes do sistema (V2), incluindo (tipico):

- dados da empresa (nome/logo)
- integracoes (Asaas, WHM/cPanel)
- SMTP / email
- reCAPTCHA
- permissoes/roles (parte pode estar em Usuarios)
- parametros de cobranca (ex: grace days)
- logs/monitoramento (parte pode estar em outra secao)

## Acesso e Permissao

- Requer sessao `role=admin`.
- Item de menu controlado por `userHasPermission('configuracoes')`.

## Endpoints Relacionados

- `api_settings.php`
- `save_recaptcha.php`
- `save_whm.php`
- `save_smtp.php`
- `save_billing_settings.php`
- `test_asaas_connection.php`
- `test_whm_connection.php`
- `test_smtp.php`

## TODO (detalhamento completo)

- Mapear todas as abas internas e formularios, campo por campo, com origem/destino (env vs banco).
- Documentar como essas configuracoes impactam os modulos (financeiro, hospedagem, emails, login).


# Admin - Usuarios

**Secao:** `#section-usuarios` (no `admin.php`)

## Objetivo

Gestao de usuarios internos (e alguns fluxos de clientes), incluindo:

- listar usuarios
- ativar/desativar
- reset de senha
- avatar/upload
- tipos/perfis (`user_types`) e permissoes (JSON)

## Acesso e Permissao

- Requer sessao `role=admin`.
- Item de menu controlado por `userHasPermission('usuarios')`.

## Endpoints Relacionados (observados no admin)

- `api_users.php`
  - `action=list`
  - `action=toggle_status`
  - `action=reset_password`
  - `action=delete`
  - `action=list_types`
  - `action=save_type`
  - `action=delete_type`
  - `action=upload_avatar`

## TODO (detalhamento completo)

- Documentar cada permissao (slug) e quais secoes/botoes ela libera.
- Documentar "Tipos de Usuario" (UI, campos, regras e impacto no menu).


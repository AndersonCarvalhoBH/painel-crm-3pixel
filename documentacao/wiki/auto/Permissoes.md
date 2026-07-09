# Permissoes

**Arquivo:** config/permissions.php

Regras principais observadas no codigo:

- userHasPermission(permission) retorna false se nao houver sessao, se nao houver user_id, ou se role != admin.
- Usuarios admin com user_type vazio ou slug=admin tem acesso total (bypass).
- Caso contrario, permissoes vem de user_types.permissions_json (array de slugs) e sao validadas por in_array.

Permissoes encontradas no menu do admin.php:

_(nenhuma encontrada)_


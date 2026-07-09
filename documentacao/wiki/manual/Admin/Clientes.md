# Admin - Clientes

**Secao:** `#section-clientes` (no `admin.php`)

## Objetivo

Tela de gerenciamento de clientes (CRM):

- listar clientes
- filtrar (busca, status, origem)
- abrir ficha do cliente
- criar cliente manualmente
- sincronizar/importar clientes do Asaas
- criar usuario de acesso para o cliente
- excluir cliente

## Acesso e Permissao

- Requer sessao `role=admin`.
- Item de menu controlado por `userHasPermission('clientes')`.

## Estrutura Visual (principais componentes)

- Header: "Gerenciar Clientes"
  - Botao **Sincronizar Asaas**
  - Botao **Novo Cliente**
- Cards de contagem:
  - **CLIENTES ATIVOS**: usa `$activeClients` (calculado no topo do `admin.php`)
  - **CLIENTES INATIVOS**: usa `$inactiveClients` (calculado no topo do `admin.php`)
- Barra de "Filtro ativo" (`#filtroStatus`, `#filtroAtual`)
- Filtros:
  - input `#clientSearch` (oninput -> `applyClientFilters()`)
  - select `#clientStatusFilter` (onchange -> `applyClientFilters()`)
  - select `#clientOriginFilter` (onchange -> `applyClientFilters()`)
  - botoes: **Filtrar** e **Limpar**
- Tabela de clientes:
  - cada linha tem `.client-row` com `data-status` e `data-origin`
  - coluna "Cliente" tem link para `ficha_cliente.php?id=<id>`
  - coluna "Acoes" tem icons (ver abaixo)

## Botoes / Acoes (mapeamento)

### Sincronizar Asaas

- UI: botao "Sincronizar Asaas"
- Handler: `sincronizarAsaas()`
- Endpoint: `sync_asaas.php` (POST)
- Efeito: sincroniza clientes vindos do Asaas e recarrega a secao `clientes`.

### Novo Cliente (modal)

- UI: botao "Novo Cliente"
- Handler: `showModalNovoCliente()`
- Efeito: abre `#modalNovoCliente` e aplica mascaras (CPF/CNPJ, telefone, CEP).
- Criacao (submit):
  - Endpoint: `api_clientes.php?action=create` (POST JSON)
  - Validacoes observadas na API:
    - campos obrigatorios: `name`, `cpfCnpj`, `email`, `mobilePhone`
    - valida CPF/CNPJ conforme `personType` (FISICA/JURIDICA)
    - bloqueia duplicidade por `cpf_cnpj` e por `email` (em `clients` e em `users`)
    - se houver API key do Asaas, tenta criar customer no Asaas e salvar o id

### Filtragem (client-side)

- Handler: `applyClientFilters()`
- Regra: faz match por texto na linha + filtros de status/origem (`data-status`, `data-origin`).
- Limpar: `resetClientFilters()` e/ou `limparFiltro()`
- Observacao: existe tambem `filtrarClientesPorStatus(status)` que mostra apenas o status escolhido e exibe a barra de filtro.

### Acoes por linha (tabela)

Pelo HTML da tabela (no `admin.php`), existem pelo menos:

- **Ver ficha**: link para `ficha_cliente.php?id=<id>`
- **Criar usuario de acesso** (quando `client.user_id` esta vazio)
  - Handler (versao mais completa): `criarUsuarioCliente(clientId, clientName, clientEmail)`
  - Endpoint: `api_client_users.php?action=create` (POST JSON)
  - Efeito: cria usuario para o cliente e exibe senha default retornada
- **Excluir cliente**
  - Handler: `excluirCliente(clientId, clientName)`
  - Endpoint: `api_clientes.php?action=delete&id=<id>` (DELETE)

Observacao importante:

- No `admin.php` existem funcoes duplicadas com mesmo nome (ex: `excluirCliente(...)` e `criarUsuarioCliente(...)`) em regioes diferentes do arquivo, com comportamentos/assinaturas diferentes. A documentacao acima descreve a versao usada no bloco mais recente (prox. do final do arquivo), mas vale validar qual versao esta sendo chamada na renderizacao atual.

## Endpoints Relacionados

- `api_clientes.php`
  - `action=list`: lista clientes (campos basicos)
  - `action=create`: cria cliente (com validacoes + integracao Asaas se configurada)
  - `action=delete`: exclui cliente
  - `action=create_user`: (existe na API) cria usuario a partir de `client_id` (checar qual fluxo do frontend usa)
- `api_client_users.php?action=create`: cria usuario vinculado a cliente
- `sync_asaas.php`: sincronizacao/importacao

## Proximos Detalhes (para completar 100%)

Para fechar esta secao "botao por botao", falta documentar:

- campos completos do modal "Novo Cliente" (ids, obrigatoriedade e formato)
- regras de mapeamento para Asaas (quais campos vao para customer)
- comportamento exato de `sync_asaas.php` (cria vs atualiza, deduplicacao, limites/paginacao)
- impacto no banco (tabelas/colunas atualizadas na criacao e na sincronizacao)


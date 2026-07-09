# Tela: clientes.php (Admin)

**Arquivo:** `clientes.php`  
**Tipo:** pagina admin (nao SPA)  
**Menu:** normalmente acessada pelo admin (lista/gestao de clientes)

## Objetivo

Gerenciar clientes cadastrados no CRM, com suporte a:

- listar e buscar clientes
- criar cliente manualmente (e opcionalmente criar tambem no Asaas)
- sincronizar/importar clientes do Asaas
- abrir ficha do cliente
- criar usuario de acesso do cliente (login do portal do cliente)
- navegar para cobrancas do cliente

## Acesso / Perfis

- Requer sessao ativa com `$_SESSION['role'] === 'admin'`.
- Se nao houver sessao admin: redireciona para `login.php`.

## Dependencias e Integracoes

### Banco de dados

- Conexao: `config/database.php` (classe `Database`).
- Tabela principal: `clients`.

Campos usados na tela (observado no HTML/queries):

- `id`, `name`, `email`
- `cpf_cnpj`, `phone`, `mobile_phone`
- `status`, `origin`
- `asaas_id` (usado para exibir um trecho do ID)
- `logo_url` (se existir, mostra avatar do cliente)
- `created_at` (ordena por data)

### Asaas

- Le a chave do Asaas em `/.env` via regex `ASAAS_API_KEY=(.*)`.
- Criacao de cliente no Asaas:
  - `POST https://www.asaas.com/api/v3/customers`
  - Header `access_token: <ASAAS_API_KEY>`
  - JSON enviado: `name`, `email`, `cpfCnpj`, `phone`, `mobilePhone`
- Se o retorno HTTP for diferente de `200`, a criacao falha e a tela exibe erro.

### Layout / UI

- Usa layout admin: `partials/admin_layout_start.php` e `partials/admin_layout_end.php`.
- Estilo: Tailwind (utility classes) e icones Font Awesome.

## Componentes e Acoes (UI)

### Barra superior

- **Configurar Asaas**: link para `config_asaas.php`.
- **Sincronizar com Asaas**: botao que chama `sincronizarAsaas()` (JS).

### Header da pagina

- Titulo: "Gerenciar Clientes"
- Botao **Novo Cliente**: abre o modal `#modalNovoCliente`.

### Busca

- Form `GET` com campo `search`:
  - Se preenchido: busca por `name LIKE ? OR email LIKE ?`.
  - Se vazio: lista os ultimos 100 (`LIMIT 100`).
- Botao **Limpar** aparece quando existe `search` e volta para `clientes.php`.

### Tabela de clientes

Para cada cliente:

- **Nome/Avatar**:
  - Se `logo_url` existe: mostra imagem.
  - Caso contrario: mostra circulo com a inicial do nome.
  - Nome e clicavel: vai para `ficha_cliente.php?id=<client_id>`.
- **Contato**: email e `mobile_phone` (ou `phone`).
- **CPF/CNPJ**: apenas exibe o valor salvo.
- **Status**: badge (atualmente sempre renderiza como "verde").
- **Origem**:
  - `asaas`: badge azul com icone "cloud"
  - `manual`: badge cinza com icone "user"
- **Acoes**:
  - Ver ficha: `ficha_cliente.php?id=<id>`
  - Criar usuario: `criarUsuarioCliente(id, name, email)`
  - Ver cobrancas: `cobrancas.php?client_id=<id>`

## Fluxos (passo a passo)

### 1) Criar cliente (modal "Novo Cliente")

1. Clique em **Novo Cliente**.
2. Preencha:
   - `name` (obrigatorio)
   - `email` (obrigatorio)
   - `cpf_cnpj` (opcional)
   - `phone` (opcional)
   - `mobile_phone` (opcional)
3. Clique em **Criar Cliente** (submit `POST` para a propria pagina).

O que acontece no backend (`clientes.php`):

- Le `$_POST['action'] === 'create'`.
- Se `ASAAS_API_KEY` estiver configurada:
  - cria o customer no Asaas via cURL
  - guarda o `id` retornado em `$asaasId`
- Insere na tabela `clients`:
  - `asaas_id` e `asaas_customer_id` recebem o mesmo `$asaasId` (quando existe)
  - `status` sempre `active`
  - `origin` vira `asaas` se criou no Asaas, senao `manual`

Observacoes importantes:

- Esta tela **nao** faz checagem de duplicidade por email/CPF/CNPJ antes do insert (se o banco nao tiver UNIQUE, pode duplicar).
- Nao existe CSRF token no formulario (risco de CSRF em ambiente logado).

### 2) Sincronizar com Asaas

1. Clique em **Sincronizar com Asaas**.
2. Confirme o `confirm(...)`.
3. A funcao JS faz:
   - `fetch('sync_asaas.php', { method: 'POST' })`
   - ao concluir: alerta e `window.location.reload()`

Observacoes:

- O JS usa `event.target` sem receber `event` como parametro; em alguns contextos isso pode falhar (dependendo do browser/strict mode).

### 3) Criar usuario de acesso do cliente

1. Clique no icone de usuario (coluna Acoes).
2. A funcao `criarUsuarioCliente(clientId, clientName, clientEmail)` valida se existe email.
3. Envia:
   - `POST api_client_users.php?action=create`
   - JSON: `client_id`, `name`, `email`, `role: 'principal'`
4. Se `data.success`:
   - exibe um alert com `default_password` retornada pela API

Observacoes:

- A tela nao atualiza a linha/tabela apos criar usuario; e apenas um fluxo "informativo" via alert.
- A senha aparece em alert; isso e pratico, mas considere o risco operacional (print, historico, etc.).

## Endpoints relacionados

- `sync_asaas.php` (POST): sincroniza clientes vindos do Asaas (import/update).
- `api_client_users.php?action=create` (POST JSON): cria usuario vinculado a um cliente.
- `ficha_cliente.php?id=...`: ficha/visao completa do cliente.
- `cobrancas.php?client_id=...`: cobrancas do cliente.
- `config_asaas.php`: configuracao/testes Asaas.

## Testes rapidos (checklist)

- Criar cliente com `ASAAS_API_KEY` vazia: deve criar no banco com `origin=manual`.
- Criar cliente com `ASAAS_API_KEY` configurada: deve criar no Asaas e salvar `asaas_id`.
- Buscar por email/nome: deve filtrar e ordenar por `created_at DESC`.
- Criar usuario sem email: deve bloquear e instruir.
- Criar usuario com email: deve retornar `default_password` e permitir login do cliente.


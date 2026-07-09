# CRM 3 Pixel - MVP

Sistema CRM próprio com integração Asaas desenvolvido em PHP com arquitetura MVC.

## Documentacao Completa (Wiki)

O projeto evoluiu alem do MVP descrito neste arquivo. A documentacao completa (wiki) fica em:

- `documentacao/wiki/README.md`

## Stack Técnica

- **Backend**: PHP 8+
- **Banco de dados**: MySQL
- **Arquitetura**: MVC
- **ORM**: PDO (prepared statements)
- **Frontend**: TailwindCSS via CDN
- **Autenticação**: Sessão PHP + bcrypt
- **API Externa**: Asaas

## Estrutura do Projeto

```
/app
  /Controllers
    AuthController.php
    AdminController.php
    ClientController.php
    AsaasController.php
  /Models
    User.php
    Client.php
  /Views
    /auth
      login.php
    /admin
      dashboard.php
    /client
      dashboard.php
/config
  config.php
  database.php
  bootstrap.php
/database
  schema.sql
  install.php
/public
  index.php
  .htaccess
.env
.htaccess
```

## Instalação

### 1. Configurar .env

Edite o arquivo `.env` e adicione sua API Key do Asaas:

```
ASAAS_API_KEY=sua_api_key_aqui
```

### 2. Instalar Banco de Dados

Execute o script de instalação:

```bash
php database/install.php
```

Isso criará as tabelas `users` e `clients` e um usuário administrador padrão.

### 3. Credenciais Padrão

**Administrador:**
- E-mail: `admin@3pixeldesign.com.br`
- Senha: `admin123`

## Funcionalidades

### Administrador
- ✅ Login com e-mail e senha
- ✅ Dashboard com estatísticas
- ✅ Visualização de clientes
- ✅ Sincronização manual com Asaas
- ✅ Importação de clientes do Asaas
- ✅ Logout

### Cliente
- ✅ Login com e-mail e senha
- ✅ Dashboard visual (sem funcionalidades ativas)
- ✅ Logout

### Integração Asaas
- ✅ Autenticação via API Key
- ✅ Importação de clientes (GET /v3/customers)
- ✅ Sincronização manual
- ✅ Prevenção de duplicação (asaas_id único)
- ✅ Atualização de dados existentes

## Banco de Dados

### Tabela: users
- id (PK)
- name
- email (unique)
- password (bcrypt)
- role (admin/client)
- status (active/inactive)
- created_at
- updated_at

### Tabela: clients
- id (PK)
- asaas_id (unique)
- name
- email
- cpf_cnpj
- phone
- mobile_phone
- address
- city
- state
- postal_code
- status
- origin (asaas/manual)
- created_at
- updated_at

## Segurança

- ✅ Senhas criptografadas com bcrypt
- ✅ PDO com prepared statements
- ✅ Proteção CSRF em formulários
- ✅ Sessões isoladas por perfil
- ✅ Validação de entrada

## Uso

### Sincronizar Clientes do Asaas

1. Faça login como administrador
2. No dashboard, clique em "Sincronizar Asaas"
3. O sistema importará todos os clientes do Asaas
4. Clientes existentes serão atualizados
5. Novos clientes serão criados

### Acessar como Cliente

Para testar o acesso de cliente, você precisa:
1. Importar clientes do Asaas (que terão e-mail)
2. Criar manualmente um usuário cliente no banco com o mesmo e-mail

## Fora do Escopo (MVP)

- ❌ Cobrança
- ❌ Assinaturas
- ❌ Webhooks Asaas
- ❌ Permissões avançadas
- ❌ Multi-empresa
- ❌ Automação
- ❌ Relatórios

## Deploy

O sistema está configurado para deploy via FTP. As credenciais estão no arquivo `config/ftp_config.php`.

## Suporte

Para dúvidas ou problemas, entre em contato com a equipe 3 Pixel Design.

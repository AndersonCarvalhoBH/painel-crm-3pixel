# Painel CRM 3 Pixel

CRM/painel de gestão para a agência **3 Pixel Design** — administração de clientes, projetos, tarefas, financeiro, hospedagem, e-mail marketing e suporte, com um portal separado para os próprios clientes acompanharem seus projetos e faturas.

Aplicação PHP tradicional (sem framework), servida diretamente pelo Apache, com MySQL via PDO e frontend em jQuery/JavaScript vanilla + Tailwind CSS.

## Funcionalidades

### Painel Administrativo (`admin.php`)

- **Dashboard** — visão geral com indicadores do negócio.
- **Leads** — funil de captação e qualificação de leads.
- **Propostas** — criação e acompanhamento de propostas comerciais.
- **Clientes**
  - Cadastro completo de clientes (contatos, documentos).
  - **Projetos** vinculados a cada cliente.
  - **Briefing Templates** — modelos reutilizáveis de briefing.
  - **Documentos** — modelos de documentos/contratos.
- **Tarefas** — gestão de tarefas por projeto (lista e Kanban), com **timer play/pause** por tarefa (tempo trabalhado é cronometrado e acumulado por tarefa, persistido no banco).
- **Reuniões** — agendamento integrado ao Google Meet/Calendar.
- **Usuários** — administradores e equipe, com permissões por perfil (`user_types.permissions_json`).
- **Planos** — catálogo de planos/serviços e cupons de desconto.
- **Hospedagens** — provisionamento e gestão de hospedagem via **WHM/cPanel**.
- **Financeiro**
  - Visão geral de cobranças e faturas.
  - Criação manual de cobranças.
  - Histórico de cobranças.
  - Integração com **Asaas** (gateway de pagamento) para sincronização automática de clientes e cobranças, via cron e webhook.
- **E-mail Mkt**
  - Visão geral de campanhas.
  - Fila de envio de e-mails (com serviço de fila próprio).
- **Chamados** — sistema de tickets/suporte com SLA.
- **Relatórios** — relatórios financeiros e operacionais exportáveis (Excel/PDF via PhpSpreadsheet e mPDF).
- **Configurações**
  - Configurações gerais da empresa (nome, logo).
  - Tipos de serviço.
  - Integrações (Asaas, WHM, Google, reCAPTCHA, SMTP).
  - Departamentos.
  - Configurações financeiras e contas bancárias.
  - Logs do sistema.
  - Backup do sistema.

### Portal do Cliente (`dashboard_cliente.php`)

- Login próprio e separado do painel admin (`login_cliente.php`).
- Acompanhamento de projetos e tarefas.
- Visualização e pagamento de faturas.
- Abertura e acompanhamento de chamados de suporte.
- Metas personalizadas (`api_goals.php`).

### Autenticação e permissões

Dois fluxos de sessão independentes que compartilham a mesma `$_SESSION`:
- **Admin/equipe** (`role === 'admin'`), com permissões granulares por módulo.
- **Cliente** (`role === 'client'`), restrito ao próprio portal.

## Integrações

| Integração | Uso |
|---|---|
| **Asaas** | Gateway de cobrança/pagamento — sincronização de clientes e faturas, webhook de status de pagamento |
| **WHM/cPanel** | Provisionamento e gestão de contas de hospedagem |
| **Google (OAuth + Meet)** | Agendamento de reuniões |
| **SMTP (Resend)** | Envio de e-mails transacionais e de marketing |
| **reCAPTCHA** | Proteção de formulários de login/contato |

## Stack técnica

- **Backend:** PHP puro (sem framework), PDO para MySQL.
- **Frontend:** jQuery + JavaScript vanilla, Tailwind CSS (via CDN), SweetAlert2, Chart.js.
- **Dependências PHP (Composer):** PHPMailer, mPDF, PhpSpreadsheet, Google API Client.
- **Banco de dados:** MySQL.

## Estrutura do projeto

```
├── admin.php, dashboard_cliente.php   # Shells principais (admin e cliente)
├── login.php, login_cliente.php       # Autenticação
├── *_admin.php                        # Uma página por módulo administrativo
├── api_*.php                          # Endpoints JSON consumidos via AJAX
├── load_section_*.php                 # Fragmentos HTML carregados via AJAX no admin.php
├── partials/                          # Layout compartilhado (sidebar, header, modais)
├── classes/                           # Classes de serviço (BillingManager, WhmService, MailSender, ...)
├── helpers/                           # Funções auxiliares
├── config/                            # Configuração (.env loader, conexão PDO, permissões)
├── migrations/ , database/            # Alterações de schema
├── cron_*.php                         # Jobs agendados (sync Asaas, SLA de tickets, fila de e-mail, backups)
└── tools/                             # Ferramentas locais (deploy, geração de docs)
```

> Detalhes de arquitetura para desenvolvimento (padrões de código, convenções) estão em `CLAUDE.md`.

## Configuração local

1. Instalar dependências PHP: `composer install`
2. Copiar `.env` e preencher com suas credenciais (banco de dados, Asaas, SMTP, WHM, Google, reCAPTCHA, FTP) — **nunca versionar esse arquivo**.
3. Servir os arquivos PHP via Apache (com `mod_rewrite` habilitado para remover a extensão `.php` das URLs).

Não há build step nem servidor de desenvolvimento — as páginas PHP são servidas diretamente.

## Deploy

O deploy para produção é feito via FTP, usando o script único `tools/deploy_files.php` (lê as credenciais do `.env`, nunca hardcoded):

```bash
php tools/deploy_files.php caminho/arquivo1.php caminho/arquivo2.php
```

Cada execução é registrada em `tools/deploy_log.txt`.

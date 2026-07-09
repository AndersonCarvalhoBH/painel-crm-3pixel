# Relatório de Limpeza e Estrutura do Sistema

Este relatório detalha a estrutura atual do sistema, identificando arquivos essenciais para o funcionamento ("Core") e arquivos que podem ser removidos ("Dispensáveis") para facilitar a manutenção e backup.

---

## 1. Arquivos do Sistema (Essenciais)
Estes arquivos **NÃO** devem ser apagados. Eles compõem a lógica, interface e configuração do CRM.

### **Core & Autenticação**
*   `index.php` - Redirecionamento inicial / Landing.
*   `admin.php` - Dashboard principal do Administrador.
*   `login.php` - Tela de login do Administrador.
*   `login_cliente.php` - Tela de login do Cliente.
*   `logout.php` - Script de encerramento de sessão.
*   `forgot_password.php`, `reset_password.php` - Fluxo de recuperação de senha.
*   `cron_*.php` - Scripts executados automaticamente pelo servidor (Cron Jobs).

### **Páginas do Painel (Admin)**
*   `todos_clientes.php`, `ficha_cliente.php` - Gestão de Clientes.
*   `financeiro.php`, `financeiro_criar_cobranca.php`, `financeiro_historico_cobrancas.php` - Módulo Financeiro.
*   `tarefas.php` - Gestão de Tarefas (Kanban/Lista).
*   `projetos.php` - Gestão de Projetos.
*   `planos.php`, `cupons.php` - Gestão de Assinaturas e Descontos.
*   `emails.php`, `emails_queue.php`, `emails_templates.php` - Marketing e Notificações.
*   `tickets_admin.php` - Central de Suporte.
*   `relatorios.php` - Relatórios Gerenciais.
*   `usuarios.php` - Gestão de Usuários do Sistema.
*   `hospedagem.php` - Módulo WHM.
*   `briefing_templates.php`, `document_templates.php` - Modelos de documentos.

### **Configuração e Ajustes**
*   `configuracoes.php` - Menu principal de configurações.
*   `config_geral.php`, `config_integracoes.php` - Configurações básicas e APIs.
*   `config_departamentos.php`, `config_financeiro.php` - Tabelas auxiliares.
*   `config_logs.php` - Visualizador de Logs.
*   `backup.php` - Ferramenta de Backup.

### **Painel do Cliente**
*   `dashboard_cliente.php` - Área restrita do cliente.
*   `view_briefing.php`, `view_document.php`, `checkout.php` - Páginas públicas/externas.

### **Diretórios Estruturais**
*   `/config/` - Arquivos de conexão (`database.php`), permissões e credenciais.
*   `/api/` - Endpoints REST consumidos pelo frontend.
*   `/classes/` - Lógica de negócios (Logger, Backup, Reports).
*   `/partials/` - Blocos de layout reutilizáveis (Sidebar, Header).
*   `/js/` - Scripts frontend (incluindo `ajax-helper.js`).
*   `/css/` - Estilos (incluindo `custom.css`).
*   `/vendor/` - Bibliotecas externas (Composer).
*   `/uploads/` - Armazenamento de arquivos enviados.

---

## 2. Arquivos Dispensáveis (Lixo / Temporários)
Estes arquivos foram criados para testes, correções pontuais ou são backups antigos. **Recomenda-se fazer um backup completo antes de deletar.**

### **Scripts de Teste e Debug (Pode deletar)**
*   `debug_*.php` (Ex: `debug_api.php`, `debug_db_structure.php`) - Usados para encontrar erros passados.
*   `test_*.php` (Ex: `test_smtp.php`, `test_whm_connection.php`) - Testes de conexão isolados.
*   `tmp_*.php` - Scripts temporários diversos.
*   `_tmp_*.js` - Snippets de JS temporários.
*   `check_*.php` (Ex: `check_tables.php`) - Verificadores de estrutura de banco.

### **Backups e Arquivos Antigos (Pode deletar ou arquivar)**
*   `*.bak`, `*.bak2` (Ex: `admin.php.bak`) - Cópias de segurança manuais antigas.
*   `*_OLD.php`, `*_BACKUP.php` - Versões obsoletas de arquivos repaginados.
*   `admin_backup_legacy_spa.php` - Versão legada do admin.
*   `dashboard_cliente_BACKUP_*.php`
*   `load_section_OLD_BACKUP.php`

### **Scripts de Automação/Deploy Antigos (Pode deletar)**
*   `_deploy_*.ps1`, `_deploy_*.py` - Scripts gerados pelo assistente para deploys fracionados (Ex: `_deploy_logo_fix.py`).
    *   *Sugestão:* Mantenha apenas 1 ou 2 scripts de deploy gerais (Ex: `_deploy_standalone.py`) e apague os específicos de correções (`_deploy_fix_...`).
*   `fix_*.php` (Ex: `fix_departments_table.php`) - Scripts que rodam apenas uma vez para corrigir BD.
*   `migrate_*.php` - Migrações de banco de dados já executadas.

### **Outros**
*   `RELATORIO_*.md` - Relatórios de progresso anteriores gerados pelo assistente.
*   `ANALISE_*.md` - Análises técnicas antigas.
*   `EXECUTAR_NO_PHPMYADMIN.sql` - Snippets SQL já executados.

---

## 3. Resumo da Limpeza Recomendada

Para deixar o sistema "limpo" e de fácil manutenção:

1.  **Na Pasta Raiz**: Mantenha apenas arquivos `.php` principais e pastas.
2.  **Delete**: Todos os arquivos começando com `_` (underscore), `debug_`, `test_`, `fix_` e arquivos com extensões `.bak`, `.old`, `.sql` (após importar).
3.  **Deploy e Versionamento**: Em vez de ter 50 scripts `_deploy_*.py`, utilize um sistema de controle de versão (Git) e um único script de deploy confiável.

Esta limpeza reduzirá a confusão visual e evitará que arquivos de teste sejam acessados publicamente (risco de segurança).

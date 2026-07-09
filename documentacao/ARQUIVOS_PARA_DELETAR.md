# Arquivos para Deletar - Limpeza do Sistema

## ⚠️ IMPORTANTE: Fazer backup antes de deletar!

## Arquivos Duplicados/Antigos (Seguros para deletar)

### Versões antigas do admin:
- `admin_original_visual.php` - Já incorporado em admin.php
- `admin_simple.php` - Já incorporado em admin.php

### Versões antigas do dashboard:
- `dashboard_admin_working.php` - Versão antiga
- `dashboard_new.php` - Versão antiga
- `dashboard_spa.php` - Versão antiga
- `dashboard_clients_fixed.php` - Versão antiga

### Versões antigas do login:
- `login_fixed.php` - Duplicado
- `login_improved.php` - Duplicado
- `login_old_backup.php` - Backup antigo
- `login_simple.php` - Versão antiga
- `login_working.php` - Versão antiga
- `login_cliente.php` - Se não usado

### Arquivos de debug/teste:
- `debug_clients.php`
- `debug_dashboard_full.php`
- `debug_login.php`
- `debug_webhook.php`
- `test_dashboard_clients.php`
- `test_dashboard_simple.php`
- `test_system.php`

### Scripts de deploy antigos (manter apenas os essenciais):
- `deploy_admin_integrations_fix.php`
- `deploy_admin_links_fix.php`
- `deploy_admin_original_visual.php`
- `deploy_admin_simple.php`
- `deploy_admin_slug.php`
- `deploy_asaas.php`
- `deploy_clients_fixed.php`
- `deploy_complete.php`
- `deploy_complete_system.php`
- `deploy_correcoes.php`
- `deploy_correcoes_empresa.php`
- `deploy_corrections.php`
- `deploy_criar_cliente.php`
- `deploy_dados_reais.php`
- `deploy_dashboard_cliente.php`
- `deploy_dashboard_completo.php`
- `deploy_dashboard_melhorias.php`
- `deploy_dashboard_spa.php`
- `deploy_debug_login.php`
- `deploy_env_token.php`
- `deploy_ficha_cliente.php`
- `deploy_ficha_cliente_atualizada.php`
- `deploy_ficha_cliente_completa.php`
- `deploy_filtros_admin.php`
- `deploy_final_complete.php`
- `deploy_final_fix.php`
- `deploy_final_updates.php`
- `deploy_fix_asaas_sync.php`
- `deploy_fix_subscription.php`
- `deploy_fixes_final.php`
- `deploy_forcado.php`
- `deploy_ftp.php`
- `deploy_index.php`
- `deploy_login_complete.php`
- `deploy_login_final_fix.php`
- `deploy_login_fix.php`
- `deploy_login_improvements.php`
- `deploy_login_sem_erro.php`
- `deploy_logout_fix.php`
- `deploy_new_login.php`
- `deploy_painel.php`
- `deploy_planos.php`
- `deploy_projects_architecture.php`
- `deploy_reset_admin.php`
- `deploy_session_security.php`
- `deploy_sistema_sub_usuarios.php`
- `deploy_sync_automatico.php`
- `deploy_user_system.php`
- `deploy_validacoes_cpf_cnpj.php`
- `deploy_verify_admin.php`
- `deploy_visual.php`
- `deploy_webhook_fix.php`
- `deploy_webhooks.php`
- `deploy_working_dashboard.php`

### Scripts de instalação antigos:
- `install_client_enhancements.php`
- `install_client_users.php`
- `install_enhanced_features.php`
- `install_planos.php`
- `install_projects_architecture.php`
- `install_remote.php`
- `install_root.php`
- `install_simple.php`
- `install_user_system.php`

### Scripts de upload antigos:
- `upload_all_simple.php`
- `upload_install.php`
- `upload_simple.php`

### Outros:
- `check_ftp.php` - Teste FTP
- `create_backup.php` - Se não usado
- `index_admin.php` - Se não usado
- `verificar_webhook.php` - Duplicado de debug_webhook.php
- `verify_admin.php` - Se não usado

### Backups inline (mover para pasta backups/):
- `dashboard_admin_simple.php.backup`

## Arquivos ESSENCIAIS (NÃO DELETAR)

### Principais:
- `admin.php` - Dashboard admin principal
- `login.php` - Login do sistema
- `logout.php` - Logout
- `index.php` - Página inicial
- `dashboard.php` - Dashboard geral
- `dashboard_admin_simple.php` - Backup do admin.php
- `dashboard_cliente.php` - Dashboard do cliente
- `dashboard_cliente_enhanced.php` - Dashboard cliente melhorado

### Fichas e páginas:
- `ficha_cliente.php` - Ficha completa do cliente
- `clientes.php` - Gestão de clientes
- `cobrancas.php` - Gestão de cobranças

### APIs:
- `api_client_users.php`
- `api_clientes.php`
- `api_contacts.php`
- `api_financeiro.php`
- `api_goals.php`
- `api_notifications.php`
- `api_planos.php`
- `api_profile.php`
- `api_projects.php`
- `api_support.php`

### Configuração:
- `.env` - Variáveis de ambiente (API keys)
- `.htaccess` - Rewrite rules
- `.gitignore` - Git ignore

### Asaas:
- `config_asaas.php` - Configuração Asaas
- `sync_asaas.php` - Sincronização
- `webhook_asaas.php` - Webhook
- `cron_sync_asaas.php` - Cron de sincronização
- `check_asaas_config.php` - Verificação

### Senha:
- `change_password.php`
- `forgot_password.php`
- `reset_password.php`
- `reset_admin_password.php`

### Outros essenciais:
- `session_timeout.php`
- `update_client.php`
- `load_section.php` - Se usado pelo admin.php

### Documentação:
- `documentacao/README.md`
- `documentacao/ARQUITETURA_PROJETOS.md`
- `documentacao/FUNCIONALIDADES_FICHA_CLIENTE.md`
- `documentacao/GUIA_WEBHOOK_ASAAS.md`
- `documentacao/SINCRONIZACAO_AUTOMATICA.md`
- `documentacao/SISTEMA_SUB_USUARIOS.md`
- `documentacao/WEBHOOKS_ASAAS.md`
- `documentacao/DOCUMENTACAO_ADMIN.md`
- `documentacao/ARQUIVOS_PARA_DELETAR.md` (este arquivo)

### Pastas:
- `app/` - Aplicação
- `backups/` - Backups
- `classes/` - Classes PHP
- `config/` - Configurações
- `database/` - Scripts SQL
- `public/` - Arquivos públicos
- `vendor/` - Dependências (se usado)

## Comando para Deletar (PowerShell)

```powershell
# Criar backup primeiro
New-Item -ItemType Directory -Force -Path "backups/limpeza_$(Get-Date -Format 'yyyyMMdd_HHmmss')"

# Deletar arquivos (CUIDADO!)
Remove-Item -Path "admin_original_visual.php" -Force
Remove-Item -Path "admin_simple.php" -Force
Remove-Item -Path "dashboard_admin_working.php" -Force
# ... adicionar outros conforme necessário
```

## Recomendação

1. **Fazer backup completo** antes de deletar qualquer coisa
2. **Testar o sistema** após cada limpeza
3. **Deletar em lotes pequenos** para facilitar rollback se necessário
4. **Mover para pasta de backup** ao invés de deletar permanentemente

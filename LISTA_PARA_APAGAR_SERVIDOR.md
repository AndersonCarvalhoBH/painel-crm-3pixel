# Lista de Arquivos para Remoção no Servidor

Este documento lista todos os arquivos que podem ser excluídos da pasta raiz do seu servidor FTP. Eles são arquivos temporários, scripts de teste, backups antigos ou scripts de deploy que não são mais necessários para o funcionamento do sistema.

**⚠️ ATENÇÃO:** Antes de excluir, certifique-se de ter um backup completo do seu servidor (arquivos e banco de dados).

---

## 1. Scripts de Teste e Debug
Exclua estes para melhorar a segurança (evitar que alguém execute testes no seu servidor).

* `test_*.php` (Ex: `test_smtp.php`, `test_whm_connection.php`, `test_api_*.php`)
* `debug_*.php` (Ex: `debug_api.php`, `debug_db_structure.php`)
* `tmp_*.php`
* `check_*.php` (Ex: `check_tables.php`, `check_plans.php`)
* `install_*.php` (Scripts de instalação já executados)
* `setup_*.php` (Scripts de configuração inicial já executados)

***Lista detalhada:**
```
test_admin_simple.php, test_ai_connection.php, test_and_execute_migrations.php, test_api_charges.php, test_api_clientes.php, test_api_direct.php, test_api_endpoint.php, test_api_users.php, test_api_with_session.php, test_asaas_connection.php, test_asaas_quick.php, test_backup_env.php, test_briefing_api.php, test_charges_db.php, test_column_exists.php, test_create_client.php, test_debug_api.php, test_ficha_security.php, test_final.php, test_financeiro_dates.php, test_import_function.js, test_list_charges.php, test_plans_table.php, test_projects_api.php, test_projects_endpoint.php, test_security.php, test_smtp.php, test_tasks_api.php, test_templates_api.php, test_update.php, test_users_simple.php, test_whm_connection.php, teste_modal.html
debug_ana.php, debug_api.php, debug_api_projects.php, debug_api_users.php, debug_assinaturas.php, debug_client_diagnosis.php, debug_client_login.php, debug_client_users.php, debug_db_structure.php, debug_diag_logo.php, debug_documents_module.php, debug_fix_env.php, debug_full.php, debug_integrations.php, debug_last_client.php, debug_metrics.php, debug_payment_source.php, debug_plans_api.php, debug_project_34.php, debug_schema_checkout.php, debug_schema_sessions.php, debug_sections.php, debug_tables.php, debug_templates.php, debug_v2.php
tmp_check_clients.php, tmp_get_customers.php, tmp_test_asaas.php
check_asaas_config.php, check_billing_struct.php, check_briefing_cols.php, check_briefing_cols_v2.php, check_briefing_fields_table.php, check_briefing_schema.php, check_client_file.php, check_db_struct.php, check_doc_cols.php, check_env_server.php, check_fields_count.php, check_hosting_table.php, check_lifecycle.php, check_load_section.php, check_logo_url.php, check_mig.php, check_notif_struct.php, check_plans.php, check_project_status.php, check_projects_columns.php, check_settings_table.php, check_tables.php, check_tasks_cols.php, check_user_types.php, check_users_struct.php
```

---

## 2. Backups e Versões Antigas
Exclua estes para liberar espaço.

* `*.bak`, `*.bak2` (Ex: `admin.php.bak`)
* `*_OLD.php`, `*_BACKUP.php` (Arquivos substituídos)
* `admin_backup_legacy_spa.php`
* `load_section_OLD_BACKUP.php`

***Lista detalhada:**
```
admin.php.bak, admin.php.bak2
admin.php.bak_before_emails, admin.php.bak_before_hosting, admin.php.bak_before_plans, admin.php.bak_before_users (se existirem)
api_projects.php.bak.TEST, api_projects_admin.php.bak.TEST
api_tickets_OLD.php
dashboard_cliente_BACKUP_2026-01-30_10-19-54.php, dashboard_cliente_enhanced.php.bak2
load_section_OLD_BACKUP.php, load_section_backup.php
admin_backup_legacy_spa.php
```

---

## 3. Scripts de Deploy e Automação
Exclua estes arquivos que foram usados para enviar correções parciais. Você deve manter apenas o script principal de deploy se for usar no futuro.

* `_deploy_*.ps1`
* `_deploy_*.py`
* `_fix_*.ps1`
* `_sync_*.ps1`
* `upload_*.ps1`

***Lista detalhada:**
```
_deploy_admin.py, _deploy_admin_config.ps1, _deploy_admin_fixes_v2.ps1, _deploy_and_run_fix.ps1, _deploy_api_fix.ps1, _deploy_api_fix.py, _deploy_api_only.ps1, _deploy_api_planos_fix.ps1, _deploy_apis_final.py, _deploy_backup.ps1, _deploy_backup_backend.py, _deploy_backup_ftp.py, _deploy_backup_full.py, _deploy_backup_now.ps1, _deploy_backup_now.py, _deploy_backup_tool.py, _deploy_backup_v2.py, _deploy_backup_v3.py, _deploy_briefing.py, _deploy_briefing_schema.py, _deploy_check.py, _deploy_check_clients.py, _deploy_check_lifecycle.py, _deploy_check_status.py, _deploy_checkout.ps1, _deploy_clientes.py, _deploy_comms_hub.ps1, _deploy_comms_hub_v2.ps1, _deploy_config.py, _deploy_config_full.py, _deploy_costs.ps1, _deploy_coupons_auto.ps1, _deploy_cron_fix.ps1, _deploy_css_feature.py, _deploy_css_only.py, _deploy_dbg.ps1, _deploy_debug.ps1, _deploy_debug_env.ps1, _deploy_debug_metrics.ps1, _deploy_debug_struct.ps1, _deploy_debug_whm.ps1, _deploy_diag.ps1, _deploy_diag_bkp.py, _deploy_diagnostico.ps1, _deploy_dispatcher.ps1, _deploy_documents_module.ps1, _deploy_dump.ps1, _deploy_dump_charges.ps1, _deploy_email_accordion.ps1, _deploy_email_fix.ps1, _deploy_email_update.ps1, _deploy_emails_fix.ps1, _deploy_final_email.ps1, _deploy_final_fix.ps1, _deploy_fix_api_trace.py, _deploy_fix_dashboard.ps1, _deploy_fix_js_recursion.py, _deploy_fix_reports.py, _deploy_fix_reports_v2.py, _deploy_fix_whm_mobile.py, _deploy_fixes_config.py, _deploy_integrations_update.ps1, _deploy_layout.py, _deploy_layout_full.py, _deploy_list_cols.ps1, _deploy_login_fix.ps1, _deploy_logo_fix.py, _deploy_melhorias_tarefas.ps1, _deploy_notif_adjust.py, _deploy_notifications_enhanced.ps1, _deploy_only_setup.ps1, _deploy_plan_projects.ps1, _deploy_projects_fix.ps1, _deploy_projetos.py, _deploy_refactor.py, _deploy_responsive.py, _deploy_settings.ps1, _deploy_sidebar.py, _deploy_sidebar_update.py, _deploy_sidebar_v2.py, _deploy_standalone.py, _deploy_tickets.ps1, _deploy_timer_concat.ps1, _deploy_timer_final.ps1, _deploy_timer_fix.ps1, _deploy_timer_url.ps1, _deploy_trigger.ps1, _deploy_updates.ps1, _deploy_whm_deps.ps1, _deploy_whm_update.ps1
_fix_admin_from_server.ps1, _fix_admin_from_server_cycles.ps1, _fix_js_final.ps1
_sync_from_server.ps1, _sync_full.ps1, _sync_main.ps1, _sync_simple.ps1
upload_api_tickets.ps1, upload_migration.ps1, upload_migrations.ps1, upload_run_migrations.ps1, upload_run_migrations2.ps1, upload_script.txt, upload_teste.ps1
```

---

## 4. Scripts de Correção Única e Migrações
Estes scripts servem para criar tabelas ou corrigir dados. Se já rodou, pode apagar.

* `fix_*.php`
* `migrate_*.php`
* `execute_migration*.php`
* `run_*.php`
* `apply_*.php`
* `create_*.php`

***Lista detalhada:**
```
fix_app_settings.php, fix_briefings_table.php, fix_database_server.php, fix_departments_table.php, fix_email_layouts.php, fix_encoding.ps1, fix_logo_url.php, fix_monthly_values.php, fix_notes_columns.php, fix_notes_table.php, fix_plan_prices.php, fix_projects_status.php, fix_subscriber_count.php, fix_tasks_project_id.php, fix_tasks_table.php, fix_timer_tables.php
migrate_accents_fix.php, migrate_briefing.php, migrate_briefing_force.php, migrate_briefing_unify.php, migrate_briefing_v2.php, migrate_database_complete.php, migrate_documents_v1.php, migrate_documents_v2.php, migrate_email_layouts.php, migrate_email_templates.php, migrate_logs_table.php
execute_migration.php, execute_migrations.php, execute_migrations_curl.php, execute_remote_migration.ps1
run_charges_migration.php, run_coupons_migration.php, run_migration.php, run_migrations.php, run_time_tracking_migration.php
apply_briefing_migration.php, apply_comments_files_migration.php, apply_plans_migration.php, apply_tasks_notes_migration.php, apply_timer_migration.php, apply_whm_migration.php
create_client_user_type.php, create_system_config_table.php, create_test_client.php
setup_db_remote.php, setup_document_templates.php, setup_email_complete.php, setup_email_schema.php, setup_projects_schema.php, setup_support_schema.php, setup_user_management.php
```

---

## 5. Arquivos SQL e Temporários
Exclua dumps de banco de dados (por segurança) e arquivos temporários.

* `*.sql`
* `_tmp_*.js`
* `error_log` (bom apagar para começar limpo)

***Lista detalhada:**
```
004_create_briefing_system.sql, db.sql, EXECUTAR_NO_PHPMYADMIN.sql
_tmp_admin_inline.js, _tmp_admin_script.js, _tmp_script_4.js, _tmp_script_5.js, _tmp_script_6.js, _tmp_script_7.js, _tmp_script_8.js, _tmp_script_main.js, _tmp_test_client.ps1
error_log
```

---

## 6. Documentação de Desenvolvimento
Estes arquivos `.md` são para seu uso e não precisam estar no servidor.

* `RELATORIO_*.md`
* `ANALISE_*.md`
* `GUIA_*.md`
* `RESUMO_*.md`
* `TASK_CHECKLIST.md`
* `PLANO_*.md`
* `MANUAL_*.md`
* `INSTRUCOES_*.md`
* `README_*.md` (Exceto `README.md` se quiser manter)

---

### Procedimento Recomendado:
1.  Acesse o servidor via FTP (FileZilla, WinSCP).
2.  Ordene os arquivos por **tipo** para facilitar a seleção ou use a busca.
3.  Delete os arquivos listados acima.
4.  **NÃO DELETE:**
    *   `index.php`
    *   `admin.php`
    *   `login.php`
    *   `api/` (pasta)
    *   `config/` (pasta) - **Cuidado aqui**, apague apenas scripts soltos na raiz, não a pasta config.
    *   `partials/` (pasta)
    *   `classes/` (pasta)
    *   `js/` e `css/` (pastas)
    *   `api_backup.php` (ESSENCIAL)
    *   `cron_*.php` (ESSENCIAL - ex: `cron_backup.php`, `cron_suspension.php`)
    *   `api_logs.php` (ESSENCIAL)

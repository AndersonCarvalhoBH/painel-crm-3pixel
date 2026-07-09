# Banco de Dados

## Arquivos SQL encontrados

- 004_create_briefing_system.sql
- database\checkout_schema.sql
- database\coupons_schema.sql
- database\create_client_users_table.sql
- database\create_contacts_table.sql
- database\create_email_module.sql
- database\create_projects_architecture.sql
- database\create_support_module.sql
- database\create_user_management.sql
- database\one_time_charges_schema.sql
- database\planos_schema.sql
- database\schema.sql
- database\task_time_tracking.sql
- database\tasks_improvements.sql
- database\update_clients_user_id.sql
- database\update_users_enhanced.sql
- database\webhook_logs_schema.sql
- db.sql
- EXECUTAR_NO_PHPMYADMIN.sql
- migrations\005_create_project_invoices.sql
- migrations\006_refactor_tickets_system.sql

## Tabelas referenciadas nas APIs (heuristica)

- app_settings
- billing_events
- briefing_answers
- briefing_template_fields
- briefing_templates
- briefings
- charge_items
- charges_view
- client_briefings
- client_contacts
- client_goals
- client_users
- clients
- config_value
- coupon_usage
- coupons
- document_templates
- email_automations
- email_events
- email_layouts
- email_logs
- email_queue
- email_templates
- hosting_accounts
- html_content
- notifications
- one_time_charges
- plans
- project_billing
- project_briefings
- project_comments
- project_contracts
- project_files
- project_invoices
- project_members
- project_notes
- project_proposals
- project_tasks
- projects
- setting_value
- structure_json
- subscriptions
- support_departments
- support_replies
- support_tickets
- system_config
- system_logs
- ticket_attachments
- ticket_replies
- ticket_templates
- user_types
- users
- whm_servers

## Notas

- Este inventario e por heuristica (regex em SQL embutido no PHP). O proximo passo e gerar ERD real a partir de db.sql/migrations.


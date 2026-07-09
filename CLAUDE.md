# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

"Painel CRM 3 Pixel" — a PHP CRM/billing/support panel for a web agency (3 Pixel Design). No framework: plain PHP files served directly by Apache (mod_rewrite strips `.php` extensions), MySQL via PDO, jQuery/vanilla JS + Tailwind (CDN) on the frontend. There is no local dev server config, build step, or test suite — treat this as a legacy production codebase edited in place and deployed via FTP.

**Git (added 2026-07-09):** this is now also a git repo with a private GitHub remote at `AndersonCarvalhoBH/painel-crm-3pixel` (`gh` CLI already authenticated). `.gitignore` excludes `vendor/`, `node_modules/`, `.env*`, runtime dirs (`logs/`, `uploads/`, `backups/`), and the quarantine/trash folders. **Workflow: whenever you edit files, both deploy them via `tools/deploy_files.php` (see below) AND `git add`/`commit`/`push` the same files** — the user wants both kept in sync every time, not just deploy. Before ever adding a new file type or a file outside the usual app patterns, grep it for hardcoded secrets first (see the 2026-07-09 incident below) — don't assume `.gitignore` alone covers it.

## Commands

- Install PHP deps: `composer install` (phpmailer, mpdf, phpspreadsheet, google/apiclient)
- Install JS deps: `npm install` (only used for the wiki/docs generator)
- Build docs site: `npm run docs:build` / clean: `npm run docs:clean` (runs `tools/build-wiki-site.js` against `documentacao/wiki`)
- There is no test suite (`npm test` is a stub) and no lint/build step for the PHP code — validate changes by running the specific PHP file with `php -l <file>.php` (syntax check) and, if needed, by hitting the endpoint directly.
- `migrate.sh` / `migrate.ps1` are one-off historical scripts (hardcoded to specific migrations, e.g. `apply_plans_migration.php`) — **do not treat them as generic project commands**. There is no generic "migrate" command. (`deploy.sh`/`deploy.ps1` no longer exist at the repo root — see below.)
- Deployment for this project is FTP upload to the production host. **Update 2026-07-09 (owner-authorized):** Claude Code may deploy files it has edited using `tools/deploy_files.php` — the single reviewed deploy script (`php tools/deploy_files.php <file1> <file2> ...`). Rules for using it:
  - Only pass the exact files that were actually edited for the current task — never a whole folder or "everything changed."
  - It reads FTP credentials from `.env` (`FTP_HOST`/`FTP_PORT`/`FTP_USER`/`FTP_PASSWORD`) via `config/ftp_config.php` — this is the one place the FTP password lives now; don't hardcode it anywhere else or resurrect the pattern from the quarantined `deploy_*` scripts in `_QUARENTENA_SEGURANCA_20260706/`.
  - It refuses to upload `.env`/`.env.server` or anything under `config/` as a safety net.
  - Every run appends to `tools/deploy_log.txt` (timestamp + filenames + success/failure, no secrets) — that's the audit trail since this project has no git/CI.
  - Note FTP here is unencrypted (host doesn't support FTPS/SFTP as of this writing) — credentials and file contents travel in cleartext, same as any other FTP client hitting this host.

## Architecture

### Not an MVC app, despite appearances

`app/Controllers`, `app/Models`, `app/Views`, and `config/bootstrap.php` are a **legacy/unused skeleton** — `index.php` and every real page bypass them entirely (they `require_once config/config.php` and `config/database.php` directly). Don't extend the `app/` MVC structure; follow the flat-file pattern used everywhere else instead.

### Real structure: flat PHP pages + include partials

- **Entry pages** at the repo root: `admin.php` (main admin dashboard shell), `dashboard_cliente.php` (client dashboard), `login.php` / `login_cliente.php`, plus one file per admin module: `clients_admin.php`, `financial_admin.php`, `plans_admin.php`, `hosting_admin.php`, `users_admin.php`, `campaigns_admin.php`, `tickets_admin.php`, `project_admin.php`, etc. Each module page follows the same boilerplate: `session_start()` → require `config/database.php` + `config/permissions.php` → check `$_SESSION['user_id']` → check `userHasPermission('<module>')` → `include partials/admin_layout_start.php` → module HTML/JS → `include partials/admin_layout_end.php`.
- **`api_*.php`** at the root are JSON endpoints consumed by the admin pages' JS (e.g. `api_clients.php`, `api_financeiro.php`, `api_projects.php`, `api_tickets.php`). Pattern: session/role check → `Database::getInstance()->getConnection()` → `switch ($_GET['action'])` dispatch → `echo json_encode([...])`. When adding an endpoint, add a new `case` to the relevant existing `api_*.php` rather than creating a new file, unless it's a genuinely new resource.
- **`load_section_*.php` / `section_*.php`** are HTML fragments loaded via AJAX into `admin.php`'s section container (hash-based sub-navigation, e.g. `#financeiro`, `#planos`).
- **`partials/`** — shared layout chrome (`admin_layout_start.php`/`admin_layout_end.php`, `admin_sidebar.php`, `sidebar.php`, `notifications_system.php`) and reusable modals.
- **`classes/`** — service/domain classes (`BillingManager`, `ClientService`, `EmailQueueService`, `WhmService`, `GoogleMeetService`, `Logger`, `MailSender`, `BackupManager`). `classes/Reports/` holds a small builder-pattern reporting system (`ReportBuilderInterface`, one `*ReportBuilder` per report type, `ReportExporter`, `FilterValidator`) driven by `config/reports_manifest.json` and `api/reports.php`.
- **`helpers/`** — small function libraries (`automation_helper.php`, `notification_helper.php`) included by pages/APIs that need them.
- **`config/`** — `config.php` loads `.env` (custom `loadEnv()`, no vendor dotenv lib) and returns a settings array; `database.php` exposes a PDO singleton `Database::getInstance()->getConnection()`; `permissions.php` exposes `userHasPermission($slug)`; other files hold per-integration config (`smtp.php`, `whm.php`, `recaptcha.php`, `ftp_config.php`).
- **`migrations/`** (numbered `.sql`) and **`database/`** (mixed `.sql` schema files and one-off `.php` migration runners) both hold schema changes — there isn't a single migration runner; check both when tracing schema history, and check `migration_log` table conventions used by `migrate.sh` before assuming a migration hasn't run.
- **`cron_*.php`** at the root are the scheduled jobs (Asaas sync, ticket SLA, email queue, delinquency/suspension, backups) — see `EXPLICACAO_CRON_JOB*.md` for what's wired into the server crontab.
- **`vendor/`** is committed (no CI installs it) — PHPMailer, mpdf, PhpSpreadsheet, Google API client, Guzzle, Monolog, Symfony components, etc.

### Auth & permissions

Two independent session-based auth flows share the same `$_SESSION`: admin/staff (`role === 'admin'`, gated further by `userHasPermission($slug)` against `user_types.permissions_json`) and client (`role === 'client'`, own dashboard/login). Permission checks happen server-side at the top of each page/API — there's no middleware/router, so every new page or API file must repeat the session+permission check block itself.

### Integrations

Asaas (billing/payment gateway) is the main external integration — `sync_asaas.php`, `webhook_asaas.php`, `cron_sync_asaas.php`, `config_asaas.php`. Also integrated: WHM/cPanel (hosting provisioning, `classes/WhmService.php`, `hosting_admin.php`), Google (OAuth + Meet, `google_callback.php`, `classes/GoogleMeetService.php`), SMTP email sending/queue (`classes/MailSender.php`, `classes/EmailQueueService.php`, `emails_queue.php`), and reCAPTCHA.

## Repo hygiene notes

- The repo root is cluttered with hundreds of one-off `_deploy_*.php/.py/.ps1`, `_check_*.php`, `debug_*.php`, `tmp_*.php`, and `*.bak*` files from past incidents/migrations — these are historical artifacts, not part of the live app. Don't pattern-match new work off them, and don't assume a same-named file without a leading underscore/prefix is related.
- Numerous `PLANEJAMENTO_*.md`, `CORRECOES_*.md`, `IMPLEMENTACAO_*.md` files at the root are point-in-time planning/postmortem docs (Portuguese). `ARQUITETURA_MODULAR.md` is the most useful for architecture context (documents the admin.php → per-module split). Treat all of these as historical notes, not current source of truth — verify against actual code before relying on them.
- `.env` / `.env.server` hold live production credentials (DB, Asaas API key, SMTP, WHM, Google, reCAPTCHA, FTP). Never print, log, or commit their contents. The old `deploy.sh`/`deploy.ps1` and ~80 other `deploy_*` scripts with hardcoded FTP passwords were moved to `_QUARENTENA_SEGURANCA_20260706/` during a security cleanup — they're dead, don't resurrect that pattern. `config/ftp_config.php` was refactored (2026-07-09) to read the FTP password from `.env` instead of hardcoding it; `tools/deploy_files.php` is the only sanctioned deploy script (see Commands section above).
- **2026-07-09 secret-scan incident:** before the first git commit, a scan turned up the DB password hardcoded (bypassing `config/database.php`) in 5 *active* root files — `api_contacts.php`, `api_goals.php`, `change_password.php`, `cron_sync_asaas.php`, `reset_admin_password.php` — plus 7 one-off `_*.py`/`run_*.py` debug scripts and 2 docs. The 5 active files were fixed to use `Database::getInstance()->getConnection()` and redeployed; the debug scripts/docs were redacted and added to `.gitignore`. **Lesson: don't assume every root-level file follows the `Database::getInstance()` pattern just because it's documented as the convention — grep for `new PDO(` / hardcoded hosts before trusting a file, and always secret-scan before adding new files to git.**

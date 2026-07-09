# SUGESTOES_MELHORIAS.md

## 1. Segurança e Segredos
- Rotacionar credenciais de DB/FTP/Asaas imediatamente e remover `.env*` do versionamento; usar `.env.example` sem segredos.
- Implementar carregamento de variáveis via ambiente/secret manager; bloquear leitura pública de `.env` via `.htaccess`.
- Forçar HTTPS e definir `session.cookie_secure`, `httponly`, `SameSite=Lax` no login.

## 2. Padronização de Endpoints
- Aplicar padrão JSON (header + `exit;`) e validação `json_decode` a todos os `api_*.php` restantes.
- Injetar `Logger` em todos os endpoints e substituir `error_log` por `Logger::error/info`.
- Centralizar middleware de autenticação/CSRF para APIs (ex.: incluir `bootstrap.php` ou um `api_init.php`).

## 3. Frontend/AJAX
- Incluir `js/ajax-helper.js` em todas as páginas ativas e remover chamadas jQuery diretas.
- Adicionar feedback consistente (Swal/toasts) e loaders em ações longas.
- Criar módulo JS único para reutilizar URLs/basePath e tokens CSRF.

## 4. Qualidade e Testes
- Criar suíte de testes automatizados (PHPUnit para modelos/controladores; testes de integração para APIs).
- Adicionar smoke-test CLI (`php artisan-like`) para pingar endpoints principais com credenciais de teste.
- Configurar CI simples (GitHub Actions) para lint de PHP (`php -l **/*.php`) e teste de conexão a serviço fake.

## 5. Deploy e Operação
- Remover deploy via FTP em produção; adotar deploy por pipeline (SFTP/SSH ou container) com artefatos versionados.
- Consolidar scripts de manutenção em uma pasta `scripts/` com README e parâmetros seguros.
- Configurar limpeza automática de logs via cron chamando `Logger::cleanOldLogs(30)`.

## 6. Monitoramento e Observabilidade
- Adicionar captura de exceções e rastreio (Sentry/Rollbar) com ambiente separado dev/stage/prod.
- Registrar ID de requisição/correlação em cada resposta JSON e nos logs.

## 7. Dados e Migração
- Criar migrações incrementais para tabelas extras (planos, projetos, notificações) em vez de scripts avulsos.
- Habilitar índices para colunas de busca frequente (cpf_cnpj, asaas_id, status) já existentes.

## 8. UX/Admin
- Consolidar para uma única versão de UI (admin.php + dashboard_cliente_enhanced.php) e remover cópias futuras.
- Adicionar paginação/filtragem server-side em listas de clientes/projetos.

## 9. Segurança Web
- Validar input de todos os endpoints com filtros (email, cpf/cnpj, telefone) e limitar tamanho de payload.
- Definir cabeçalhos: `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options` no front.

## 10. Documentação
- Manter `documentacao/INDICE_DOCUMENTACAO.md` atualizado e gerar checklist de release (testes, logs, envs) por versão.

# Documentação do Dashboard Admin

## Estrutura do Sistema

### Arquivo Principal: admin.php
- Baseado em `dashboard_admin_simple.php` que estava funcionando
- SPA (Single Page Application) com show/hide de seções
- Sem AJAX complexo - todas as seções carregadas no HTML

### Estrutura de Cada Seção

Cada seção deve ter:
1. **Header com título dinâmico** (aparece em todas as telas)
2. **Conteúdo específico da seção**
3. **Classe `section-content`** para controle de visibilidade
4. **Classe `hidden`** inicialmente (exceto dashboard)

### Seções Implementadas

#### 1. Dashboard (section-dashboard)
- Título: "DASHBOARD ADMINISTRADOR"
- Cards de estatísticas (Ativos, Inadimplentes, Suspensos, MRR)
- Lista de clientes recentes
- Gráficos e métricas

#### 2. Clientes (section-clientes)
- Título: "CLIENTES"
- Tabela completa de clientes
- Filtros e busca
- Ações: Ver ficha, Criar usuário, Excluir

#### 3. Planos (section-planos)
- Título: "PLANOS"
- Lista de planos de hospedagem
- Gerenciamento de planos

#### 4. Assinaturas (section-assinaturas)
- Título: "ASSINATURAS"
- Lista de assinaturas ativas
- Status de pagamento

#### 5. Hospedagem (section-hospedagem)
- Título: "HOSPEDAGEM"
- Gerenciamento de contas cPanel
- Status de servidores

#### 6. Financeiro (section-financeiro)
- Título: "FINANCEIRO"
- Relatórios financeiros
- Cobranças e pagamentos

#### 7. Integrações (section-integracoes)
- Título: "INTEGRAÇÕES"
- **Asaas**: Card em grid (não separado)
- **SMTP**: Em breve
- Grid 2 colunas responsivo

#### 8. Logs/Eventos (section-logs)
- Título: "LOGS / EVENTOS"
- Histórico de ações
- Eventos do sistema

#### 9. E-mails (section-emails)
- Título: "E-MAILS"
- Templates de e-mail
- Histórico de envios

#### 10. Chamados (section-chamados)
- Título: "CHAMADOS"
- Sistema de suporte
- Tickets abertos

#### 11. Configurações (section-configuracoes)
- Título: "CONFIGURAÇÕES"
- Configurações gerais do sistema

### JavaScript - showSection()

```javascript
function showSection(sectionName) {
    // Esconder todas as seções
    document.querySelectorAll('.section-content').forEach(section => {
        section.classList.add('hidden');
    });
    
    // Mostrar seção selecionada
    const targetSection = document.getElementById('section-' + sectionName);
    if (targetSection) {
        targetSection.classList.remove('hidden');
    }
    
    // Atualizar menu ativo
    document.querySelectorAll('.menu-item').forEach(item => {
        item.classList.remove('active', 'bg-blue-600', 'text-white');
        item.classList.add('text-gray-700');
    });
    
    const activeItem = document.querySelector(`[data-section="${sectionName}"]`);
    if (activeItem) {
        activeItem.classList.add('active', 'bg-blue-600', 'text-white');
        activeItem.classList.remove('text-gray-700');
    }
}
```

### Estrutura do Header (Barra de Título)

```html
<header class="bg-white border-b border-gray-200 px-8 py-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">TÍTULO DA SEÇÃO</h1>
            <p class="text-sm text-gray-500 mt-1">Descrição da seção</p>
        </div>
        <div class="flex items-center space-x-4">
            <!-- Botões de ação (opcional) -->
        </div>
    </div>
</header>
```

### Query de Clientes

```php
// Listar clientes
$stmt = $pdo->query("SELECT * FROM clients ORDER BY created_at DESC");
$clients = $stmt->fetchAll();
```

### Segurança Implementada

1. **Verificação de sessão**: Todas as páginas verificam `$_SESSION['user_id']` e `$_SESSION['role']`
2. **Escape de HTML**: Uso de `htmlspecialchars()` em todas as saídas
3. **Prepared Statements**: PDO com prepared statements para queries
4. **Validação de role**: Apenas admins podem acessar o dashboard
5. **HTTPS**: Redirecionamento forçado via .htaccess
6. **Session timeout**: Timeout de sessão configurado
7. **CSRF Protection**: Tokens CSRF em formulários (a implementar)

### Arquivos Necessários

**Principais:**
- `admin.php` - Dashboard principal
- `login.php` - Login do sistema
- `.env` - Configurações sensíveis (API keys)
- `.htaccess` - Rewrite rules e segurança

**APIs:**
- `api_clientes.php` - CRUD de clientes
- `api_planos.php` - CRUD de planos
- `config_asaas.php` - Configuração Asaas

**Utilitários:**
- `sync_asaas.php` - Sincronização com Asaas
- `webhook_asaas.php` - Webhook do Asaas
- `cron_sync_asaas.php` - Cron de sincronização

### Arquivos para Deletar (Temporários/Duplicados)

**Deploy scripts antigos:**
- deploy_*.php (manter apenas os essenciais)

**Versões antigas:**
- admin_simple.php (já incorporado)
- admin_original_visual.php (já incorporado)
- dashboard_*.php (exceto dashboard_admin_simple.php)
- login_*.php (exceto login.php)

**Debug/Test:**
- debug_*.php
- test_*.php

**Backups:**
- *.backup (mover para pasta backups/)

### Próximos Passos

1. ✅ Criar admin.php limpo baseado em dashboard_admin_simple.php
2. ✅ Garantir que todas as seções têm header com título
3. ✅ Manter integrações em grid (versão que estava boa)
4. ✅ Limpar arquivos desnecessários
5. ✅ Revisar segurança
6. ✅ Deploy e teste

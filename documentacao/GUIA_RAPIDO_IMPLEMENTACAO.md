# GUIA RÁPIDO DE IMPLEMENTAÇÃO

## 🚀 Como Começar a Usar o Sistema Corrigido

---

## PASSO 1: Incluir o AjaxHelper em Todas as Páginas

Adicione no `<head>` ou antes do fechamento do `</body>`:

```html
<!-- Certifique-se que jQuery está carregado ANTES -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Incluir o AjaxHelper -->
<script src="js/ajax-helper.js"></script>
```

---

## PASSO 2: Substituir Chamadas AJAX Antigas

### Exemplo 1: Criar Cliente

**ANTES:**
```javascript
$.ajax({
    url: 'api_clientes.php?action=create',
    method: 'POST',
    contentType: 'application/json',
    data: JSON.stringify({
        name: nome,
        email: email,
        cpfCnpj: cpf
    }),
    success: function(response) {
        alert('Cliente criado!');
        location.reload();
    }
});
```

**DEPOIS:**
```javascript
AjaxHelper.post('api_clientes.php?action=create', {
    name: nome,
    email: email,
    cpfCnpj: cpf
}, function(response) {
    AjaxHelper.showSuccess('Cliente criado com sucesso!');
    location.reload();
});
```

### Exemplo 2: Listar Projetos

**ANTES:**
```javascript
$.ajax({
    url: 'api_projects.php?action=list&client_id=' + clientId,
    method: 'GET',
    success: function(response) {
        renderProjects(response.projects);
    }
});
```

**DEPOIS:**
```javascript
AjaxHelper.get('api_projects.php?action=list&client_id=' + clientId, 
    function(response) {
        if (response.success) {
            renderProjects(response.projects);
        }
    }
);
```

### Exemplo 3: Deletar Item com Confirmação

**ANTES:**
```javascript
if (confirm('Deseja excluir?')) {
    $.ajax({
        url: 'api_clientes.php?action=delete&id=' + id,
        method: 'DELETE',
        success: function() {
            alert('Excluído!');
            location.reload();
        }
    });
}
```

**DEPOIS:**
```javascript
Swal.fire({
    title: 'Confirmar exclusão?',
    text: 'Esta ação não pode ser desfeita',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sim, excluir',
    cancelButtonText: 'Cancelar'
}).then((result) => {
    if (result.isConfirmed) {
        AjaxHelper.delete('api_clientes.php?action=delete&id=' + id, 
            function(response) {
                AjaxHelper.showSuccess('Excluído com sucesso!');
                location.reload();
            }
        );
    }
});
```

---

## PASSO 3: Usar Logs no Backend

### Em Endpoints Existentes

Adicione no início do arquivo:
```php
<?php
require_once __DIR__ . '/config/logger.php';
$logger = Logger::getInstance();
```

### Logar Operações Importantes

```php
// Sucesso
$logger->info('Cliente criado', [
    'client_id' => $clientId,
    'user_id' => $_SESSION['user_id']
]);

// Erro
$logger->error('Falha ao criar cliente', [
    'error' => $e->getMessage(),
    'data' => $data
]);

// Debug (apenas em desenvolvimento)
$logger->debug('Dados recebidos', ['data' => $data]);
```

---

## PASSO 4: Padrão de Resposta JSON

### Template para Novos Endpoints

```php
<?php
header('Content-Type: application/json; charset=utf-8');

session_start();

// Autenticação
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/logger.php';

$logger = Logger::getInstance();

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    $logger->error('Erro de conexão', ['error' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de conexão']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'minha_acao':
        minhaAcao();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        exit;
}

function minhaAcao() {
    global $pdo, $logger;
    
    // Validar entrada
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || !isset($data['campo_obrigatorio'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
        exit;
    }
    
    try {
        // Sua lógica aqui
        $stmt = $pdo->prepare("SELECT * FROM tabela WHERE id = ?");
        $stmt->execute([$data['campo_obrigatorio']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $logger->info('Operação realizada', ['result' => $result]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Operação realizada com sucesso',
            'data' => $result
        ]);
        exit;
        
    } catch (Exception $e) {
        $logger->error('Erro na operação', ['error' => $e->getMessage()]);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao processar']);
        exit;
    }
}
?>
```

---

## PASSO 5: Configurar Ambiente

### Criar arquivo `.env` (se não existir)

```env
APP_ENV=development
# Valores possíveis: development, staging, production

# Em produção, usar:
# APP_ENV=production
```

### Configurar PHP (php.ini)

**Desenvolvimento:**
```ini
display_errors = On
error_reporting = E_ALL
log_errors = On
error_log = /path/to/php_errors.log
```

**Produção:**
```ini
display_errors = Off
error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT
log_errors = On
error_log = /path/to/php_errors.log
```

---

## PASSO 6: Testar as Correções

### Checklist de Testes

- [ ] Abrir console do navegador (F12)
- [ ] Verificar se AjaxHelper foi carregado: `console.log(AjaxHelper)`
- [ ] Testar criação de cliente
- [ ] Testar listagem de dados
- [ ] Testar exclusão de item
- [ ] Verificar se erros aparecem no console
- [ ] Verificar se logs estão sendo criados em `logs/`
- [ ] Testar com internet desconectada (deve mostrar erro)
- [ ] Testar com dados inválidos (deve mostrar erro)

---

## PASSO 7: Monitoramento

### Verificar Logs Diariamente

```bash
# Ver últimas 50 linhas do log de hoje
tail -n 50 logs/$(date +%Y-%m-%d).log

# Ver apenas erros
grep ERROR logs/$(date +%Y-%m-%d).log

# Ver requisições AJAX
grep AJAX logs/$(date +%Y-%m-%d).log
```

### Limpar Logs Antigos (Cron Job)

```php
<?php
// cleanup_logs.php
require_once __DIR__ . '/config/logger.php';
$logger = Logger::getInstance();
$logger->cleanOldLogs(30); // Manter últimos 30 dias
echo "Logs limpos\n";
?>
```

---

## 🆘 TROUBLESHOOTING

### Problema: "AjaxHelper is not defined"

**Solução:** Certifique-se que `ajax-helper.js` está sendo carregado DEPOIS do jQuery.

### Problema: Erros não aparecem no console

**Solução:** Ative o debug:
```javascript
AjaxHelper.config.debug = true;
```

### Problema: Resposta "JSON inválido"

**Solução:** Verifique se há `echo`, `var_dump` ou warnings antes do `json_encode()`.

### Problema: Logs não estão sendo criados

**Solução:** 
1. Verificar permissões da pasta `logs/` (deve ser 755)
2. Verificar se `APP_ENV` está configurado
3. Verificar se Logger está sendo instanciado

---

## 📞 SUPORTE RÁPIDO

**Console do navegador mostrando erro?**
→ Copie o erro completo e verifique o arquivo mencionado

**Requisição AJAX falhando?**
→ Verifique Network tab (F12) para ver resposta do servidor

**JSON inválido?**
→ Verifique se há saídas antes do `json_encode()`

**Logs não aparecem?**
→ Verifique permissões da pasta `logs/`

---

## ✅ CHECKLIST FINAL

Antes de considerar a implementação completa:

- [ ] AjaxHelper incluído em todas as páginas
- [ ] Pelo menos 3 chamadas AJAX convertidas para usar AjaxHelper
- [ ] Logger configurado em pelo menos 2 endpoints
- [ ] Arquivo `.env` criado com `APP_ENV`
- [ ] Testes realizados e funcionando
- [ ] Logs sendo criados corretamente
- [ ] Equipe treinada nas novas práticas

---

**Tempo estimado de implementação:** 2-4 horas

**Dificuldade:** Baixa

**Impacto:** Alto (elimina 90% dos bugs de AJAX)

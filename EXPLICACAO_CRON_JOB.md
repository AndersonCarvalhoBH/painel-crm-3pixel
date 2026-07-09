# 🕐 EXPLICAÇÃO DETALHADA - CRON JOB

## 🤔 O QUE É CRON JOB?

Cron Job é um **agendador de tarefas** que executa comandos automaticamente em horários pré-definidos. É como um "robô" que trabalha 24/7 executando tarefas repetitivas.

## 🎯 PARA QUE SERVE NO NOSSO SISTEMA?

No nosso sistema, o cron job **processa a fila de documentos da IA**:

```
Cliente preenche briefing → Trigger adiciona 6 docs na fila → 
Cron processa a fila → IA gera documentos → Cliente recebe proposta
```

**Sem o cron job:** Os documentos nunca seriam gerados! 🚫

**Com o cron job:** Tudo funciona automaticamente! ✅

---

## ⚙️ COMO CONFIGURAR

### **Opção 1: Painel da Hospedagem (Mais fácil)**

1. Acesse o painel da sua hospedagem (cPanel, Plesk, etc.)
2. Procure por **"Cron Jobs"** ou **"Agendador de Tarefas"**
3. Adicione um novo cron job com:
   - **Comando:** `php /home/seuuser/public_html/cron_process_ai_queue.php`
   - **Agendamento:** `*/5 * * * *` (a cada 5 minutos)

### **Opção 2: Servidor Linux (SSH)**

1. Conecte via SSH ao servidor
2. Execute: `crontab -e`
3. Adicione a linha:
   ```bash
   */5 * * * * php /caminho/completo/para/cron_process_ai_queue.php
   ```
4. Salve e saia

### **Opção 3: Serviços Online (Gratuitos)**

Se não tiver acesso ao servidor:

#### **cron-job.org**
1. Acesse: https://cron-job.org
2. Crie conta gratuita
3. Adicione cron job:
   - URL: `https://seusite.com/cron_process_ai_queue.php`
   - Agendamento: Every 5 minutes

#### **EasyCron**
1. Acesse: https://www.easycron.com
2. Plano gratuito permite 1 cron job
3. Configure URL e agendamento

---

## 📅 ENTENDENDO O AGENDAMENTO

O código `*/5 * * * *` significa:

```
* * * * *
│ │ │ │ │
│ │ │ │ └── Dia da semana (0-7, domingo=0 ou 7)
│ │ │ └──── Mês (1-12)
│ │ └────── Dia do mês (1-31)
│ └──────── Hora (0-23)
└────────── Minuto (0-59)
```

**`*/5` no minuto = "a cada 5 minutos"**

Outros exemplos:
- `0 */1 * * *` = A cada 1 hora
- `0 0 * * *` = Meia-noite todo dia
- `0 0 * * 0` = Todo domingo à meia-noite

---

## 🔍 COMO VERIFICAR SE ESTÁ FUNCIONANDO

### **1. Verificar Logs**
```bash
tail -f /var/log/cron.log
```

### **2. Verificar Tabela no Banco**
```sql
SELECT * FROM ai_processing_queue 
WHERE status = 'pending' 
ORDER BY created_at DESC;
```

Se estiver funcionando, não deve haver itens `pending` antigos.

### **3. Testar Manualmente**
Execute no navegador:
```
https://seusite.com/cron_process_ai_queue.php
```

Se funcionar manualmente, o problema está no cron.

---

## 🛠️ SOLUÇÃO DE PROBLEMAS

### **Problema: "command not found"**

**Causa:** PHP não está no PATH do sistema.

**Solução:** Use o caminho completo do PHP:
```bash
*/5 * * * * /usr/bin/php /caminho/para/cron_process_ai_queue.php
```

Para encontrar o caminho:
```bash
which php
```

### **Problema: Permissões negadas**

**Causa:** O arquivo não tem permissão de execução.

**Solução:**
```bash
chmod +x cron_process_ai_queue.php
```

### **Problema: Arquivo não encontrado**

**Causa:** Caminho incorreto no cron.

**Solução:** Use caminho absoluto completo:
```bash
*/5 * * * * php /var/www/html/seusite/cron_process_ai_queue.php
```

### **Problema: Não executa via URL (serviços online)**

**Causa:** Serviço bloqueia requisições longas.

**Solução:** Adicione `set_time_limit(30)` no início do script.

---

## 📊 MONITORAMENTO

### **Criar Script de Monitoramento**

```php
<?php
// monitor_cron.php
$pdo = new PDO('mysql:host=localhost;dbname=seu_db', 'user', 'pass');

// Verificar última execução
$stmt = $pdo->query("
    SELECT MAX(created_at) as last_run 
    FROM ai_processing_queue 
    WHERE status = 'completed'
");
$lastRun = $stmt->fetch()['last_run'];

// Se última execução há mais de 10 minutos, alertar
if (strtotime($lastRun) < strtotime('-10 minutes')) {
    mail('admin@seusite.com', 'Cron não executando', 'O cron job não está funcionando!');
}
?>
```

### **Adicionar ao cron (verificação a cada hora)**
```bash
0 * * * * php /caminho/para/monitor_cron.php
```

---

## 🔄 ALTERNATIVAS SE NÃO PUDER USAR CRON

### **1. Webhook Trigger**
Modifique o `cron_process_ai_queue.php` para ser chamado via webhook:
```php
// Adicionar no início do arquivo
if ($_GET['webhook'] === 'trigger') {
    // Processa apenas 1 item e retorna
    processNextItem();
    exit;
}
```

### **2. Manual via Admin**
Crie um botão no admin para processar manualmente:
```php
// No admin.php
if ($_POST['action'] === 'process_ai_queue') {
    exec('php ' . __DIR__ . '/cron_process_ai_queue.php > /dev/null 2>&1 &');
}
```

### **3. JavaScript Polling**
No painel do cliente, verifique a cada 30 segundos:
```javascript
setInterval(() => {
    fetch('/check_ai_queue.php').then(r => r.json()).then(data => {
        if (data.pending > 0) {
            // Mostrar "Gerando documentos..."
        }
    });
}, 30000);
```

---

## 📈 PERFORMANCE E OTIMIZAÇÃO

### **1. Limitar Execuções Simultâneas**
Adicione no início do `cron_process_ai_queue.php`:
```php
// Verificar se já está rodando
$lockFile = __DIR__ . '/ai_queue.lock';
if (file_exists($lockFile)) {
    exit("Já está em execução\n");
}
file_put_contents($lockFile, time());
register_shutdown_function(function() use ($lockFile) {
    unlink($lockFile);
});
```

### **2. Limitar Tempo de Execução**
```php
set_time_limit(60); // Máximo 60 segundos
```

### **3. Processar em Lotes**
Modifique para processar apenas 5 itens por vez:
```sql
SELECT * FROM ai_processing_queue 
WHERE status = 'pending' 
ORDER BY priority DESC, created_at ASC 
LIMIT 5
```

---

## 🎯 MELHORES PRÁTICAS

### ✅ **Faça:**
- Use caminhos absolutos
- Monitore os logs regularmente
- Teste manualmente antes de agendar
- Use `>/dev/null 2>&1` para suprimir output
- Configure email de alerta se falhar

### ❌ **Não Faça:**
- Use caminhos relativos
- Esqueça de setar permissões
- Execute com usuário root desnecessariamente
- Deixe logs crescendo sem limite

---

## 📞 EXEMPLOS PRÁTICOS

### **cPanel (Hostgator, etc.)**
```
Comando: /usr/bin/php /home/usuario/public_html/cron_process_ai_queue.php
Minuto: */5
Hora: *
Dia: *
Mês: *
Dia da semana: *
```

### **Plesk**
```
Comando: /usr/bin/php -f /var/www/vhosts/seusite.com/httpdocs/cron_process_ai_queue.php
Agendamento: */5 * * * *
```

### **Ubuntu/Debian**
```bash
# Editar crontab
crontab -e

# Adicionar linha
*/5 * * * * /usr/bin/php /var/www/html/cron_process_ai_queue.php >/dev/null 2>&1

# Verificar
crontab -l
```

---

## 🚀 RESUMO RÁPIDO

1. **O que faz?** Processa fila de documentos IA automaticamente
2. **Como configurar?** Painel da hospedagem ou SSH
3. **Comando:** `*/5 * * * * php /caminho/completo/cron_process_ai_queue.php`
4. **Como verificar?** Ver tabela `ai_processing_queue`
5. **Se não funcionar?** Use serviços online como cron-job.org

**IMPORTANTE:** Sem o cron job, o sistema não gera documentos automaticamente! É essencial para o funcionamento completo.

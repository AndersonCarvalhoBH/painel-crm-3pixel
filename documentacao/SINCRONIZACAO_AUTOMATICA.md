# 🔄 Sincronização Automática com Asaas

## 📋 Visão Geral

Sistema de sincronização automática que executa a cada **5 minutos** para manter o banco de dados local atualizado com os dados do Asaas.

---

## ✨ Funcionalidades

### 1️⃣ **Sincronização de Clientes**
- ✅ Busca todos os clientes do Asaas
- ✅ Cria novos clientes no banco local
- ✅ Atualiza dados de clientes existentes
- ✅ Mantém histórico de origem (Asaas)

### 2️⃣ **Sincronização de Cobranças/Faturas**
- ✅ Busca cobranças dos últimos 30 dias
- ✅ Cria novas cobranças no banco local
- ✅ Atualiza status de cobranças existentes
- ✅ Vincula cobranças aos clientes
- ✅ Armazena URLs de boleto e fatura

### 3️⃣ **Atualização de Status**
- ✅ Marca clientes como inadimplentes automaticamente
- ✅ Baseado em cobranças vencidas (OVERDUE)
- ✅ Atualização em tempo real

---

## 🗂️ Estrutura de Dados

### Tabela: `payments`
Criada automaticamente na primeira execução:

```sql
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asaas_id VARCHAR(255) UNIQUE NOT NULL,
    client_id INT,
    customer_asaas_id VARCHAR(255),
    customer_name VARCHAR(255),
    value DECIMAL(10,2),
    net_value DECIMAL(10,2),
    description TEXT,
    billing_type VARCHAR(50),
    status VARCHAR(50),
    due_date DATE,
    payment_date DATE,
    invoice_url TEXT,
    bank_slip_url TEXT,
    pix_qrcode TEXT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    INDEX idx_asaas_id (asaas_id),
    INDEX idx_client_id (client_id),
    INDEX idx_status (status),
    FOREIGN KEY (client_id) REFERENCES clients(id)
);
```

---

## 🚀 Configuração

### **Passo 1: Upload dos Arquivos**
Faça upload dos seguintes arquivos para o servidor:
- `cron_sync_asaas.php` - Script de sincronização
- `.env` - Arquivo com a API Key do Asaas

### **Passo 2: Criar Diretório de Logs**
```bash
mkdir -p logs
chmod 755 logs
```

### **Passo 3: Configurar Permissões**
```bash
chmod 755 cron_sync_asaas.php
chmod 644 .env
```

### **Passo 4: Testar Manualmente**
Antes de configurar o cron, teste o script:
```bash
php cron_sync_asaas.php
```

Verifique o log:
```bash
cat logs/cron_sync.log
```

### **Passo 5: Configurar Cron Job**

#### **Opção A: Via Terminal (SSH)**
```bash
crontab -e
```

Adicione a linha:
```
*/5 * * * * /usr/bin/php /home/pixeldes/public_html/cron_sync_asaas.php >> /home/pixeldes/public_html/logs/cron_output.log 2>&1
```

#### **Opção B: Via cPanel**
1. Acesse o **cPanel**
2. Procure por **"Cron Jobs"** ou **"Tarefas Cron"**
3. Adicione um novo cron job:
   - **Minuto:** `*/5`
   - **Hora:** `*`
   - **Dia:** `*`
   - **Mês:** `*`
   - **Dia da Semana:** `*`
   - **Comando:** `/usr/bin/php /home/pixeldes/public_html/cron_sync_asaas.php`

---

## 📊 Logs e Monitoramento

### **Arquivo de Log Principal**
`logs/cron_sync.log`

Exemplo de saída:
```
[2026-01-23 18:35:00] === INÍCIO DA SINCRONIZAÇÃO AUTOMÁTICA ===
[2026-01-23 18:35:01] ✅ Conexão com banco de dados estabelecida
[2026-01-23 18:35:01] ✅ API Key do Asaas carregada
[2026-01-23 18:35:02] --- SINCRONIZANDO CLIENTES ---
[2026-01-23 18:35:05] ✅ Clientes sincronizados: 3 novos, 12 atualizados
[2026-01-23 18:35:06] --- SINCRONIZANDO COBRANÇAS ---
[2026-01-23 18:35:10] ✅ Cobranças sincronizadas: 8 novas, 15 atualizadas
[2026-01-23 18:35:11] --- ATUALIZANDO STATUS DOS CLIENTES ---
[2026-01-23 18:35:11] ✅ Status dos clientes atualizado
[2026-01-23 18:35:11] === SINCRONIZAÇÃO CONCLUÍDA COM SUCESSO ===
```

### **Verificar se o Cron está Rodando**
```bash
# Ver logs recentes
tail -f logs/cron_sync.log

# Ver últimas 50 linhas
tail -n 50 logs/cron_sync.log

# Verificar crons configurados
crontab -l
```

---

## ⚙️ Configurações Avançadas

### **Alterar Frequência**

**A cada 1 minuto** (não recomendado):
```
* * * * * /usr/bin/php /caminho/cron_sync_asaas.php
```

**A cada 10 minutos**:
```
*/10 * * * * /usr/bin/php /caminho/cron_sync_asaas.php
```

**A cada 15 minutos**:
```
*/15 * * * * /usr/bin/php /caminho/cron_sync_asaas.php
```

**A cada 30 minutos**:
```
*/30 * * * * /usr/bin/php /caminho/cron_sync_asaas.php
```

**A cada hora**:
```
0 * * * * /usr/bin/php /caminho/cron_sync_asaas.php
```

### **Alterar Período de Sincronização de Cobranças**

No arquivo `cron_sync_asaas.php`, linha ~180:
```php
// Buscar cobranças dos últimos 30 dias
$dateFrom = date('Y-m-d', strtotime('-30 days'));
```

Altere para:
- `-7 days` - Última semana
- `-60 days` - Últimos 2 meses
- `-90 days` - Últimos 3 meses

---

## 🔧 Solução de Problemas

### **Problema: Cron não está executando**
**Solução:**
1. Verifique se o caminho do PHP está correto:
   ```bash
   which php
   ```
2. Verifique as permissões do arquivo
3. Verifique os logs do sistema:
   ```bash
   grep CRON /var/log/syslog
   ```

### **Problema: Erro de conexão com banco**
**Solução:**
1. Verifique as credenciais no arquivo `cron_sync_asaas.php`
2. Teste a conexão manualmente
3. Verifique se o IP do servidor está liberado no banco

### **Problema: API Key inválida**
**Solução:**
1. Verifique o arquivo `.env`
2. Confirme que a API Key está correta no Asaas
3. Verifique se está usando sandbox ou produção

### **Problema: Tabela payments não existe**
**Solução:**
O script cria a tabela automaticamente na primeira execução. Se houver erro:
```sql
-- Execute manualmente no banco
CREATE TABLE IF NOT EXISTS payments (
    -- (ver estrutura completa acima)
);
```

---

## 📈 Benefícios

✅ **Dados sempre atualizados** - Sincronização a cada 5 minutos  
✅ **Automático** - Não precisa intervenção manual  
✅ **Confiável** - Sistema de logs para monitoramento  
✅ **Eficiente** - Apenas atualiza o que mudou  
✅ **Escalável** - Suporta grande volume de dados  
✅ **Rastreável** - Histórico completo em logs  

---

## 🎯 Próximos Passos

Após configurar a sincronização automática:

1. ✅ Monitore os logs nas primeiras horas
2. ✅ Verifique se os dados estão sendo atualizados
3. ✅ Ajuste a frequência se necessário
4. ✅ Configure alertas para erros (opcional)
5. ✅ Faça backup regular do banco de dados

---

## 📞 Suporte

Se encontrar problemas:
1. Verifique os logs em `logs/cron_sync.log`
2. Execute o script manualmente para debug
3. Verifique a documentação do Asaas
4. Entre em contato com o suporte técnico

---

**Sistema de Sincronização Automática v1.0**  
*Desenvolvido para 3 Pixel Design*

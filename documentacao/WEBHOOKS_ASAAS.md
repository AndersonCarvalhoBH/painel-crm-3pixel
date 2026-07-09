# 📡 Guia Completo de Webhooks do Asaas

## 📋 Índice
1. [O que são Webhooks?](#o-que-são-webhooks)
2. [Por que usar Webhooks?](#por-que-usar-webhooks)
3. [Eventos Disponíveis](#eventos-disponíveis)
4. [Configuração no Asaas](#configuração-no-asaas)
5. [Implementação no Sistema](#implementação-no-sistema)
6. [Segurança](#segurança)
7. [Testes](#testes)
8. [Troubleshooting](#troubleshooting)

---

## 🤔 O que são Webhooks?

Webhooks são notificações automáticas que o Asaas envia para o seu sistema quando eventos importantes acontecem, como:
- Um pagamento foi confirmado
- Uma cobrança venceu
- Um cliente foi atualizado
- Uma assinatura foi cancelada

Em vez de ficar consultando a API do Asaas constantemente (polling), o Asaas **avisa você automaticamente** quando algo acontece.

---

## 💡 Por que usar Webhooks?

### ✅ **SIM, você PRECISA configurar webhooks para:**

1. **Atualização em Tempo Real**
   - Saber imediatamente quando um pagamento é confirmado
   - Atualizar status de assinaturas automaticamente
   - Sincronizar dados sem delay

2. **Economia de Recursos**
   - Não precisa ficar consultando a API constantemente
   - Reduz custos de processamento
   - Evita atingir limites de requisições da API

3. **Melhor Experiência do Usuário**
   - Cliente vê status atualizado instantaneamente
   - Liberação automática de serviços após pagamento
   - Notificações em tempo real

4. **Automação Completa**
   - Enviar e-mails automáticos
   - Ativar/suspender serviços
   - Gerar relatórios em tempo real

---

## 📢 Eventos Disponíveis

### **Pagamentos (PAYMENT)**
- `PAYMENT_CREATED` - Cobrança criada
- `PAYMENT_UPDATED` - Cobrança atualizada
- `PAYMENT_CONFIRMED` - Pagamento confirmado
- `PAYMENT_RECEIVED` - Pagamento recebido
- `PAYMENT_OVERDUE` - Cobrança vencida
- `PAYMENT_DELETED` - Cobrança removida
- `PAYMENT_RESTORED` - Cobrança restaurada
- `PAYMENT_REFUNDED` - Pagamento estornado
- `PAYMENT_RECEIVED_IN_CASH` - Pagamento recebido em dinheiro
- `PAYMENT_CHARGEBACK_REQUESTED` - Chargeback solicitado
- `PAYMENT_CHARGEBACK_DISPUTE` - Contestação de chargeback
- `PAYMENT_AWAITING_CHARGEBACK_REVERSAL` - Aguardando reversão
- `PAYMENT_DUNNING_RECEIVED` - Recuperação de inadimplência
- `PAYMENT_DUNNING_REQUESTED` - Solicitação de recuperação
- `PAYMENT_BANK_SLIP_VIEWED` - Boleto visualizado
- `PAYMENT_CHECKOUT_VIEWED` - Checkout visualizado

### **Assinaturas (SUBSCRIPTION)**
- `SUBSCRIPTION_CREATED` - Assinatura criada
- `SUBSCRIPTION_UPDATED` - Assinatura atualizada
- `SUBSCRIPTION_DELETED` - Assinatura removida

### **Transferências (TRANSFER)**
- `TRANSFER_CREATED` - Transferência criada
- `TRANSFER_PENDING` - Transferência pendente
- `TRANSFER_IN_BANK_PROCESSING` - Em processamento
- `TRANSFER_DONE` - Transferência concluída
- `TRANSFER_FAILED` - Transferência falhou
- `TRANSFER_CANCELLED` - Transferência cancelada

### **Antecipações (BILL)**
- `BILL_CREATED` - Antecipação criada
- `BILL_UPDATED` - Antecipação atualizada
- `BILL_APPROVED` - Antecipação aprovada
- `BILL_REPROVED` - Antecipação reprovada

---

## ⚙️ Configuração no Asaas

### **Passo 1: Acessar Configurações**

1. Faça login no Asaas: https://www.asaas.com
2. Vá em **Configurações** (ícone de engrenagem)
3. Clique em **Integrações** no menu lateral
4. Selecione **Webhooks**

### **Passo 2: Criar Novo Webhook**

1. Clique em **"Novo Webhook"**
2. Preencha os dados:

```
URL de Callback: https://painel.3pixeldesign.com.br/webhook_asaas.php
E-mail para notificações: seu-email@dominio.com
Status: Ativo
```

### **Passo 3: Selecionar Eventos**

**Eventos Essenciais para o Sistema:**

✅ **Pagamentos:**
- `PAYMENT_CONFIRMED` - Para liberar serviços
- `PAYMENT_RECEIVED` - Para atualizar saldo
- `PAYMENT_OVERDUE` - Para suspender serviços
- `PAYMENT_REFUNDED` - Para processar estornos

✅ **Assinaturas:**
- `SUBSCRIPTION_CREATED` - Nova assinatura
- `SUBSCRIPTION_UPDATED` - Mudança de plano
- `SUBSCRIPTION_DELETED` - Cancelamento

### **Passo 4: Configurar Autenticação**

O Asaas envia um token de autenticação no header:
```
asaas-access-token: SEU_TOKEN_AQUI
```

**Importante:** Guarde este token para validar as requisições!

### **Passo 5: Salvar e Testar**

1. Clique em **"Salvar"**
2. Use o botão **"Testar Webhook"** para verificar se está funcionando
3. Verifique os logs de requisições

---

## 💻 Implementação no Sistema

### **Arquivo: webhook_asaas.php**

Este arquivo já foi criado e está pronto para receber as notificações do Asaas.

**Localização:** `/webhook_asaas.php`

**O que ele faz:**

1. ✅ Recebe notificações do Asaas
2. ✅ Valida o token de autenticação
3. ✅ Processa cada tipo de evento
4. ✅ Atualiza o banco de dados
5. ✅ Registra logs para auditoria
6. ✅ Envia resposta HTTP 200 (sucesso)

### **Fluxo de Processamento**

```
┌─────────────┐
│   ASAAS     │
│  (Evento)   │
└──────┬──────┘
       │
       ▼
┌─────────────────────┐
│ webhook_asaas.php   │
│ - Valida token      │
│ - Identifica evento │
└──────┬──────────────┘
       │
       ▼
┌─────────────────────┐
│ Processa Evento     │
│ - PAYMENT_CONFIRMED │
│ - SUBSCRIPTION_*    │
│ - Etc...            │
└──────┬──────────────┘
       │
       ▼
┌─────────────────────┐
│ Atualiza Banco      │
│ - Status pagamento  │
│ - Status assinatura │
│ - Dados do cliente  │
└──────┬──────────────┘
       │
       ▼
┌─────────────────────┐
│ Ações Automáticas   │
│ - Libera serviço    │
│ - Envia e-mail      │
│ - Atualiza painel   │
└─────────────────────┘
```

### **Exemplo de Payload Recebido**

```json
{
  "event": "PAYMENT_CONFIRMED",
  "payment": {
    "object": "payment",
    "id": "pay_123456789",
    "dateCreated": "2026-01-23",
    "customer": "cus_987654321",
    "subscription": "sub_456789123",
    "installment": null,
    "dueDate": "2026-01-30",
    "value": 79.90,
    "netValue": 75.91,
    "billingType": "CREDIT_CARD",
    "status": "CONFIRMED",
    "description": "Plano Profissional - Janeiro/2026",
    "confirmedDate": "2026-01-23",
    "transactionReceiptUrl": "https://...",
    "invoiceUrl": "https://...",
    "invoiceNumber": "12345"
  }
}
```

---

## 🔒 Segurança

### **1. Validação de Token**

O webhook **SEMPRE** valida o token antes de processar:

```php
$receivedToken = $_SERVER['HTTP_ASAAS_ACCESS_TOKEN'] ?? '';
if ($receivedToken !== $expectedToken) {
    http_response_code(401);
    exit('Unauthorized');
}
```

### **2. Validação de IP (Opcional)**

IPs oficiais do Asaas:
- `177.93.239.0/24`
- `177.93.240.0/24`

### **3. HTTPS Obrigatório**

O Asaas **só envia webhooks para URLs HTTPS**. Seu domínio já tem SSL ✅

### **4. Logs de Auditoria**

Todos os webhooks são registrados em:
- Arquivo: `/logs/webhooks.log`
- Banco: Tabela `webhook_logs`

---

## 🧪 Testes

### **1. Teste Manual no Asaas**

1. Vá em **Configurações > Webhooks**
2. Clique no webhook criado
3. Clique em **"Testar Webhook"**
4. Selecione o evento (ex: `PAYMENT_CONFIRMED`)
5. Clique em **"Enviar Teste"**

### **2. Teste com Pagamento Real**

1. Crie uma cobrança de teste no Asaas
2. Use cartão de teste: `5162306219378829`
3. Confirme o pagamento
4. Verifique se o webhook foi recebido

### **3. Verificar Logs**

```bash
# Ver últimos webhooks recebidos
tail -f /logs/webhooks.log

# Ou consultar no banco
SELECT * FROM webhook_logs ORDER BY created_at DESC LIMIT 10;
```

---

## 🔧 Troubleshooting

### **Problema: Webhook não está sendo recebido**

✅ **Verificações:**

1. **URL está correta?**
   - Deve ser: `https://painel.3pixeldesign.com.br/webhook_asaas.php`
   - Não pode ter espaços ou caracteres especiais

2. **SSL está ativo?**
   - Teste: https://www.ssllabs.com/ssltest/
   - Certificado deve estar válido

3. **Arquivo existe?**
   - Acesse: https://painel.3pixeldesign.com.br/webhook_asaas.php
   - Deve retornar "Webhook Asaas - Aguardando eventos"

4. **Permissões corretas?**
   ```bash
   chmod 644 webhook_asaas.php
   ```

5. **Firewall bloqueando?**
   - Libere IPs do Asaas no firewall

### **Problema: Webhook retorna erro 401**

❌ **Causa:** Token inválido

✅ **Solução:**
1. Verifique o token no arquivo `.env`
2. Compare com o token no Asaas
3. Certifique-se que não tem espaços extras

### **Problema: Webhook retorna erro 500**

❌ **Causa:** Erro no código PHP

✅ **Solução:**
1. Ative logs de erro no PHP
2. Verifique `/logs/webhooks.log`
3. Teste o arquivo manualmente

### **Problema: Eventos não estão sendo processados**

❌ **Causa:** Lógica de processamento com erro

✅ **Solução:**
1. Verifique logs do webhook
2. Teste cada tipo de evento separadamente
3. Valide estrutura do banco de dados

---

## 📊 Monitoramento

### **Dashboard de Webhooks no Asaas**

O Asaas fornece um dashboard com:
- ✅ Total de webhooks enviados
- ✅ Taxa de sucesso/erro
- ✅ Tempo de resposta
- ✅ Últimas requisições

**Acesse:** Configurações > Webhooks > Ver Estatísticas

### **Alertas Recomendados**

Configure alertas para:
- Taxa de erro > 10%
- Tempo de resposta > 5 segundos
- Webhooks não recebidos por > 1 hora

---

## 🎯 Checklist de Implementação

- [ ] Webhook criado no Asaas
- [ ] URL configurada corretamente
- [ ] Eventos essenciais selecionados
- [ ] Token de autenticação configurado
- [ ] Arquivo `webhook_asaas.php` no servidor
- [ ] SSL ativo e válido
- [ ] Teste manual realizado com sucesso
- [ ] Logs funcionando
- [ ] Banco de dados atualizado corretamente
- [ ] Ações automáticas funcionando
- [ ] Monitoramento configurado

---

## 📞 Suporte

**Documentação Oficial do Asaas:**
- https://docs.asaas.com/reference/webhooks

**Suporte Asaas:**
- E-mail: suporte@asaas.com
- Telefone: 0800 878 8840
- Chat: Disponível no painel

**Logs do Sistema:**
- Arquivo: `/logs/webhooks.log`
- Banco: Tabela `webhook_logs`

---

## 🚀 Próximos Passos

Após configurar os webhooks:

1. ✅ Teste com pagamentos reais
2. ✅ Configure e-mails automáticos
3. ✅ Implemente suspensão automática por inadimplência
4. ✅ Crie relatórios de receita em tempo real
5. ✅ Configure notificações push

---

**Data de Criação:** 23/01/2026  
**Versão:** 1.0  
**Autor:** Sistema CRM 3 Pixel Design

# 📡 Guia Passo a Passo - Configurar Webhook no Asaas

## 🎯 Problema: Não encontro a opção "Testar Webhook"

Isso acontece porque você precisa **criar o webhook primeiro**. A opção de teste só aparece **depois** que o webhook é criado e salvo.

---

## 📋 Passo a Passo Completo

### **Passo 1: Acessar Configurações do Asaas**

1. Faça login no Asaas: https://www.asaas.com
2. No menu superior, clique em **Configurações** (ícone de engrenagem ⚙️)
3. No menu lateral esquerdo, clique em **Integrações**
4. Selecione **Webhooks**

### **Passo 2: Criar Novo Webhook**

1. Clique no botão **"Novo Webhook"** (geralmente azul ou verde)
2. Preencha os campos:

```
📝 Nome: Webhook CRM 3 Pixel
🌐 URL de Callback: https://painel.3pixeldesign.com.br/webhook_asaas.php
📧 E-mail para notificações: seu-email@dominio.com
🔄 Status: Ativo
```

### **Passo 3: Selecionar Eventos**

**Eventos Essenciais (marque todos):**

✅ **Pagamentos:**
- `PAYMENT_CREATED` - Cobrança criada
- `PAYMENT_CONFIRMED` - Pagamento confirmado ⭐
- `PAYMENT_RECEIVED` - Pagamento recebido ⭐
- `PAYMENT_OVERDUE` - Cobrança vencida ⭐
- `PAYMENT_REFUNDED` - Pagamento estornado

✅ **Assinaturas:**
- `SUBSCRIPTION_CREATED` - Assinatura criada ⭐
- `SUBSCRIPTION_UPDATED` - Assinatura atualizada ⭐
- `SUBSCRIPTION_DELETED` - Assinatura cancelada ⭐

### **Passo 4: Configurar Autenticação**

1. O Asaas irá gerar um **Token de Acesso**
2. **Copie este token** - ele será usado para validar as requisições
3. **Salve o token** em um lugar seguro

### **Passo 5: Salvar o Webhook**

1. Clique em **"Salvar"** ou **"Criar Webhook"**
2. Aguarde a confirmação de sucesso

### **Passo 6: Testar o Webhook** ✨

**Agora a opção de teste aparecerá:**

1. Na lista de webhooks, encontre o seu webhook
2. Clique sobre ele para abrir os detalhes
3. Você verá várias opções, incluindo **"Testar Webhook"**
4. Clique em **"Testar Webhook"**
5. Selecione um evento para testar (ex: `PAYMENT_CONFIRMED`)
6. Clique em **"Enviar Teste"**

---

## 🔍 Se Ainda Não Encontrar a Opção

### **Verificação 1: Versão do Asaas**

Algumas versões mais antigas do Asaas podem ter interface diferente. Procure por:

- ⚙️ **Configurações** → **API** → **Webhooks**
- ⚙️ **Configurações** → **Desenvolvedores** → **Webhooks**
- ⚙️ **Configurações** → **Integrações** → **API e Webhooks**

### **Verificação 2: Permissões**

Certifique-se que sua conta tem permissões para:
- Acessar configurações
- Gerenciar integrações
- Criar webhooks

### **Verificação 3: Navegador**

Tente usar outro navegador (Chrome/Firefox) ou limpar o cache.

---

## 🚨 Solução Alternativa: Teste Manual

Se não encontrar a opção de teste, você pode testar manualmente:

### **Opção 1: Criar Cobrança de Teste**

1. Vá em **Cobranças** → **Nova Cobrança**
2. Crie uma cobrança de R$ 1,00
3. Use um cartão de teste: `4111111111111111`
4. Confirme o pagamento
5. Verifique se o webhook foi acionado

### **Opção 2: Teste com Cliente Real**

1. Crie um cliente de teste
2. Crie uma assinatura para ele
3. Use o cartão de teste
4. Monitore os logs do webhook

---

## 🔧 Configurar o Token no Sistema

Após criar o webhook no Asaas:

1. **Copie o token** gerado pelo Asaas
2. **Edite o arquivo .env**:
   ```
   ASAAS_API_KEY=seu_token_aqui
   ```
3. **Substitua** o token existente pelo novo

---

## 📊 Verificar se Funcionou

### **1. Verificar Logs**

Execute o script de verificação:
```bash
php verificar_webhook.php
```

### **2. Verificar Arquivo de Logs**

Se funcionou, o arquivo `/logs/webhooks.log` será criado com entradas como:
```
[2026-01-23 13:04:00] Webhook recebido
Dados: {"event":"PAYMENT_CONFIRMED",...}
```

### **3. Verificar Banco**

A tabela `webhook_logs` será criada com os eventos.

---

## 🆘 Se Ainda Não Funcionar

### **Suporte Asaas:**
- 📧 E-mail: suporte@asaas.com
- 📱 Telefone: 0800 878 8840
- 💬 Chat: Disponível no painel

### **Verificações Finais:**

1. ✅ URL está correta e sem espaços
2. ✅ HTTPS está funcionando
3. ✅ Token está correto no .env
4. ✅ Permissões de arquivo OK
5. ✅ Firewall não bloqueia

---

## 🎯 Resumo Rápido

1. **Criar webhook** (não testar ainda)
2. **Salvar webhook** 
3. **Copiar token** gerado
4. **Atualizar .env** com o token
5. **Agora sim** - usar "Testar Webhook"

**A opção de teste só aparece DEPOIS de salvar o webhook!** 🎉

---

## 📞 Ajuda Adicional

Se precisar de ajuda:
1. Tire um print da tela de configurações do Asaas
2. Me envie o print
3. Eu ajudo a encontrar a opção correta

**O webhook está pronto para funcionar, só precisa ser criado no Asaas!** 🚀

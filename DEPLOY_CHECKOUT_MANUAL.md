# 🚀 DEPLOY MANUAL DO SISTEMA DE CHECKOUT

## ⚠️ IMPORTANTE: Arquivos criados localmente precisam ser enviados para produção!

---

## 📋 ARQUIVOS PARA ENVIAR (VIA FTP/CPANEL)

### **1. Pasta `/checkout/` (criar se não existir)**

```
checkout/
├── index.php              ✅ Página principal do checkout
├── process.php            ✅ Processa pagamento + Asaas
├── success.php            ✅ Página de sucesso
├── error.php              ✅ Página de erro
├── webhook.php            ✅ Recebe notificações do Asaas
├── RateLimiter.php        ✅ Sistema de rate limiting
├── AsaasAPI.php           ✅ Integração com Asaas
└── assets/
    ├── checkout.css       ✅ Estilos
    └── checkout.js        ✅ JavaScript/validações
```

### **2. Arquivo de Instalação (raiz do projeto)**

```
install_checkout_tables.php  ✅ Script para criar tabelas
```

### **3. Schema SQL (pasta `/database/`)**

```
database/checkout_schema.sql  ✅ SQL das tabelas
```

---

## 🔧 PASSO A PASSO DO DEPLOY

### **OPÇÃO 1: Via FileZilla/FTP**

1. **Conecte-se ao FTP:**
   - Host: `ftp.3pixeldesign.com.br`
   - Usuário: seu usuário FTP
   - Senha: sua senha FTP

2. **Navegue até a pasta raiz do site:**
   ```
   /public_html/
   ```

3. **Crie a pasta `checkout`:**
   - Botão direito → Criar diretório → `checkout`

4. **Dentro de `checkout`, crie a pasta `assets`:**
   - Entre em `checkout/`
   - Botão direito → Criar diretório → `assets`

5. **Envie os arquivos:**
   - Arraste os arquivos da pasta local `checkout/` para a pasta remota `checkout/`
   - Arraste os arquivos da pasta local `checkout/assets/` para `checkout/assets/`
   - Envie `install_checkout_tables.php` para a raiz
   - Envie `database/checkout_schema.sql` para `database/`

### **OPÇÃO 2: Via cPanel (Gerenciador de Arquivos)**

1. **Acesse o cPanel:**
   ```
   https://painel.3pixeldesign.com.br:2083
   ```

2. **Abra o Gerenciador de Arquivos**

3. **Navegue até `public_html`**

4. **Crie a estrutura de pastas:**
   - Clique em "Nova Pasta" → `checkout`
   - Entre em `checkout/`
   - Clique em "Nova Pasta" → `assets`

5. **Faça upload dos arquivos:**
   - Use o botão "Upload"
   - Selecione todos os arquivos da pasta `checkout/` local
   - Repita para `checkout/assets/`
   - Envie `install_checkout_tables.php` para a raiz

### **OPÇÃO 3: Via Git (se usar repositório)**

```bash
# Adicionar arquivos ao git
git add checkout/
git add install_checkout_tables.php
git add database/checkout_schema.sql

# Commit
git commit -m "Adicionar sistema de checkout externo"

# Push para produção
git push origin main

# No servidor, fazer pull
ssh usuario@servidor
cd /caminho/do/site
git pull origin main
```

---

## 🗄️ CRIAR TABELAS NO BANCO DE DADOS

### **Método 1: Via Navegador (Recomendado)**

1. Acesse no navegador:
   ```
   https://painel.3pixeldesign.com.br/install_checkout_tables.php
   ```

2. O script irá:
   - ✅ Criar tabela `checkout_sessions`
   - ✅ Criar tabela `rate_limits`
   - ✅ Adicionar campos em `plans`
   - ✅ Gerar slugs para os planos

3. Você verá uma mensagem de sucesso

### **Método 2: Via phpMyAdmin**

1. Acesse phpMyAdmin no cPanel

2. Selecione o banco de dados

3. Clique em "SQL"

4. Cole o conteúdo de `database/checkout_schema.sql`

5. Clique em "Executar"

---

## ⚙️ CONFIGURAR VARIÁVEIS DE AMBIENTE

### **Editar arquivo `.env` no servidor:**

```env
# Asaas API
ASAAS_API_KEY=sua_chave_api_aqui
ASAAS_SANDBOX=false  # true para testes, false para produção
ASAAS_WEBHOOK_TOKEN=seu_token_secreto_aqui

# reCAPTCHA (opcional)
RECAPTCHA_SITE_KEY=sua_site_key
RECAPTCHA_SECRET_KEY=sua_secret_key
```

**Como obter as chaves:**

1. **Asaas API Key:**
   - Acesse: https://www.asaas.com
   - Login → Integrações → Chaves de API
   - Copie a chave de **Produção**

2. **Webhook Token:**
   - Crie um token aleatório seguro
   - Exemplo: `wh_3pixel_2024_secure_token_xyz123`

---

## 🔗 CONFIGURAR WEBHOOK NO ASAAS

1. **Acesse o painel do Asaas:**
   ```
   https://www.asaas.com
   ```

2. **Vá em: Integrações → Webhooks**

3. **Clique em "Novo Webhook"**

4. **Configure:**
   ```
   Nome: Checkout 3 Pixel Design
   URL: https://painel.3pixeldesign.com.br/checkout/webhook.php?token=SEU_TOKEN_AQUI
   Versão: v3
   
   Eventos:
   ☑ PAYMENT_CONFIRMED
   ☑ PAYMENT_RECEIVED
   ```

5. **Salve**

---

## ✅ VERIFICAR SE ESTÁ FUNCIONANDO

### **1. Testar Página de Checkout:**

Acesse um dos links:
```
https://painel.3pixeldesign.com.br/checkout/index.php?plan=hospedagem-koli
```

**Deve aparecer:**
- ✅ Página de checkout carregada
- ✅ Detalhes do plano
- ✅ Formulário de cadastro

### **2. Testar Webhook:**

```
https://painel.3pixeldesign.com.br/checkout/webhook.php?token=SEU_TOKEN
```

**Deve aparecer:**
- Mensagem de erro (normal, pois não tem dados)
- Ou criar arquivo `webhook_log.txt`

### **3. Verificar Tabelas:**

No phpMyAdmin, verifique se existem:
- ✅ Tabela `checkout_sessions`
- ✅ Tabela `rate_limits`
- ✅ Campos `checkout_url` e `checkout_enabled` em `plans`

---

## 🧪 FAZER UM TESTE COMPLETO

### **Teste em Sandbox (Recomendado primeiro):**

1. Configure `ASAAS_SANDBOX=true` no `.env`

2. Use a API Key do **Sandbox** do Asaas

3. Acesse um checkout:
   ```
   https://painel.3pixeldesign.com.br/checkout/index.php?plan=hospedagem-koli
   ```

4. Preencha o formulário

5. Escolha PIX como pagamento

6. No painel Asaas Sandbox, simule o pagamento

7. Verifique se:
   - ✅ Cliente foi criado na tabela `clients`
   - ✅ Usuário foi criado na tabela `users`
   - ✅ Assinatura foi criada na tabela `subscriptions`
   - ✅ E-mail foi enviado

### **Teste em Produção:**

1. Configure `ASAAS_SANDBOX=false`

2. Use a API Key de **Produção**

3. Faça um pagamento real de teste (valor baixo)

4. Verifique todo o fluxo

---

## 📊 MONITORAR LOGS

### **Webhook Log:**

Acesse via FTP ou cPanel:
```
checkout/webhook_log.txt
```

**Deve conter:**
- Data/hora das requisições
- Eventos recebidos
- Status do processamento
- Erros (se houver)

---

## 🔒 PERMISSÕES DOS ARQUIVOS

### **Via FTP/cPanel, configure:**

```
Pastas:
checkout/          → 755
checkout/assets/   → 755

Arquivos PHP:
*.php              → 644

Log:
webhook_log.txt    → 666 (criar vazio se não existir)
```

---

## ❌ PROBLEMAS COMUNS

### **1. Erro 404 ao acessar checkout:**
- ✅ Verifique se a pasta `checkout/` existe
- ✅ Verifique se `index.php` está dentro dela
- ✅ Verifique permissões (755 para pasta, 644 para arquivo)

### **2. Erro ao criar tabelas:**
- ✅ Verifique conexão com banco em `config/database.php`
- ✅ Verifique se usuário tem permissão CREATE TABLE
- ✅ Execute SQL manualmente via phpMyAdmin

### **3. Webhook não funciona:**
- ✅ Verifique se URL está correta no Asaas
- ✅ Verifique se token está correto
- ✅ Verifique logs em `webhook_log.txt`
- ✅ Teste URL diretamente no navegador

### **4. E-mail não enviado:**
- ✅ Verifique configuração SMTP do servidor
- ✅ Teste função `mail()` do PHP
- ✅ Verifique spam/lixeira

---

## 📞 SUPORTE

Se precisar de ajuda:

1. Verifique logs em `checkout/webhook_log.txt`
2. Verifique logs do servidor (error_log)
3. Teste cada etapa individualmente
4. Verifique documentação do Asaas

---

## ✅ CHECKLIST FINAL

Antes de considerar concluído:

- [ ] Todos os arquivos enviados para o servidor
- [ ] Tabelas criadas no banco de dados
- [ ] Variáveis de ambiente configuradas (.env)
- [ ] Webhook configurado no Asaas
- [ ] Teste de checkout completo realizado
- [ ] Webhook recebendo notificações
- [ ] Cliente/usuário sendo criado automaticamente
- [ ] E-mail sendo enviado
- [ ] Logs funcionando

---

## 🎉 PRONTO!

Após seguir todos os passos, seu sistema de checkout estará funcionando em produção!

**Links dos planos prontos para enviar aos clientes:**
```
https://painel.3pixeldesign.com.br/checkout/index.php?plan=hospedagem-koli
https://painel.3pixeldesign.com.br/checkout/index.php?plan=site-por-assinatura-mensal
https://painel.3pixeldesign.com.br/checkout/index.php?plan=hospedagem-absoluta
... (e outros)
```

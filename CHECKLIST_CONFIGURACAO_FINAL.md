# ✅ CHECKLIST DE CONFIGURAÇÃO FINAL

## 🎯 CONFIGURAÇÃO INICIAL (Faça Agora!)

### **1. Configurar APIs de IA** ⏱️ 5 minutos
- [ ] Acesse: https://makersuite.google.com/app/apikey
- [ ] Crie API Key do Google Gemini (GRATUITA)
- [ ] No admin: **Integrações IA** → Cole a chave Gemini
- [ ] Clique em **"Testar Conexão"**
- [ ] ✅ Status deve aparecer: "Conectado"

**Opcional (GPT-4 como fallback):**
- [ ] Acesse: https://platform.openai.com/api-keys
- [ ] Crie API Key da OpenAI
- [ ] Cole no campo GPT-4
- [ ] Teste conexão

---

### **2. Configurar Cron Jobs** ⏱️ 10-15 minutos

#### **Opção A: cPanel (Mais Fácil)**
- [ ] Acesse painel da hospedagem
- [ ] Procure "Cron Jobs"
- [ ] Acesse: Admin → Configurações → Cron Jobs
- [ ] Para cada um dos 8 crons:
  - [ ] Copie o comando (botão copiar)
  - [ ] Cole no cPanel
  - [ ] Configure frequência conforme indicado

**8 Crons para Configurar:**
1. [ ] **Processamento de IA** - `*/5 * * * *` (a cada 5 min)
2. [ ] **Sincronização Asaas** - `*/5 * * * *` (a cada 5 min)
3. [ ] **Verificação Inadimplência** - `0 */6 * * *` (a cada 6h)
4. [ ] **Fila de Emails** - `*/2 * * * *` (a cada 2 min)
5. [ ] **SLA de Tickets** - `0 * * * *` (a cada 1h)
6. [ ] **Suspensão Automática** - `0 2 * * *` (diário 2h)
7. [ ] **Backup Automático** - `0 18 * * *` (diário 18h)
8. [ ] **Monitor de Sistema** - `*/15 * * * *` (a cada 15 min)

#### **Opção B: SSH**
```bash
# Editar crontab
crontab -e

# Colar todos os 8 comandos
# (copie da seção Cron Jobs no admin)

# Salvar: Ctrl+X, Y, Enter
```

#### **Opção C: Serviço Online**
- [ ] Acesse: https://cron-job.org
- [ ] Crie conta gratuita
- [ ] Adicione cada cron como URL:
  - `https://seusite.com/cron_process_ai_queue.php`
  - `https://seusite.com/cron_sync_asaas.php`
  - etc.

---

### **3. Testar Cron Jobs** ⏱️ 5 minutos
- [ ] Admin → Configurações → Cron Jobs
- [ ] Clique em **"Testar"** no cron de IA
- [ ] Verifique se retorna código 0 (sucesso)
- [ ] Clique em **"Ver Log"**
- [ ] Confirme que log foi gerado

**Teste Crítico:**
- [ ] Cron de **Processamento de IA** funcionando
- [ ] Cron de **Sincronização Asaas** funcionando
- [ ] Cron de **Backup** funcionando

---

### **4. Configurar Asaas** ⏱️ 5 minutos
- [ ] Acesse: https://www.asaas.com
- [ ] Faça login na sua conta
- [ ] Vá em: Integrações → API
- [ ] Copie sua API Key
- [ ] No admin: Configurações → Integrações → Asaas
- [ ] Cole a API Key
- [ ] Teste conexão

---

### **5. Testar Checkout Completo** ⏱️ 10 minutos

#### **Preparação:**
- [ ] Admin → Planos
- [ ] Verifique se tem pelo menos 1 plano ativo
- [ ] Anote o valor do plano

#### **Teste:**
- [ ] Admin → Planos → Links de Checkout
- [ ] Copie link do primeiro plano
- [ ] Abra em aba anônima
- [ ] Preencha formulário de checkout
- [ ] **NÃO PAGUE** (use dados de teste)
- [ ] Verifique se:
  - [ ] Página carrega corretamente
  - [ ] Formulário funciona
  - [ ] Redireciona para Asaas

---

## 🚀 TESTES FUNCIONAIS

### **Teste 1: Geração de Documentos IA**
- [ ] Crie um projeto de teste
- [ ] Preencha briefing completo
- [ ] Submeta o briefing
- [ ] Aguarde 5 minutos (cron executar)
- [ ] Verifique se documentos foram gerados:
  - [ ] PDR (Plano de Desenvolvimento)
  - [ ] Proposta Comercial
  - [ ] Contrato
  - [ ] Aprovação de Layout
  - [ ] Checklist de Entrega

**Se não gerar:**
- [ ] Verifique API Gemini configurada
- [ ] Verifique cron de IA rodando
- [ ] Veja logs: Admin → Configurações → Cron Jobs → IA → Ver Log

---

### **Teste 2: Sincronização Asaas**
- [ ] Crie um cliente no admin
- [ ] Crie um projeto para ele
- [ ] Aguarde 5 minutos
- [ ] Verifique no Asaas se cliente foi criado
- [ ] Verifique se cobrança foi gerada

**Se não sincronizar:**
- [ ] Verifique API Asaas configurada
- [ ] Verifique cron de sync rodando
- [ ] Veja logs do cron

---

### **Teste 3: Fila de Emails**
- [ ] Envie um email de teste
- [ ] Aguarde 2 minutos
- [ ] Verifique se foi enviado
- [ ] Confira logs do cron de emails

---

### **Teste 4: Backup Automático**
- [ ] Aguarde até 18h (ou teste manualmente)
- [ ] Admin → Configurações → Cron Jobs → Backup → Testar
- [ ] Verifique se backup foi criado
- [ ] Admin → Configurações → Backup
- [ ] Confirme arquivo de backup listado

---

## 📊 MONITORAMENTO DIÁRIO

### **Todos os Dias:**
- [ ] Admin → Configurações → Cron Jobs
- [ ] Verificar última execução de cada cron
- [ ] Crons críticos executaram nas últimas horas?
  - [ ] Processamento de IA
  - [ ] Sincronização Asaas
  - [ ] Fila de Emails
- [ ] Ver logs se houver erros

### **Toda Semana:**
- [ ] Limpar logs antigos
- [ ] Admin → Planos → Links de Checkout
- [ ] Verificar estatísticas:
  - [ ] Quantos checkouts?
  - [ ] Taxa de conversão?
  - [ ] Receita gerada?

### **Todo Mês:**
- [ ] Revisar backups
- [ ] Testar restauração de backup
- [ ] Verificar espaço em disco
- [ ] Otimizar banco de dados

---

## 🎨 PERSONALIZAÇÃO (Opcional)

### **Marca e Identidade:**
- [ ] Admin → Configurações → Empresa & Marca
- [ ] Upload logo da empresa
- [ ] Preencher dados da empresa
- [ ] Configurar cores do tema (se disponível)

### **Templates de Email:**
- [ ] Personalizar email de boas-vindas
- [ ] Personalizar email de cobrança
- [ ] Personalizar email de briefing

### **Templates de Documentos:**
- [ ] Personalizar template de proposta
- [ ] Personalizar template de contrato
- [ ] Adicionar termos e condições

---

## 🔐 SEGURANÇA

### **Configurações Essenciais:**
- [ ] Alterar senhas padrão
- [ ] Configurar HTTPS (SSL)
- [ ] Configurar backup automático
- [ ] Configurar reCAPTCHA (anti-spam)
- [ ] Limitar tentativas de login

### **Permissões:**
- [ ] Revisar permissões de usuários
- [ ] Criar usuários de teste
- [ ] Definir níveis de acesso

---

## 📱 MARKETING E VENDAS

### **Preparar Links de Checkout:**
- [ ] Admin → Planos → Links de Checkout
- [ ] Para cada plano:
  - [ ] Copiar link
  - [ ] Gerar QR Code
  - [ ] Salvar QR Code em alta resolução
  - [ ] Criar material de divulgação

### **Canais de Divulgação:**
- [ ] Adicionar link no Instagram Bio
- [ ] Criar posts com links
- [ ] Enviar para lista de emails
- [ ] Compartilhar no WhatsApp
- [ ] Adicionar em landing pages

### **Materiais de Venda:**
- [ ] Criar flyer com QR Code
- [ ] Criar apresentação de vendas
- [ ] Preparar script de vendas
- [ ] Criar FAQ para clientes

---

## 🎯 MÉTRICAS DE SUCESSO

### **Semana 1:**
- [ ] Todos os crons funcionando
- [ ] Pelo menos 1 checkout de teste completo
- [ ] IA gerando documentos corretamente
- [ ] Backup funcionando

### **Semana 2:**
- [ ] Primeiras vendas reais
- [ ] Clientes recebendo briefings
- [ ] Documentos sendo gerados automaticamente
- [ ] Sincronização Asaas 100%

### **Mês 1:**
- [ ] X vendas realizadas (defina meta)
- [ ] Taxa de conversão de Y% (defina meta)
- [ ] Todos os processos automatizados
- [ ] Sistema rodando sem erros

---

## 🆘 PROBLEMAS COMUNS

### **"Cron não está executando"**
✅ **Solução:**
1. Verifique se configurou no servidor
2. Teste manualmente: Admin → Cron Jobs → Testar
3. Veja logs de erro
4. Verifique permissões dos arquivos

### **"IA não gera documentos"**
✅ **Solução:**
1. Verifique API Gemini configurada
2. Teste conexão: Integrações IA → Testar
3. Verifique cron de IA rodando
4. Veja logs do cron

### **"Checkout não funciona"**
✅ **Solução:**
1. Verifique se plano está ativo
2. Verifique API Asaas configurada
3. Teste em aba anônima
4. Veja console do navegador (F12)

### **"Emails não enviam"**
✅ **Solução:**
1. Verifique SMTP configurado
2. Teste envio: Configurações → Integrações → SMTP → Testar
3. Verifique cron de emails rodando
4. Veja logs do cron

---

## 🎉 SISTEMA PRONTO!

Quando completar este checklist:
- ✅ Sistema 100% funcional
- ✅ Automações rodando
- ✅ Pronto para vender
- ✅ Monitoramento ativo

**Tempo estimado total: 45-60 minutos**

---

## 📞 SUPORTE

**Dúvidas?**
1. Consulte: `MANUAL_DE_USO_SISTEMA_COMPLETO.md`
2. Consulte: `GUIA_RAPIDO_CRON_E_CHECKOUT.md`
3. Consulte: `EXPLICACAO_CRON_JOB_SIMPLES.md`

**Problemas técnicos?**
1. Verifique logs em: Admin → Configurações → Cron Jobs
2. Teste cada componente individualmente
3. Documente o erro e busque na documentação

---

**Boa sorte! 🚀**

*Última atualização: Fevereiro 2026*

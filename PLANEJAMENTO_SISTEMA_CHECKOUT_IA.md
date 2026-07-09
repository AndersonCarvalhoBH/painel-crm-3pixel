# 🚀 PLANEJAMENTO: Sistema de Checkout com IA e Automação Completa

## 📋 VISÃO GERAL

Sistema completo de vendas automatizado com checkout público, integração de pagamentos (Asaas), automação com IA para geração de documentos e gestão completa do ciclo de vida do projeto.

---

## 🔄 FLUXO COMPLETO DO SISTEMA

### **1. AQUISIÇÃO (Landing Page → Checkout)**
```
Cliente acessa LP → Escolhe Plano → Checkout Público → Pagamento (Asaas)
```

**Ações do Sistema:**
- Exibir página de checkout com detalhes do plano
- Coletar dados do cliente (nome, email, telefone, CPF/CNPJ)
- Processar pagamento via Asaas
- Criar assinatura recorrente no Asaas (se plano for recorrente)
- Criar conta de cliente no sistema
- Enviar email de boas-vindas com credenciais

**Tecnologias:**
- PHP + Asaas API
- Página pública de checkout (`checkout.php?plan_id=X`)
- Webhook Asaas para confirmação de pagamento

---

### **2. ONBOARDING (Email → Acesso ao Sistema)**
```
Email de Onboard → Cliente acessa sistema → Preenche Briefing
```

**Ações do Sistema:**
- Enviar email com:
  - Credenciais de acesso
  - Link para login do cliente
  - Instruções de preenchimento do briefing
- Cliente faz login
- Sistema exibe briefing pendente
- Cliente preenche briefing (já implementado)

**Status:** ✅ Parcialmente implementado (briefing público)

---

### **3. GERAÇÃO AUTOMÁTICA COM IA (Briefing → Documentos)**
```
Briefing Preenchido → IA Processa → Gera: PDR, Estrutura, Layout, Copy, Proposta, Contrato
```

**Documentos Gerados pela IA:**

#### **3.1. PDR (Plano de Desenvolvimento e Requisitos)**
- Análise do briefing
- Objetivos do projeto
- Requisitos funcionais
- Requisitos técnicos
- Cronograma estimado
- Tecnologias recomendadas

#### **3.2. Estrutura do Site**
- Mapa de páginas
- Hierarquia de navegação
- Seções de cada página
- Funcionalidades por página

#### **3.3. Layout/Wireframe (Descrição Textual)**
- Descrição visual de cada seção
- Paleta de cores sugerida
- Tipografia recomendada
- Elementos visuais
- Referências de design

#### **3.4. Copy (Textos do Site)**
- Títulos e subtítulos
- Textos de cada seção
- CTAs (Call to Actions)
- Meta descriptions
- Conteúdo otimizado para SEO

#### **3.5. Proposta Comercial**
- Baseada em template
- Escopo detalhado
- Investimento
- Prazo de entrega
- Condições comerciais
- Termos e garantias

#### **3.6. Contrato**
- Baseado em template
- Dados do cliente preenchidos
- Escopo do projeto
- Valores e forma de pagamento
- Prazos e entregas
- Cláusulas legais

**Integração IA:**
- OpenAI GPT-4 ou Claude API
- Prompts estruturados por tipo de documento
- Sistema de templates com variáveis
- Geração em background (fila de processamento)

---

### **4. APROVAÇÃO DA PROPOSTA**
```
IA Gera Proposta → Cliente Visualiza → Cliente Aprova/Solicita Ajustes
```

**Ações do Sistema:**
- Notificar cliente que proposta está pronta
- Cliente acessa área de propostas
- Visualiza proposta gerada
- Opções:
  - ✅ **Aprovar** → Avança para contrato
  - 📝 **Solicitar Ajustes** → Admin revisa manualmente
  - ❌ **Rejeitar** → Admin é notificado

**Status da Proposta:**
- `pending` - Aguardando visualização
- `viewed` - Cliente visualizou
- `adjustment_requested` - Cliente solicitou ajustes
- `approved` - Cliente aprovou
- `rejected` - Cliente rejeitou

---

### **5. ASSINATURA DO CONTRATO**
```
Proposta Aprovada → Contrato Gerado → Cliente Assina Digitalmente
```

**Ações do Sistema:**
- Gerar contrato em PDF
- Enviar para assinatura digital (Clicksign/D4Sign)
- Cliente assina eletronicamente
- Sistema recebe webhook de assinatura
- Contrato arquivado no projeto

**Integrações Possíveis:**
- Clicksign API
- D4Sign API
- Ou assinatura simples com aceite no sistema

---

### **6. INÍCIO DO DESENVOLVIMENTO**
```
Contrato Assinado → Projeto Ativado → Criação de Conta WHM → Desenvolvimento
```

**Ações do Sistema:**
- Mudar status do projeto para `in_development`
- Criar conta no WHM automaticamente
- Configurar domínio/subdomínio
- Enviar credenciais para cliente
- Iniciar cronograma de desenvolvimento
- Criar tarefas automáticas no sistema

**Integração WHM:**
- WHM API (já parcialmente implementado)
- Criação automática de cPanel
- Configuração de DNS
- Instalação de WordPress/CMS (se aplicável)

---

### **7. APROVAÇÃO DE LAYOUT**
```
Layout Pronto → Envio para Cliente → Cliente Aprova/Solicita Ajustes
```

**Ações do Sistema:**
- Admin faz upload do layout (Figma/XD/PDF)
- Sistema envia email para cliente
- Cliente acessa link de aprovação
- Visualiza layout
- Opções:
  - ✅ **Aprovar** → Avança para desenvolvimento
  - 📝 **Solicitar Ajustes** → Admin revisa
  - Comentários por seção

**Rodadas de Ajustes:**
- Controlar número de rodadas (conforme plano)
- Histórico de versões
- Comentários e feedback

---

### **8. ENTREGA E CHECKLIST**
```
Desenvolvimento Concluído → Checklist de Entrega → Cliente Aprova → Projeto Finalizado
```

**Checklist de Entrega:**
- [ ] Todas as páginas desenvolvidas
- [ ] Responsividade testada
- [ ] Formulários funcionando
- [ ] SEO básico configurado
- [ ] Google Analytics instalado
- [ ] Certificado SSL ativo
- [ ] Backup configurado
- [ ] Treinamento realizado
- [ ] Documentação entregue

**Ações do Sistema:**
- Cliente preenche checklist
- Assina termo de aceite
- Projeto marcado como `completed`
- Inicia período de garantia
- Ativa suporte conforme plano

---

## 🗄️ ESTRUTURA DO BANCO DE DADOS

### **Novas Tabelas Necessárias:**

#### **1. `checkouts`**
```sql
CREATE TABLE checkouts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    plan_id INT NOT NULL,
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(50),
    customer_document VARCHAR(50),
    customer_company VARCHAR(255),
    payment_method ENUM('credit_card', 'boleto', 'pix'),
    payment_status ENUM('pending', 'processing', 'approved', 'rejected', 'refunded'),
    asaas_payment_id VARCHAR(100),
    asaas_subscription_id VARCHAR(100),
    amount DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (plan_id) REFERENCES plans(id)
);
```

#### **2. `ai_generated_documents`**
```sql
CREATE TABLE ai_generated_documents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    briefing_id INT NOT NULL,
    document_type ENUM('pdr', 'structure', 'layout_description', 'copy', 'proposal', 'contract'),
    content LONGTEXT,
    status ENUM('generating', 'completed', 'failed'),
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    tokens_used INT,
    model_used VARCHAR(50),
    FOREIGN KEY (project_id) REFERENCES projects(id),
    FOREIGN KEY (briefing_id) REFERENCES briefings(id)
);
```

#### **3. `proposals`**
```sql
CREATE TABLE proposals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    document_id INT,
    title VARCHAR(255),
    content LONGTEXT,
    amount DECIMAL(10,2),
    status ENUM('pending', 'viewed', 'adjustment_requested', 'approved', 'rejected'),
    adjustment_notes TEXT,
    viewed_at TIMESTAMP NULL,
    responded_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id),
    FOREIGN KEY (document_id) REFERENCES ai_generated_documents(id)
);
```

#### **4. `contracts`**
```sql
CREATE TABLE contracts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    proposal_id INT,
    document_id INT,
    contract_number VARCHAR(50) UNIQUE,
    content LONGTEXT,
    pdf_path VARCHAR(255),
    signature_provider ENUM('internal', 'clicksign', 'd4sign'),
    signature_document_id VARCHAR(100),
    status ENUM('pending', 'sent', 'signed', 'cancelled'),
    signed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id),
    FOREIGN KEY (proposal_id) REFERENCES proposals(id),
    FOREIGN KEY (document_id) REFERENCES ai_generated_documents(id)
);
```

#### **5. `layout_approvals`**
```sql
CREATE TABLE layout_approvals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    version INT DEFAULT 1,
    layout_url VARCHAR(500),
    layout_file_path VARCHAR(255),
    description TEXT,
    status ENUM('pending', 'approved', 'adjustment_requested'),
    client_feedback TEXT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id)
);
```

#### **6. `delivery_checklists`**
```sql
CREATE TABLE delivery_checklists (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    checklist_data JSON,
    completed BOOLEAN DEFAULT FALSE,
    client_signature TEXT,
    signed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id)
);
```

#### **7. `asaas_subscriptions`**
```sql
CREATE TABLE asaas_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    plan_id INT NOT NULL,
    asaas_subscription_id VARCHAR(100) UNIQUE,
    asaas_customer_id VARCHAR(100),
    status ENUM('active', 'suspended', 'cancelled', 'expired'),
    billing_type ENUM('BOLETO', 'CREDIT_CARD', 'PIX'),
    value DECIMAL(10,2),
    next_due_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    cancelled_at TIMESTAMP NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (plan_id) REFERENCES plans(id)
);
```

#### **8. `ai_processing_queue`**
```sql
CREATE TABLE ai_processing_queue (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    briefing_id INT NOT NULL,
    document_type VARCHAR(50),
    status ENUM('pending', 'processing', 'completed', 'failed'),
    priority INT DEFAULT 0,
    attempts INT DEFAULT 0,
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id),
    FOREIGN KEY (briefing_id) REFERENCES briefings(id)
);
```

---

## 🔌 INTEGRAÇÕES NECESSÁRIAS

### **1. Asaas (Pagamentos e Assinaturas)**

**Endpoints Principais:**
- `POST /customers` - Criar cliente
- `POST /payments` - Criar cobrança
- `POST /subscriptions` - Criar assinatura recorrente
- `GET /subscriptions/{id}` - Consultar assinatura
- `POST /subscriptions/{id}/cancel` - Cancelar assinatura
- Webhooks para notificações

**Fluxos:**
1. **Pagamento Único:** Checkout → Criar cobrança → Webhook confirma → Ativa projeto
2. **Assinatura:** Checkout → Criar assinatura → Cobranças mensais automáticas → Webhooks

**Arquivo:** `classes/AsaasService.php`

---

### **2. OpenAI / Claude (Geração de Documentos)**

**Modelos Recomendados:**
- GPT-4 Turbo (OpenAI) - Melhor custo-benefício
- Claude 3 Opus (Anthropic) - Melhor qualidade

**Prompts por Documento:**
- PDR: Análise técnica e planejamento
- Estrutura: Arquitetura de informação
- Layout: Descrição visual e design
- Copy: Redação persuasiva e SEO
- Proposta: Comercial e técnico
- Contrato: Jurídico e formal

**Arquivo:** `classes/AIService.php`

**Sistema de Fila:**
- Processar em background (cron job)
- Evitar timeout
- Retry em caso de falha
- Limite de tokens por documento

---

### **3. Clicksign / D4Sign (Assinatura Digital)**

**Opções:**
1. **Clicksign** - Mais popular no Brasil
2. **D4Sign** - Alternativa mais barata
3. **Interno** - Aceite simples com IP e timestamp

**Fluxo:**
1. Gerar PDF do contrato
2. Enviar para plataforma de assinatura
3. Cliente recebe email
4. Assina digitalmente
5. Webhook notifica sistema
6. PDF assinado é arquivado

**Arquivo:** `classes/SignatureService.php`

---

### **4. WHM/cPanel (Criação de Contas)**

**Já Implementado Parcialmente:**
- `classes/WhmService.php`

**Melhorias Necessárias:**
- Criação automática após contrato assinado
- Configuração de domínio/subdomínio
- Instalação de WordPress (se aplicável)
- Envio de credenciais para cliente

---

## 📄 TEMPLATES NECESSÁRIOS

### **1. Template de Proposta**
```
# PROPOSTA COMERCIAL - [NOME_PROJETO]

## 1. APRESENTAÇÃO
[Texto de apresentação da empresa]

## 2. ENTENDIMENTO DO PROJETO
[Resumo do briefing preenchido pelo cliente]

## 3. ESCOPO DO PROJETO
[Gerado pela IA baseado no briefing]

## 4. ESTRUTURA DO SITE
[Páginas e funcionalidades]

## 5. CRONOGRAMA
[Fases e prazos]

## 6. INVESTIMENTO
Valor: R$ [VALOR]
Forma de Pagamento: [FORMA]

## 7. CONDIÇÕES COMERCIAIS
[Termos e garantias]
```

### **2. Template de Contrato**
```
CONTRATO DE PRESTAÇÃO DE SERVIÇOS Nº [NUMERO]

CONTRATANTE: [NOME_CLIENTE]
CPF/CNPJ: [DOCUMENTO]
Endereço: [ENDERECO]

CONTRATADA: 3 Pixel Design
CNPJ: [CNPJ_EMPRESA]

OBJETO: Desenvolvimento de [TIPO_PROJETO]

CLÁUSULA 1ª - DO OBJETO
[Escopo detalhado]

CLÁUSULA 2ª - DO VALOR E FORMA DE PAGAMENTO
Valor Total: R$ [VALOR]
[Condições de pagamento]

CLÁUSULA 3ª - DOS PRAZOS
[Cronograma de entregas]

[... demais cláusulas ...]
```

### **3. Template de Email de Onboarding**
```html
Olá [NOME_CLIENTE],

Seja bem-vindo(a) à 3 Pixel Design! 🎉

Seu pagamento foi confirmado e sua conta já está ativa.

📋 PRÓXIMOS PASSOS:

1. Acesse o sistema: [LINK_LOGIN]
   Email: [EMAIL]
   Senha: [SENHA_TEMPORARIA]

2. Preencha o briefing do seu projeto
   Isso nos ajudará a entender melhor suas necessidades

3. Aguarde a proposta
   Em até 48h você receberá uma proposta completa

Qualquer dúvida, estamos à disposição!

Atenciosamente,
Equipe 3 Pixel Design
```

---

## 🎯 ARQUIVOS A SEREM CRIADOS

### **Backend (PHP)**
```
/checkout.php                          # Página pública de checkout
/checkout_process.php                  # Processar pagamento
/webhook_asaas.php                     # Receber webhooks do Asaas
/webhook_signature.php                 # Receber webhooks de assinatura

/classes/AsaasService.php              # Integração Asaas
/classes/AIService.php                 # Integração IA (OpenAI/Claude)
/classes/SignatureService.php          # Integração assinatura digital
/classes/DocumentGenerator.php         # Gerador de documentos

/api_checkout.php                      # API para checkout
/api_proposals.php                     # API para propostas
/api_contracts.php                     # API para contratos
/api_ai_documents.php                  # API para documentos IA
/api_layout_approval.php               # API para aprovação de layout
/api_delivery_checklist.php            # API para checklist

/cron_process_ai_queue.php             # Processar fila de IA
/cron_check_subscriptions.php          # Verificar assinaturas

/templates/email_onboarding.html       # Template email onboarding
/templates/email_proposal_ready.html   # Template proposta pronta
/templates/email_contract_ready.html   # Template contrato pronto
/templates/email_layout_approval.html  # Template aprovação layout

/templates/proposal_template.html      # Template proposta
/templates/contract_template.html      # Template contrato
```

### **Frontend (Cliente)**
```
/client_proposal.php                   # Cliente visualiza proposta
/client_contract.php                   # Cliente visualiza contrato
/client_layout_approval.php            # Cliente aprova layout
/client_delivery_checklist.php         # Cliente preenche checklist
```

### **Frontend (Admin)**
```
/section_ai_documents.php              # Gerenciar documentos IA
/section_proposals.php                 # Gerenciar propostas
/section_contracts.php                 # Gerenciar contratos
/section_layout_approvals.php          # Gerenciar aprovações
/section_checkouts.php                 # Gerenciar checkouts
```

---

## ⚙️ CONFIGURAÇÕES NECESSÁRIAS

### **1. Variáveis de Ambiente / Config**
```php
// Asaas
define('ASAAS_API_KEY', 'sua_chave_api');
define('ASAAS_ENVIRONMENT', 'production'); // ou 'sandbox'

// OpenAI
define('OPENAI_API_KEY', 'sua_chave_api');
define('OPENAI_MODEL', 'gpt-4-turbo-preview');

// Claude (alternativa)
define('CLAUDE_API_KEY', 'sua_chave_api');
define('CLAUDE_MODEL', 'claude-3-opus-20240229');

// Clicksign
define('CLICKSIGN_API_KEY', 'sua_chave_api');

// URLs
define('CHECKOUT_BASE_URL', 'https://painel.3pixeldesign.com.br/checkout.php');
define('WEBHOOK_ASAAS_URL', 'https://painel.3pixeldesign.com.br/webhook_asaas.php');
```

---

## 📊 STATUS E FLUXOS DO PROJETO

### **Status do Projeto:**
```
pending_payment     → Aguardando pagamento
onboarding         → Cliente deve preencher briefing
briefing_filled    → Briefing preenchido, IA processando
proposal_pending   → Proposta gerada, aguardando aprovação
proposal_approved  → Proposta aprovada, gerando contrato
contract_pending   → Contrato enviado, aguardando assinatura
in_development     → Desenvolvimento em andamento
layout_approval    → Layout enviado para aprovação
development_final  → Desenvolvimento final
delivery_pending   → Aguardando checklist de entrega
completed          → Projeto concluído
cancelled          → Projeto cancelado
```

### **Transições Automáticas:**
```
Pagamento Confirmado → onboarding
Briefing Enviado → briefing_filled → proposal_pending
Proposta Aprovada → proposal_approved → contract_pending
Contrato Assinado → in_development
Layout Aprovado → development_final
Checklist Completo → completed
```

---

## 🔐 SEGURANÇA

### **Webhooks:**
- Validar assinatura/token do Asaas
- Validar IP de origem
- Log de todas as requisições
- Retry automático em caso de falha

### **Checkout:**
- HTTPS obrigatório
- Validação de dados
- Proteção contra duplicação
- Timeout de sessão

### **Documentos:**
- Armazenamento seguro de PDFs
- Acesso controlado por token
- Histórico de versões
- Backup automático

---

## 💰 ESTIMATIVA DE CUSTOS (Mensal)

### **APIs e Serviços:**
- **Asaas:** Taxa por transação (1,99% a 4,99%)
- **OpenAI GPT-4:** ~$0.03 por 1K tokens (entrada) + $0.06 por 1K tokens (saída)
  - Estimativa: 10 projetos/mês × 50K tokens = $30-50/mês
- **Clicksign:** ~R$ 10-15 por documento assinado
- **Servidor:** Atual (já contratado)

### **Estimativa por Projeto:**
- Geração de documentos IA: R$ 10-20
- Assinatura digital: R$ 10-15
- Total por projeto: R$ 20-35

---

## 📈 MÉTRICAS E ANALYTICS

### **KPIs do Sistema:**
- Taxa de conversão do checkout
- Tempo médio de preenchimento do briefing
- Taxa de aprovação de propostas (primeira versão)
- Tempo médio de assinatura de contrato
- Taxa de aprovação de layout (primeira versão)
- Tempo total do projeto (checkout → entrega)
- NPS (Net Promoter Score)

### **Dashboard Admin:**
- Checkouts em andamento
- Projetos por status
- Receita mensal (MRR)
- Churn de assinaturas
- Uso de tokens IA
- Custos por projeto

---

## 🚀 FASES DE IMPLEMENTAÇÃO

### **FASE 1: Checkout e Pagamentos (Semana 1-2)**
- [ ] Criar tabelas do banco
- [ ] Implementar AsaasService
- [ ] Criar página de checkout pública
- [ ] Implementar webhook Asaas
- [ ] Criar cliente automaticamente após pagamento
- [ ] Enviar email de onboarding
- [ ] Testar fluxo completo

### **FASE 2: Integração IA (Semana 3-4)**
- [ ] Implementar AIService (OpenAI/Claude)
- [ ] Criar sistema de fila de processamento
- [ ] Desenvolver prompts para cada documento
- [ ] Criar templates de documentos
- [ ] Implementar geração automática após briefing
- [ ] Testar qualidade dos documentos gerados

### **FASE 3: Propostas e Contratos (Semana 5-6)**
- [ ] Criar área de propostas (admin e cliente)
- [ ] Implementar aprovação de propostas
- [ ] Gerar contratos automaticamente
- [ ] Integrar assinatura digital (Clicksign/D4Sign)
- [ ] Implementar webhook de assinatura
- [ ] Testar fluxo completo

### **FASE 4: Desenvolvimento e Aprovações (Semana 7-8)**
- [ ] Criar área de aprovação de layout
- [ ] Implementar sistema de versões
- [ ] Criar checklist de entrega
- [ ] Automatizar criação de conta WHM
- [ ] Implementar notificações por email
- [ ] Testar fluxo completo

### **FASE 5: Assinaturas Recorrentes (Semana 9-10)**
- [ ] Implementar criação de assinaturas no Asaas
- [ ] Criar cron para verificar status
- [ ] Implementar suspensão por falta de pagamento
- [ ] Criar área de gerenciamento de assinaturas
- [ ] Implementar upgrade/downgrade de planos
- [ ] Testar renovações automáticas

### **FASE 6: Refinamentos e Testes (Semana 11-12)**
- [ ] Testes end-to-end
- [ ] Ajustes de UX
- [ ] Otimização de performance
- [ ] Documentação completa
- [ ] Treinamento da equipe
- [ ] Deploy em produção

---

## 📝 OBSERVAÇÕES IMPORTANTES

### **IA - Considerações:**
1. **Qualidade dos Prompts:** Crucial para bons resultados
2. **Revisão Humana:** IA gera rascunho, humano revisa
3. **Fallback:** Se IA falhar, notificar admin para fazer manualmente
4. **Custos:** Monitorar uso de tokens
5. **Privacidade:** Dados do cliente não devem vazar

### **Assinaturas:**
1. **Gestão de Inadimplência:** Suspender acesso após X dias
2. **Cancelamento:** Permitir cancelamento fácil (lei)
3. **Upgrade/Downgrade:** Calcular pro-rata
4. **Reembolsos:** Política clara

### **Legal:**
1. **Termos de Uso:** Atualizar com novos recursos
2. **Política de Privacidade:** Incluir uso de IA
3. **LGPD:** Consentimento para uso de dados
4. **Contratos:** Validar com advogado

---

## 🎯 PRÓXIMOS PASSOS IMEDIATOS

1. ✅ **Documentação criada** (este arquivo)
2. ⏳ **Validar fluxo com stakeholders**
3. ⏳ **Criar credenciais nas APIs** (Asaas, OpenAI, Clicksign)
4. ⏳ **Definir templates de documentos**
5. ⏳ **Iniciar Fase 1: Checkout**

---

## 📞 CONTATOS E RECURSOS

### **APIs e Documentações:**
- Asaas: https://docs.asaas.com
- OpenAI: https://platform.openai.com/docs
- Claude: https://docs.anthropic.com
- Clicksign: https://developers.clicksign.com
- D4Sign: https://docapi.d4sign.com.br

### **Suporte:**
- Asaas: suporte@asaas.com
- OpenAI: help.openai.com
- Clicksign: suporte@clicksign.com

---

**Documento criado em:** 02/02/2026  
**Versão:** 1.0  
**Responsável:** Sistema CRM 3 Pixel Design  
**Status:** 📋 Planejamento Completo

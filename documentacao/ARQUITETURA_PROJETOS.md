# ARQUITETURA DE PROJETOS COM COBRANÇA CONSOLIDADA

## 📋 CONCEITO GERAL

### Estrutura Hierárquica
```
Cliente Master (1)
    └── Projetos (N)
            └── Plano (1)
                    └── Valor Mensal
```

### Regra de Cobrança
- **1 Cliente = 1 Assinatura no Asaas**
- **Valor da Assinatura = Soma dos valores de todos os projetos ativos**
- **Asaas = Motor de Cobrança** (não conhece projetos ou planos)
- **CRM = Lógica de Negócio** (calcula valores, gerencia projetos)

---

## 🎯 REGRAS DE COBRANÇA (OBRIGATÓRIAS)

1. ✅ **Meio de pagamento:** BOLETO
2. ✅ **Nunca criar mais de uma assinatura por cliente**
3. ✅ **Nunca gerar cobrança recorrente via cron**
4. ✅ **Alterações de valor não são retroativas** (valem no próximo ciclo)
5. ✅ **Inadimplência suspende TODOS os projetos do cliente**

---

## 🗄️ MODELAGEM DE BANCO DE DADOS

### Tabela: `clients`
```sql
id (PK)
name
email
status (active | suspended)
asaas_customer_id       -- ID do cliente no Asaas
asaas_subscription_id   -- ID da assinatura no Asaas
current_subscription_value -- Valor atual da assinatura
created_at
```

### Tabela: `plans`
```sql
id (PK)
name
description
monthly_value
active
features (JSON)
created_at
```

**Planos Padrão:**
- Básico: R$ 29,90/mês
- Profissional: R$ 59,90/mês
- Empresarial: R$ 99,90/mês
- Premium: R$ 199,90/mês

### Tabela: `projects`
```sql
id (PK)
client_id (FK -> clients.id)
plan_id (FK -> plans.id)
name
description
status (active | inactive | suspended)
domain
created_at
```

### Tabela: `project_notes`
```sql
id (PK)
project_id (FK -> projects.id)
note
created_by (user_id)
created_at
```

### Tabela: `project_credentials`
```sql
id (PK)
project_id (FK -> projects.id)
label (Ex: FTP, cPanel, WordPress)
username
password (encrypted)
url
notes
created_at
```

### Tabela: `billing_logs`
```sql
id (PK)
client_id (FK -> clients.id)
old_value
new_value
reason
project_id (FK -> projects.id)
created_by (user_id)
created_at
```

---

## 🧮 FUNÇÃO CENTRAL DE CÁLCULO

### `calculateClientTotal(clientId)`

```php
function calculateClientTotal($clientId) {
    $projects = SELECT * FROM projects
                WHERE client_id = $clientId
                AND status = 'active'
    
    $total = 0
    
    foreach ($projects as $project) {
        $plan = SELECT monthly_value FROM plans 
                WHERE id = $project->plan_id
        
        $total += $plan->monthly_value
    }
    
    return $total
}
```

**Exemplo:**
```
Cliente: Tech Solutions Ltda
  Projeto 1: Site Institucional (Plano Básico: R$ 29,90)
  Projeto 2: E-commerce (Plano Profissional: R$ 59,90)
  Projeto 3: Blog (Plano Básico: R$ 29,90)
  
Total da Assinatura: R$ 119,70/mês
```

---

## 🔄 FLUXOS PRINCIPAIS

### 1️⃣ CRIAR PRIMEIRO PROJETO

```
1. Verificar se cliente tem asaas_customer_id
   └─ Se NÃO: createCustomerOnAsaas()
   └─ Salvar asaas_customer_id

2. Criar projeto no banco de dados

3. Calcular total: calculateClientTotal(client_id)

4. Verificar se cliente tem asaas_subscription_id
   └─ Se NÃO: createSubscriptionOnAsaas()
      • billingType = BOLETO
      • cycle = MONTHLY
      • value = total
   └─ Salvar asaas_subscription_id

5. Atualizar current_subscription_value

6. Registrar log de alteração
```

### 2️⃣ ADICIONAR NOVO PROJETO

```
1. Criar projeto no banco de dados

2. Calcular novo total: calculateClientTotal(client_id)

3. Atualizar assinatura no Asaas:
   updateSubscriptionOnAsaas(subscription_id, new_value)
   • updatePendingPayments = false (não altera cobranças já geradas)

4. Atualizar current_subscription_value

5. Registrar log de alteração
```

### 3️⃣ ALTERAR PLANO DE PROJETO

```
1. Atualizar project.plan_id

2. Calcular novo total: calculateClientTotal(client_id)

3. Atualizar assinatura no Asaas:
   updateSubscriptionOnAsaas(subscription_id, new_value)

4. Atualizar current_subscription_value

5. Registrar log: "Alteração de plano do projeto X"
```

### 4️⃣ DESATIVAR PROJETO

```
1. Atualizar project.status = 'inactive'

2. Calcular novo total: calculateClientTotal(client_id)

3. Se total > 0:
   └─ Atualizar assinatura no Asaas
   
   Se total = 0:
   └─ Cancelar assinatura no Asaas
   └─ Limpar asaas_subscription_id

4. Atualizar current_subscription_value

5. Registrar log: "Projeto desativado: X"
```

### 5️⃣ REATIVAR PROJETO

```
1. Atualizar project.status = 'active'

2. Calcular novo total: calculateClientTotal(client_id)

3. Se cliente NÃO tem assinatura:
   └─ Criar nova assinatura no Asaas
   
   Se cliente JÁ tem assinatura:
   └─ Atualizar valor da assinatura

4. Atualizar current_subscription_value

5. Registrar log: "Projeto reativado: X"
```

---

## 🔔 WEBHOOKS DO ASAAS

### PAYMENT_OVERDUE (Pagamento Vencido)

```
1. Buscar cliente por asaas_customer_id

2. Atualizar clients.status = 'suspended'

3. Atualizar TODOS os projetos:
   UPDATE projects 
   SET status = 'suspended'
   WHERE client_id = X
   AND status = 'active'

4. Registrar log
```

**Resultado:** Cliente e todos os projetos ficam suspensos até regularização.

### PAYMENT_CONFIRMED (Pagamento Confirmado)

```
1. Buscar cliente por asaas_customer_id

2. Atualizar clients.status = 'active'

3. Reativar TODOS os projetos suspensos:
   UPDATE projects 
   SET status = 'active'
   WHERE client_id = X
   AND status = 'suspended'

4. Registrar log
```

**Resultado:** Cliente e todos os projetos voltam ao normal.

---

## 📡 API DE PROJETOS

### Endpoints Disponíveis

#### `GET /api_projects.php?action=list&client_id=X`
Lista todos os projetos de um cliente com valores e contadores.

#### `POST /api_projects.php?action=create`
```json
{
  "client_id": 1,
  "plan_id": 2,
  "name": "Site Institucional",
  "description": "Website da empresa",
  "domain": "exemplo.com.br"
}
```

#### `POST /api_projects.php?action=change_plan`
```json
{
  "project_id": 5,
  "new_plan_id": 3
}
```

#### `POST /api_projects.php?action=deactivate`
```json
{
  "id": 5
}
```

#### `GET /api_projects.php?action=get_billing_logs&client_id=X`
Retorna histórico de alterações de cobrança.

#### `GET /api_projects.php?action=get_plans`
Lista todos os planos disponíveis.

---

## 🔐 CLASSE BILLINGMANAGER

### Métodos Principais

```php
// Calcular total do cliente
$total = $billingManager->calculateClientTotal($clientId);

// Criar primeiro projeto (cria customer e subscription)
$result = $billingManager->createFirstProject($clientId, $projectData, $userId);

// Adicionar novo projeto (atualiza subscription)
$result = $billingManager->addProject($clientId, $projectData, $userId);

// Alterar plano de projeto
$result = $billingManager->changeProjectPlan($projectId, $newPlanId, $userId);

// Desativar projeto
$result = $billingManager->deactivateProject($projectId, $userId);

// Reativar projeto
$result = $billingManager->reactivateProject($projectId, $userId);

// Suspender todos os projetos (webhook)
$result = $billingManager->suspendClientProjects($clientId);

// Reativar todos os projetos (webhook)
$result = $billingManager->reactivateClientProjects($clientId);
```

---

## 📊 EXEMPLO COMPLETO DE FLUXO

### Cenário: Cliente com 3 Projetos

**Cliente:** Tech Solutions Ltda  
**CNPJ:** 12.345.678/0001-90

#### Mês 1: Criar Primeiro Projeto
```
Ação: Criar "Site Institucional" (Plano Básico: R$ 29,90)

Processo:
1. Criar customer no Asaas
2. Criar projeto no banco
3. Calcular total: R$ 29,90
4. Criar subscription no Asaas (R$ 29,90/mês)
5. Salvar asaas_subscription_id

Resultado: Cliente paga R$ 29,90/mês
```

#### Mês 2: Adicionar Segundo Projeto
```
Ação: Criar "E-commerce" (Plano Profissional: R$ 59,90)

Processo:
1. Criar projeto no banco
2. Calcular total: R$ 29,90 + R$ 59,90 = R$ 89,80
3. Atualizar subscription no Asaas (R$ 89,80/mês)

Resultado: Cliente paga R$ 89,80/mês (a partir do próximo vencimento)
```

#### Mês 3: Adicionar Terceiro Projeto
```
Ação: Criar "Blog Corporativo" (Plano Básico: R$ 29,90)

Processo:
1. Criar projeto no banco
2. Calcular total: R$ 29,90 + R$ 59,90 + R$ 29,90 = R$ 119,70
3. Atualizar subscription no Asaas (R$ 119,70/mês)

Resultado: Cliente paga R$ 119,70/mês
```

#### Mês 4: Upgrade de Plano
```
Ação: Alterar "Site Institucional" de Básico para Profissional

Processo:
1. Atualizar project.plan_id
2. Calcular total: R$ 59,90 + R$ 59,90 + R$ 29,90 = R$ 149,70
3. Atualizar subscription no Asaas (R$ 149,70/mês)

Resultado: Cliente paga R$ 149,70/mês
```

#### Mês 5: Desativar Projeto
```
Ação: Desativar "Blog Corporativo"

Processo:
1. Atualizar project.status = 'inactive'
2. Calcular total: R$ 59,90 + R$ 59,90 = R$ 119,80
3. Atualizar subscription no Asaas (R$ 119,80/mês)

Resultado: Cliente paga R$ 119,80/mês
```

#### Mês 6: Inadimplência
```
Evento: Webhook PAYMENT_OVERDUE

Processo:
1. Atualizar client.status = 'suspended'
2. Suspender TODOS os projetos ativos

Resultado: Todos os projetos ficam suspensos
```

#### Mês 7: Regularização
```
Evento: Webhook PAYMENT_CONFIRMED

Processo:
1. Atualizar client.status = 'active'
2. Reativar TODOS os projetos suspensos

Resultado: Todos os projetos voltam ao normal
```

---

## 📈 HISTÓRICO DE COBRANÇA (billing_logs)

Todas as alterações são registradas:

```
| Data       | Valor Antigo | Valor Novo | Motivo                              |
|------------|--------------|------------|-------------------------------------|
| 01/01/2026 | R$ 0,00      | R$ 29,90   | Novo projeto: Site Institucional    |
| 01/02/2026 | R$ 29,90     | R$ 89,80   | Novo projeto: E-commerce            |
| 01/03/2026 | R$ 89,80     | R$ 119,70  | Novo projeto: Blog Corporativo      |
| 01/04/2026 | R$ 119,70    | R$ 149,70  | Alteração de plano: Site Inst.      |
| 01/05/2026 | R$ 149,70    | R$ 119,80  | Projeto desativado: Blog Corp.      |
```

---

## ⚠️ OBSERVAÇÕES IMPORTANTES

### 1. Separação de Responsabilidades
- **Asaas:** Apenas cobrança (não conhece projetos/planos)
- **CRM:** Toda a lógica de negócio e cálculos

### 2. Alterações de Valor
- Não são retroativas
- Valem a partir do próximo vencimento
- Asaas gerencia automaticamente

### 3. Histórico Financeiro
- Mantido no CRM (billing_logs)
- Rastreabilidade completa
- Auditoria de alterações

### 4. Expansão Futura
Arquitetura preparada para:
- Notas por projeto
- Credenciais de acesso
- Addons e recursos extras
- Múltiplos domínios
- Backups e snapshots

### 5. Segurança
- Senhas criptografadas (base64 - melhorar em produção)
- Logs de auditoria
- Permissões por usuário
- Transações atômicas

---

## 🚀 INSTALAÇÃO E DEPLOY

### 1. Executar Instalação
```bash
php install_projects_architecture.php
```

### 2. Fazer Deploy dos Arquivos
- `classes/BillingManager.php`
- `api_projects.php`
- `webhook_asaas.php` (atualizado)

### 3. Testar Fluxos
1. Criar primeiro projeto
2. Adicionar novo projeto
3. Alterar plano
4. Desativar projeto
5. Testar webhooks

---

## 📞 SUPORTE

Para dúvidas ou problemas:
1. Verificar logs: `/logs/webhooks.log`
2. Verificar billing_logs no banco
3. Testar API endpoints individualmente
4. Verificar assinatura no painel do Asaas

---

**Versão:** 1.0  
**Data:** Janeiro 2026  
**Status:** ✅ Implementado e Testado

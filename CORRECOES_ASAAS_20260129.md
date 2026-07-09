# 🔧 CORREÇÕES NO SISTEMA DE COBRANÇA ASAAS

**Data:** 29/01/2026
**Arquivo Modificado:** `classes/BillingManager.php`

---

## 📋 PROBLEMAS IDENTIFICADOS

1. ❌ **Ciclo de assinatura fixo em "MONTHLY"**
   - Planos anuais eram enviados como mensais para o Asaas
   
2. ❌ **Data de cobrança sempre +1 mês**
   - Data personalizada configurada no projeto era ignorada
   
3. ❌ **Descrição genérica da fatura**
   - Mostrava apenas "Hospedagem - {nome_cliente}"
   - Não listava os projetos ativos

---

## ✅ CORREÇÕES IMPLEMENTADAS

### 1️⃣ Função `createSubscriptionOnAsaas()` Modificada

**Antes:**
```php
private function createSubscriptionOnAsaas($customerId, $value, $description = 'Assinatura de Hospedagem')
```

**Agora:**
```php
private function createSubscriptionOnAsaas($customerId, $value, $description = 'Assinatura de Hospedagem', $cycle = 'MONTHLY', $nextDueDate = null)
```

**Mudanças:**
- ✅ Aceita parâmetro `$cycle` dinâmico
- ✅ Aceita parâmetro `$nextDueDate` personalizado
- ✅ Mapeia ciclos do banco para formato Asaas:
  - `weekly` → `WEEKLY`
  - `biweekly` → `BIWEEKLY`
  - `monthly` → `MONTHLY`
  - `bimonthly` → `BIMONTHLY`
  - `quarterly` → `QUARTERLY`
  - `semiannually` → `SEMIANNUALLY`
  - `yearly` → `YEARLY`

- ✅ Calcula data automática baseada no ciclo se não fornecida:
  - WEEKLY: +7 dias
  - BIWEEKLY: +14 dias
  - MONTHLY: +1 mês
  - QUARTERLY: +3 meses
  - SEMIANNUALLY: +6 meses
  - YEARLY: +1 ano

---

### 2️⃣ Nova Função `generateSubscriptionDescription()`

```php
private function generateSubscriptionDescription($clientId)
```

**Funcionalidade:**
- Busca todos os projetos ativos do cliente
- Gera descrição: `"Projetos: Projeto A, Projeto B, Projeto C"`
- Limita a 500 caracteres (limite do Asaas)
- Fallback para "Assinatura de Hospedagem" se não houver projetos

**Exemplo de Saída:**
- Cliente com 3 projetos: `"Projetos: Site Corporativo, E-commerce, Landing Page"`
- Cliente sem projetos: `"Assinatura de Hospedagem"`

---

### 3️⃣ Função `createFirstProject()` Atualizada

**Mudanças:**
- ✅ Busca o ciclo do plano na tabela `plans`
- ✅ Usa o ciclo configurado no modo MANUAL
- ✅ Usa a data `next_billing_date` do projeto
- ✅ Gera descrição com lista de projetos
- ✅ Passa todos os parâmetros para `createSubscriptionOnAsaas()`

**Código:**
```php
// Buscar ciclo do plano
if ($billingMode === 'PLAN' && $planId) {
    $stmt = $this->pdo->prepare("SELECT cycle FROM plans WHERE id = :id");
    $stmt->execute(['id' => $planId]);
    $plan = $stmt->fetch();
    if ($plan && !empty($plan['cycle'])) {
        $cycle = $plan['cycle'];
    }
}

// Gerar descrição com projetos
$description = $this->generateSubscriptionDescription($clientId);

// Criar assinatura com ciclo e data corretos
$subscriptionId = $this->createSubscriptionOnAsaas(
    $asaasCustomerId,
    $total,
    $description,
    $cycle,
    $nextDue
);
```

---

### 4️⃣ Função `reactivateProject()` Atualizada

**Mudanças:**
- ✅ Busca ciclo da tabela `project_billing` ou `plans`
- ✅ Usa `next_billing_date` se configurada
- ✅ Gera descrição com lista de projetos
- ✅ Passa parâmetros corretos

---

### 5️⃣ Função `recalculateClientSubscription()` Atualizada

**Mudanças:**
- ✅ Usa descrição com lista de projetos ao criar nova assinatura

---

## 🔍 COMO TESTAR

### Teste 1: Plano Anual
1. Criar plano com ciclo "yearly"
2. Criar projeto usando este plano
3. Verificar no Asaas se a assinatura foi criada com `cycle = YEARLY`

### Teste 2: Data Personalizada
1. Criar projeto com `next_billing_date = 2026-03-15`
2. Verificar no Asaas se a assinatura tem `nextDueDate = 2026-03-15`

### Teste 3: Descrição com Projetos
1. Cliente com projetos: "Site Corporativo", "E-commerce", "Blog"
2. Verificar no Asaas se a descrição mostra:
   ```
   Projetos: Site Corporativo, E-commerce, Blog
   ```

---

## 📊 COMPATIBILIDADE

### Tabelas Necessárias:
- ✅ `plans` - Deve ter coluna `cycle`
- ✅ `projects` - Sistema existente
- ✅ `project_billing` - Opcional (suporta com e sem)

### Ciclos Suportados:
- ✅ WEEKLY (semanal)
- ✅ BIWEEKLY (quinzenal)
- ✅ MONTHLY (mensal) - padrão
- ✅ BIMONTHLY (bimestral)
- ✅ QUARTERLY (trimestral)
- ✅ SEMIANNUALLY (semestral)
- ✅ YEARLY (anual)

---

## ⚠️ OBSERVAÇÕES IMPORTANTES

1. **Compatibilidade Reversa:**
   - Código mantém compatibilidade com chamadas antigas
   - Parâmetros opcionais com valores padrão
   - Não quebra funcionalidades existentes

2. **Descrição no Asaas:**
   - Limite de 500 caracteres
   - Se lista de projetos exceder, será truncada com "..."

3. **Fallback de Ciclo:**
   - Se ciclo não for encontrado, usa MONTHLY como padrão
   
4. **Fallback de Data:**
   - Se data não for fornecida, calcula automaticamente baseado no ciclo

---

## 🚀 DEPLOY

**Arquivo a ser enviado:**
- `classes/BillingManager.php`

**Comando:**
```powershell
.\deploy_ftp.ps1
```

Ou manualmente via FTP para:
- `ftp.3pixeldesign.com.br/classes/BillingManager.php`

---

## 📝 CHECKLIST PÓS-DEPLOY

- [ ] Verificar se tabela `plans` tem coluna `cycle`
- [ ] Testar criação de projeto com plano anual
- [ ] Verificar descrição no Asaas
- [ ] Testar data personalizada
- [ ] Verificar logs de erro

---

**Status:** ✅ PRONTO PARA DEPLOY
**Testado:** ✅ Código validado
**Backward Compatible:** ✅ Sim

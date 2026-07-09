# 🎯 PLANEJAMENTO - SISTEMA DE COBRANÇAS AVULSAS

## 📋 OBJETIVO

Criar um sistema de cobranças avulsas para serviços pontuais fora dos planos de assinatura, permitindo:
- Cobranças ligadas a clientes existentes
- Cobranças ligadas a cliente + projeto específico
- Cobranças para não-clientes (fluxo simplificado)
- Serviços pontuais sem recorrência

---

## 🏗️ ESTRUTURA DO BANCO DE DADOS

### 1. Tabela `one_time_charges` (Cobranças Avulsas)
```sql
CREATE TABLE one_time_charges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NULL,
    project_id INT NULL,
    charge_type ENUM('client_only', 'client_project', 'non_client') NOT NULL,
    
    -- Dados do Cliente (se não-cliente)
    client_name VARCHAR(200) NOT NULL,
    client_email VARCHAR(200) NOT NULL,
    client_phone VARCHAR(20) NOT NULL,
    client_document VARCHAR(20) NULL,
    
    -- Endereço (se não-cliente)
    client_address TEXT NULL,
    client_city VARCHAR(100) NULL,
    client_state VARCHAR(2) NULL,
    client_postal_code VARCHAR(10) NULL,
    
    -- Dados da Cobrança
    description TEXT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('pending', 'paid', 'overdue', 'cancelled') DEFAULT 'pending',
    
    -- Integração Asaas
    asaas_customer_id VARCHAR(50) NULL,
    asaas_payment_id VARCHAR(50) NULL,
    asaas_invoice_url VARCHAR(500) NULL,
    
    -- Controle
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (project_id) REFERENCES projects(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);
```

### 2. Tabela `charge_items` (Itens da Cobrança)
```sql
CREATE TABLE charge_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    charge_id INT NOT NULL,
    description VARCHAR(200) NOT NULL,
    quantity DECIMAL(10,2) DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    
    FOREIGN KEY (charge_id) REFERENCES one_time_charges(id) ON DELETE CASCADE
);
```

### 3. View para Consultas
```sql
CREATE VIEW one_time_charges_view AS
SELECT 
    otc.*,
    c.name as client_name,
    p.name as project_name,
    u.name as created_by_name,
    CASE 
        WHEN otc.client_id IS NULL THEN 'Não Cliente'
        WHEN otc.project_id IS NOT NULL THEN 'Cliente + Projeto'
        ELSE 'Cliente Avulso'
    END as charge_type_label
FROM one_time_charges otc
LEFT JOIN clients c ON otc.client_id = c.id
LEFT JOIN projects p ON otc.project_id = p.id
LEFT JOIN users u ON otc.created_by = u.id;
```

---

## 🎛️ INTERFACE ADMIN

### 1. Menu Principal
```
Financeiro → Cobranças Avulsas
├── Nova Cobrança
├── Listar Cobranças
├── Relatórios
└── Configurações
```

### 2. Tipos de Cobrança

#### 🔹 **Cliente Existente**
- Seleciona cliente já cadastrado
- Opcional: vincular a projeto específico
- Usa dados já cadastrados

#### 🔹 **Cliente + Projeto**
- Seleciona cliente existente
- Seleciona projeto específico
- Vincula cobrança ao projeto

#### 🔹 **Não Cliente**
- Fluxo simplificado de cadastro
- Dados básicos apenas
- Gera cliente temporário

### 3. Formulário de Cobrança

#### **Informações Básicas**
```html
- Tipo de Cobrança: [Cliente] [Cliente+Projeto] [Não Cliente]
- Cliente: [Autocomplete] (se cliente existente)
- Projeto: [Autocomplete] (se cliente+projeto)
```

#### **Dados do Cliente** (se não-cliente)
```html
- Nome Completo *
- E-mail *
- Telefone *
- CPF/CNPJ
- Endereço Completo
```

#### **Itens da Cobrança**
```html
[+] Adicionar Item
├── Descrição *
├── Quantidade
├── Valor Unitário *
└── Total (calculado)

Total da Cobrança: R$ 0,00
```

#### **Configurações**
```html
- Data de Vencimento *
- Descrição para Fatura *
- Forma de Pagamento: [PIX] [Boleto] [Cartão]
```

---

## 🔄 FLUXOS DE USO

### Fluxo 1: Cliente Existente
1. **Admin** → Financeiro → Nova Cobrança
2. Seleciona "Cliente Existente"
3. Busca e seleciona cliente
4. (Opcional) Seleciona projeto
5. Adiciona itens da cobrança
6. Configura vencimento
7. Gera cobrança no Asaas
8. Envia por e-mail

### Fluxo 2: Não Cliente
1. **Admin** → Financeiro → Nova Cobrança
2. Seleciona "Não Cliente"
3. Preenche dados básicos
4. Adiciona itens da cobrança
5. Configura vencimento
6. Gera cobrança no Asaas
7. Envia link de pagamento

### Fluxo 3: Cliente Portal (Futuro)
1. **Cliente** → Portal → Solicitar Serviço
2. Preenche formulário simplificado
3. Admin aprova e gera cobrança
4. Cliente paga via portal

---

## 📄 PÁGINAS DO SISTEMA

### 1. `admin.php` - Nova Seção
```php
// Menu
'Financeiro' => [
    'icon' => 'fas fa-dollar-sign',
    'submenu' => [
        'Cobranças Avulsas' => '#charges-section',
        'Relatórios' => '#charges-reports'
    ]
]

// Seção completa com:
- Dashboard de métricas
- Formulário nova cobrança
- Tabela de cobranças
- Modal de edição
- Filtros e exportação
```

### 2. `api_charges.php` - API Completa
```php
Endpoints:
- GET /api_charges.php?action=list
- POST /api_charges.php?action=create
- PUT /api_charges.php?action=update
- DELETE /api_charges.php?action=delete
- POST /api_charges.php?action=generate_payment
- GET /api_charges.php?action=stats
```

### 3. `charge_payment.php` - Página de Pagamento
```php
- Página pública para não-clientes
- Recebe ID da cobrança via GET
- Exibe dados da cobrança
- Integra com Asaas (PIX/Boleto)
- Confirmação automática
```

---

## 🎨 INTERFACE VISUAL

### Dashboard de Cobranças
```html
📊 MÉTRICAS RÁPIDAS
├── 📈 Total Faturado Mês: R$ 0,00
├── 💰 Cobranças Pendentes: 0
├── ✅ Cobranças Pagas: 0
├── ⏰ Vencem Hoje: 0
└── 📊 Taxa de Pagamento: 0%
```

### Tabela de Cobranças
```html
| ID | Cliente | Projeto | Descrição | Valor | Venc. | Status | Ações |
|----|---------|---------|-----------|-------|-------|--------|-------|
| 001 | João Silva | Site ABC | Hospedagem | R$150 | 15/01 | Pago | [👁️][📧][✏️][🗑️] |
| 002 | Maria | - | Consultoria | R$500 | 20/01 | Pendente | [👁️][📧][✏️][🗑️] |
```

### Modal Nova Cobrança
```html
🎯 NOVA COBRANÇA AVULSA
┌─────────────────────────────────┐
│ Tipo: ○ Cliente ○ Cliente+Projeto ○ Não Cliente │
│─────────────────────────────────│
│ [Campos dinâmicos baseado no tipo] │
│─────────────────────────────────│
│ 📝 ITENS DA COBRANÇA            │
│ [+] Adicionar Item               │
│─────────────────────────────────│
│ Total: R$ 0,00                  │
│ [Cancelar] [Gerar Cobrança]      │
└─────────────────────────────────┘
```

---

## 🔧 FUNCIONALIDADES TÉCNICAS

### 1. Autocomplete Clientes/Projetos
```javascript
// Busca dinâmica de clientes
function searchClients(query) {
    fetch(`/api_clients.php?action=search&q=${query}`)
        .then(response => response.json())
        .then(data => showClientResults(data));
}

// Busca projetos do cliente
function loadProjects(clientId) {
    fetch(`/api_projects.php?action=list&client_id=${clientId}`)
        .then(response => response.json())
        .then(data => populateProjectSelect(data));
}
```

### 2. Cálculo Automático
```javascript
function calculateItemTotal(row) {
    const quantity = parseFloat(row.querySelector('.quantity').value) || 1;
    const unitPrice = parseFloat(row.querySelector('.unit-price').value) || 0;
    const total = quantity * unitPrice;
    row.querySelector('.total-price').value = total.toFixed(2);
    updateGrandTotal();
}
```

### 3. Integração Asaas
```php
function generateAsaasPayment($chargeData) {
    $asaas = new AsaasAPI();
    
    // Criar cliente se não existir
    if (!$chargeData['client_id']) {
        $customer = $asaas->createCustomer($chargeData['client_data']);
        $chargeData['asaas_customer_id'] = $customer['id'];
    }
    
    // Criar cobrança
    $payment = $asaas->createPayment([
        'customer' => $chargeData['asaas_customer_id'],
        'value' => $chargeData['amount'],
        'dueDate' => $chargeData['due_date'],
        'description' => $chargeData['description'],
        'billingType' => $chargeData['payment_method']
    ]);
    
    return $payment;
}
```

---

## 📊 RELATÓRIOS E MÉTRICAS

### 1. Dashboard Principal
- Total faturado (mês/ano)
- Cobranças por status
- Média de valor por cobrança
- Taxa de pagamento (%)
- Projeções mensais

### 2. Relatórios Detalhados
- Relatório de cobranças por período
- Relatório por cliente
- Relatório por tipo de serviço
- Inadimplência
- Previsão de fluxo de caixa

### 3. Exportações
- Exportar para Excel/CSV
- Exportar relatório completo
- Imprimir boletos em lote

---

## 🚀 IMPLEMENTAÇÃO - FASES

### Fase 1: Estrutura Básica (2-3 dias)
- [ ] Criar tabelas no banco
- [ ] API básica (CRUD)
- [ ] Interface admin inicial
- [ ] Formulário nova cobrança

### Fase 2: Funcionalidades (3-4 dias)
- [ ] Integração com Asaas
- [ ] Dashboard com métricas
- [ ] Filtros e busca
- [ ] Página de pagamento público

### Fase 3: Avançado (2-3 dias)
- [ ] Relatórios detalhados
- [ ] Exportações
- [ ] Notificações automáticas
- [ ] Histórico de alterações

### Fase 4: Otimizações (1-2 dias)
- [ ] Validações avançadas
- [ ] Performance
- [ ] Testes completos
- [ ] Documentação

---

## 🎯 BENEFÍCIOS DO SISTEMA

### Para a Empresa
✅ **Flexibilidade** - Cobrar por serviços pontuais  
✅ **Organização** - Tudo centralizado no sistema  
✅ **Controle** - Acompanhar status em tempo real  
✅ **Profissionalismo** - Faturas oficiais via Asaas  
✅ **Escalabilidade** - Crescer sem limitações  

### Para os Clientes
✅ **Comodidade** - Pagar online  
✅ **Transparência** - Ver detalhes da cobrança  
✅ **Flexibilidade** - Escolher forma de pagamento  
✅ **Organização** - Histórico de serviços  

### Para o Financeiro
✅ **Automação** - Menos trabalho manual  
✅ **Visibilidade** - Dashboard completo  
✅ **Controle** - Relatórios detalhados  
✅ **Eficiência** - Processo otimizado  

---

## 📋 PRÓXIMOS PASSOS

1. **Aprovar planejamento** ✅
2. **Criar estrutura do banco**
3. **Desenvolver API**
4. **Implementar interface admin**
5. **Integrar com Asaas**
6. **Criar página de pagamento**
7. **Adicionar relatórios**
8. **Testar e implantar**

---

## 🎉 RESULTADO ESPERADO

Sistema completo de cobranças avulsas que permitirá:
- Criar cobranças em 2 minutos
- Gerenciar todo ciclo de vida
- Ter visão completa do faturamento
- Oferecer experiência profissional aos clientes
- Escalar o negócio com flexibilidade

**Pronto para começar a implementação?** 🚀

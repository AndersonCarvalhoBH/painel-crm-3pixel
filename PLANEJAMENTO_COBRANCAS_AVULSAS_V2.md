# 🎯 PLANEJAMENTO INTEGRADO - COBRANÇAS AVULSAS

## 📊 ANÁLISE DO SISTEMA ATUAL

### ✅ O que JÁ EXISTE:
- **Seção Financeiro** - Exibe cobranças do Asaas (apenas visualização)
- **Menu "Financeiro"** - Item único sem submenu
- **Dashboard** - 6 cards de métricas (Recebido, Líquido, Taxas, A Receber, Vencido, Total)
- **Gráfico** - Evolução financeira
- **Tabela** - Extrato de lançamentos do Asaas
- **Filtros** - Por período e status
- **API** - `api_financeiro.php` (apenas leitura do Asaas)

### ❌ O que NÃO EXISTE:
- Criar cobranças manualmente
- Cobranças avulsas fora de planos
- Vincular cobrança a cliente/projeto
- Cobrar não-clientes
- Múltiplos itens por cobrança
- Página de pagamento público

---

## 🏗️ ESTRUTURA PROPOSTA (INTEGRADA)

### 1. Menu Financeiro com Submenu
```
📊 Financeiro (expandível)
├── 📈 Dashboard (atual - visualização Asaas)
├── ➕ Criar Cobrança (NOVO)
└── 📋 Histórico de Cobranças (NOVO)
```

### 2. Abordagem Híbrida
- **Dashboard atual** - Mantém visualização do Asaas (não mexer)
- **Nova aba "Criar Cobrança"** - Sistema de cobranças avulsas
- **Nova aba "Histórico"** - Lista cobranças avulsas criadas

---

## 🗄️ BANCO DE DADOS

### Tabela Principal: `one_time_charges`
```sql
CREATE TABLE one_time_charges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    
    -- Vinculação
    client_id INT NULL,                    -- Cliente existente (opcional)
    project_id INT NULL,                   -- Projeto específico (opcional)
    charge_type ENUM('existing_client', 'client_project', 'new_client') NOT NULL,
    
    -- Dados do Cliente (se novo)
    customer_name VARCHAR(200) NOT NULL,
    customer_email VARCHAR(200) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_document VARCHAR(20) NULL,    -- CPF/CNPJ
    customer_address TEXT NULL,
    customer_city VARCHAR(100) NULL,
    customer_state VARCHAR(2) NULL,
    customer_postal_code VARCHAR(10) NULL,
    
    -- Dados da Cobrança
    description TEXT NOT NULL,
    notes TEXT NULL,                       -- Observações internas
    total_amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    
    -- Status
    status ENUM('draft', 'pending', 'paid', 'overdue', 'cancelled') DEFAULT 'draft',
    
    -- Integração Asaas
    asaas_customer_id VARCHAR(50) NULL,
    asaas_payment_id VARCHAR(50) NULL,
    asaas_invoice_url VARCHAR(500) NULL,
    asaas_invoice_number VARCHAR(50) NULL,
    payment_method ENUM('BOLETO', 'PIX', 'CREDIT_CARD', 'UNDEFINED') DEFAULT 'UNDEFINED',
    
    -- Pagamento
    paid_at DATETIME NULL,
    paid_value DECIMAL(10,2) NULL,
    
    -- Controle
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id),
    
    INDEX idx_client (client_id),
    INDEX idx_project (project_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date)
);
```

### Tabela de Itens: `charge_items`
```sql
CREATE TABLE charge_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    charge_id INT NOT NULL,
    description VARCHAR(200) NOT NULL,
    quantity DECIMAL(10,2) DEFAULT 1.00,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    sort_order INT DEFAULT 0,
    
    FOREIGN KEY (charge_id) REFERENCES one_time_charges(id) ON DELETE CASCADE,
    INDEX idx_charge (charge_id)
);
```

### View para Consultas
```sql
CREATE VIEW charges_view AS
SELECT 
    otc.*,
    c.name as client_name,
    c.email as client_email_db,
    p.name as project_name,
    u.name as created_by_name,
    CASE 
        WHEN otc.charge_type = 'new_client' THEN 'Novo Cliente'
        WHEN otc.charge_type = 'client_project' THEN 'Cliente + Projeto'
        ELSE 'Cliente Existente'
    END as type_label,
    CASE 
        WHEN otc.status = 'paid' THEN 'Pago'
        WHEN otc.status = 'pending' THEN 'Pendente'
        WHEN otc.status = 'overdue' THEN 'Vencido'
        WHEN otc.status = 'cancelled' THEN 'Cancelado'
        ELSE 'Rascunho'
    END as status_label
FROM one_time_charges otc
LEFT JOIN clients c ON otc.client_id = c.id
LEFT JOIN projects p ON otc.project_id = p.id
LEFT JOIN users u ON otc.created_by = u.id;
```

---

## 🎨 INTERFACE - ESTRUTURA NO ADMIN

### 1. Modificar Menu Existente
```php
// admin.php - Transformar menu em dropdown
<?php if (userHasPermission('financeiro')): ?>
<div class="menu-group">
    <button onclick="toggleSubmenu('financeiro')" class="menu-item flex items-center justify-between w-full">
        <div class="flex items-center space-x-3">
            <i class="fas fa-dollar-sign w-5"></i>
            <span class="sidebar-text">Financeiro</span>
        </div>
        <i class="fas fa-chevron-down submenu-arrow"></i>
    </button>
    <div id="submenu-financeiro" class="submenu hidden">
        <a href="#" onclick="loadSection('financeiro'); return false;" class="submenu-item">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>
        <a href="#" onclick="loadSection('criar-cobranca'); return false;" class="submenu-item">
            <i class="fas fa-plus-circle"></i>
            <span>Criar Cobrança</span>
        </a>
        <a href="#" onclick="loadSection('historico-cobrancas'); return false;" class="submenu-item">
            <i class="fas fa-list"></i>
            <span>Histórico</span>
        </a>
    </div>
</div>
<?php endif; ?>
```

### 2. Nova Seção: Criar Cobrança
```html
<div id="section-criar-cobranca" class="section-content hidden">
    <header class="bg-white border-b px-8 py-4">
        <h1 class="text-2xl font-bold">Criar Cobrança Avulsa</h1>
        <p class="text-sm text-gray-500">Serviços pontuais sem assinatura</p>
    </header>
    
    <div class="p-8">
        <form id="formNovaCobranca" class="max-w-4xl mx-auto">
            
            <!-- Tipo de Cobrança -->
            <div class="bg-white rounded-xl border p-6 mb-6">
                <h3 class="font-semibold mb-4">Tipo de Cobrança</h3>
                <div class="grid grid-cols-3 gap-4">
                    <label class="cursor-pointer">
                        <input type="radio" name="charge_type" value="existing_client" checked>
                        <div class="border-2 rounded-lg p-4 text-center">
                            <i class="fas fa-user text-2xl mb-2"></i>
                            <div class="font-medium">Cliente Existente</div>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="charge_type" value="client_project">
                        <div class="border-2 rounded-lg p-4 text-center">
                            <i class="fas fa-folder text-2xl mb-2"></i>
                            <div class="font-medium">Cliente + Projeto</div>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="charge_type" value="new_client">
                        <div class="border-2 rounded-lg p-4 text-center">
                            <i class="fas fa-user-plus text-2xl mb-2"></i>
                            <div class="font-medium">Novo Cliente</div>
                        </div>
                    </label>
                </div>
            </div>
            
            <!-- Cliente (se existente) -->
            <div id="clienteExistenteDiv" class="bg-white rounded-xl border p-6 mb-6">
                <h3 class="font-semibold mb-4">Selecionar Cliente</h3>
                <input type="text" id="searchCliente" placeholder="Buscar cliente...">
                <select id="clienteSelect" name="client_id"></select>
            </div>
            
            <!-- Projeto (se cliente+projeto) -->
            <div id="projetoDiv" class="bg-white rounded-xl border p-6 mb-6 hidden">
                <h3 class="font-semibold mb-4">Selecionar Projeto</h3>
                <select id="projetoSelect" name="project_id"></select>
            </div>
            
            <!-- Dados Novo Cliente -->
            <div id="novoClienteDiv" class="bg-white rounded-xl border p-6 mb-6 hidden">
                <h3 class="font-semibold mb-4">Dados do Cliente</h3>
                <div class="grid grid-cols-2 gap-4">
                    <input type="text" name="customer_name" placeholder="Nome Completo *">
                    <input type="email" name="customer_email" placeholder="E-mail *">
                    <input type="tel" name="customer_phone" placeholder="Telefone *">
                    <input type="text" name="customer_document" placeholder="CPF/CNPJ">
                    <!-- Endereço completo -->
                </div>
            </div>
            
            <!-- Itens da Cobrança -->
            <div class="bg-white rounded-xl border p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-semibold">Itens da Cobrança</h3>
                    <button type="button" onclick="addChargeItem()" class="btn-primary">
                        <i class="fas fa-plus mr-2"></i>Adicionar Item
                    </button>
                </div>
                <div id="chargeItemsContainer">
                    <!-- Itens dinâmicos -->
                </div>
                <div class="text-right mt-4">
                    <div class="text-2xl font-bold">Total: R$ <span id="totalAmount">0,00</span></div>
                </div>
            </div>
            
            <!-- Configurações -->
            <div class="bg-white rounded-xl border p-6 mb-6">
                <h3 class="font-semibold mb-4">Configurações</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label>Data de Vencimento *</label>
                        <input type="date" name="due_date" required>
                    </div>
                    <div>
                        <label>Forma de Pagamento</label>
                        <select name="payment_method">
                            <option value="UNDEFINED">Cliente Escolhe</option>
                            <option value="PIX">PIX</option>
                            <option value="BOLETO">Boleto</option>
                            <option value="CREDIT_CARD">Cartão</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4">
                    <label>Descrição para Fatura *</label>
                    <textarea name="description" rows="3" required></textarea>
                </div>
                <div class="mt-4">
                    <label>Observações Internas</label>
                    <textarea name="notes" rows="2"></textarea>
                </div>
            </div>
            
            <!-- Ações -->
            <div class="flex gap-4">
                <button type="button" onclick="saveAsDraft()" class="btn-secondary">
                    Salvar Rascunho
                </button>
                <button type="submit" class="btn-primary flex-1">
                    Gerar Cobrança no Asaas
                </button>
            </div>
        </form>
    </div>
</div>
```

### 3. Nova Seção: Histórico de Cobranças
```html
<div id="section-historico-cobrancas" class="section-content hidden">
    <header class="bg-white border-b px-8 py-4">
        <h1 class="text-2xl font-bold">Histórico de Cobranças Avulsas</h1>
    </header>
    
    <div class="p-8">
        <!-- Cards de Resumo -->
        <div class="grid grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl border p-4">
                <div class="text-sm text-gray-500">Total Gerado</div>
                <div class="text-2xl font-bold" id="totalGerado">R$ 0,00</div>
            </div>
            <!-- Mais cards... -->
        </div>
        
        <!-- Filtros -->
        <div class="bg-white rounded-xl border p-4 mb-6">
            <div class="flex gap-4">
                <select id="filterStatus">
                    <option value="all">Todos Status</option>
                    <option value="pending">Pendente</option>
                    <option value="paid">Pago</option>
                    <option value="overdue">Vencido</option>
                </select>
                <select id="filterType">
                    <option value="all">Todos Tipos</option>
                    <option value="existing_client">Cliente Existente</option>
                    <option value="client_project">Cliente + Projeto</option>
                    <option value="new_client">Novo Cliente</option>
                </select>
                <input type="date" id="filterDateStart">
                <input type="date" id="filterDateEnd">
                <button onclick="loadCharges()">Filtrar</button>
            </div>
        </div>
        
        <!-- Tabela -->
        <div class="bg-white rounded-xl border overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>Tipo</th>
                        <th>Descrição</th>
                        <th>Valor</th>
                        <th>Vencimento</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody id="chargesTableBody">
                    <!-- Dados dinâmicos -->
                </tbody>
            </table>
        </div>
    </div>
</div>
```

---

## 🔌 API COMPLETA

### Arquivo: `api_charges.php`
```php
<?php
require_once 'config/database.php';
require_once 'classes/AsaasAPI.php';

$action = $_GET['action'] ?? '';

switch($action) {
    case 'create':
        // Criar cobrança avulsa
        break;
    case 'save_draft':
        // Salvar como rascunho
        break;
    case 'list':
        // Listar cobranças
        break;
    case 'get':
        // Buscar cobrança específica
        break;
    case 'update':
        // Atualizar cobrança
        break;
    case 'delete':
        // Deletar cobrança
        break;
    case 'generate_asaas':
        // Gerar cobrança no Asaas
        break;
    case 'send_email':
        // Enviar link por e-mail
        break;
    case 'stats':
        // Estatísticas
        break;
    case 'search_clients':
        // Buscar clientes (autocomplete)
        break;
    case 'get_projects':
        // Buscar projetos do cliente
        break;
}
```

---

## 📄 PÁGINA PÚBLICA DE PAGAMENTO

### Arquivo: `pay.php?charge=ID`
```php
<?php
// Página pública para pagamento
// Recebe ID da cobrança
// Exibe detalhes
// Integra com Asaas para pagamento
// Confirma automaticamente
```

---

## 🚀 IMPLEMENTAÇÃO - FASES

### ✅ Fase 1: Estrutura Base (2 dias)
- [ ] Criar tabelas no banco
- [ ] Modificar menu para submenu
- [ ] Criar seções vazias (Criar Cobrança + Histórico)
- [ ] API básica (estrutura)

### ✅ Fase 2: Formulário Criar Cobrança (2-3 dias)
- [ ] Interface completa do formulário
- [ ] Lógica de tipos (cliente/projeto/novo)
- [ ] Autocomplete de clientes
- [ ] Sistema de múltiplos itens
- [ ] Cálculo automático de totais
- [ ] Salvar rascunho

### ✅ Fase 3: Integração Asaas (2 dias)
- [ ] Gerar cobrança no Asaas
- [ ] Criar cliente se não existir
- [ ] Salvar IDs e URLs
- [ ] Enviar e-mail com link

### ✅ Fase 4: Histórico e Gestão (2 dias)
- [ ] Listar cobranças criadas
- [ ] Filtros e busca
- [ ] Editar/Cancelar
- [ ] Estatísticas

### ✅ Fase 5: Página de Pagamento (1-2 dias)
- [ ] Página pública pay.php
- [ ] Integração Asaas
- [ ] Confirmação automática

### ✅ Fase 6: Otimizações (1 dia)
- [ ] Validações
- [ ] Testes
- [ ] Ajustes finais

---

## 🎯 DIFERENCIAL DESTA ABORDAGEM

### ✅ Vantagens:
1. **Não mexe no existente** - Dashboard Asaas intacto
2. **Submenu organizado** - Financeiro expandível
3. **Separação clara** - Dashboard (visualização) vs Criar (ação)
4. **Escalável** - Fácil adicionar mais funcionalidades
5. **Integrado** - Usa mesma base do Asaas

### ✅ Fluxo do Usuário:
```
Admin → Financeiro (expandir)
├── Dashboard → Ver cobranças do Asaas
├── Criar Cobrança → Criar nova cobrança avulsa
└── Histórico → Ver cobranças avulsas criadas
```

---

## 📋 PRÓXIMOS PASSOS

1. **Aprovar este planejamento** ✅
2. **Iniciar Fase 1** - Criar tabelas e estrutura
3. **Implementar formulário**
4. **Integrar com Asaas**
5. **Testar e ajustar**

**Posso começar pela Fase 1?** 🚀

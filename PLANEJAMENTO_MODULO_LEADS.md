# Planejamento: Módulo de Gestão de Leads (CRM)

## 1. Visão Geral
O objetivo deste módulo é gerenciar contatos pré-venda (Leads) antes que eles se tornem clientes efetivos no sistema. O módulo funcionará como um funil de vendas (Pipeline), permitindo acompanhar o progresso das negociações desde o primeiro contato até a conversão em cliente e projeto.

## 2. Estrutura de Dados

### 2.1 Tabela `leads`
Armazena as informações principais do lead.
```sql
CREATE TABLE leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    company_name VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(20),
    mobile_phone VARCHAR(20),
    status ENUM('new', 'contacted', 'qualified', 'proposal', 'negotiation', 'won', 'lost') DEFAULT 'new',
    source VARCHAR(100) DEFAULT 'manual', -- Origem: manual, site, indicacao, facebook, google
    assigned_to INT, -- ID do usuário do sistema responsável (vendedor)
    cpf_cnpj VARCHAR(20), -- Opcional no Lead, obrigatório na conversão
    value DECIMAL(10,2), -- Valor estimado da oportunidade
    notes TEXT,
    converted_client_id INT DEFAULT NULL, -- ID do cliente se foi convertido
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id),
    FOREIGN KEY (converted_client_id) REFERENCES clients(id)
);
```

### 2.2 Tabela `lead_interactions`
Histórico de interações com o lead (ligações, emails, reuniões).
```sql
CREATE TABLE lead_interactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT NOT NULL,
    user_id INT NOT NULL, -- Quem registrou
    type ENUM('note', 'call', 'email', 'whatsapp', 'meeting') DEFAULT 'note',
    description TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

## 3. Interfaces e Funcionalidades

### 3.1 Kanban de Vendas (`leads.php`)
Uma interface visual estilo Kanban com colunas representando os status:
*   **Novo**: Leads recém chegados.
*   **Contatado**: Primeiro contato realizado.
*   **Qualificado**: Lead tem potencial.
*   **Proposta**: Proposta enviada.
*   **Negociação**: Ajustes finais.
*   **Fechado (Ganho)**: Convertido em cliente.

**Funcionalidades:**
*   Drag-and-drop para mover cards entre colunas.
*   Filtros por Responsável, Data e Origem.
*   Botão "Novo Lead".

### 3.2 Detalhes do Lead (Modal/Slide-over)
Ao clicar num card, abre-se um painel com:
*   **Dados Cadastrais**: Edição rápida.
*   **Timeline**: Histórico de `lead_interactions`.
*   **Ações**:
    *   Adicionar Nota/Interação.
    *   Agendar Tarefa.
    *   **Botão Converter em Cliente**.

## 4. Métodos de Captura (Entrada de Leads)

Para garantir que nenhum Lead seja perdido, implementaremos múltiplas formas de entrada:

### 4.1 Cadastro Manual
*   Botão "+ Novo Lead" no painel Kanban.
*   Uso: Vendedor cadastra um contato telefônico ou indicação direta.

### 4.2 Formulário Público (`api_public_leads.php`)
*   Criaremos um endpoint público (protegido por CORS e opcionalmente reCAPTCHA).
*   **Uso:** Você pode criar um formulário HTML simples no seu site institucional (WordPress/Elementor) que envia um POST para esta API.
*   **Dados:** Nome, Email, Telefone, Mensagem.
*   **Ação:** Cria um lead com status 'new' e origem 'site'.

### 4.3 Webhook de Integração (`webhook_leads.php`)
*   Endpoint para receber dados de ferramentas externas como Facebook Lead Ads, Google Ads ou RD Station.
*   **Formato:** JSON padrão.
*   **Uso:** Automatizar a entrada de leads de campanhas pagas.

### 4.4 Importação em Massa (Futuro)
*   Possibilidade de importar CSV/Excel de listas antigas.

## 5. Integração com o Sistema Atual

### 5.1 Conversão Lead -> Cliente
O ponto crítico de integração. Ao clicar em "Converter em Cliente":
1.  O sistema verifica se os dados obrigatórios para Clientes (`api_clientes.php`) estão preenchidos:
    *   Nome
    *   Email
    *   CPF/CNPJ (Muitas vezes o Lead não tem, então o modal deve pedir neste momento).
    *   Celular
2.  Abre um modal de "Finalizar Cadastro" preenchido com os dados do Lead.
3.  Ao salvar:
    *   Chama `api_clientes.php?action=create`.
    *   Recebe o `client_id` criado.
    *   Atualiza `leads.status` para 'won'.
    *   Atualiza `leads.converted_client_id` para o novo ID.

### 5.2 Integração com Usuários
*   A tabela `leads` tem `assigned_to` ligado à tabela `users`.

### 5.3 Integração com Dashboard
*   Novo Widget na `dashboard.php` (Admin): "Novos Leads da Semana" e "Funil de Vendas".

## 6. Arquitetura da API (`api_leads.php`)

Deverá seguir o padrão das outras APIs:
*   `GET ?action=list`: Retorna leads (com filtros).
*   `GET ?action=get&id=X`: Detalhes.
*   `POST ?action=create`: Novo lead (Manual).
*   `POST ?action=update`: Atualizar dados ou mover de estágio.
*   `POST ?action=convert`: Marca como convertido.

## 7. Cronograma Sugerido

1.  **Backend (Base)**: Criação das tabelas e `api_leads.php`.
2.  **Captura**: Implementação do `api_public_leads.php` e teste de integração com site.
3.  **Frontend (Kanban)**: Criação da página `leads.php` visual.
4.  **Integração (Conversão)**: Lógica de virar cliente.

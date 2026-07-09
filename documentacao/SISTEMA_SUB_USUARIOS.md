# 👥 Sistema de Sub-Usuários/Contatos

## 📋 Visão Geral

Sistema completo de gerenciamento de sub-usuários que permite criar múltiplos logins para uma mesma conta de cliente (empresa).

---

## ✨ Funcionalidades Implementadas

### **1️⃣ Criação Automática de Usuário Principal**

Quando um cliente é criado (Pessoa Física ou Jurídica), o sistema **automaticamente cria um usuário principal** com:

- **E-mail:** O mesmo e-mail do cliente
- **Senha padrão:** CPF/CNPJ sem formatação (apenas números)
- **Função:** "principal"
- **Status:** Ativo
- **Forçar troca de senha:** Sim (no primeiro acesso)

### **2️⃣ Gerenciamento de Sub-Usuários**

Permite adicionar múltiplos usuários para a mesma conta:

- **Financeiro:** Acessa apenas área financeira
- **TI/Técnico:** Gerencia serviços técnicos
- **Gerente:** Acesso completo
- **Outros:** Funções personalizadas

### **3️⃣ Controle de Acesso Individual**

Cada sub-usuário tem:
- ✅ Login próprio (e-mail + senha)
- ✅ Senha individual
- ✅ Função/cargo definido
- ✅ Status ativo/inativo
- ✅ Registro de último acesso
- ✅ Forçar troca de senha

---

## 🗂️ Estrutura do Banco de Dados

### **Tabela: `client_users`**

```sql
CREATE TABLE client_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,              -- ID do cliente (empresa)
    name VARCHAR(255) NOT NULL,          -- Nome completo
    email VARCHAR(255) NOT NULL UNIQUE,  -- E-mail (usado para login)
    phone VARCHAR(20),                   -- Telefone fixo
    mobile_phone VARCHAR(20),            -- Celular
    password VARCHAR(255) NOT NULL,      -- Senha criptografada
    role VARCHAR(100) DEFAULT 'user',    -- Função (financeiro, TI, etc)
    is_primary TINYINT(1) DEFAULT 0,     -- Se é o contato principal
    is_active TINYINT(1) DEFAULT 1,      -- Se está ativo
    must_change_password TINYINT(1) DEFAULT 1, -- Forçar troca de senha
    last_login TIMESTAMP NULL,           -- Último acesso
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);
```

### **Campo Adicionado em `clients`:**

```sql
ALTER TABLE clients 
ADD COLUMN primary_user_id INT NULL;
```

---

## 🔄 Fluxo de Criação

### **Quando um Cliente é Criado:**

1. ✅ Cliente é criado na tabela `clients`
2. ✅ Cliente é sincronizado com Asaas (se API Key configurada)
3. ✅ **Usuário principal é criado automaticamente:**
   - Nome: Nome do cliente
   - E-mail: E-mail do cliente
   - Senha: CPF/CNPJ sem formatação
   - Função: "principal"
   - is_primary: 1 (verdadeiro)
4. ✅ ID do usuário principal é salvo em `clients.primary_user_id`
5. ✅ Mensagem de sucesso mostra:
   - ID do cliente
   - ID do Asaas (se sincronizado)
   - E-mail do usuário principal
   - Senha padrão

---

## 📊 API de Sub-Usuários

### **Arquivo:** `api_client_users.php`

#### **Endpoints Disponíveis:**

| Ação | Método | URL | Descrição |
|------|--------|-----|-----------|
| **Listar** | GET | `?action=list&client_id={id}` | Lista todos os usuários de um cliente |
| **Criar** | POST | `?action=create` | Cria novo sub-usuário |
| **Atualizar** | POST | `?action=update` | Atualiza dados do usuário |
| **Excluir** | GET | `?action=delete&id={id}` | Exclui usuário (exceto principal) |
| **Resetar Senha** | POST | `?action=reset_password` | Gera nova senha aleatória |

#### **Exemplo de Criação:**

```json
POST api_client_users.php?action=create
{
  "client_id": 123,
  "name": "João Silva",
  "email": "joao@empresa.com",
  "phone": "1133334444",
  "mobile_phone": "11999998888",
  "role": "financeiro"
}
```

**Resposta:**
```json
{
  "success": true,
  "message": "Usuário criado com sucesso",
  "user_id": 456,
  "default_password": "a1b2c3d4"
}
```

---

## 🔐 Segurança

### **Senhas:**
- ✅ Criptografadas com `password_hash()` (bcrypt)
- ✅ Senha padrão do principal: CPF/CNPJ
- ✅ Senha de sub-usuários: Gerada aleatoriamente
- ✅ Forçar troca no primeiro acesso

### **Validações:**
- ✅ E-mail único (não pode duplicar)
- ✅ Usuário principal não pode ser excluído
- ✅ Apenas admin pode gerenciar usuários
- ✅ Sessão validada em todas as requisições

---

## 💡 Casos de Uso

### **Caso 1: Pessoa Física**
```
Cliente: João da Silva
CPF: 123.456.789-09
E-mail: joao@email.com

Usuário Principal Criado:
- E-mail: joao@email.com
- Senha: 12345678909
- Função: principal
```

### **Caso 2: Pessoa Jurídica (Empresa)**
```
Cliente: Empresa XYZ Ltda
CNPJ: 12.345.678/0001-90
E-mail: contato@empresaxyz.com

Usuário Principal Criado:
- E-mail: contato@empresaxyz.com
- Senha: 12345678000190
- Função: principal

Sub-Usuários Adicionados:
1. maria@empresaxyz.com - Financeiro
2. carlos@empresaxyz.com - TI
3. ana@empresaxyz.com - Gerente
```

---

## 🎯 Benefícios

✅ **Controle de Acesso:** Cada pessoa tem seu próprio login  
✅ **Rastreabilidade:** Sabe quem fez cada ação  
✅ **Segurança:** Senhas individuais e criptografadas  
✅ **Flexibilidade:** Adicione/remova usuários conforme necessário  
✅ **Automático:** Usuário principal criado automaticamente  
✅ **Organização:** Funções definidas para cada usuário  

---

## 🚀 Próximos Passos

### **Fase 1: Concluída ✅**
- [x] Criar tabela `client_users`
- [x] Modificar criação de cliente para criar usuário principal
- [x] Criar API de gerenciamento de sub-usuários
- [x] Atualizar mensagem de sucesso com credenciais

### **Fase 2: Em Desenvolvimento 🔄**
- [ ] Interface de gerenciamento na ficha do cliente
- [ ] Adaptar sistema de login para sub-usuários
- [ ] Implementar controle de permissões por função
- [ ] Dashboard específico por tipo de usuário

### **Fase 3: Planejado 📋**
- [ ] Histórico de ações por usuário
- [ ] Notificações por e-mail ao criar usuário
- [ ] Recuperação de senha
- [ ] Autenticação de dois fatores (2FA)

---

## 📞 Suporte

Para dúvidas ou problemas:
1. Verifique os logs do servidor
2. Consulte a documentação da API
3. Entre em contato com o suporte técnico

---

**Sistema de Sub-Usuários v1.0**  
*Desenvolvido para 3 Pixel Design*

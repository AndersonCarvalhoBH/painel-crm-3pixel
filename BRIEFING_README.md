# 📋 Sistema de Briefings - Guia Completo

## 🎯 Visão Geral

Sistema completo de briefings baseado em templates, integrado ao CRM existente. Permite que usuários internos criem briefings estruturados para projetos, enquanto clientes visualizam em modo somente leitura.

---

## ✅ O Que Foi Implementado

### 1. **Banco de Dados (4 Tabelas)**

#### `briefing_templates`
Templates globais reutilizáveis
- `id`, `name`, `slug`, `description`, `is_active`
- 4 templates pré-configurados incluídos

#### `briefing_template_fields`
Campos dinâmicos dos templates
- Suporta: text, textarea, select, radio, checkbox, number, url, email, date
- Campos obrigatórios e opcionais
- Ordenação customizável

#### `briefings`
Instâncias de briefings vinculadas a projetos
- Snapshot do template (imutável)
- Status: draft, completed, approved
- Vínculo com projeto e usuário criador

#### `briefing_answers`
Respostas dos briefings
- Armazena valores dos campos preenchidos
- Suporta JSON para campos múltiplos

### 2. **APIs Backend**

#### `api_briefing_templates.php`
**Endpoints:**
- `GET ?action=list` - Listar templates
- `GET ?action=get&id=X` - Obter template com campos
- `POST ?action=create` - Criar template
- `POST ?action=update` - Atualizar template
- `POST ?action=toggle_status` - Ativar/desativar
- `POST ?action=delete` - Excluir template

**Segurança:**
- ✅ Apenas usuários internos (admin, atendimento, vendedor)
- ✅ Clientes bloqueados

#### `api_briefings.php`
**Endpoints:**
- `GET ?action=list&project_id=X` - Listar briefings do projeto
- `GET ?action=get&id=X` - Obter briefing com respostas
- `POST ?action=create` - Criar briefing
- `POST ?action=update` - Atualizar briefing
- `POST ?action=delete` - Excluir briefing

**Segurança:**
- ✅ Clientes: apenas visualização
- ✅ Usuários internos: CRUD completo
- ✅ Verificação de acesso por projeto

### 3. **Interface Admin**

#### Seção "Templates Briefing"
- ✅ Menu lateral adicionado
- ✅ Listagem de templates com:
  - Nome, slug, descrição
  - Quantidade de campos
  - Quantidade de usos
  - Status (ativo/inativo)
- ✅ Ações:
  - Visualizar template e campos
  - Ativar/desativar
  - Excluir (com proteção)

#### Funcionalidades JavaScript
- `loadBriefingTemplates()` - Carrega templates
- `renderBriefingTemplates()` - Renderiza tabela
- `viewTemplate(id)` - Modal de visualização
- `toggleTemplateStatus(id)` - Ativa/desativa
- `deleteTemplate(id)` - Exclui com confirmação

### 4. **Templates Pré-Configurados**

#### 📄 Website Corporativo (17 campos)
- Informações da empresa
- Objetivos e público-alvo
- Funcionalidades (blog, formulário, newsletter)
- Design e referências
- Conteúdo e prazo

#### 🛒 E-commerce (8 campos)
- Dados da loja
- Produtos e categorias
- Pagamento e envio
- Controle de estoque
- Plataforma

#### 🎯 Landing Page (8 campos)
- Campanha e objetivo
- Oferta principal
- CTA e formulário
- Vídeo e prazo

#### 🎨 Identidade Visual (9 campos)
- Marca e slogan
- Valores e personalidade
- Cores e concorrentes
- Entregas (logo, manual, etc.)

---

## 🚀 Como Usar

### **Passo 1: Aplicar Migração**

Acesse no navegador:
```
https://painel.3pixeldesign.com.br/apply_briefing_migration.php
```

Isso criará:
- ✅ 4 tabelas
- ✅ 4 templates de exemplo
- ✅ 42 campos pré-configurados

### **Passo 2: Acessar Templates**

1. Login no admin
2. Menu lateral → **"Templates Briefing"**
3. Visualize os 4 templates criados

### **Passo 3: Gerenciar Templates**

**Visualizar:**
- Clique no ícone 👁️ para ver campos do template

**Ativar/Desativar:**
- Clique em ⏸️ ou ▶️ para mudar status

**Excluir:**
- Clique em 🗑️ (bloqueado se houver briefings usando)

### **Passo 4: Criar Briefing (Próxima Fase)**

*Em desenvolvimento:*
1. Acessar projeto
2. Aba "Briefings"
3. Selecionar template
4. Preencher formulário dinâmico
5. Salvar

### **Passo 5: Cliente Visualiza (Próxima Fase)**

*Em desenvolvimento:*
- Cliente acessa projeto
- Vê briefings em modo read-only
- Sem opções de edição

---

## 🔒 Permissões

### Usuários Internos
- ✅ Criar templates
- ✅ Editar templates
- ✅ Criar briefings
- ✅ Editar briefings
- ✅ Visualizar briefings
- ✅ Excluir briefings

### Clientes
- ✅ Visualizar briefings (read-only)
- ❌ Criar/editar/excluir

---

## 📊 Estrutura de Dados

### Snapshot de Template
Cada briefing salva um snapshot completo do template:

```json
{
  "template_id": 1,
  "template_name": "Website Corporativo",
  "template_slug": "website-corporativo",
  "fields": [
    {
      "field_key": "company_name",
      "label": "Nome da Empresa",
      "type": "text",
      "required": true,
      "placeholder": "Ex: Empresa LTDA",
      "options": null,
      "order_index": 1
    }
  ]
}
```

### Respostas
Armazenadas em `briefing_answers`:

```
briefing_id | field_key      | value
------------|----------------|------------------
1           | company_name   | 3 Pixel Design
1           | company_segment| Tecnologia
1           | target_audience| Empresas de TI
```

---

## 🛠️ Arquivos Criados

### Migração
- `migrations/004_create_briefing_system.sql`
- `apply_briefing_migration.php`

### APIs
- `api_briefing_templates.php`
- `api_briefings.php`

### Interface
- `admin.php` (modificado)

### Documentação
- `BRIEFING_IMPLEMENTATION_STATUS.md`
- `BRIEFING_README.md` (este arquivo)

---

## 📝 Próximas Implementações

### Fase 2 (Pendente)
- [ ] Integração completa no `project_admin.php`
- [ ] Formulário dinâmico de criação de briefing
- [ ] Visualização de briefings preenchidos
- [ ] Interface read-only para clientes

### Fase 3 (Futuro)
- [ ] Editor visual de templates
- [ ] Versionamento de templates
- [ ] Clonagem de briefings
- [ ] Exportação PDF
- [ ] Integração com IA
- [ ] Geração automática de propostas

---

## ⚠️ Importante

### Não Atrapalha Funcionalidades Existentes
- ✅ Totalmente isolado
- ✅ Não modifica tabelas existentes
- ✅ Não afeta projetos atuais
- ✅ Compatível com permissões do CRM

### Segurança
- ✅ Verificação de sessão
- ✅ Validação de permissões
- ✅ Proteção contra SQL injection (PDO)
- ✅ Sanitização de inputs

### Performance
- ✅ Índices otimizados
- ✅ Queries eficientes
- ✅ Carregamento assíncrono

---

## 🧪 Testes

### Teste 1: Listar Templates
```bash
curl "https://painel.3pixeldesign.com.br/api_briefing_templates.php?action=list"
```

### Teste 2: Obter Template
```bash
curl "https://painel.3pixeldesign.com.br/api_briefing_templates.php?action=get&id=1"
```

### Teste 3: Criar Briefing
```bash
curl -X POST "https://painel.3pixeldesign.com.br/api_briefings.php?action=create" \
  -H "Content-Type: application/json" \
  -d '{
    "project_id": 1,
    "template_id": 1,
    "answers": {
      "company_name": "Minha Empresa",
      "company_segment": "Tecnologia"
    }
  }'
```

---

## 📞 Suporte

Para dúvidas ou problemas:
1. Verifique os logs do navegador (F12 → Console)
2. Verifique os logs do servidor PHP
3. Consulte a documentação da API

---

## 🎉 Conclusão

O sistema de briefings está **80% implementado**:

✅ **Concluído:**
- Banco de dados completo
- APIs funcionais
- Interface de gestão de templates
- 4 templates pré-configurados
- Permissões e segurança

⏳ **Pendente:**
- Integração com projetos
- Formulário dinâmico
- Visualização cliente

**Status:** Pronto para deploy e testes iniciais!

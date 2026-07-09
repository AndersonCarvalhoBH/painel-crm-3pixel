# Planejamento: Sistema de Contratos e Propostas

## Objetivos
Implementar um sistema completo para gerenciamento, criação e assinatura digital de Contratos e Propostas Comerciais dentro do CRM. O sistema deve ser integrado ao cadastro de clientes e permitir a automação através de templates.

## Estrutura de Dados (Banco de Dados)

### 1. `document_templates`
Armazena os modelos padrão de texto.
- `id`: INT PK
- `type`: ENUM('contract', 'proposal')
- `name`: VARCHAR (Ex: "Contrato de Desenvolvimento Web", "Proposta de Marketing")
- `content`: TEXT (Conteúdo HTML com variáveis ex: {{client_name}})
- `created_at`, `updated_at`

### 2. `documents` (Unificado ou separado, usaremos uma tabela com 'type')
Armazena os documentos gerados para clientes específicos.
- `id`: INT PK
- `client_id`: INT FK (Relacionado ao cliente)
- `type`: ENUM('contract', 'proposal')
- `title`: VARCHAR (Ex: "Proposta Site Pizza")
- `status`: ENUM('draft', 'sent', 'accepted', 'rejected', 'expired')
- `content`: LONGTEXT (O conteúdo final processado)
- `value`: DECIMAL (Valor monetário do contrato/proposta)
- `valid_until`: DATE (Validade da proposta)
- `hash`: VARCHAR (Código único para link público seguro)
- `accepted_at`: DATETIME
- `accepted_ip`: VARCHAR
- `created_at`, `updated_at`

## Funcionalidades e Telas

### 1. Painel Admin
- **Menu Lateral:** Adicionar "Contratos" e "Propostas".
- **Gerenciador de Templates:** CRUD para criar e editar textos base.
- **Ficha do Cliente:** Botões "+ Novo Contrato" e "+ Nova Proposta".
  - Modal/Tela para selecionar o template e preencher dados variáveis.

### 2. Visão do Cliente (Link Público)
- **Acesso:** Via link único (ex: `view_document.php?h=HASH`).
- **Layout (80/20):**
  - **Esquerda (80%):** Área de leitura do documento (HTML limpo, papel timbrado virtual).
  - **Direita (20%):** Sidebar fixo/flutuante.
    - Resumo (Valor, Data).
    - Botão **Aceitar** (Verde) -> Registra aceite.
    - Botão **Recusar** (Vermelho) -> Registra motivo (opcional).
    - Botão **Gerar PDF** -> Download imediato.

### 3. Workflow
1. Admin cria Template.
2. Admin vai no Cliente -> Cria Documento baseados no Template.
3. Sistema gera Link único.
4. Admin envia link por e-mail (automático ou manual).
5. Cliente acessa link -> Lê -> Aceita.
6. Sistema marca como "Assinado/Aceito" e notifica Admin.

## Checklist de Implementação

- [ ] **Fase 1: Banco de Dados**
    - [ ] Criar tabela `document_templates`
    - [ ] Criar tabela `documents`
    - [ ] Inserir alguns templates padrão de exemplo

- [ ] **Fase 2: Backend (API)**
    - [ ] Endpoint `list_templates`, `save_template`, `get_template`
    - [ ] Endpoint `list_documents` (por cliente e geral)
    - [ ] Endpoint `create_document` (processar variáveis {{cliente}} -> dados reais)
    - [ ] Endpoint `update_document_status` (Aceite/Recusa)

- [ ] **Fase 3: Frontend (Admin - Templates)**
    - [ ] Criar página de gerenciamento de templates (`section_templates.php` ou similar)
    - [ ] Editor de texto rico (TinyMCE ou Quill) para edição dos templates

- [ ] **Fase 4: Frontend (Admin - Criação)**
    - [ ] Adicionar botão na aba do cliente
    - [ ] Interface de criação de documento (Selecionar Template -> Revisar -> Salvar)

- [ ] **Fase 5: Visualização Pública (O Link)**
    - [ ] Criar `view_document.php` (Sem login necessário, validação por hash)
    - [ ] Implementar layout 80/20
    - [ ] Implementar lógica dos botões (Aceitar/Recusar)
    - [ ] Implementar geração de PDF (usando biblioteca como TCPDF ou dompdf, ou window.print estilizado)

- [ ] **Fase 6: Integrações Finais**
    - [ ] Envio de e-mail com o link
    - [ ] Feedback visual no painel quando um contrato for aceito

---
*Este arquivo serve como guia mestre para o desenvolvimento do módulo.*

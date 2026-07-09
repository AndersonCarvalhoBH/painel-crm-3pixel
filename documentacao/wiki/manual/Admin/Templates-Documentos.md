# Admin - Templates de Documentos

**Secao:** `#section-documents` (injetada via `section_documents.php`, incluido no `admin.php`)

## Objetivo

Gerenciar modelos de documentos (ex: contrato, proposta) para:

- criar/editar templates
- publicar/compartilhar documentos gerados

## Acesso e Permissao

- Requer sessao `role=admin` (no admin).

## Endpoints Relacionados

- `api_document_templates.php` (encontrado no codigo da secao)
- `api_public_document.php` (documentos publicos, se usado pela UI)

## TODO (detalhamento completo)

- Levantar botoes/acoes da UI e mapear para endpoints e tabelas:
  - listar templates
  - criar/editar/excluir template
  - gerar documento a partir de template
  - permissao/links publicos (token, expiracao)


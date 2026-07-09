# Changelog - Painel CRM 3 Pixel
Todas as alterações notáveis neste projeto serão documentadas aqui.

## [v1.2.0] - 2026-02-12
### Melhorado
- **Painel Admin - Modal de Tickets:**
  - O modal de visualização de chamados foi completamente reestruturado.
  - **Novos Campos Visíveis:** Agora exibe o **Projeto**, **Departamento** e **Serviço** relacionado ao chamado.
  - **Visualização de Anexos:** Adicionada uma seção dedicada para listar e baixar os arquivos anexados pelo cliente, tanto na mensagem original quanto nas respostas.
  - **Novo Design:** O modal agora segue o padrão visual moderno (fundo azul claro para infos, cartões destacados para mensagens) idêntico ao painel do cliente.
- **Painel Admin - Criação de Chamados:**
  - O formulário de "Novo Chamado" foi padronizado para ser idêntico ao do cliente.
  - Inclui suporte a **Drag & Drop** para upload de múltiplos arquivos.
  - Adicionado seletor de cliente obrigatório e carregamento dinâmico de projetos.

## [v1.1.0] - 2026-02-12
### Corrigido
- **Erro de JavaScript no Modal de Novo Chamado:**
  - Foi removida a tentativa de alterar o `innerText` de um elemento inexistente (`file-name-display`), o que causava um erro fatal no JavaScript após o envio do formulário.
  - Implementada a limpeza correta da lista de arquivos (`ticketFiles = []`) e atualização visual (`renderFileList()`).
- **Deploy:**
  - Atualização do arquivo `dashboard_cliente_enhanced.php` no servidor de produção.

### Melhorado
- **Sistema de Notificações de Chamados:**
  - Adicionado suporte para notificações automáticas no backend (`api_tickets.php`).
  - Agora, ao criar um chamado, o sistema notifica automaticamente:
    - O **Responsável pelo Projeto** (se definido).
    - Todos os usuários com permissão de **Admin**.
  - As notificações são salvas no banco de dados para consulta posterior no painel administrativo.

---
## [v1.0.0] - Versão Base (Histórico Anterior)
- Sistema básico de tickets.
- Dashboard do cliente (versão enhanced).
- Outras funcionalidades (não documentadas detalhadamente).

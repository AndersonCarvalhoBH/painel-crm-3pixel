# Admin (Documentacao Completa)

Entrada principal do painel administrativo (`admin.php`) e suas secoes.

## Navegacao

- O menu chama `loadSection('nome-da-secao')`.
- A exibicao eh feita via `showSection(sectionName)` que mostra o elemento `#section-<sectionName>`.
- Se a URL tiver `?section=<nome>`, o admin ja abre nessa secao no carregamento.

## Secoes (ordem sugerida para leitura)

1. [Dashboard](Dashboard.md)
2. [Clientes](Clientes.md)
3. [Projetos](Projetos.md)
4. [Templates de Briefing](Templates-Briefing.md)
5. [Templates de Documentos](Templates-Documentos.md)
6. [Tarefas](Tarefas.md)
7. [Usuarios](Usuarios.md)
8. [Planos](Planos.md)
9. [Cupons](Cupons.md)
10. [Hospedagem](Hospedagem.md)
11. [Financeiro](Financeiro.md)
12. [Criar Cobranca](Criar-Cobranca.md)
13. [Historico de Cobrancas](Historico-Cobrancas.md)
14. [Emails](Emails.md)
15. [Chamados](Chamados.md)
16. [Relatorios](Relatorios.md)
17. [Configuracoes](Configuracoes.md)

Notas:
- Algumas secoes sao definidas diretamente no `admin.php` e outras entram via `include` (ex: `section_documents.php`, `section_emails_new.php`, `section_settings_new.php`).

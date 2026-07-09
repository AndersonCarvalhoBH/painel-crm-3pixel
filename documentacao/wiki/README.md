# Wiki (Documentacao Completa)

Esta pasta concentra a documentacao estilo wiki do sistema.

## Pastas

- `documentacao/wiki/auto/`: gerado automaticamente a partir do codigo (inventario de telas, botoes, inputs, endpoints, tabelas por heuristica).
- `documentacao/wiki/manual/`: documentacao detalhada e curada (explicacao funcional, KPI por KPI, botao por botao, fluxos e regras de negocio).

## Comecar por aqui

1. `documentacao/wiki/manual/Admin/Index.md` (rota Admin, secoes e fluxos)
2. `documentacao/wiki/auto/Home.md` (inventario gerado do codigo)

## Site HTML (menu + busca)

Para gerar a documentacao em HTML/CSS/JS (site estatico):

1. `npm run docs:build`
2. Abra `documentacao/site/index.html`

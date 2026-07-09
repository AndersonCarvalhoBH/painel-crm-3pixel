# ROTINA DE TRABALHO E DIRETRIZES
# Este arquivo define o padrão de operação para todas as intervenções no projeto Painel CRM 3 Pixel.

## 1. IDIOMA E COMUNICAÇÃO
- **Regra:** Todas as respostas, explicações e comentários devem ser estritamente em **Português (PT-BR)**.
- **Objetivo:** Garantir clareza total para a equipe brasileira.

## 2. ANÁLISE DE IMPACTO E SEGURANÇA
- **Regra:** Antes de qualquer alteração de código, realizar uma análise abrangente do impacto.
- **Checklist Obrigatório:**
  - [ ] Verificar se a alteração afeta arquivos relacionados (ex: alterar uma API afeta o Dashboard?).
  - [ ] Garantir que funcionalidades existentes (Login, Uploads, Pagamentos) não sejam quebradas.
  - [ ] Se houver dúvida, verificar o código original antes de subscrever.
  - [ ] Manter backups ou versões comentadas se a alteração for crítica.

## 3. DEPLOY AUTOMÁTICO
- **Regra:** Após confirmar a correção localmente ou a escrita do código, **SEMPRE** realizar o deploy para o servidor de produção.
- **Método:** Utilizar os scripts PowerShell (`_deploy_*.ps1`) ou criar um novo script específico para os arquivos alterados, garantindo que a versão online esteja sempre sincronizada.

## 4. EXPLICAÇÃO DETALHADA
- **Regra:** Ao finalizar uma tarefa, fornecer um resumo claro:
  - **O que** foi alterado (arquivos e linhas).
  - **Por que** foi alterado (motivo técnico).
  - **Como** isso resolve o problema do usuário.

## 5. DOCUMENTAÇÃO DE MUDANÇAS (CHANGELOG)
- **Regra:** Toda intervenção deve ser registrada no arquivo `CHANGELOG.md`.
- **Formato:**
  ```markdown
  ## [Versão] - AAAA-MM-DD
  ### Adicionado / Corrigido / Alterado
  - Descrição do item 1
  - Descrição do item 2
  ```

---
**IMPORTANTE:** Consulte este arquivo no início de cada sessão para garantir conformidade com os padrões de qualidade exigidos.

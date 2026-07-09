# 🕐 CRON JOB - Explicação Simples

## O que é?
Cron Job é um **agendador automático** que executa tarefas repetitivas.

## Para que serve no nosso sistema?
Processa automaticamente a fila de documentos gerados pela IA.

## Como configurar?

### Opção 1: Painel da Hospedagem (Mais fácil)
1. Acesse o painel (cPanel, Plesk, etc.)
2. Procure por **"Cron Jobs"**
3. Adicione:
   - **Comando:** `php /caminho/completo/para/cron_process_ai_queue.php`
   - **Agendamento:** `*/5 * * * *` (a cada 5 minutos)

### Opção 2: Serviços Online (Gratuitos)
Se não tiver acesso ao servidor:

1. **cron-job.org**
   - Acesse: https://cron-job.org
   - URL: `https://seusite.com/cron_process_ai_queue.php`
   - Agendamento: Every 5 minutes

2. **EasyCron**
   - Acesse: https://www.easycron.com
   - Mesma configuração

## Como saber se está funcionando?

Verifique a tabela `ai_processing_queue` no banco:
```sql
SELECT * FROM ai_processing_queue WHERE status = 'pending';
```

Se não houver itens `pending` antigos, está funcionando!

## E se não funcionar?

1. **Teste manual:** Acesse `https://seusite.com/cron_process_ai_queue.php`
2. **Verifique caminho:** Use caminho completo do PHP
3. **Permissões:** Dê permissão de execução ao arquivo

## Resumo
- **O que faz?** Processa fila da IA automaticamente
- **Como configurar?** Painel da hospedagem ou serviço online
- **Comando:** `*/5 * * * * php /caminho/para/cron_process_ai_queue.php`
- **Importância:** **ESSENCIAL** para o sistema funcionar!

---

**Sem o cron job, os documentos da IA NUNCA serão gerados!**

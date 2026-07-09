-- Persistência do timer de tarefas (play/pause) diretamente na tabela project_tasks.
-- current_timer_start = NULL significa timer parado; preenchido = timer rodando desde aquele instante.
ALTER TABLE project_tasks
    ADD COLUMN IF NOT EXISTS current_timer_start DATETIME NULL COMMENT 'Início do timer ativo (NULL = parado)',
    ADD COLUMN IF NOT EXISTS current_timer_user_id INT NULL COMMENT 'Usuário que iniciou o timer ativo';

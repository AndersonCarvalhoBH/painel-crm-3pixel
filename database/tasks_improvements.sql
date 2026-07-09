-- Melhorias no módulo de tarefas
-- Adiciona campos para custo, faturamento e controle avançado

-- Adicionar colunas na tabela project_tasks
ALTER TABLE project_tasks 
ADD COLUMN IF NOT EXISTS is_billable TINYINT(1) DEFAULT 0 COMMENT 'Tarefa faturável',
ADD COLUMN IF NOT EXISTS hourly_rate DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Valor por hora',
ADD COLUMN IF NOT EXISTS estimated_hours DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Horas estimadas',
ADD COLUMN IF NOT EXISTS total_cost DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Custo total calculado',
ADD COLUMN IF NOT EXISTS tags TEXT NULL COMMENT 'Tags JSON',
ADD COLUMN IF NOT EXISTS attachments TEXT NULL COMMENT 'Anexos JSON',
ADD COLUMN IF NOT EXISTS checklist TEXT NULL COMMENT 'Checklist JSON',
ADD COLUMN IF NOT EXISTS start_date DATE NULL COMMENT 'Data de início',
ADD COLUMN IF NOT EXISTS completed_at DATETIME NULL COMMENT 'Data de conclusão';

-- Adicionar colunas na tabela task_time_logs
ALTER TABLE task_time_logs
ADD COLUMN IF NOT EXISTS hourly_rate DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Valor/hora no momento do registro',
ADD COLUMN IF NOT EXISTS cost DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Custo deste registro',
ADD COLUMN IF NOT EXISTS is_billable TINYINT(1) DEFAULT 1 COMMENT 'Tempo faturável';

-- View para calcular custos por tarefa
CREATE OR REPLACE VIEW task_cost_summary AS
SELECT 
    t.id as task_id,
    t.title,
    t.is_billable,
    t.hourly_rate,
    t.estimated_hours,
    t.total_time_seconds,
    ROUND(t.total_time_seconds / 3600, 2) as total_hours,
    ROUND((t.total_time_seconds / 3600) * t.hourly_rate, 2) as calculated_cost,
    t.total_cost,
    COALESCE(SUM(ttl.cost), 0) as logged_cost,
    COUNT(ttl.id) as time_entries
FROM project_tasks t
LEFT JOIN task_time_logs ttl ON t.id = ttl.task_id AND ttl.is_billable = 1
GROUP BY t.id;

-- Trigger para atualizar custo total quando tempo é adicionado
DELIMITER //
CREATE TRIGGER IF NOT EXISTS update_task_cost_after_time_log
AFTER INSERT ON task_time_logs
FOR EACH ROW
BEGIN
    DECLARE task_hourly_rate DECIMAL(10,2);
    DECLARE calculated_cost DECIMAL(10,2);
    
    -- Buscar taxa horária da tarefa
    SELECT hourly_rate INTO task_hourly_rate
    FROM project_tasks
    WHERE id = NEW.task_id;
    
    -- Calcular custo deste log
    SET calculated_cost = (NEW.duration_seconds / 3600) * task_hourly_rate;
    
    -- Atualizar o log com o custo
    UPDATE task_time_logs
    SET hourly_rate = task_hourly_rate,
        cost = calculated_cost
    WHERE id = NEW.id;
    
    -- Atualizar custo total da tarefa
    UPDATE project_tasks
    SET total_cost = (
        SELECT COALESCE(SUM(cost), 0)
        FROM task_time_logs
        WHERE task_id = NEW.task_id AND is_billable = 1
    )
    WHERE id = NEW.task_id;
END//
DELIMITER ;

-- Tipo de projeto (site/sistema web, revista, projeto grafico, outro)
-- Projetos que nao sao WEBSITE nao precisam de dominio/URL/repositorio/WHM.

ALTER TABLE projects
    ADD COLUMN project_type VARCHAR(20) NOT NULL DEFAULT 'WEBSITE' AFTER name;

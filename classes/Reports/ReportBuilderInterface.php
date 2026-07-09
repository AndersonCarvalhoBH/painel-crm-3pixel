<?php

interface ReportBuilderInterface {
    /**
     * Executa consultas aplicando os filtros normalizados e retorna o DTO do relatório.
     *
     * @param array $filters Filtros já validados e normalizados.
     * @return ReportResult
     */
    public function fetch(array $filters): ReportResult;
}

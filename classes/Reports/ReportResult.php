<?php

class ReportResult {
    public array $meta = [];
    public array $kpis = [];
    public array $table = [];
    public array $charts = [];

    public function __construct(array $meta = [], array $kpis = [], array $table = [], array $charts = []) {
        $this->meta = $meta;
        $this->kpis = $kpis;
        $this->table = $table;
        $this->charts = $charts;
    }
}

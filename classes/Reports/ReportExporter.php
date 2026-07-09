<?php

class ReportExporter {
    private array $manifest;

    public function __construct(array $manifest) {
        $this->manifest = $manifest;
    }

    public function toPdf(ReportResult $report, string $filename = null): void {
        $filename = $filename ?? "relatorio_{$report->meta['type']}_" . date('Y-m-d_H-i-s') . ".pdf";
        // Placeholder simples: gera HTML imprimível para manter compatibilidade imediata.
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        // Se mPDF estiver disponível, use-o; caso contrário, degrade para HTML.
        if (class_exists('\\Mpdf\\Mpdf')) {
            $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir()]);
            $mpdf->WriteHTML($this->buildHtml($report));
            $mpdf->Output($filename, \Mpdf\Output\Destination::INLINE);
        } else {
            // fallback: HTML para impressão (mesma abordagem antiga, mas estilizada)
            header('Content-Type: text/html; charset=UTF-8');
            echo $this->buildHtml($report);
        }
        exit;
    }

    public function toXlsx(ReportResult $report, string $filename = null): void {
        $filename = $filename ?? "relatorio_{$report->meta['type']}_" . date('Y-m-d_H-i-s') . ".xlsx";

        if (class_exists('\\PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Dados');

            // Cabeçalhos
            $colIndex = 1;
            foreach ($report->table['columns'] as $col) {
                $sheet->setCellValueByColumnAndRow($colIndex, 1, $col);
                $colIndex++;
            }

            // Linhas
            $rowIndex = 2;
            foreach ($report->table['rows'] as $row) {
                $colIndex = 1;
                foreach ($report->table['columns'] as $col) {
                    $sheet->setCellValueByColumnAndRow($colIndex, $rowIndex, $row[$col] ?? '');
                    $colIndex++;
                }
                $rowIndex++;
            }

            // Resumo em aba separada
            $summary = $spreadsheet->createSheet();
            $summary->setTitle('KPIs');
            $summary->setCellValue('A1', 'KPI');
            $summary->setCellValue('B1', 'Valor');
            $r = 2;
            foreach ($report->kpis as $kpi) {
                $summary->setCellValue("A{$r}", $kpi['label']);
                $summary->setCellValue("B{$r}", $kpi['value']);
                $r++;
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            $writer->save('php://output');
        } else {
            // Fallback CSV se PhpSpreadsheet não estiver disponível
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . str_replace('.xlsx', '.csv', $filename) . '"');
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, $report->table['columns']);
            foreach ($report->table['rows'] as $row) {
                $line = [];
                foreach ($report->table['columns'] as $col) {
                    $line[] = $row[$col] ?? '';
                }
                fputcsv($out, $line);
            }
            fclose($out);
        }
        exit;
    }

    private function buildHtml(ReportResult $report): string {
        $title = htmlspecialchars($report->meta['type'] ?? 'Relatório');
        $periodo = htmlspecialchars(($report->meta['period']['start'] ?? '') . ' a ' . ($report->meta['period']['end'] ?? ''));

        ob_start();
        ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?= $title; ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; }
        h1 { margin: 0 0 8px 0; }
        .meta { color: #666; margin-bottom: 16px; }
        .kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 24px; }
        .kpi { border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; background: #fafafa; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #e5e7eb; padding: 8px; font-size: 12px; text-align: left; }
        th { background: #111827; color: #fff; }
        tr:nth-child(even) { background: #f9fafb; }
    </style>
</head>
<body>
    <h1><?= $title; ?></h1>
    <div class="meta">Período: <?= $periodo; ?> • Gerado em: <?= date('d/m/Y H:i:s'); ?></div>

    <div class="kpis">
        <?php foreach ($report->kpis as $kpi): ?>
            <div class="kpi">
                <div style="font-size:12px;color:#6b7280;"><?= htmlspecialchars($kpi['label']); ?></div>
                <div style="font-size:18px;font-weight:bold;">
                    <?= htmlspecialchars($kpi['value']); ?><?= isset($kpi['unit']) ? $kpi['unit'] : ''; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <table>
        <thead>
            <tr>
                <?php foreach ($report->table['columns'] as $col): ?>
                    <th><?= htmlspecialchars(ucwords(str_replace('_',' ', $col))); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($report->table['rows'] as $row): ?>
            <tr>
                <?php foreach ($report->table['columns'] as $col): ?>
                    <td><?= htmlspecialchars($row[$col] ?? '-'); ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
        <?php
        return ob_get_clean();
    }
}

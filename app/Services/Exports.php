<?php

namespace App\Services;

use Dompdf\Dompdf;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class Exports
{
    public static function pdf(string $view, array $data, string $name)
    {
        $pdf = new Dompdf;
        $pdf->setPaper('A4', $view === 'report-pdf' ? 'landscape' : 'portrait');
        $pdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$name.'.pdf"']);
    }

    public static function report(string $format, string $report, string $heading, array $columns, iterable $rows, string $from, string $to)
    {
        if ($format === 'pdf') {
            return self::pdf('report-pdf', compact('heading', 'columns', 'rows', 'from', 'to'), $report);
        }
        if ($format === 'xlsx') {
            $path = tempnam(sys_get_temp_dir(), 'apex-');
            $writer = new Writer;
            try {
                $writer->openToFile($path);
                try {
                    $writer->addRow(Row::fromValues($columns));
                    foreach ($rows as $row) {
                        $writer->addRow(Row::fromValues($row));
                    }
                } finally {
                    $writer->close();
                }
            } catch (\Throwable $error) {
                @unlink($path);
                throw $error;
            }

            return response()->download($path, $report.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
        }

        return response()->streamDownload(function () use ($columns, $rows) {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $columns, ',', '"', '');
            foreach ($rows as $row) {
                $safe = array_map(fn ($value) => is_string($value) && preg_match('/^(?:\s*[=+@-]|[\t\r\n])/u', $value) ? "'".$value : $value, $row);
                fputcsv($out, $safe, ',', '"', '');
            }
            fclose($out);
        }, $report.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

<?php

namespace App\Services;

use App\Models\HospitalSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    public function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => is_scalar($v) || $v === null ? $v : json_encode($v), $row));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function downloadExcel(string $filename, string $title, array $headers, iterable $rows): Response
    {
        $hospitalName = HospitalSetting::getValue('hospital_name', 'RS PKU Muhammadiyah Pamotan');
        $html = view('management.exports.excel-table', [
            'hospitalName' => $hospitalName,
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'generatedAt' => now()->format('d/m/Y H:i:s'),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function downloadPdf(string $filename, string $title, array $headers, iterable $rows, string $subtitle = '', string $orientation = 'landscape'): Response
    {
        $hospitalName = HospitalSetting::getValue('hospital_name', 'RS PKU Muhammadiyah Pamotan');
        $pdf = Pdf::loadView('management.exports.table-pdf', [
            'hospitalName' => $hospitalName,
            'title' => $title,
            'subtitle' => $subtitle,
            'headers' => $headers,
            'rows' => $rows,
            'generatedAt' => now()->format('d/m/Y H:i:s'),
        ])->setPaper('a4', $orientation);

        return $pdf->download($filename);
    }
}

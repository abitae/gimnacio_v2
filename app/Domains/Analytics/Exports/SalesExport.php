<?php

namespace App\Domains\Analytics\Exports;

use App\Domains\Analytics\Services\SalesReportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SalesExport
{
    public function __construct(private SalesReportService $salesReportService) {}

    public function download(array $filters): StreamedResponse
    {
        $data = $this->salesReportService->report($filters);
        $filename = 'ventas-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['N° venta', 'Fecha', 'Cliente', 'Total', 'Estado']);

            foreach ($data['rows'] as $row) {
                fputcsv($handle, [
                    $row['numero_venta'],
                    $row['fecha'],
                    $row['cliente'],
                    $row['total'],
                    $row['estado'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

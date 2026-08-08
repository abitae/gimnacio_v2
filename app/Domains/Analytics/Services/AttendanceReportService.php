<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Operations\Models\Asistencia;
use Illuminate\Support\Facades\DB;

final class AttendanceReportService
{
    use AppliesReportFilters;

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);

        $query = Asistencia::query()->where('sucursal_id', $sucursalId);
        $this->applyDateRange($query, $filters, 'fecha_hora_ingreso');

        $rows = (clone $query)
            ->select([
                DB::raw('DATE(fecha_hora_ingreso) as fecha'),
                DB::raw('COUNT(*) as ingresos'),
                DB::raw('SUM(CASE WHEN fecha_hora_salida IS NULL THEN 1 ELSE 0 END) as en_curso'),
            ])
            ->groupBy(DB::raw('DATE(fecha_hora_ingreso)'))
            ->orderByDesc('fecha')
            ->get()
            ->map(fn ($row) => [
                'fecha' => $row->fecha,
                'ingresos' => (int) $row->ingresos,
                'en_curso' => (int) $row->en_curso,
            ])
            ->all();

        $totalIngresos = array_sum(array_column($rows, 'ingresos'));

        return [
            'summary' => [
                'total_ingresos' => $totalIngresos,
                'dias' => count($rows),
            ],
            'rows' => $rows,
        ];
    }
}

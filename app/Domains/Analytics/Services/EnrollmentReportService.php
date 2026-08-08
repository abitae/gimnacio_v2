<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Shared\Support\Money;

final class EnrollmentReportService
{
    use AppliesReportFilters;

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);

        $query = Enrollment::query()->where('sucursal_id', $sucursalId);
        $this->applyDateRange($query, $filters, 'fecha_inicio');

        $enrollments = $query->get();

        $grouped = $enrollments->groupBy('estado');

        $rows = $grouped->map(function ($items, $estado) {
            $total = '0.00';

            foreach ($items as $item) {
                $total = Money::add($total, $item->total);
            }

            return [
                'estado' => (string) $estado,
                'cantidad' => $items->count(),
                'total' => $total,
            ];
        })->values()->all();

        return [
            'summary' => [
                'total_matriculas' => $enrollments->count(),
                'activas' => $enrollments->where('estado', 'activo')->count(),
            ],
            'rows' => $rows,
        ];
    }
}

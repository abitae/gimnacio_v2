<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Operations\Models\Caja;
use App\Domains\Shared\Support\Money;

final class CashRegisterReportService
{
    use AppliesReportFilters;

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);

        $query = Caja::query()
            ->with('usuario')
            ->where('sucursal_id', $sucursalId);

        $this->applyDateRange($query, $filters, 'fecha_apertura');

        $cajas = $query->orderByDesc('fecha_apertura')->get();

        $rows = $cajas->map(function (Caja $caja) {
            return [
                'id' => $caja->id,
                'caja' => '#'.$caja->id,
                'usuario' => $caja->usuario?->name ?? '—',
                'apertura' => $caja->fecha_apertura?->toDateTimeString(),
                'ingresos' => Money::round($caja->calcularTotalIngresos()),
                'estado' => $caja->estado,
            ];
        })->all();

        return [
            'summary' => [
                'total_cajas' => count($rows),
                'abiertas' => $cajas->where('estado', 'abierta')->count(),
            ],
            'rows' => $rows,
        ];
    }
}

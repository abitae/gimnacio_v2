<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Operations\Models\Venta;
use App\Domains\Shared\Support\Money;

final class SalesReportService
{
    use AppliesReportFilters;

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);

        $query = Venta::query()
            ->with('cliente')
            ->where('sucursal_id', $sucursalId)
            ->where('estado', 'completada');

        $this->applyDateRange($query, $filters, 'fecha_venta');

        $ventas = $query->orderByDesc('fecha_venta')->get();

        $totalVentas = '0.00';

        $rows = $ventas->map(function (Venta $venta) use (&$totalVentas) {
            $totalVentas = Money::add($totalVentas, $venta->total);

            return [
                'id' => $venta->id,
                'numero_venta' => $venta->numero_venta,
                'fecha' => $venta->fecha_venta?->toDateString(),
                'cliente' => $venta->cliente?->nombre_completo ?? '—',
                'total' => Money::round($venta->total),
                'estado' => $venta->estado,
            ];
        })->all();

        $count = count($rows);
        $promedio = $count > 0
            ? Money::round((float) $totalVentas / $count)
            : '0.00';

        return [
            'summary' => [
                'cantidad' => $count,
                'total_ventas' => $totalVentas,
                'promedio' => $promedio,
            ],
            'rows' => $rows,
        ];
    }
}

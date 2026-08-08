<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Operations\Models\VentaItem;
use App\Domains\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

final class ProductReportService
{
    use AppliesReportFilters;

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);

        $query = VentaItem::query()
            ->select([
                'nombre_item as nombre',
                DB::raw('SUM(cantidad) as cantidad'),
                DB::raw('SUM(subtotal) as total'),
            ])
            ->where('sucursal_id', $sucursalId)
            ->where('tipo_item', 'producto')
            ->groupBy('nombre_item');

        if (! empty($filters['from']) || ! empty($filters['to'])) {
            $query->whereHas('venta', function ($ventaQuery) use ($filters): void {
                if (! empty($filters['from'])) {
                    $ventaQuery->whereDate('fecha_venta', '>=', $filters['from']);
                }

                if (! empty($filters['to'])) {
                    $ventaQuery->whereDate('fecha_venta', '<=', $filters['to']);
                }
            });
        }

        $rows = $query->orderByDesc('total')->get()->map(fn ($row) => [
            'nombre' => $row->nombre,
            'cantidad' => (int) $row->cantidad,
            'total' => Money::round($row->total),
        ])->all();

        $totalGeneral = '0.00';

        foreach ($rows as $row) {
            $totalGeneral = Money::add($totalGeneral, $row['total']);
        }

        return [
            'summary' => [
                'productos_vendidos' => count($rows),
                'total' => $totalGeneral,
            ],
            'rows' => $rows,
        ];
    }
}

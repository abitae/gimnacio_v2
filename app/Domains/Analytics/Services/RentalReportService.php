<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\Rental;
use App\Domains\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

final class RentalReportService
{
    use AppliesReportFilters;

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);

        $query = Rental::query()->where('sucursal_id', $sucursalId);
        $this->applyDateRange($query, $filters, 'fecha');

        $rows = RentableSpace::query()
            ->where('sucursal_id', $sucursalId)
            ->get()
            ->map(function (RentableSpace $space) use ($filters, $sucursalId) {
                $rentalsQuery = Rental::query()
                    ->where('sucursal_id', $sucursalId)
                    ->where('rentable_space_id', $space->id);

                if (! empty($filters['from'])) {
                    $rentalsQuery->whereDate('fecha', '>=', $filters['from']);
                }

                if (! empty($filters['to'])) {
                    $rentalsQuery->whereDate('fecha', '<=', $filters['to']);
                }

                $count = $rentalsQuery->count();
                $ingresos = Money::round((float) $rentalsQuery->sum(DB::raw('precio - descuento')));

                return [
                    'espacio' => $space->nombre,
                    'reservas' => $count,
                    'ingresos' => $ingresos,
                ];
            })
            ->filter(fn (array $row) => $row['reservas'] > 0 || RentableSpace::query()->where('sucursal_id', $sucursalId)->count() <= 5)
            ->values()
            ->all();

        $totalReservas = array_sum(array_column($rows, 'reservas'));

        return [
            'summary' => [
                'total_reservas' => $totalReservas,
                'espacios' => count($rows),
            ],
            'rows' => $rows,
        ];
    }
}

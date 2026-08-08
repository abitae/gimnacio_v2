<?php

namespace App\Domains\Rentals\Services;

use App\Domains\Rentals\Models\RentalPayment;
use App\Domains\Shared\Support\Money;
use Carbon\CarbonInterface;

class RentalIncomeService
{
    /**
     * @return array{total: string, count: int}
     */
    public function summary(CarbonInterface $from, CarbonInterface $to, ?int $sucursalId = null): array
    {
        $query = RentalPayment::query()
            ->whereBetween('fecha_pago', [$from->toDateString(), $to->toDateString()])
            ->when($sucursalId, function ($q) use ($sucursalId): void {
                $q->whereHas('rental', fn ($inner) => $inner->where('sucursal_id', $sucursalId));
            });

        return [
            'total' => Money::round($query->sum('monto')),
            'count' => (int) $query->count(),
        ];
    }
}

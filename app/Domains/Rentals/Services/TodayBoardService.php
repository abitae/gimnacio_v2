<?php

namespace App\Domains\Rentals\Services;

use App\Domains\Rentals\Models\Rental;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class TodayBoardService
{
    /**
     * @return Collection<int, Rental>
     */
    public function forDate(CarbonInterface $date, ?int $sucursalId = null): Collection
    {
        return Rental::query()
            ->with(['rentableSpace', 'cliente', 'payments'])
            ->whereDate('fecha', $date->toDateString())
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->whereNotIn('estado', ['cancelado'])
            ->orderBy('hora_inicio')
            ->get();
    }
}

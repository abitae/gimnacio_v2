<?php

namespace App\Domains\Operations\Services;

use App\Domains\Operations\Models\Venta;
use Illuminate\Support\Facades\DB;

final class PosSaleOrchestrator
{
    public function __construct(
        private readonly VentaService $ventaService,
    ) {}

    /**
     * @param  array<string, mixed>  $saleData
     * @param  array<int, array<string, mixed>>  $carritoSnapshot
     */
    public function completeSale(array $saleData, array $carritoSnapshot = []): Venta
    {
        unset($carritoSnapshot);

        return DB::transaction(fn (): Venta => $this->ventaService->procesarVenta($saleData));
    }
}

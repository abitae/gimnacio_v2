<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Clients\Models\Pago;
use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Operations\Models\Venta;
use App\Domains\Shared\Support\Money;

final class FinanceReportService
{
    use AppliesReportFilters;

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);

        $ventasQuery = Venta::query()
            ->where('sucursal_id', $sucursalId)
            ->where('estado', 'completada')
            ->where('es_credito', false);

        $this->applyDateRange($ventasQuery, $filters, 'fecha_venta');
        $ventasContado = (float) $ventasQuery->sum('total');

        $pagosQuery = Pago::query()->where('sucursal_id', $sucursalId);
        $this->applyDateRange($pagosQuery, $filters, 'paid_at');
        $cobranzas = (float) $pagosQuery->sum('monto');

        $movimientosQuery = CajaMovimiento::query()->where('sucursal_id', $sucursalId);
        $this->applyDateRange($movimientosQuery, $filters, 'fecha_movimiento');
        $egresos = (float) (clone $movimientosQuery)->where('tipo', 'salida')->sum('monto');

        $ingresosPos = Money::round($ventasContado);
        $ingresosCobranza = Money::round($cobranzas);
        $ingresosTotal = Money::add($ingresosPos, $ingresosCobranza);
        $egresosTotal = Money::round($egresos);
        $neto = Money::subtract($ingresosTotal, $egresosTotal);

        return [
            'summary' => [
                'ingresos' => $ingresosTotal,
                'egresos' => $egresosTotal,
                'neto' => $neto,
            ],
            'rows' => [
                [
                    'concepto' => 'Ventas al contado',
                    'ingresos' => $ingresosPos,
                    'egresos' => '0.00',
                    'neto' => $ingresosPos,
                ],
                [
                    'concepto' => 'Cobranzas (matrículas/CxC)',
                    'ingresos' => $ingresosCobranza,
                    'egresos' => '0.00',
                    'neto' => $ingresosCobranza,
                ],
                [
                    'concepto' => 'Salidas de caja',
                    'ingresos' => '0.00',
                    'egresos' => $egresosTotal,
                    'neto' => Money::subtract('0.00', $egresosTotal),
                ],
            ],
        ];
    }
}

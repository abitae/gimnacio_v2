<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Shared\Support\Money;

final class InstallmentReportService
{
    use AppliesReportFilters;

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);
        $asOf = $filters['to'] ?? now()->toDateString();

        $installments = EnrollmentInstallment::query()
            ->with(['plan.enrollment.cliente'])
            ->whereHas('plan.enrollment', fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->whereIn('estado', ['pendiente', 'parcial'])
            ->where('saldo_pendiente', '>', 0)
            ->whereDate('fecha_vencimiento', '<=', $asOf)
            ->orderBy('fecha_vencimiento')
            ->get();

        $totalSaldo = '0.00';

        $rows = $installments->map(function (EnrollmentInstallment $installment) use (&$totalSaldo) {
            $cliente = $installment->plan?->enrollment?->cliente;
            $saldo = Money::round($installment->saldo_pendiente);
            $totalSaldo = Money::add($totalSaldo, $saldo);

            return [
                'cliente' => $cliente?->nombre_completo ?? '—',
                'cuota' => $installment->numero,
                'vencimiento' => $installment->fecha_vencimiento?->toDateString(),
                'saldo' => $saldo,
            ];
        })->all();

        return [
            'summary' => [
                'cuotas_vencidas' => count($rows),
                'saldo_total' => $totalSaldo,
            ],
            'rows' => $rows,
        ];
    }
}

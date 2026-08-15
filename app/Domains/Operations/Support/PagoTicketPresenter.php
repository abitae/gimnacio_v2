<?php

namespace App\Domains\Operations\Support;

use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Clients\Models\Pago;

final class PagoTicketPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(Pago $pago): array
    {
        $pago->loadMissing(['cliente', 'user', 'paymentMethod', 'detalles.paymentMethod', 'pagable']);

        $plan = null;
        $cuota = null;
        $pagable = $pago->pagable;

        if ($pagable instanceof EnrollmentInstallment) {
            $pagable->loadMissing(['plan.enrollment.membresia', 'plan.enrollment.clase']);
            $cuota = $pagable->numero;
            $enrollment = $pagable->plan?->enrollment;
            $plan = $enrollment?->membresia?->nombre ?? $enrollment?->clase?->nombre;
        } elseif ($pagable instanceof Enrollment) {
            $pagable->loadMissing(['membresia', 'clase']);
            $plan = $pagable->membresia?->nombre ?? $pagable->clase?->nombre;
        }

        $metodos = $pago->detalles->isNotEmpty()
            ? $pago->detalles->map(fn ($detalle) => [
                'metodo' => $detalle->paymentMethod?->nombre,
                'monto' => $detalle->monto,
            ])->values()->all()
            : [[
                'metodo' => $pago->paymentMethod?->nombre,
                'monto' => $pago->monto,
            ]];

        return [
            'id' => $pago->id,
            'fecha' => $pago->paid_at?->toIso8601String(),
            'concepto' => $pago->concepto,
            'plan' => $plan,
            'cuota' => $cuota,
            'total' => $pago->monto,
            'cliente' => $pago->cliente ? [
                'nombre_completo' => $pago->cliente->nombre_completo,
                'numero_documento' => $pago->cliente->numero_documento,
            ] : null,
            'cajero' => $pago->user?->name,
            'metodos' => $metodos,
        ];
    }
}

<?php

namespace App\Domains\Clients\Actions;

use App\Domains\Catalog\Models\Clase;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Clients\Models\EnrollmentInstallmentPlan;
use App\Domains\Clients\Services\EnrollmentStatusService;
use App\Domains\Shared\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreateEnrollmentAction
{
    public function __construct(
        private readonly EnrollmentStatusService $statusService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Enrollment
    {
        return DB::transaction(function () use ($data): Enrollment {
            $planType = (string) $data['plan_type'];
            $modalidadPago = (string) ($data['modalidad_pago'] ?? 'contado');
            $descuento = Money::round($data['descuento'] ?? 0);
            $estado = (string) ($data['estado'] ?? 'activo');

            if ($planType === 'membresia') {
                $membresia = Membresia::findOrFail($data['membresia_id']);
                $precio = Money::round($data['precio'] ?? $membresia->precio);
                $planId = $membresia->id;
                $fechaInicio = CarbonImmutable::parse($data['fecha_inicio'] ?? now()->toDateString());
                $dias = (int) ($membresia->duracion_dias ?: 30);
                $fechaFin = isset($data['fecha_fin'])
                    ? CarbonImmutable::parse($data['fecha_fin'])
                    : $fechaInicio->addDays($dias);
                $claseId = null;
            } else {
                $clase = Clase::findOrFail($data['clase_id']);
                $precio = Money::round($data['precio'] ?? $clase->precio);
                $planId = $clase->id;
                $fechaInicio = CarbonImmutable::parse($data['fecha_inicio'] ?? now()->toDateString());
                $fechaFin = isset($data['fecha_fin']) ? CarbonImmutable::parse($data['fecha_fin']) : null;
                $membresia = null;
                $claseId = $clase->id;
                $modalidadPago = 'contado';
            }

            $total = Money::subtract($precio, $descuento);

            if ((float) $total <= 0) {
                throw new InvalidArgumentException('El total del enrollment debe ser mayor a cero.');
            }

            $sucursalId = $data['sucursal_id'] ?? session('sucursal_id');

            $enrollment = Enrollment::create([
                'sucursal_id' => $sucursalId,
                'cliente_id' => $data['cliente_id'],
                'plan_type' => $planType,
                'plan_id' => $planId,
                'membresia_id' => $membresia?->id,
                'clase_id' => $claseId,
                'fecha_inicio' => $fechaInicio->toDateString(),
                'fecha_fin' => $fechaFin?->toDateString(),
                'precio' => $precio,
                'descuento' => $descuento,
                'total' => $total,
                'saldo_pendiente' => $modalidadPago === 'contado' ? $total : '0.00',
                'modalidad_pago' => $modalidadPago,
                'estado' => $estado,
                'vendido_por' => $data['vendido_por'] ?? Auth::id(),
                'notas' => $data['notas'] ?? null,
            ]);

            if ($planType === 'membresia' && $estado === 'activo') {
                $this->congelarOtrasMembresiasActivas($enrollment);
            }

            if ($modalidadPago === 'cuotas') {
                $this->crearPlanCuotas($enrollment, $data, $total);
            }

            $this->statusService->syncStatus($enrollment->fresh());

            return $enrollment->fresh(['installmentPlan.installments', 'membresia', 'clase']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function crearPlanCuotas(Enrollment $enrollment, array $data, string $total): void
    {
        $numeroCuotas = (int) ($data['numero_cuotas'] ?? 0);

        if ($numeroCuotas < 2) {
            throw new InvalidArgumentException('Debes indicar al menos 2 cuotas.');
        }

        $fechaInicio = CarbonImmutable::parse($data['fecha_inicio_cuotas'] ?? $enrollment->fecha_inicio);
        $montos = $this->distribuirMontos($total, $numeroCuotas);

        $plan = EnrollmentInstallmentPlan::create([
            'enrollment_id' => $enrollment->id,
            'numero_cuotas' => $numeroCuotas,
            'monto_total' => $total,
        ]);

        $saldoTotal = '0.00';

        foreach ($montos as $index => $monto) {
            EnrollmentInstallment::create([
                'plan_id' => $plan->id,
                'numero' => $index + 1,
                'fecha_vencimiento' => $fechaInicio->addMonths($index)->toDateString(),
                'monto' => $monto,
                'saldo_pendiente' => $monto,
                'estado' => 'pendiente',
            ]);

            $saldoTotal = Money::add($saldoTotal, $monto);
        }

        $enrollment->update(['saldo_pendiente' => $saldoTotal]);
    }

    /**
     * @return list<string>
     */
    private function distribuirMontos(string $total, int $numeroCuotas): array
    {
        $totalCents = Money::toCents($total);
        $base = intdiv($totalCents, $numeroCuotas);
        $remainder = $totalCents - ($base * $numeroCuotas);
        $montos = [];

        for ($i = 0; $i < $numeroCuotas; $i++) {
            $cents = $base + ($i === $numeroCuotas - 1 ? $remainder : 0);
            $montos[] = Money::fromCents($cents);
        }

        return $montos;
    }

    private function congelarOtrasMembresiasActivas(Enrollment $enrollment): void
    {
        Enrollment::query()
            ->where('cliente_id', $enrollment->cliente_id)
            ->where('plan_type', 'membresia')
            ->where('estado', 'activo')
            ->whereKeyNot($enrollment->id)
            ->update(['estado' => 'congelado']);
    }
}

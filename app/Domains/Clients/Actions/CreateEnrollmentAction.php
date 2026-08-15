<?php

namespace App\Domains\Clients\Actions;

use App\Domains\Catalog\Models\Clase;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Clients\Models\EnrollmentInstallmentPlan;
use App\Domains\Clients\Models\Pago;
use App\Domains\Clients\Services\EnrollmentStatusService;
use App\Domains\Clients\Support\EnrollmentQuote;
use App\Domains\Shared\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreateEnrollmentAction
{
    public ?Pago $ultimoPago = null;

    public function __construct(
        private readonly EnrollmentStatusService $statusService,
        private readonly CollectEnrollmentPaymentAction $collectPayment,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Enrollment
    {
        $this->ultimoPago = null;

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
                $fechaFin = isset($data['fecha_fin'])
                    ? CarbonImmutable::parse($data['fecha_fin'])
                    : EnrollmentQuote::fechaFin($fechaInicio, (int) $membresia->duracion_dias);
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

            $total = EnrollmentQuote::total($precio, $descuento);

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

            $this->ultimoPago = $this->cobrarInicial(
                $enrollment->fresh(['installmentPlan.installments']),
                $data,
            );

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
        $cronograma = EnrollmentQuote::cronograma(
            $total,
            $numeroCuotas,
            $fechaInicio,
            $data['monto_inicial'] ?? null,
        );

        $plan = EnrollmentInstallmentPlan::create([
            'enrollment_id' => $enrollment->id,
            'numero_cuotas' => $numeroCuotas,
            'monto_total' => $total,
        ]);

        $saldoTotal = '0.00';

        foreach ($cronograma as $cuota) {
            EnrollmentInstallment::create([
                'plan_id' => $plan->id,
                'numero' => $cuota['numero'],
                'fecha_vencimiento' => $cuota['fecha_vencimiento'],
                'monto' => $cuota['monto'],
                'saldo_pendiente' => $cuota['monto'],
                'estado' => 'pendiente',
            ]);

            $saldoTotal = Money::add($saldoTotal, $cuota['monto']);
        }

        $enrollment->update(['saldo_pendiente' => $saldoTotal]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cobrarInicial(Enrollment $enrollment, array $data): ?Pago
    {
        $montoInicial = Money::round($data['monto_inicial'] ?? 0);

        if ((float) $montoInicial <= 0) {
            return null;
        }

        $metodos = $data['metodos'] ?? null;
        $tieneMetodos = is_array($metodos) && $metodos !== [];
        $tieneMetodoUnico = isset($data['payment_method_id']) && $data['payment_method_id'];

        if (! $tieneMetodos && ! $tieneMetodoUnico) {
            throw new InvalidArgumentException('Debes indicar al menos un método de pago para el monto inicial.');
        }

        $installmentId = null;

        if ($enrollment->usesInstallments()) {
            $primera = $enrollment->installmentPlan?->installments
                ->firstWhere('numero', 1);

            if (! $primera) {
                throw new InvalidArgumentException('No se encontró la cuota inicial para cobrar.');
            }

            $installmentId = $primera->id;
        }

        return $this->collectPayment->execute($enrollment, [
            'monto' => $montoInicial,
            'metodos' => $tieneMetodos ? $metodos : null,
            'payment_method_id' => $data['payment_method_id'] ?? null,
            'installment_id' => $installmentId,
            'es_inicial' => true,
            'user_id' => $data['vendido_por'] ?? Auth::id(),
        ]);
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

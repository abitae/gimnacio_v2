<?php

namespace App\Domains\Operations\Actions;

use App\Domains\Clients\Actions\CollectEnrollmentPaymentAction;
use App\Domains\Clients\Actions\SyncClienteEstadoAction;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Clients\Models\Pago;
use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Operations\Models\ClientDebt;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Shared\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CollectDebtAction
{
    public function __construct(
        private readonly CajaService $cajaService,
        private readonly CollectEnrollmentPaymentAction $collectEnrollmentPayment,
        private readonly SyncClienteEstadoAction $syncClienteEstado,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Pago
    {
        $tipo = $data['type'] ?? null;
        $monto = Money::round($data['monto'] ?? 0);

        if ((float) $monto <= 0) {
            throw new InvalidArgumentException('El monto del pago debe ser mayor a cero.');
        }

        $caja = $this->cajaService->validarCajaAbierta();

        return match ($tipo) {
            'installment' => $this->cobrarCuota($data, $monto, $caja->id),
            'enrollment' => $this->cobrarEnrollment($data, $monto, $caja->id),
            'client_debt' => $this->cobrarClientDebt($data, $monto, $caja->id),
            default => throw new InvalidArgumentException('Tipo de cobro inválido.'),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cobrarCuota(array $data, string $monto, int $cajaId): Pago
    {
        $installment = EnrollmentInstallment::query()->findOrFail($data['id']);
        $enrollment = $installment->plan->enrollment;

        $pago = $this->collectEnrollmentPayment->execute($enrollment, [
            'monto' => $monto,
            'payment_method_id' => $data['payment_method_id'],
            'installment_id' => $installment->id,
            'user_id' => Auth::id(),
            'caja_id' => $cajaId,
            'concepto' => $data['concepto'] ?? 'Cobro de cuota',
        ]);

        $this->registrarIngresoCaja($cajaId, $monto, $pago);

        return $pago;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cobrarEnrollment(array $data, string $monto, int $cajaId): Pago
    {
        $enrollment = Enrollment::query()->findOrFail($data['id']);

        $pago = $this->collectEnrollmentPayment->execute($enrollment, [
            'monto' => $monto,
            'payment_method_id' => $data['payment_method_id'],
            'user_id' => Auth::id(),
            'caja_id' => $cajaId,
            'concepto' => $data['concepto'] ?? 'Cobro de matrícula',
        ]);

        $this->registrarIngresoCaja($cajaId, $monto, $pago);

        return $pago;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cobrarClientDebt(array $data, string $monto, int $cajaId): Pago
    {
        return DB::transaction(function () use ($data, $monto, $cajaId): Pago {
            $debt = ClientDebt::query()->lockForUpdate()->findOrFail($data['id']);
            $saldo = Money::round($debt->saldo_pendiente);

            if ((float) $monto > (float) $saldo) {
                throw new InvalidArgumentException('El monto no puede ser mayor al saldo pendiente.');
            }

            $nuevoSaldo = Money::subtract($saldo, $monto);
            $nuevoPagado = Money::add($debt->monto_pagado, $monto);
            $estado = (float) $nuevoSaldo <= 0 ? 'pagado' : 'parcial';

            $debt->update([
                'saldo_pendiente' => $nuevoSaldo,
                'monto_pagado' => $nuevoPagado,
                'estado' => $estado,
            ]);

            $pago = Pago::create([
                'sucursal_id' => $debt->sucursal_id,
                'cliente_id' => $debt->cliente_id,
                'user_id' => Auth::id(),
                'payment_method_id' => $data['payment_method_id'],
                'caja_id' => $cajaId,
                'monto' => $monto,
                'moneda' => 'PEN',
                'pagable_type' => ClientDebt::class,
                'pagable_id' => $debt->id,
                'concepto' => $data['concepto'] ?? 'Cobro CxC POS',
                'paid_at' => now(),
            ]);

            $this->registrarIngresoCaja($cajaId, $monto, $pago);
            $this->syncClienteEstado->execute($debt->cliente);

            return $pago->fresh(['paymentMethod']);
        });
    }

    private function registrarIngresoCaja(int $cajaId, string $monto, Pago $pago): void
    {
        $caja = $this->cajaService->obtenerCajaAbiertaPorUsuario();

        if (! $caja || $caja->id !== $cajaId) {
            return;
        }

        $this->cajaService->registrarMovimiento(
            caja: $caja,
            tipo: 'entrada',
            monto: $monto,
            concepto: $pago->concepto,
            categoria: CajaMovimiento::CATEGORIA_COBRO,
            origenModulo: CajaMovimiento::ORIGEN_CXC,
            referenciaTipo: Pago::class,
            referenciaId: $pago->id,
        );
    }
}

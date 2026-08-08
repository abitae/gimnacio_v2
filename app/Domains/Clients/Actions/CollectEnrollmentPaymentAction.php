<?php

namespace App\Domains\Clients\Actions;

use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Clients\Models\Pago;
use App\Domains\Shared\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CollectEnrollmentPaymentAction
{
    public function __construct(
        private readonly SyncClienteEstadoAction $syncClienteEstado,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Enrollment $enrollment, array $data): Pago
    {
        return DB::transaction(function () use ($enrollment, $data): Pago {
            $monto = Money::round($data['monto'] ?? 0);

            if ((float) $monto <= 0) {
                throw new InvalidArgumentException('El monto del pago debe ser mayor a cero.');
            }

            if ($enrollment->isCancelado()) {
                throw new InvalidArgumentException('No se puede cobrar un enrollment cancelado.');
            }

            $pago = $enrollment->usesInstallments()
                ? $this->cobrarCuotas($enrollment, $data, $monto)
                : $this->cobrarContado($enrollment, $data, $monto);

            $this->syncClienteEstado->execute($enrollment->cliente);

            return $pago->fresh(['paymentMethod', 'pagable']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cobrarContado(Enrollment $enrollment, array $data, string $monto): Pago
    {
        $saldo = Money::round($enrollment->saldo_pendiente);

        if ((float) $monto > (float) $saldo) {
            throw new InvalidArgumentException('El monto del pago no puede ser mayor al saldo pendiente.');
        }

        $nuevoSaldo = Money::subtract($saldo, $monto);
        $enrollment->update(['saldo_pendiente' => $nuevoSaldo]);

        return $this->crearPago($enrollment, $enrollment, $data, $monto);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cobrarCuotas(Enrollment $enrollment, array $data, string $monto): Pago
    {
        $installment = isset($data['installment_id'])
            ? EnrollmentInstallment::query()
                ->whereKey($data['installment_id'])
                ->whereHas('plan', fn ($query) => $query->where('enrollment_id', $enrollment->id))
                ->firstOrFail()
            : EnrollmentInstallment::query()
                ->whereHas('plan', fn ($query) => $query->where('enrollment_id', $enrollment->id))
                ->whereIn('estado', ['pendiente', 'parcial'])
                ->orderBy('numero')
                ->first();

        if (! $installment) {
            throw new InvalidArgumentException('No hay cuotas pendientes para cobrar.');
        }

        $saldoCuota = Money::round($installment->saldo_pendiente);

        if ((float) $monto > (float) $saldoCuota) {
            throw new InvalidArgumentException('El monto del pago no puede ser mayor al saldo de la cuota.');
        }

        $nuevoSaldoCuota = Money::subtract($saldoCuota, $monto);
        $estadoCuota = (float) $nuevoSaldoCuota <= 0 ? 'pagada' : 'parcial';

        $installment->update([
            'saldo_pendiente' => $nuevoSaldoCuota,
            'estado' => $estadoCuota,
        ]);

        $saldoEnrollment = Money::subtract($enrollment->saldo_pendiente, $monto);
        $enrollment->update(['saldo_pendiente' => $saldoEnrollment]);

        return $this->crearPago($enrollment, $installment, $data, $monto);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function crearPago(Enrollment $enrollment, object $pagable, array $data, string $monto): Pago
    {
        return Pago::create([
            'sucursal_id' => $enrollment->sucursal_id,
            'cliente_id' => $enrollment->cliente_id,
            'user_id' => $data['user_id'] ?? Auth::id(),
            'payment_method_id' => $data['payment_method_id'],
            'caja_id' => $data['caja_id'] ?? null,
            'monto' => $monto,
            'moneda' => 'PEN',
            'pagable_type' => $pagable::class,
            'pagable_id' => $pagable->getKey(),
            'concepto' => $data['concepto'] ?? 'Cobro de matrícula',
            'referencia' => $data['referencia'] ?? null,
            'paid_at' => $data['paid_at'] ?? now(),
        ]);
    }
}

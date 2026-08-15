<?php

namespace App\Domains\Rentals\Actions;

use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Rentals\Models\Rental;
use App\Domains\Rentals\Models\RentalPayment;
use App\Domains\Shared\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CollectRentalPaymentAction
{
    public function __construct(
        private readonly CajaService $cajaService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Rental $rental, array $data): RentalPayment
    {
        $monto = Money::round($data['monto'] ?? 0);

        if ((float) $monto <= 0) {
            throw new InvalidArgumentException('El monto del pago debe ser mayor a cero.');
        }

        if ($rental->estado === 'cancelado') {
            throw new InvalidArgumentException('No se puede cobrar una reserva cancelada.');
        }

        $caja = $this->cajaService->validarCajaAbierta();

        return DB::transaction(function () use ($rental, $data, $monto, $caja): RentalPayment {
            $rental = Rental::query()->lockForUpdate()->findOrFail($rental->id);

            $saldo = $this->saldoPendiente($rental);

            if ((float) $monto > (float) $saldo) {
                throw new InvalidArgumentException('El monto no puede ser mayor al saldo pendiente.');
            }

            $payment = RentalPayment::create([
                'rental_id' => $rental->id,
                'monto' => $monto,
                'payment_method_id' => $data['payment_method_id'] ?? null,
                'numero_operacion' => $data['numero_operacion'] ?? null,
                'entidad_financiera' => $data['entidad_financiera'] ?? null,
                'fecha_pago' => $data['fecha_pago'] ?? now()->toDateString(),
                'caja_id' => $caja->id,
            ]);

            $nuevoSaldo = Money::subtract($saldo, $monto);

            if ((float) $nuevoSaldo <= 0) {
                $rental->update(['estado' => 'pagado']);
            } elseif ($rental->estado === 'reservado') {
                $rental->update(['estado' => 'confirmado']);
            }

            $this->registrarIngresoCaja($caja->id, $monto, $payment, $rental);

            return $payment->fresh(['paymentMethod']);
        });
    }

    public function saldoPendiente(Rental $rental): string
    {
        $totalPagado = Money::round(
            $rental->payments()->sum('monto')
        );

        $neto = Money::subtract($rental->precio, $rental->descuento ?? 0);

        return Money::subtract($neto, $totalPagado);
    }

    private function registrarIngresoCaja(int $cajaId, string $monto, RentalPayment $payment, Rental $rental): void
    {
        $caja = $this->cajaService->obtenerCajaAbiertaPorUsuario();

        if (! $caja || $caja->id !== $cajaId) {
            return;
        }

        $espacio = $rental->rentableSpace?->nombre ?? 'espacio';

        $this->cajaService->registrarMovimiento(
            caja: $caja,
            tipo: 'entrada',
            monto: $monto,
            concepto: "Cobro alquiler #{$rental->id} ({$espacio})",
            categoria: CajaMovimiento::CATEGORIA_COBRO,
            origenModulo: CajaMovimiento::ORIGEN_ALQUILER,
            referenciaTipo: RentalPayment::class,
            referenciaId: $payment->id,
            paymentMethodId: $payment->payment_method_id ? (int) $payment->payment_method_id : null,
        );
    }
}

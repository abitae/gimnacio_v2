<?php

namespace App\Domains\Clients\Actions;

use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Clients\Models\Pago;
use App\Domains\Clients\Support\PagoMetodos;
use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Shared\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CollectEnrollmentPaymentAction
{
    public function __construct(
        private readonly SyncClienteEstadoAction $syncClienteEstado,
        private readonly CajaService $cajaService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Enrollment $enrollment, array $data): Pago
    {
        $caja = $this->cajaService->validarCajaAbierta();

        return DB::transaction(function () use ($enrollment, $data, $caja): Pago {
            $monto = Money::round($data['monto'] ?? 0);

            if ((float) $monto <= 0) {
                throw new InvalidArgumentException('El monto del pago debe ser mayor a cero.');
            }

            if ($enrollment->isCancelado()) {
                throw new InvalidArgumentException('No se puede cobrar un enrollment cancelado.');
            }

            $pago = $enrollment->usesInstallments()
                ? $this->cobrarCuotas($enrollment, $data, $monto, $caja->id)
                : $this->cobrarContado($enrollment, $data, $monto, $caja->id);

            $this->cajaService->registrarIngresosDePago(
                $caja,
                $pago->fresh(['detalles.paymentMethod']),
                CajaMovimiento::ORIGEN_MATRICULA,
            );

            $this->syncClienteEstado->execute($enrollment->cliente);

            return $pago->fresh(['paymentMethod', 'pagable', 'detalles.paymentMethod', 'cliente', 'user']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cobrarContado(Enrollment $enrollment, array $data, string $monto, int $cajaId): Pago
    {
        $saldo = Money::round($enrollment->saldo_pendiente);

        if ((float) $monto > (float) $saldo) {
            throw new InvalidArgumentException('El monto del pago no puede ser mayor al saldo pendiente.');
        }

        $nuevoSaldo = Money::subtract($saldo, $monto);
        $enrollment->update(['saldo_pendiente' => $nuevoSaldo]);

        return $this->crearPago(
            $enrollment,
            $enrollment,
            $data,
            $monto,
            $this->describirConcepto($enrollment, $enrollment, $monto, $saldo, $data),
            $cajaId,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cobrarCuotas(Enrollment $enrollment, array $data, string $monto, int $cajaId): Pago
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

        return $this->crearPago(
            $enrollment,
            $installment,
            $data,
            $monto,
            $this->describirConcepto($enrollment, $installment, $monto, $saldoCuota, $data),
            $cajaId,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function crearPago(
        Enrollment $enrollment,
        object $pagable,
        array $data,
        string $monto,
        string $concepto,
        int $cajaId,
    ): Pago {
        $metodos = PagoMetodos::normalizar($data, $monto);

        $pago = Pago::create([
            'sucursal_id' => $enrollment->sucursal_id,
            'cliente_id' => $enrollment->cliente_id,
            'user_id' => $data['user_id'] ?? Auth::id(),
            'payment_method_id' => $metodos[0]['payment_method_id'],
            'caja_id' => $cajaId,
            'monto' => $monto,
            'moneda' => 'PEN',
            'pagable_type' => $pagable::class,
            'pagable_id' => $pagable->getKey(),
            'concepto' => $concepto,
            'referencia' => $data['referencia'] ?? null,
            'paid_at' => $data['paid_at'] ?? now(),
        ]);

        PagoMetodos::crearDetalles($pago, $metodos);

        return $pago;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function describirConcepto(
        Enrollment $enrollment,
        object $pagable,
        string $monto,
        string $saldoAntes,
        array $data,
    ): string {
        $custom = trim((string) ($data['concepto'] ?? ''));

        if ($custom !== '') {
            return $custom;
        }

        $plan = $this->planLabel($enrollment);
        $cubreTodo = (float) $monto >= (float) $saldoAntes;
        $esInicial = (bool) ($data['es_inicial'] ?? false);

        if ($pagable instanceof EnrollmentInstallment) {
            $cuota = 'cuota '.$pagable->numero;

            if ($esInicial) {
                return $cubreTodo
                    ? "Pago inicial · {$cuota} · {$plan}"
                    : "Pago inicial a cuenta de {$cuota} · {$plan}";
            }

            return $cubreTodo
                ? "Pago de {$cuota} · {$plan}"
                : "Pago a cuenta de {$cuota} · {$plan}";
        }

        if ($esInicial) {
            return $cubreTodo
                ? "Pago inicial de matrícula · {$plan}"
                : "Pago inicial a cuenta · {$plan}";
        }

        return $cubreTodo
            ? "Pago de matrícula · {$plan}"
            : "Pago a cuenta · {$plan}";
    }

    private function planLabel(Enrollment $enrollment): string
    {
        $enrollment->loadMissing(['membresia:id,nombre', 'clase:id,nombre']);

        return $enrollment->membresia?->nombre
            ?? $enrollment->clase?->nombre
            ?? ($enrollment->isClase() ? 'Clase' : 'Membresía');
    }
}

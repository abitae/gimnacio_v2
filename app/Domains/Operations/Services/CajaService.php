<?php

namespace App\Domains\Operations\Services;

use App\Domains\Clients\Models\Pago;
use App\Domains\Operations\Models\Caja;
use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Shared\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CajaService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function abrirCaja(array $data): Caja
    {
        $usuarioId = Auth::id();

        if ($this->obtenerCajaAbiertaPorUsuario($usuarioId)) {
            throw new InvalidArgumentException('Ya tienes una caja abierta. Debes cerrarla antes de abrir una nueva.');
        }

        $saldoInicial = Money::round($data['saldo_inicial'] ?? 0);

        return DB::transaction(function () use ($data, $saldoInicial, $usuarioId): Caja {
            $caja = Caja::create([
                'sucursal_id' => $data['sucursal_id'] ?? session('sucursal_id'),
                'usuario_id' => $usuarioId,
                'saldo_inicial' => $saldoInicial,
                'fecha_apertura' => now(),
                'estado' => 'abierta',
                'observaciones_apertura' => $data['observaciones_apertura'] ?? null,
            ]);

            $this->registrarMovimiento(
                caja: $caja,
                tipo: 'entrada',
                monto: $saldoInicial,
                concepto: 'Apertura de caja',
                categoria: CajaMovimiento::CATEGORIA_APERTURA,
                origenModulo: CajaMovimiento::ORIGEN_CAJA,
            );

            return $caja->fresh(['movimientos', 'usuario']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function cerrarCaja(Caja $caja, array $data): Caja
    {
        if ($caja->estado === 'cerrada') {
            throw new InvalidArgumentException('La caja ya está cerrada.');
        }

        if ($caja->usuario_id !== Auth::id()) {
            throw new InvalidArgumentException('Solo el usuario responsable puede cerrar esta caja.');
        }

        $saldoContado = Money::round($data['saldo_contado'] ?? 0);

        return DB::transaction(function () use ($caja, $data, $saldoContado): Caja {
            $saldoEsperado = Money::round(
                (float) $caja->saldo_inicial + $caja->calcularTotalIngresos() - $caja->calcularTotalSalidas()
            );

            $caja->update([
                'saldo_final' => $saldoEsperado,
                'saldo_contado_cierre' => $saldoContado,
                'diferencia_cierre' => Money::subtract($saldoContado, $saldoEsperado),
                'fecha_cierre' => now(),
                'estado' => 'cerrada',
                'observaciones_cierre' => $data['observaciones_cierre'] ?? null,
            ]);

            return $caja->fresh(['usuario']);
        });
    }

    public function obtenerCajaAbiertaPorUsuario(?int $usuarioId = null): ?Caja
    {
        $usuarioId ??= Auth::id();

        return Caja::query()
            ->abiertas()
            ->porUsuario($usuarioId)
            ->with('usuario')
            ->orderByDesc('fecha_apertura')
            ->first();
    }

    public function validarCajaAbierta(): Caja
    {
        $caja = $this->obtenerCajaAbiertaPorUsuario();

        if (! $caja) {
            throw new InvalidArgumentException('No hay una caja abierta. Abre una caja antes de continuar.');
        }

        return $caja;
    }

    public function registrarMovimiento(
        Caja $caja,
        string $tipo,
        string|float $monto,
        string $concepto,
        string $categoria,
        string $origenModulo,
        ?string $referenciaTipo = null,
        ?int $referenciaId = null,
        ?int $paymentMethodId = null,
    ): CajaMovimiento {
        if ($caja->estado !== 'abierta') {
            throw new InvalidArgumentException('No se pueden registrar movimientos en una caja cerrada.');
        }

        return CajaMovimiento::create([
            'caja_id' => $caja->id,
            'sucursal_id' => $caja->sucursal_id ?? session('sucursal_id'),
            'tipo' => $tipo,
            'monto' => Money::round($monto),
            'concepto' => $concepto,
            'categoria' => $categoria,
            'origen_modulo' => $origenModulo,
            'payment_method_id' => $paymentMethodId,
            'referencia_tipo' => $referenciaTipo,
            'referencia_id' => $referenciaId,
            'usuario_id' => Auth::id(),
            'fecha_movimiento' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function registrarMovimientoManual(Caja $caja, array $data): CajaMovimiento
    {
        $tipo = $data['tipo'] ?? 'entrada';
        $monto = Money::round($data['monto'] ?? 0);

        if ((float) $monto <= 0) {
            throw new InvalidArgumentException('El monto debe ser mayor a cero.');
        }

        if (! in_array($tipo, ['entrada', 'salida'], true)) {
            throw new InvalidArgumentException('Tipo de movimiento inválido.');
        }

        return $this->registrarMovimiento(
            caja: $caja,
            tipo: $tipo,
            monto: $monto,
            concepto: (string) ($data['concepto'] ?? 'Movimiento manual'),
            categoria: CajaMovimiento::CATEGORIA_MANUAL,
            origenModulo: CajaMovimiento::ORIGEN_CAJA,
        );
    }

    public function registrarIngresosDePago(Caja $caja, Pago $pago, string $origenModulo): void
    {
        $pago->loadMissing(['detalles.paymentMethod', 'paymentMethod']);
        $lineas = $pago->detalles;

        if ($lineas->isEmpty()) {
            $this->registrarMovimiento(
                caja: $caja,
                tipo: 'entrada',
                monto: $pago->monto,
                concepto: $pago->concepto,
                categoria: CajaMovimiento::CATEGORIA_COBRO,
                origenModulo: $origenModulo,
                referenciaTipo: Pago::class,
                referenciaId: $pago->id,
                paymentMethodId: $pago->payment_method_id ? (int) $pago->payment_method_id : null,
            );

            return;
        }

        foreach ($lineas as $detalle) {
            $metodo = $detalle->paymentMethod?->nombre;
            $concepto = $metodo
                ? $pago->concepto.' · '.$metodo
                : $pago->concepto;

            $this->registrarMovimiento(
                caja: $caja,
                tipo: 'entrada',
                monto: $detalle->monto,
                concepto: $concepto,
                categoria: CajaMovimiento::CATEGORIA_COBRO,
                origenModulo: $origenModulo,
                referenciaTipo: Pago::class,
                referenciaId: $pago->id,
                paymentMethodId: $detalle->payment_method_id ? (int) $detalle->payment_method_id : null,
            );
        }
    }
}

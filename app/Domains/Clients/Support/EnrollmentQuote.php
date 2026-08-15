<?php

namespace App\Domains\Clients\Support;

use App\Domains\Shared\Support\Money;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class EnrollmentQuote
{
    public static function fechaFin(CarbonImmutable $fechaInicio, int $duracionDias): CarbonImmutable
    {
        $dias = $duracionDias > 0 ? $duracionDias : 30;

        return $fechaInicio->addDays($dias);
    }

    public static function total(float|int|string $precio, float|int|string $descuento = 0): string
    {
        return Money::subtract($precio, $descuento);
    }

    /**
     * @return list<string>
     */
    public static function distribuirMontos(
        float|int|string $total,
        int $numeroCuotas,
        float|int|string|null $montoInicial = null,
    ): array {
        if ($numeroCuotas < 2) {
            throw new InvalidArgumentException('Debes indicar al menos 2 cuotas.');
        }

        $totalRounded = Money::round($total);
        $tieneInicial = $montoInicial !== null && $montoInicial !== '' && (float) $montoInicial > 0;

        if (! $tieneInicial) {
            return self::repartirEquitativo($totalRounded, $numeroCuotas);
        }

        $inicial = Money::round($montoInicial);

        if ((float) $inicial >= (float) $totalRounded) {
            throw new InvalidArgumentException('El monto inicial debe ser menor al total.');
        }

        $resto = Money::subtract($totalRounded, $inicial);
        $restoMontos = self::repartirEquitativo($resto, $numeroCuotas - 1);

        foreach ($restoMontos as $monto) {
            if ((float) $monto <= 0) {
                throw new InvalidArgumentException('Cada cuota restante debe ser mayor a cero.');
            }
        }

        return [$inicial, ...$restoMontos];
    }

    /**
     * @return list<string>
     */
    private static function repartirEquitativo(string $total, int $partes): array
    {
        $totalCents = Money::toCents($total);
        $base = intdiv($totalCents, $partes);
        $remainder = $totalCents - ($base * $partes);
        $montos = [];

        for ($i = 0; $i < $partes; $i++) {
            $cents = $base + ($i === $partes - 1 ? $remainder : 0);
            $montos[] = Money::fromCents($cents);
        }

        return $montos;
    }

    /**
     * @return list<array{numero: int, monto: string, fecha_vencimiento: string}>
     */
    public static function cronograma(
        float|int|string $total,
        int $numeroCuotas,
        CarbonImmutable $fechaInicio,
        float|int|string|null $montoInicial = null,
    ): array {
        $montos = self::distribuirMontos($total, $numeroCuotas, $montoInicial);
        $items = [];

        foreach ($montos as $index => $monto) {
            $items[] = [
                'numero' => $index + 1,
                'monto' => $monto,
                'fecha_vencimiento' => $fechaInicio->addMonths($index)->toDateString(),
            ];
        }

        return $items;
    }
}

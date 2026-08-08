<?php

namespace App\Domains\Rentals\Services;

use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\RentableSpaceRate;
use App\Domains\Shared\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class PricingService
{
    public function calculate(
        RentableSpace $space,
        string $fecha,
        string $horaInicio,
        string $horaFin,
    ): string {
        $inicio = Carbon::parse("{$fecha} {$horaInicio}");
        $fin = Carbon::parse("{$fecha} {$horaFin}");

        if ($fin <= $inicio) {
            throw new InvalidArgumentException('La hora fin debe ser posterior a la hora de inicio.');
        }

        $hours = $inicio->diffInMinutes($fin) / 60;
        $rates = $space->relationLoaded('rates')
            ? $space->rates
            : $space->rates()->get();

        $rate = $this->resolveRate($rates, $fecha, $inicio, $fin);

        if ($rate) {
            return $this->applyRate($rate, $hours);
        }

        if ($space->precio !== null && (float) $space->precio > 0) {
            return Money::round((float) $space->precio * $hours);
        }

        throw new InvalidArgumentException('No hay tarifa configurada para el espacio seleccionado.');
    }

    /**
     * @param  Collection<int, RentableSpaceRate>  $rates
     */
    private function resolveRate(Collection $rates, string $fecha, Carbon $inicio, Carbon $fin): ?RentableSpaceRate
    {
        $special = $rates
            ->where('tipo_tarifa', 'dia_especial')
            ->first(fn (RentableSpaceRate $rate) => $rate->fecha_especial?->toDateString() === $fecha);

        if ($special) {
            return $special;
        }

        $dayOfWeek = $inicio->dayOfWeek;

        $range = $rates
            ->where('tipo_tarifa', 'rango_horario')
            ->first(fn (RentableSpaceRate $rate) => (int) $rate->dia_semana === $dayOfWeek
                && $this->timeWithinRange($inicio, $fin, $rate));

        if ($range) {
            return $range;
        }

        return $rates->firstWhere('tipo_tarifa', 'por_hora');
    }

    private function timeWithinRange(Carbon $inicio, Carbon $fin, RentableSpaceRate $rate): bool
    {
        if (! $rate->hora_inicio || ! $rate->hora_fin) {
            return false;
        }

        $rangeStart = Carbon::parse($inicio->toDateString().' '.$rate->hora_inicio);
        $rangeEnd = Carbon::parse($inicio->toDateString().' '.$rate->hora_fin);

        return $inicio >= $rangeStart && $fin <= $rangeEnd;
    }

    private function applyRate(RentableSpaceRate $rate, float $hours): string
    {
        if ($rate->tipo_tarifa === 'por_hora') {
            return Money::round((float) $rate->precio * $hours);
        }

        return Money::round($rate->precio);
    }
}

<?php

namespace App\Domains\Rentals\Services;

use App\Domains\Rentals\Models\Rental;
use Carbon\Carbon;
use InvalidArgumentException;

class AvailabilityService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function assertAvailable(array $data, ?int $ignoreRentalId = null): void
    {
        $horaInicio = Carbon::parse($data['fecha'].' '.$data['hora_inicio']);
        $horaFin = Carbon::parse($data['fecha'].' '.$data['hora_fin']);

        if ($horaFin <= $horaInicio) {
            throw new InvalidArgumentException('La hora fin debe ser posterior a la hora de inicio.');
        }

        $exists = Rental::query()
            ->where('rentable_space_id', (int) $data['rentable_space_id'])
            ->whereDate('fecha', $data['fecha'])
            ->whereNotIn('estado', ['cancelado'])
            ->when($ignoreRentalId, fn ($q) => $q->where('id', '!=', $ignoreRentalId))
            ->where('hora_inicio', '<', $horaFin->format('H:i:s'))
            ->where('hora_fin', '>', $horaInicio->format('H:i:s'))
            ->exists();

        if ($exists) {
            throw new InvalidArgumentException('El horario se solapa con otra reserva.');
        }
    }

    public function isAvailable(
        int $rentableSpaceId,
        string $fecha,
        string $horaInicio,
        string $horaFin,
        ?int $ignoreRentalId = null,
    ): bool {
        try {
            $this->assertAvailable([
                'rentable_space_id' => $rentableSpaceId,
                'fecha' => $fecha,
                'hora_inicio' => $horaInicio,
                'hora_fin' => $horaFin,
            ], $ignoreRentalId);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }
}

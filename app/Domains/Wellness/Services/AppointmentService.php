<?php

namespace App\Domains\Wellness\Services;

use App\Domains\Wellness\Models\Cita;
use Carbon\Carbon;

class AppointmentService
{
    public function isSlotAvailable(
        ?int $nutricionistaId,
        ?int $trainerUserId,
        Carbon $fechaHora,
        int $duracionMinutos,
        ?int $excludeCitaId = null,
    ): bool {
        if (! $nutricionistaId && ! $trainerUserId) {
            return false;
        }

        $fechaFin = $fechaHora->copy()->addMinutes($duracionMinutos);

        $query = Cita::query()
            ->whereNotIn('estado', ['cancelada', 'no_asistio'])
            ->where(function ($q) use ($fechaHora, $fechaFin): void {
                $q->where(function ($inner) use ($fechaHora, $fechaFin): void {
                    $inner->where('fecha_hora', '<', $fechaFin)
                        ->whereRaw('DATE_ADD(fecha_hora, INTERVAL duracion_minutos MINUTE) > ?', [$fechaHora]);
                });
            });

        if ($nutricionistaId) {
            $query->where('nutricionista_id', $nutricionistaId);
        }

        if ($trainerUserId) {
            $query->where('trainer_user_id', $trainerUserId);
        }

        if ($excludeCitaId) {
            $query->where('id', '!=', $excludeCitaId);
        }

        return ! $query->exists();
    }
}

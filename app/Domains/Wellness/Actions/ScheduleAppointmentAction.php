<?php

namespace App\Domains\Wellness\Actions;

use App\Domains\Wellness\Models\Cita;
use App\Domains\Wellness\Services\AppointmentService;
use Carbon\Carbon;
use InvalidArgumentException;

class ScheduleAppointmentAction
{
    public function __construct(
        protected AppointmentService $appointmentService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?int $excludeCitaId = null): Cita
    {
        $nutricionistaId = $data['nutricionista_id'] ?? null;
        $trainerUserId = $data['trainer_user_id'] ?? null;

        if (! $nutricionistaId && ! $trainerUserId) {
            throw new InvalidArgumentException('Debe especificar un nutricionista o un trainer.');
        }

        $fechaHora = Carbon::parse($data['fecha_hora']);
        $duracion = (int) ($data['duracion_minutos'] ?? 60);

        if (! $this->appointmentService->isSlotAvailable($nutricionistaId, $trainerUserId, $fechaHora, $duracion, $excludeCitaId)) {
            throw new InvalidArgumentException('El horario se solapa con otra cita.');
        }

        return Cita::create($data);
    }
}

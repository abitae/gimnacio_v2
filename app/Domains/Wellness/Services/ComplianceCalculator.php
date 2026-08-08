<?php

namespace App\Domains\Wellness\Services;

use App\Domains\Wellness\Models\ClientRoutine;
use App\Domains\Wellness\Models\WorkoutSession;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class ComplianceCalculator
{
    public function calculate(
        ClientRoutine $routine,
        ?CarbonInterface $from = null,
        ?CarbonInterface $to = null,
    ): float {
        $from = Carbon::parse($from ?? $routine->fecha_inicio)->startOfDay();
        $to = Carbon::parse($to ?? now())->endOfDay();

        if ($to->lt($from)) {
            return 0.0;
        }

        $routine->loadMissing('routineTemplate');
        $frecuencia = (int) ($routine->routineTemplate?->frecuencia_dias_semana ?? 0);

        if ($frecuencia <= 0) {
            return 0.0;
        }

        $days = $from->diffInDays($to) + 1;
        $weeks = max($days / 7, 1 / 7);
        $expected = (int) max(1, round($weeks * $frecuencia));

        $completed = WorkoutSession::query()
            ->where('client_routine_id', $routine->id)
            ->where('estado', 'completada')
            ->whereBetween('fecha_hora', [$from, $to])
            ->count();

        return min(100.0, round(($completed / $expected) * 100, 1));
    }
}

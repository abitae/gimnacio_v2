<?php

namespace App\Domains\Wellness\Services;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Models\Cita;
use App\Domains\Wellness\Models\ClientRoutine;
use App\Domains\Wellness\Models\EvaluacionMedidasNutricion;
use App\Domains\Wellness\Models\NutritionGoal;
use App\Domains\Wellness\Models\WorkoutSession;

class ClientWellnessSummaryService
{
    public function __construct(
        protected ComplianceCalculator $complianceCalculator,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forCliente(Cliente $cliente): array
    {
        $clienteId = $cliente->id;

        $latestEvaluation = EvaluacionMedidasNutricion::query()
            ->where('cliente_id', $clienteId)
            ->latest('created_at')
            ->first();

        $activeGoals = NutritionGoal::query()
            ->where('cliente_id', $clienteId)
            ->where('estado', 'activo')
            ->orderByDesc('fecha_inicio')
            ->limit(5)
            ->get();

        $nextCita = Cita::query()
            ->with(['nutricionista:id,name', 'trainerUser:id,name'])
            ->where('cliente_id', $clienteId)
            ->whereNotIn('estado', ['cancelada', 'no_asistio', 'completada'])
            ->where('fecha_hora', '>=', now())
            ->orderBy('fecha_hora')
            ->first();

        $activeRoutine = ClientRoutine::query()
            ->with(['routineTemplate:id,nombre,frecuencia_dias_semana', 'trainerUser:id,name'])
            ->where('cliente_id', $clienteId)
            ->where('estado', 'activa')
            ->orderByDesc('fecha_inicio')
            ->first();

        $compliance = null;
        if ($activeRoutine) {
            $compliance = $this->complianceCalculator->calculate($activeRoutine);
        }

        $recentWorkouts = WorkoutSession::query()
            ->with(['clientRoutine.routineTemplate:id,nombre'])
            ->whereHas('clientRoutine', fn ($q) => $q->where('cliente_id', $clienteId))
            ->orderByDesc('fecha_hora')
            ->limit(5)
            ->get();

        return [
            'latest_evaluation' => $latestEvaluation,
            'active_goals' => $activeGoals,
            'next_cita' => $nextCita,
            'active_routine' => $activeRoutine,
            'compliance_pct' => $compliance,
            'recent_workouts' => $recentWorkouts,
        ];
    }
}

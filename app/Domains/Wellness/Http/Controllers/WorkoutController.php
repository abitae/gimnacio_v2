<?php

namespace App\Domains\Wellness\Http\Controllers;

use App\Domains\Wellness\Actions\RecordWorkoutSessionAction;
use App\Domains\Wellness\Models\ClientRoutine;
use App\Domains\Wellness\Models\WorkoutSession;
use App\Domains\Wellness\TrainingGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkoutController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', TrainingGate::class);

        $query = WorkoutSession::query()
            ->with([
                'clientRoutine.cliente:id,nombres,apellidos',
                'clientRoutine.routineTemplate:id,nombre',
                'registradoPor:id,name',
            ])
            ->orderByDesc('fecha_hora');

        return Inertia::render('Wellness/Training/Workouts/Index', [
            'sessions' => $query->paginate(15),
            'routines' => ClientRoutine::query()
                ->with('cliente:id,nombres,apellidos')
                ->where('estado', 'activa')
                ->orderByDesc('fecha_inicio')
                ->get(['id', 'cliente_id', 'routine_template_id']),
        ]);
    }

    public function store(Request $request, RecordWorkoutSessionAction $action): RedirectResponse
    {
        Gate::authorize('create', TrainingGate::class);

        $validated = $request->validate([
            'client_routine_id' => ['required', 'exists:client_routines,id'],
            'client_routine_day_id' => ['nullable', 'exists:client_routine_days,id'],
            'fecha_hora' => ['required', 'date'],
            'estado' => ['nullable', 'in:iniciada,completada'],
            'notas' => ['nullable', 'string'],
            'exercises' => ['nullable', 'array'],
            'exercises.*.exercise_id' => ['required', 'exists:exercises,id'],
            'exercises.*.sets' => ['nullable', 'array'],
            'exercises.*.sets.*.set_numero' => ['required', 'integer', 'min:1'],
            'exercises.*.sets.*.peso' => ['nullable', 'numeric', 'min:0'],
            'exercises.*.sets.*.repeticiones' => ['nullable', 'integer', 'min:0'],
        ]);

        $exercises = $validated['exercises'] ?? [];
        unset($validated['exercises']);

        $validated['registrado_por'] = $request->user()->id;
        $validated['estado'] = $validated['estado'] ?? 'completada';

        $action->execute($validated, $exercises);

        return redirect()->back()->with('success', 'Sesión de entrenamiento registrada.');
    }
}

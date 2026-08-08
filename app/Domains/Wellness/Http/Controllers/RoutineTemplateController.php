<?php

namespace App\Domains\Wellness\Http\Controllers;

use App\Domains\Wellness\Models\Exercise;
use App\Domains\Wellness\Models\RoutineTemplate;
use App\Domains\Wellness\Models\RoutineTemplateDay;
use App\Domains\Wellness\Models\RoutineTemplateDayExercise;
use App\Domains\Wellness\TrainingGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RoutineTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', TrainingGate::class);

        $templates = RoutineTemplate::query()
            ->with(['days.exercises.exercise:id,nombre'])
            ->withCount('days')
            ->orderByDesc('updated_at')
            ->paginate(15);

        return Inertia::render('Wellness/Training/Templates/Index', [
            'templates' => $templates,
            'exercises' => Exercise::query()
                ->where('estado', 'activo')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'tipo']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', TrainingGate::class);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'objetivo' => ['nullable', 'string', 'max:100'],
            'nivel' => ['nullable', 'string', 'max:50'],
            'frecuencia_dias_semana' => ['nullable', 'integer', 'min:1', 'max:7'],
            'descripcion' => ['nullable', 'string'],
            'days' => ['nullable', 'array'],
            'days.*.nombre' => ['required_with:days', 'string', 'max:100'],
            'days.*.orden' => ['nullable', 'integer', 'min:0'],
            'days.*.exercises' => ['nullable', 'array'],
            'days.*.exercises.*.exercise_id' => ['required', 'exists:exercises,id'],
            'days.*.exercises.*.series' => ['nullable', 'integer', 'min:1'],
            'days.*.exercises.*.repeticiones' => ['nullable', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $template = RoutineTemplate::create([
                'nombre' => $validated['nombre'],
                'objetivo' => $validated['objetivo'] ?? null,
                'nivel' => $validated['nivel'] ?? null,
                'frecuencia_dias_semana' => $validated['frecuencia_dias_semana'] ?? null,
                'descripcion' => $validated['descripcion'] ?? null,
                'estado' => 'activa',
                'created_by' => $request->user()->id,
            ]);

            foreach ($validated['days'] ?? [] as $dayIndex => $dayData) {
                $day = RoutineTemplateDay::create([
                    'routine_template_id' => $template->id,
                    'nombre' => $dayData['nombre'],
                    'orden' => $dayData['orden'] ?? $dayIndex,
                ]);

                foreach ($dayData['exercises'] ?? [] as $exerciseIndex => $exerciseData) {
                    RoutineTemplateDayExercise::create([
                        'routine_template_day_id' => $day->id,
                        'exercise_id' => $exerciseData['exercise_id'],
                        'series' => $exerciseData['series'] ?? 3,
                        'repeticiones' => $exerciseData['repeticiones'] ?? null,
                        'orden' => $exerciseIndex,
                    ]);
                }
            }
        });

        return redirect()->back()->with('success', 'Plantilla de rutina creada.');
    }
}

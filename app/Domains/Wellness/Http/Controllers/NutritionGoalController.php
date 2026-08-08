<?php

namespace App\Domains\Wellness\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\CreateGoalAction;
use App\Domains\Wellness\Actions\RecordGoalProgressAction;
use App\Domains\Wellness\Models\NutritionGoal;
use App\Domains\Wellness\NutritionGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class NutritionGoalController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', NutritionGate::class);

        $query = NutritionGoal::query()
            ->with(['cliente:id,nombres,apellidos', 'trainerUser:id,name'])
            ->orderByDesc('fecha_inicio');

        if ($request->filled('estado')) {
            $query->where('estado', $request->string('estado'));
        }

        return Inertia::render('Wellness/Nutrition/Goals/Index', [
            'goals' => $query->paginate(15),
            'filters' => $request->only(['estado']),
            'clientes' => Cliente::query()
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get(['id', 'codigo_cliente', 'nombres', 'apellidos']),
        ]);
    }

    public function store(Request $request, CreateGoalAction $action): RedirectResponse
    {
        Gate::authorize('create', NutritionGate::class);

        $validated = $request->validate([
            'cliente_id' => ['required', 'exists:clientes,id'],
            'objetivo' => ['required', 'string', 'max:60'],
            'objetivo_personalizado' => ['nullable', 'string', 'max:200'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_objetivo' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string'],
        ]);

        $validated['trainer_user_id'] = $request->user()->id;
        $validated['estado'] = 'activo';

        $action->execute($validated);

        return redirect()->back()->with('success', 'Objetivo nutricional creado.');
    }

    public function storeProgress(Request $request, NutritionGoal $goal, RecordGoalProgressAction $action): RedirectResponse
    {
        Gate::authorize('update', NutritionGate::class);

        $validated = $request->validate([
            'fecha' => ['required', 'date'],
            'peso' => ['nullable', 'numeric', 'min:0'],
            'observaciones' => ['nullable', 'string'],
            'adherencia' => ['nullable', 'string', 'max:40'],
            'progreso_general' => ['nullable', 'string'],
        ]);

        $validated['nutrition_goal_id'] = $goal->id;
        $validated['registrado_por'] = $request->user()->id;

        $action->execute($validated);

        return redirect()->back()->with('success', 'Progreso registrado.');
    }
}

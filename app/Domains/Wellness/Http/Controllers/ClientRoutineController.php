<?php

namespace App\Domains\Wellness\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\AssignRoutineFromTemplateAction;
use App\Domains\Wellness\Models\ClientRoutine;
use App\Domains\Wellness\Models\RoutineTemplate;
use App\Domains\Wellness\TrainingGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClientRoutineController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', TrainingGate::class);

        $query = ClientRoutine::query()
            ->with([
                'cliente:id,nombres,apellidos',
                'routineTemplate:id,nombre',
                'trainerUser:id,name',
            ])
            ->orderByDesc('fecha_inicio');

        if ($request->filled('estado')) {
            $query->where('estado', $request->string('estado'));
        }

        return Inertia::render('Wellness/Training/ClientRoutines/Index', [
            'routines' => $query->paginate(15),
            'filters' => $request->only(['estado']),
            'clientes' => Cliente::query()
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get(['id', 'codigo_cliente', 'nombres', 'apellidos']),
            'templates' => RoutineTemplate::query()
                ->where('estado', 'activa')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'frecuencia_dias_semana']),
        ]);
    }

    public function store(Request $request, AssignRoutineFromTemplateAction $action): RedirectResponse
    {
        Gate::authorize('create', TrainingGate::class);

        $validated = $request->validate([
            'routine_template_id' => ['required', 'exists:routine_templates,id'],
            'cliente_id' => ['required', 'exists:clientes,id'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date'],
            'objetivo_personal' => ['nullable', 'string'],
            'restricciones' => ['nullable', 'string'],
            'observaciones' => ['nullable', 'string'],
        ]);

        $template = RoutineTemplate::query()->findOrFail($validated['routine_template_id']);
        unset($validated['routine_template_id']);

        $validated['trainer_user_id'] = $request->user()->id;
        $validated['estado'] = 'activa';

        $action->execute($template, $validated);

        return redirect()->back()->with('success', 'Rutina asignada al cliente.');
    }
}

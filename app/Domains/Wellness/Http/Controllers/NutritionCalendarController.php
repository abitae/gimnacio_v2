<?php

namespace App\Domains\Wellness\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\ScheduleAppointmentAction;
use App\Domains\Wellness\Models\Cita;
use App\Domains\Wellness\NutritionGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class NutritionCalendarController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', NutritionGate::class);

        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now()->endOfMonth();

        $citas = Cita::query()
            ->with(['cliente:id,nombres,apellidos', 'nutricionista:id,name', 'trainerUser:id,name'])
            ->whereBetween('fecha_hora', [$from->startOfDay(), $to->endOfDay()])
            ->orderBy('fecha_hora')
            ->get();

        return Inertia::render('Wellness/Nutrition/Calendar/Index', [
            'citas' => $citas,
            'clientes' => Cliente::query()
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get(['id', 'codigo_cliente', 'nombres', 'apellidos']),
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
        ]);
    }

    public function store(Request $request, ScheduleAppointmentAction $action): RedirectResponse
    {
        Gate::authorize('create', NutritionGate::class);

        $validated = $request->validate([
            'cliente_id' => ['required', 'exists:clientes,id'],
            'tipo' => ['nullable', 'in:evaluacion,consulta_nutricional,seguimiento,otro'],
            'fecha_hora' => ['required', 'date'],
            'duracion_minutos' => ['nullable', 'integer', 'min:15', 'max:480'],
            'nutricionista_id' => ['nullable', 'exists:users,id'],
            'trainer_user_id' => ['nullable', 'exists:users,id'],
            'observaciones' => ['nullable', 'string'],
        ]);

        $validated['tipo'] = $validated['tipo'] ?? 'evaluacion';
        $validated['duracion_minutos'] = $validated['duracion_minutos'] ?? 60;
        $validated['nutricionista_id'] = $validated['nutricionista_id'] ?? $request->user()->id;
        $validated['estado'] = 'programada';
        $validated['created_by'] = $request->user()->id;

        $action->execute($validated);

        return redirect()->back()->with('success', 'Cita programada correctamente.');
    }
}

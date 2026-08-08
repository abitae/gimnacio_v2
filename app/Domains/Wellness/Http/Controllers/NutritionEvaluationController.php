<?php

namespace App\Domains\Wellness\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\CreateEvaluationAction;
use App\Domains\Wellness\Models\EvaluacionMedidasNutricion;
use App\Domains\Wellness\NutritionGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class NutritionEvaluationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', NutritionGate::class);

        $query = EvaluacionMedidasNutricion::query()
            ->with(['cliente:id,codigo_cliente,nombres,apellidos', 'evaluadoPor:id,name'])
            ->orderByDesc('created_at');

        if ($request->filled('search')) {
            $term = $request->string('search');
            $query->whereHas('cliente', function ($inner) use ($term): void {
                $inner->where('codigo_cliente', 'like', "%{$term}%")
                    ->orWhere('nombres', 'like', "%{$term}%")
                    ->orWhere('apellidos', 'like', "%{$term}%")
                    ->orWhere('numero_documento', 'like', "%{$term}%");
            });
        }

        return Inertia::render('Wellness/Nutrition/Evaluations/Index', [
            'evaluations' => $query->paginate(15),
            'filters' => $request->only(['search']),
            'clientes' => Cliente::query()
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get(['id', 'codigo_cliente', 'nombres', 'apellidos', 'numero_documento']),
        ]);
    }

    public function store(Request $request, CreateEvaluationAction $action): RedirectResponse
    {
        Gate::authorize('create', NutritionGate::class);

        $validated = $request->validate([
            'cliente_id' => ['required', 'exists:clientes,id'],
            'peso' => ['nullable', 'numeric', 'min:0'],
            'estatura' => ['nullable', 'numeric', 'min:0'],
            'porcentaje_grasa' => ['nullable', 'numeric', 'min:0'],
            'porcentaje_musculo' => ['nullable', 'numeric', 'min:0'],
            'objetivo' => ['nullable', 'string', 'max:255'],
            'nutricionista_id' => ['nullable', 'exists:users,id'],
            'fecha_proxima_evaluacion' => ['nullable', 'date'],
            'estado' => ['nullable', 'in:pendiente,completada,cancelada'],
            'observaciones' => ['nullable', 'string'],
        ]);

        $validated['evaluado_por'] = $request->user()->id;
        $validated['nutricionista_id'] = $validated['nutricionista_id'] ?? $request->user()->id;

        $action->execute($validated);

        return redirect()->back()->with('success', 'Evaluación registrada correctamente.');
    }
}

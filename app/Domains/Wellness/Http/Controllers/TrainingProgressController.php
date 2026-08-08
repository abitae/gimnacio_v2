<?php

namespace App\Domains\Wellness\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Models\ClientRoutine;
use App\Domains\Wellness\Services\ComplianceCalculator;
use App\Domains\Wellness\TrainingGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TrainingProgressController extends Controller
{
    public function index(Request $request, ComplianceCalculator $complianceCalculator): Response
    {
        Gate::authorize('viewAny', TrainingGate::class);

        $rows = [];

        if ($request->filled('cliente_id')) {
            $cliente = Cliente::query()->find($request->integer('cliente_id'));

            if ($cliente) {
                $routines = ClientRoutine::query()
                    ->with('routineTemplate:id,nombre,frecuencia_dias_semana')
                    ->where('cliente_id', $cliente->id)
                    ->where('estado', 'activa')
                    ->get();

                foreach ($routines as $routine) {
                    $rows[] = [
                        'routine_id' => $routine->id,
                        'routine_nombre' => $routine->routineTemplate?->nombre ?? 'Rutina',
                        'frecuencia_planificada' => $routine->routineTemplate?->frecuencia_dias_semana ?? 0,
                        'cumplimiento' => $complianceCalculator->calculate($routine),
                    ];
                }
            }
        }

        return Inertia::render('Wellness/Training/Progress/Index', [
            'rows' => $rows,
            'clientes' => Cliente::query()
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get(['id', 'codigo_cliente', 'nombres', 'apellidos', 'numero_documento']),
            'filters' => $request->only(['cliente_id']),
        ]);
    }
}

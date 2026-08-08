<?php

namespace App\Domains\Wellness\Http\Controllers;

use App\Domains\Wellness\Models\Exercise;
use App\Domains\Wellness\TrainingGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ExerciseController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', TrainingGate::class);

        $query = Exercise::query()->orderBy('nombre');

        if ($request->filled('search')) {
            $term = $request->string('search');
            $query->where('nombre', 'like', "%{$term}%");
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->string('tipo'));
        }

        return Inertia::render('Wellness/Training/Exercises/Index', [
            'exercises' => $query->paginate(15),
            'filters' => $request->only(['search', 'tipo']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', TrainingGate::class);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'grupo_muscular_principal' => ['nullable', 'string', 'max:100'],
            'tipo' => ['required', 'string', 'max:50'],
            'nivel' => ['nullable', 'string', 'max:50'],
            'equipamiento' => ['nullable', 'string', 'max:100'],
            'descripcion_tecnica' => ['nullable', 'string'],
            'estado' => ['nullable', 'in:activo,inactivo'],
        ]);

        $validated['estado'] = $validated['estado'] ?? 'activo';

        Exercise::create($validated);

        return redirect()->back()->with('success', 'Ejercicio creado correctamente.');
    }

    public function update(Request $request, Exercise $exercise): RedirectResponse
    {
        Gate::authorize('update', TrainingGate::class);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'grupo_muscular_principal' => ['nullable', 'string', 'max:100'],
            'tipo' => ['required', 'string', 'max:50'],
            'nivel' => ['nullable', 'string', 'max:50'],
            'equipamiento' => ['nullable', 'string', 'max:100'],
            'descripcion_tecnica' => ['nullable', 'string'],
            'estado' => ['nullable', 'in:activo,inactivo'],
        ]);

        $exercise->update($validated);

        return redirect()->back()->with('success', 'Ejercicio actualizado.');
    }
}

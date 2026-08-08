<?php

namespace App\Domains\Hr\Http\Controllers;

use App\Domains\Hr\Models\Empleado;
use App\Domains\Hr\Models\EmpleadoAsistencia;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Empleado::class);

        return Inertia::render('Admin/Employees/Index', [
            'empleados' => Empleado::query()
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->paginate(15),
            'asistencias' => EmpleadoAsistencia::query()
                ->with('empleado:id,nombres,apellidos')
                ->orderByDesc('fecha_entrada')
                ->limit(20)
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Empleado::class);

        $validated = $request->validate([
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'documento_tipo' => ['required', 'string', 'max:20'],
            'documento_numero' => [
                'required',
                'string',
                'max:20',
                Rule::unique('empleados', 'documento_numero')->where(
                    fn ($q) => $q->where('sucursal_id', session('sucursal_id'))
                ),
            ],
            'cargo' => ['nullable', 'string', 'max:100'],
            'estado' => ['required', 'in:activo,inactivo'],
        ]);

        Empleado::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Empleado registrado.']);

        return redirect()->back();
    }

    public function update(Request $request, Empleado $empleado): RedirectResponse
    {
        $this->authorize('update', $empleado);

        $validated = $request->validate([
            'nombres' => ['sometimes', 'string', 'max:100'],
            'apellidos' => ['sometimes', 'string', 'max:100'],
            'documento_tipo' => ['sometimes', 'string', 'max:20'],
            'documento_numero' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('empleados', 'documento_numero')
                    ->where(fn ($q) => $q->where('sucursal_id', session('sucursal_id')))
                    ->ignore($empleado->id),
            ],
            'cargo' => ['nullable', 'string', 'max:100'],
            'estado' => ['sometimes', 'in:activo,inactivo'],
        ]);

        $empleado->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Empleado actualizado.']);

        return redirect()->back();
    }

    public function destroy(Empleado $empleado): RedirectResponse
    {
        $this->authorize('delete', $empleado);

        $empleado->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Empleado eliminado.']);

        return redirect()->back();
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $this->authorize('create', EmpleadoAsistencia::class);

        $validated = $request->validate([
            'empleado_id' => ['required', 'exists:empleados,id'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ]);

        $open = EmpleadoAsistencia::query()
            ->where('empleado_id', $validated['empleado_id'])
            ->whereNull('fecha_salida')
            ->exists();

        if ($open) {
            return redirect()->back()->withErrors(['asistencia' => 'El empleado ya tiene una entrada abierta.']);
        }

        EmpleadoAsistencia::create([
            'empleado_id' => $validated['empleado_id'],
            'fecha_entrada' => now(),
            'observaciones' => $validated['observaciones'] ?? null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Entrada registrada.']);

        return redirect()->back();
    }

    public function checkOut(EmpleadoAsistencia $asistencia): RedirectResponse
    {
        $this->authorize('create', EmpleadoAsistencia::class);

        if ($asistencia->fecha_salida !== null) {
            return redirect()->back()->withErrors(['asistencia' => 'La asistencia ya fue cerrada.']);
        }

        $asistencia->update(['fecha_salida' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Salida registrada.']);

        return redirect()->back();
    }
}

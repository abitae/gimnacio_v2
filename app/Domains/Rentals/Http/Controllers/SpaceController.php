<?php

namespace App\Domains\Rentals\Http\Controllers;

use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\RentableSpaceRate;
use App\Domains\Rentals\RentalGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SpaceController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RentalGate::class);

        $query = RentableSpace::query()
            ->withCount('rates')
            ->orderBy('nombre');

        if ($request->filled('search')) {
            $term = $request->string('search');
            $query->where('nombre', 'like', "%{$term}%");
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->string('estado'));
        }

        return Inertia::render('Rentals/Spaces/Index', [
            'spaces' => $query->paginate(15),
            'filters' => $request->only(['search', 'estado']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', RentalGate::class);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'tipo' => ['nullable', 'string', 'max:40'],
            'descripcion' => ['nullable', 'string'],
            'capacidad' => ['nullable', 'integer', 'min:1'],
            'precio' => ['nullable', 'numeric', 'min:0'],
            'estado' => ['nullable', 'in:activo,inactivo'],
            'color_calendario' => ['nullable', 'string', 'max:20'],
            'rates' => ['nullable', 'array'],
            'rates.*.tipo_tarifa' => ['required_with:rates', 'in:por_hora,rango_horario,dia_especial'],
            'rates.*.nombre' => ['nullable', 'string', 'max:100'],
            'rates.*.precio' => ['required_with:rates', 'numeric', 'min:0'],
            'rates.*.hora_inicio' => ['nullable', 'string'],
            'rates.*.hora_fin' => ['nullable', 'string'],
            'rates.*.dia_semana' => ['nullable', 'integer', 'min:0', 'max:6'],
            'rates.*.fecha_especial' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($validated): void {
            $rates = $validated['rates'] ?? [];
            unset($validated['rates']);

            $validated['estado'] = $validated['estado'] ?? 'activo';
            $validated['tipo'] = $validated['tipo'] ?? 'otro';

            $space = RentableSpace::create($validated);

            foreach ($rates as $rateData) {
                RentableSpaceRate::create([
                    ...$rateData,
                    'rentable_space_id' => $space->id,
                    'sucursal_id' => $space->sucursal_id,
                ]);
            }
        });

        return redirect()->back()->with('success', 'Espacio creado correctamente.');
    }

    public function update(Request $request, RentableSpace $space): RedirectResponse
    {
        Gate::authorize('update', RentalGate::class);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'tipo' => ['nullable', 'string', 'max:40'],
            'descripcion' => ['nullable', 'string'],
            'capacidad' => ['nullable', 'integer', 'min:1'],
            'precio' => ['nullable', 'numeric', 'min:0'],
            'estado' => ['nullable', 'in:activo,inactivo'],
            'color_calendario' => ['nullable', 'string', 'max:20'],
            'rates' => ['nullable', 'array'],
            'rates.*.id' => ['nullable', 'integer'],
            'rates.*.tipo_tarifa' => ['required_with:rates', 'in:por_hora,rango_horario,dia_especial'],
            'rates.*.nombre' => ['nullable', 'string', 'max:100'],
            'rates.*.precio' => ['required_with:rates', 'numeric', 'min:0'],
            'rates.*.hora_inicio' => ['nullable', 'string'],
            'rates.*.hora_fin' => ['nullable', 'string'],
            'rates.*.dia_semana' => ['nullable', 'integer', 'min:0', 'max:6'],
            'rates.*.fecha_especial' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($space, $validated): void {
            $rates = $validated['rates'] ?? [];
            unset($validated['rates']);

            $space->update($validated);

            $space->rates()->delete();

            foreach ($rates as $rateData) {
                unset($rateData['id']);
                RentableSpaceRate::create([
                    ...$rateData,
                    'rentable_space_id' => $space->id,
                    'sucursal_id' => $space->sucursal_id,
                ]);
            }
        });

        return redirect()->back()->with('success', 'Espacio actualizado.');
    }

    public function destroy(RentableSpace $space): RedirectResponse
    {
        Gate::authorize('delete', RentalGate::class);

        $space->delete();

        return redirect()->back()->with('success', 'Espacio eliminado.');
    }
}

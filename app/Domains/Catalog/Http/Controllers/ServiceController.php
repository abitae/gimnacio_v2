<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Operations\Models\Servicio;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Servicio::class);

        return Inertia::render('Catalog/Services/Index', [
            'servicios' => Servicio::query()
                ->orderBy('nombre')
                ->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Servicio::class);

        $validated = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('servicios', 'codigo')->where(
                    fn ($q) => $q->where('sucursal_id', session('sucursal_id'))
                ),
            ],
            'nombre' => ['required', 'string', 'max:150'],
            'precio' => ['required', 'numeric', 'min:0'],
            'estado' => ['required', 'in:activo,inactivo'],
        ]);

        Servicio::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Servicio creado.']);

        return redirect()->back();
    }

    public function update(Request $request, Servicio $servicio): RedirectResponse
    {
        $this->authorize('update', $servicio);

        $validated = $request->validate([
            'codigo' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('servicios', 'codigo')
                    ->where(fn ($q) => $q->where('sucursal_id', session('sucursal_id')))
                    ->ignore($servicio->id),
            ],
            'nombre' => ['sometimes', 'string', 'max:150'],
            'precio' => ['sometimes', 'numeric', 'min:0'],
            'estado' => ['sometimes', 'in:activo,inactivo'],
        ]);

        $servicio->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Servicio actualizado.']);

        return redirect()->back();
    }

    public function destroy(Servicio $servicio): RedirectResponse
    {
        $this->authorize('delete', $servicio);

        $servicio->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Servicio eliminado.']);

        return redirect()->back();
    }
}

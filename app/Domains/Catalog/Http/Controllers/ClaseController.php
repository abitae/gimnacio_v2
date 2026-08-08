<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Http\Requests\StoreClaseRequest;
use App\Domains\Catalog\Http\Requests\UpdateClaseRequest;
use App\Domains\Catalog\Models\Clase;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClaseController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Clase::class);

        return Inertia::render('Catalog/Clases/Index', [
            'clases' => Clase::query()->orderBy('nombre')->paginate(15),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('catalog.clases.index');
    }

    public function store(StoreClaseRequest $request): RedirectResponse
    {
        Clase::create($request->validated());

        return redirect()
            ->back()
            ->with('success', 'Clase creada correctamente.');
    }

    public function edit(Clase $clase): RedirectResponse
    {
        return redirect()->route('catalog.clases.index');
    }

    public function update(UpdateClaseRequest $request, Clase $clase): RedirectResponse
    {
        $clase->update($request->validated());

        return redirect()
            ->back()
            ->with('success', 'Clase actualizada correctamente.');
    }

    public function destroy(Clase $clase): RedirectResponse
    {
        $this->authorize('delete', $clase);

        $clase->delete();

        return redirect()
            ->back()
            ->with('success', 'Clase eliminada correctamente.');
    }
}

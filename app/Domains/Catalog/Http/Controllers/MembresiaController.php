<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Http\Requests\StoreMembresiaRequest;
use App\Domains\Catalog\Http\Requests\UpdateMembresiaRequest;
use App\Domains\Catalog\Models\Membresia;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MembresiaController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Membresia::class);

        return Inertia::render('Catalog/Membresias/Index', [
            'membresias' => Membresia::query()->orderBy('nombre')->paginate(15),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('catalog.membresias.index');
    }

    public function store(StoreMembresiaRequest $request): RedirectResponse
    {
        Membresia::create($request->validated());

        return redirect()
            ->back()
            ->with('success', 'Membresía creada correctamente.');
    }

    public function edit(Membresia $membresia): RedirectResponse
    {
        return redirect()->route('catalog.membresias.index');
    }

    public function update(UpdateMembresiaRequest $request, Membresia $membresia): RedirectResponse
    {
        $membresia->update($request->validated());

        return redirect()
            ->back()
            ->with('success', 'Membresía actualizada correctamente.');
    }

    public function destroy(Membresia $membresia): RedirectResponse
    {
        $this->authorize('delete', $membresia);

        $membresia->delete();

        return redirect()
            ->back()
            ->with('success', 'Membresía eliminada correctamente.');
    }
}

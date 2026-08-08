<?php

namespace App\Http\Controllers\Sucursal;

use App\Domains\Shared\Middleware\EnsureSucursalContext;
use App\Domains\Shared\Models\Sucursal;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SelectSucursalController extends Controller
{
    public function show(Request $request): Response
    {
        $sucursales = EnsureSucursalContext::availableSucursales($request->user())
            ->map(fn (Sucursal $sucursal) => [
                'id' => $sucursal->id,
                'nombre' => $sucursal->nombre,
                'codigo' => $sucursal->codigo,
            ])
            ->values();

        return Inertia::render('Sucursal/Select', [
            'sucursales' => $sucursales,
            'sucursalId' => $request->session()->get('sucursal_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sucursal_id' => ['required', 'integer'],
        ]);

        $sucursalId = (int) $data['sucursal_id'];
        $available = EnsureSucursalContext::availableSucursales($request->user());

        if (! $available->contains('id', $sucursalId)) {
            throw new HttpException(403, 'No tienes acceso a esa sucursal.');
        }

        $request->session()->put('sucursal_id', $sucursalId);

        return redirect()->intended(route('dashboard'));
    }
}

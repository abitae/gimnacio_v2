<?php

namespace App\Domains\Shared\Http\Controllers;

use App\Domains\Shared\Models\ComprobanteConfig;
use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\Sucursal;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Empresa::class);

        $empresa = Empresa::query()->with(['sucursales' => fn ($q) => $q->orderBy('nombre')])->first();

        return Inertia::render('Admin/Company/Index', [
            'empresa' => $empresa,
            'comprobante_configs' => ComprobanteConfig::query()->orderBy('tipo')->get(),
        ]);
    }

    public function updateEmpresa(Request $request, Empresa $empresa): RedirectResponse
    {
        $this->authorize('update', $empresa);

        $validated = $request->validate([
            'razon_social' => ['required', 'string', 'max:255'],
            'ruc' => ['required', 'string', 'max:20'],
        ]);

        $empresa->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Empresa actualizada.']);

        return redirect()->back();
    }

    public function storeSucursal(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Empresa::class);

        $empresa = Empresa::query()->firstOrFail();

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'codigo' => ['required', 'string', 'max:20', 'unique:sucursales,codigo'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
        ]);

        $empresa->sucursales()->create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal creada.']);

        return redirect()->back();
    }

    public function updateSucursal(Request $request, Sucursal $sucursal): RedirectResponse
    {
        $this->authorize('viewAny', Empresa::class);

        $validated = $request->validate([
            'nombre' => ['sometimes', 'string', 'max:150'],
            'codigo' => ['sometimes', 'string', 'max:20', Rule::unique('sucursales', 'codigo')->ignore($sucursal->id)],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'activa' => ['sometimes', 'boolean'],
        ]);

        $sucursal->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal actualizada.']);

        return redirect()->back();
    }

    public function storeComprobanteConfig(Request $request): RedirectResponse
    {
        $this->authorize('create', ComprobanteConfig::class);

        $validated = $request->validate([
            'tipo' => ['required', 'string', 'max:30'],
            'serie' => ['required', 'string', 'max:10'],
            'activo' => ['boolean'],
        ]);

        ComprobanteConfig::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuración de comprobante creada.']);

        return redirect()->back();
    }

    public function updateComprobanteConfig(Request $request, ComprobanteConfig $comprobanteConfig): RedirectResponse
    {
        $this->authorize('update', $comprobanteConfig);

        $validated = $request->validate([
            'serie' => ['sometimes', 'string', 'max:10'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $comprobanteConfig->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuración actualizada.']);

        return redirect()->back();
    }
}

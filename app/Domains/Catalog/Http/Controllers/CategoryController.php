<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Operations\Models\CategoriaProducto;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', CategoriaProducto::class);

        return Inertia::render('Catalog/Categories/Index', [
            'categorias' => CategoriaProducto::query()
                ->withCount('productos')
                ->orderBy('nombre')
                ->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', CategoriaProducto::class);

        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categorias_producto', 'nombre')->where(
                    fn ($q) => $q->where('sucursal_id', session('sucursal_id'))
                ),
            ],
            'estado' => ['required', 'in:activo,inactivo'],
        ]);

        CategoriaProducto::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría creada.']);

        return redirect()->back();
    }

    public function update(Request $request, CategoriaProducto $categoria): RedirectResponse
    {
        $this->authorize('update', $categoria);

        $validated = $request->validate([
            'nombre' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('categorias_producto', 'nombre')
                    ->where(fn ($q) => $q->where('sucursal_id', session('sucursal_id')))
                    ->ignore($categoria->id),
            ],
            'estado' => ['sometimes', 'in:activo,inactivo'],
        ]);

        $categoria->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría actualizada.']);

        return redirect()->back();
    }

    public function destroy(CategoriaProducto $categoria): RedirectResponse
    {
        $this->authorize('delete', $categoria);

        $categoria->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría eliminada.']);

        return redirect()->back();
    }
}

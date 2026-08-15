<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Services\StockLedgerService;
use App\Domains\Operations\Models\CategoriaProducto;
use App\Domains\Operations\Models\Producto;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Producto::class);

        return Inertia::render('Catalog/Products/Index', [
            'productos' => Producto::query()
                ->with('categoria:id,nombre')
                ->orderBy('nombre')
                ->paginate(15),
            'categorias' => CategoriaProducto::query()
                ->where('estado', 'activo')
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Producto::class);

        $validated = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('productos', 'codigo')->where(
                    fn ($q) => $q->where('sucursal_id', session('sucursal_id'))
                ),
            ],
            'nombre' => ['required', 'string', 'max:150'],
            'categoria_id' => ['nullable', 'exists:categorias_producto,id'],
            'precio_venta' => ['required', 'numeric', 'min:0'],
            'stock_actual' => ['nullable', 'integer', 'min:0'],
            'stock_minimo' => ['nullable', 'integer', 'min:0'],
            'estado' => ['required', 'in:activo,inactivo'],
            'imagen' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ]);

        $imagen = $validated['imagen'] ?? null;
        unset($validated['imagen']);

        $producto = Producto::create($validated);

        if ($imagen instanceof UploadedFile) {
            $this->storeProductoImagen($producto, $imagen);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Producto creado.']);

        return redirect()->back();
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $this->authorize('update', $producto);

        $validated = $request->validate([
            'codigo' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('productos', 'codigo')
                    ->where(fn ($q) => $q->where('sucursal_id', session('sucursal_id')))
                    ->ignore($producto->id),
            ],
            'nombre' => ['sometimes', 'string', 'max:150'],
            'categoria_id' => ['nullable', 'exists:categorias_producto,id'],
            'precio_venta' => ['sometimes', 'numeric', 'min:0'],
            'stock_minimo' => ['sometimes', 'integer', 'min:0'],
            'estado' => ['sometimes', 'in:activo,inactivo'],
            'imagen' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ]);

        $imagen = $validated['imagen'] ?? null;
        unset($validated['imagen']);

        $producto->update($validated);

        if ($imagen instanceof UploadedFile) {
            $this->storeProductoImagen($producto, $imagen);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Producto actualizado.']);

        return redirect()->back();
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        $this->authorize('delete', $producto);

        if ($producto->imagen_path) {
            Storage::disk('public')->delete($producto->imagen_path);
        }

        $producto->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Producto eliminado.']);

        return redirect()->back();
    }

    public function adjustStock(Request $request, Producto $producto, StockLedgerService $ledger): RedirectResponse
    {
        $this->authorize('adjustStock', $producto);

        $validated = $request->validate([
            'stock_nuevo' => ['required', 'integer', 'min:0'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        $ledger->registrarAjuste($producto, $validated['stock_nuevo'], $validated['motivo'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Stock ajustado.']);

        return redirect()->back();
    }

    private function storeProductoImagen(Producto $producto, UploadedFile $file): void
    {
        if ($producto->imagen_path) {
            Storage::disk('public')->delete($producto->imagen_path);
        }

        $path = $file->store('productos/'.$producto->sucursal_id, 'public');
        $producto->update(['imagen_path' => $path]);
    }
}

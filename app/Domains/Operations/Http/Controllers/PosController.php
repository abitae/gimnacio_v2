<?php

namespace App\Domains\Operations\Http\Controllers;

use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Models\Servicio;
use App\Domains\Operations\Models\Venta;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Operations\Services\PosCartService;
use App\Domains\Operations\Services\PosSaleOrchestrator;
use App\Domains\Operations\Support\VentaTicketPresenter;
use App\Domains\Shared\Models\PaymentMethod;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function index(CajaService $cajaService): Response
    {
        $this->authorize('viewAny', Producto::class);

        return Inertia::render('Operations/Pos/Index', [
            'caja_abierta' => $cajaService->obtenerCajaAbiertaPorUsuario(),
            'productos' => Producto::query()->where('estado', 'activo')->orderBy('nombre')->get(),
            'servicios' => Servicio::query()->where('estado', 'activo')->orderBy('nombre')->get(),
            'payment_methods' => PaymentMethod::query()
                ->where('activo', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'codigo']),
        ]);
    }

    public function calculateTotals(Request $request, PosCartService $cartService): JsonResponse
    {
        $this->authorize('viewAny', Producto::class);

        $validated = $request->validate([
            'carrito' => ['required', 'array'],
            'descuento_manual' => ['nullable', 'numeric', 'min:0'],
            'monto_descuento_cupon' => ['nullable', 'numeric', 'min:0'],
        ]);

        return response()->json(
            $cartService->calculateTotals(
                $validated['carrito'],
                (float) ($validated['descuento_manual'] ?? 0),
                (float) ($validated['monto_descuento_cupon'] ?? 0),
            )->toArray()
        );
    }

    public function completeSale(
        Request $request,
        PosSaleOrchestrator $orchestrator,
        VentaTicketPresenter $ticketPresenter,
    ): RedirectResponse {
        $this->authorize('create', Producto::class);

        $validated = $request->validate([
            'cliente_id' => ['nullable', 'exists:clientes,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tipo' => ['required', 'in:producto,servicio'],
            'items.*.id' => ['required', 'integer'],
            'items.*.cantidad' => ['nullable', 'integer', 'min:1'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'codigo_cupon' => ['nullable', 'string', 'max:50'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'es_credito' => ['nullable', 'boolean'],
            'monto_inicial' => ['nullable', 'numeric', 'min:0'],
            'fecha_vencimiento_deuda' => ['nullable', 'date'],
        ]);

        $venta = $orchestrator->completeSale($validated);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Venta registrada correctamente.',
        ]);
        Inertia::flash('venta_ticket', $ticketPresenter->present($venta));

        return redirect()->back();
    }

    public function showTicket(Venta $venta, VentaTicketPresenter $ticketPresenter): JsonResponse
    {
        $this->authorize('view', $venta);

        return response()->json($ticketPresenter->present($venta));
    }
}

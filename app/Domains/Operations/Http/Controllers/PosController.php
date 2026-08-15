<?php

namespace App\Domains\Operations\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Hr\Services\StaffAttendanceService;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Models\Servicio;
use App\Domains\Operations\Models\Venta;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Operations\Services\CheckingService;
use App\Domains\Operations\Services\PosCartService;
use App\Domains\Operations\Services\PosSaleOrchestrator;
use App\Domains\Operations\Support\TicketPdfRenderer;
use App\Domains\Shared\Models\PaymentMethod;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function index(CajaService $cajaService): Response
    {
        $this->authorize('viewAny', Producto::class);

        return Inertia::render('Operations/Pos/Index', [
            'caja_abierta' => $cajaService->obtenerCajaAbiertaPorUsuario(),
            'productos' => Producto::query()
                ->where('estado', 'activo')
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre', 'precio_venta', 'stock_actual', 'imagen_path']),
            'servicios' => Servicio::query()
                ->where('estado', 'activo')
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre', 'precio']),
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
        TicketPdfRenderer $ticketPdf,
    ): RedirectResponse {
        $this->authorize('create', Producto::class);

        $validated = $request->validate([
            'cliente_id' => ['nullable', 'integer', 'exists:clientes,id'],
            'empleado_id' => ['nullable', 'integer', 'exists:empleados,id'],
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

        if (! empty($validated['cliente_id']) && ! empty($validated['empleado_id'])) {
            throw ValidationException::withMessages([
                'empleado_id' => 'La venta no puede asociarse a un cliente y un empleado a la vez.',
            ]);
        }

        if (! empty($validated['es_credito']) && empty($validated['cliente_id'])) {
            throw ValidationException::withMessages([
                'es_credito' => 'La venta a crédito requiere un cliente del gimnasio.',
            ]);
        }

        $venta = $orchestrator->completeSale($validated);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Venta registrada correctamente.',
        ]);
        Inertia::flash('venta_ticket', ['url' => $ticketPdf->ventaUrl($venta)]);

        return redirect()->back();
    }

    public function search(
        Request $request,
        CheckingService $checkingService,
        StaffAttendanceService $attendanceService,
        DebtResolver $debtResolver,
    ): JsonResponse {
        $this->authorize('viewAny', Producto::class);

        $validated = $request->validate([
            'tipo' => ['required', 'in:cliente,empleado'],
            'q' => ['required', 'string', 'min:2'],
        ]);

        if ($validated['tipo'] === 'cliente') {
            $clientes = $checkingService->buscarClientes($validated['q'])->map(fn (Cliente $cliente) => [
                'id' => $cliente->id,
                'codigo_cliente' => $cliente->codigo_cliente,
                'nombre_completo' => $cliente->nombre_completo,
                'numero_documento' => $cliente->numero_documento,
                'deuda_total' => $debtResolver->totalForCliente($cliente),
            ]);

            return response()->json(['clientes' => $clientes]);
        }

        $empleados = $attendanceService->buscarPersonal($validated['q'])->map(fn ($empleado) => [
            'id' => $empleado->id,
            'nombre_completo' => $empleado->nombreCompleto(),
            'documento_numero' => $empleado->documento_numero,
            'cargo' => $empleado->cargo,
        ]);

        return response()->json(['empleados' => $empleados]);
    }

    public function showTicket(Venta $venta, TicketPdfRenderer $ticketPdf): HttpResponse
    {
        $this->authorize('view', $venta);

        return $ticketPdf->venta($venta);
    }
}

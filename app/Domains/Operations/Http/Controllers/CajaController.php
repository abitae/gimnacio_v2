<?php

namespace App\Domains\Operations\Http\Controllers;

use App\Domains\Clients\Models\Pago;
use App\Domains\Operations\Models\Caja;
use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Operations\Support\TicketPdfRenderer;
use App\Domains\Shared\Support\Money;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class CajaController extends Controller
{
    public function index(CajaService $cajaService): Response
    {
        $this->authorize('viewAny', Caja::class);

        $cajaAbierta = $cajaService->obtenerCajaAbiertaPorUsuario();

        if ($cajaAbierta) {
            $cajaAbierta->load([
                'movimientos' => fn ($query) => $query
                    ->with('paymentMethod:id,nombre')
                    ->orderByDesc('fecha_movimiento')
                    ->orderByDesc('id'),
            ]);
        }

        return Inertia::render('Operations/Caja/Index', [
            'caja_abierta' => $cajaAbierta,
            'resumen' => $cajaAbierta ? $this->resumenDeCaja($cajaAbierta) : null,
        ]);
    }

    /**
     * @return array{total_ingresos: string, total_salidas: string, saldo_esperado: string, cantidad_pagos: int, total_pagos: string}
     */
    private function resumenDeCaja(Caja $caja): array
    {
        $ingresos = $caja->calcularTotalIngresos();
        $salidas = $caja->calcularTotalSalidas();
        $pagos = $caja->movimientos
            ->whereIn('categoria', [CajaMovimiento::CATEGORIA_COBRO, CajaMovimiento::CATEGORIA_VENTA]);

        return [
            'total_ingresos' => Money::round($ingresos),
            'total_salidas' => Money::round($salidas),
            'saldo_esperado' => Money::round((float) $caja->saldo_inicial + $ingresos - $salidas),
            'cantidad_pagos' => $pagos->count(),
            'total_pagos' => Money::round($pagos->sum(fn (CajaMovimiento $movimiento) => (float) $movimiento->monto)),
        ];
    }

    public function showPagoTicket(Pago $pago, TicketPdfRenderer $ticketPdf): HttpResponse
    {
        $this->authorize('viewAny', Caja::class);

        return $ticketPdf->pago($pago);
    }

    public function open(Request $request, CajaService $cajaService): RedirectResponse
    {
        $this->authorize('create', Caja::class);

        $validated = $request->validate([
            'saldo_inicial' => ['nullable', 'numeric', 'min:0'],
            'observaciones_apertura' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $cajaService->abrirCaja($validated);
        } catch (InvalidArgumentException $exception) {
            return redirect()->back()->withErrors(['caja' => $exception->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Caja abierta correctamente.']);

        return redirect()->route('operations.caja.index');
    }

    public function close(Request $request, Caja $caja, CajaService $cajaService): RedirectResponse
    {
        $this->authorize('update', $caja);

        $validated = $request->validate([
            'saldo_contado' => ['required', 'numeric', 'min:0'],
            'observaciones_cierre' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $cajaService->cerrarCaja($caja, $validated);
        } catch (InvalidArgumentException $exception) {
            return redirect()->back()->withErrors(['caja' => $exception->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Caja cerrada correctamente.']);

        return redirect()->route('operations.caja.index');
    }

    public function storeMovement(Request $request, Caja $caja, CajaService $cajaService): RedirectResponse
    {
        $this->authorize('manualMovement', $caja);

        $validated = $request->validate([
            'tipo' => ['required', 'in:entrada,salida'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'concepto' => ['required', 'string', 'max:255'],
        ]);

        try {
            $cajaService->registrarMovimientoManual($caja, $validated);
        } catch (InvalidArgumentException $exception) {
            return redirect()->back()->withErrors(['caja' => $exception->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Movimiento registrado.']);

        return redirect()->back();
    }
}

<?php

namespace App\Domains\Operations\Http\Controllers;

use App\Domains\Operations\Models\Caja;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Shared\Support\Money;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CajaController extends Controller
{
    public function index(CajaService $cajaService): Response
    {
        $this->authorize('viewAny', Caja::class);

        $cajaAbierta = $cajaService->obtenerCajaAbiertaPorUsuario();
        $resumen = null;

        if ($cajaAbierta) {
            $cajaAbierta->load('movimientos');
            $ingresos = $cajaAbierta->calcularTotalIngresos();
            $salidas = $cajaAbierta->calcularTotalSalidas();
            $saldoEsperado = Money::round((float) $cajaAbierta->saldo_inicial + $ingresos - $salidas);

            $resumen = [
                'total_ingresos' => Money::round($ingresos),
                'total_salidas' => Money::round($salidas),
                'saldo_esperado' => $saldoEsperado,
            ];
        }

        return Inertia::render('Operations/Caja/Index', [
            'caja_abierta' => $cajaAbierta,
            'resumen' => $resumen,
            'historial' => Caja::query()
                ->with('usuario')
                ->orderByDesc('fecha_apertura')
                ->paginate(10),
        ]);
    }

    public function open(Request $request, CajaService $cajaService): RedirectResponse
    {
        $this->authorize('create', Caja::class);

        $validated = $request->validate([
            'saldo_inicial' => ['nullable', 'numeric', 'min:0'],
            'observaciones_apertura' => ['nullable', 'string', 'max:1000'],
        ]);

        $cajaService->abrirCaja($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Caja abierta correctamente.']);

        return redirect()->back();
    }

    public function close(Request $request, Caja $caja, CajaService $cajaService): RedirectResponse
    {
        $this->authorize('update', $caja);

        $validated = $request->validate([
            'saldo_contado' => ['required', 'numeric', 'min:0'],
            'observaciones_cierre' => ['nullable', 'string', 'max:1000'],
        ]);

        $cajaService->cerrarCaja($caja, $validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Caja cerrada correctamente.']);

        return redirect()->back();
    }

    public function storeMovement(Request $request, Caja $caja, CajaService $cajaService): RedirectResponse
    {
        $this->authorize('manualMovement', $caja);

        $validated = $request->validate([
            'tipo' => ['required', 'in:entrada,salida'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'concepto' => ['required', 'string', 'max:255'],
        ]);

        $cajaService->registrarMovimientoManual($caja, $validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Movimiento registrado.']);

        return redirect()->back();
    }
}

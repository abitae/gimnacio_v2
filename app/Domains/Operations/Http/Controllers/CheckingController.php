<?php

namespace App\Domains\Operations\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Operations\Models\Asistencia;
use App\Domains\Operations\Services\CheckingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckingController extends Controller
{
    public function index(CheckingService $checkingService): Response
    {
        $this->authorize('viewAny', Asistencia::class);

        return Inertia::render('Operations/Checking/Index', [
            'ingresos_en_curso' => $checkingService->ingresosEnCursoHoy(),
        ]);
    }

    public function search(Request $request, CheckingService $checkingService, DebtResolver $debtResolver): JsonResponse
    {
        $this->authorize('viewAny', Asistencia::class);

        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2'],
        ]);

        $clientes = $checkingService->buscarClientes($validated['q'])->map(fn (Cliente $cliente) => [
            'id' => $cliente->id,
            'codigo_cliente' => $cliente->codigo_cliente,
            'nombre_completo' => $cliente->nombre_completo,
            'numero_documento' => $cliente->numero_documento,
            'deuda_total' => $debtResolver->totalForCliente($cliente),
        ]);

        return response()->json(['clientes' => $clientes]);
    }

    public function checkIn(Request $request, CheckingService $checkingService): RedirectResponse
    {
        $this->authorize('create', Asistencia::class);

        $validated = $request->validate([
            'cliente_id' => ['required', 'exists:clientes,id'],
        ]);

        $cliente = Cliente::query()->findOrFail($validated['cliente_id']);
        $checkingService->registrarIngreso($cliente);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ingreso registrado.']);

        return redirect()->back();
    }

    public function checkOut(Asistencia $asistencia, CheckingService $checkingService): RedirectResponse
    {
        $this->authorize('update', $asistencia);

        $checkingService->registrarSalida($asistencia);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Salida registrada.']);

        return redirect()->back();
    }
}

<?php

namespace App\Domains\Operations\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Operations\Actions\CollectDebtAction;
use App\Domains\Operations\Models\ClientDebt;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Operations\Support\DebtItemPresenter;
use App\Domains\Shared\Models\PaymentMethod;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CxcController extends Controller
{
    public function index(DebtResolver $debtResolver): Response
    {
        $this->authorize('viewAny', ClientDebt::class);

        $clientes = Cliente::query()
            ->where('estado', '!=', 'inactivo')
            ->orderBy('apellidos')
            ->get()
            ->map(function (Cliente $cliente) use ($debtResolver): array {
                $deuda = $debtResolver->resolve($cliente);

                return [
                    'id' => $cliente->id,
                    'codigo_cliente' => $cliente->codigo_cliente,
                    'nombre_completo' => $cliente->nombre_completo,
                    'numero_documento' => $cliente->numero_documento,
                    'deuda_total' => $deuda['total'],
                    'items' => $deuda['items']
                        ->map(fn (array $item): array => DebtItemPresenter::present($item))
                        ->values()
                        ->all(),
                ];
            })
            ->filter(fn (array $row): bool => (float) $row['deuda_total'] > 0)
            ->values();

        return Inertia::render('Operations/Cxc/Index', [
            'clientes' => $clientes,
            'caja_abierta' => app(CajaService::class)->obtenerCajaAbiertaPorUsuario(),
            'payment_methods' => PaymentMethod::query()
                ->where('activo', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'codigo']),
        ]);
    }

    public function collect(Request $request, CollectDebtAction $action): RedirectResponse
    {
        $this->authorize('create', ClientDebt::class);

        $validated = $request->validate([
            'type' => ['required', 'in:installment,enrollment,client_debt'],
            'id' => ['required', 'integer'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
        ]);

        $action->execute($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cobro registrado correctamente.']);

        return redirect()->back();
    }
}

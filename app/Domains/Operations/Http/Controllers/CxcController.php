<?php

namespace App\Domains\Operations\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Clients\Support\PagoMetodos;
use App\Domains\Operations\Actions\CollectDebtAction;
use App\Domains\Operations\Models\ClientDebt;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Operations\Support\DebtItemPresenter;
use App\Domains\Operations\Support\TicketPdfRenderer;
use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Shared\Support\Money;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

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

    public function collect(
        Request $request,
        CollectDebtAction $action,
        TicketPdfRenderer $ticketPdf,
    ): RedirectResponse {
        $this->authorize('create', ClientDebt::class);

        $validated = $request->validate([
            'type' => ['required', 'in:installment,enrollment,client_debt'],
            'id' => ['required', 'integer'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'payment_method_id' => ['required_without:metodos', 'nullable', 'exists:payment_methods,id'],
            ...PagoMetodos::rules('metodos', required: false),
        ]);

        $validator = validator($validated);
        PagoMetodos::validarSuma($validator, Money::round($validated['monto']));

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $pago = $action->execute($validated);
        } catch (InvalidArgumentException $exception) {
            return redirect()->back()->withErrors(['caja' => $exception->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cobro registrado correctamente.']);
        Inertia::flash('pago_ticket', ['url' => $ticketPdf->pagoUrl($pago)]);

        return redirect()->back();
    }
}

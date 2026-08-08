<?php

namespace App\Domains\Rentals\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Rentals\Actions\CollectRentalPaymentAction;
use App\Domains\Rentals\Actions\CreateRentalAction;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\Rental;
use App\Domains\Rentals\RentalGate;
use App\Domains\Rentals\Services\PricingService;
use App\Domains\Shared\Models\PaymentMethod;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RentalController extends Controller
{
    public function create(Request $request): Response
    {
        Gate::authorize('create', RentalGate::class);

        $quote = null;

        if ($request->filled(['rentable_space_id', 'fecha', 'hora_inicio', 'hora_fin'])) {
            $space = RentableSpace::query()
                ->with('rates')
                ->find($request->integer('rentable_space_id'));

            if ($space) {
                $quote = app(PricingService::class)->calculate(
                    $space,
                    $request->string('fecha'),
                    $request->string('hora_inicio'),
                    $request->string('hora_fin'),
                );
            }
        }

        return Inertia::render('Rentals/Reservations/Create', [
            'spaces' => RentableSpace::query()
                ->activos()
                ->with('rates')
                ->orderBy('nombre')
                ->get(),
            'clientes' => Cliente::query()
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get(['id', 'codigo_cliente', 'nombres', 'apellidos', 'numero_documento']),
            'prefill' => $request->only(['rentable_space_id', 'fecha', 'hora_inicio', 'hora_fin']),
            'quote' => $quote,
        ]);
    }

    public function store(Request $request, CreateRentalAction $action): RedirectResponse
    {
        Gate::authorize('create', RentalGate::class);

        $validated = $request->validate([
            'rentable_space_id' => ['required', 'integer'],
            'cliente_id' => ['nullable', 'integer'],
            'nombre_externo' => ['nullable', 'string', 'max:120'],
            'documento_externo' => ['nullable', 'string', 'max:30'],
            'fecha' => ['required', 'date'],
            'hora_inicio' => ['required', 'string'],
            'hora_fin' => ['required', 'string'],
            'observaciones' => ['nullable', 'string'],
        ]);

        $rental = $action->execute($validated);

        return redirect()
            ->route('rentals.reservations.show', $rental)
            ->with('success', 'Reserva creada correctamente.');
    }

    public function show(Rental $rental, CollectRentalPaymentAction $collectAction): Response
    {
        Gate::authorize('view', RentalGate::class);

        $rental->load(['rentableSpace', 'cliente', 'payments.paymentMethod', 'registradoPor']);

        return Inertia::render('Rentals/Reservations/Show', [
            'rental' => $rental,
            'saldo_pendiente' => $collectAction->saldoPendiente($rental),
            'paymentMethods' => PaymentMethod::query()->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function collectPayment(
        Request $request,
        Rental $rental,
        CollectRentalPaymentAction $action,
    ): RedirectResponse {
        Gate::authorize('update', RentalGate::class);

        $validated = $request->validate([
            'monto' => ['required', 'numeric', 'min:0.01'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'numero_operacion' => ['nullable', 'string', 'max:60'],
            'entidad_financiera' => ['nullable', 'string', 'max:80'],
        ]);

        $action->execute($rental, $validated);

        return redirect()->back()->with('success', 'Pago registrado correctamente.');
    }
}

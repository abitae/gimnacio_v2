<?php

namespace App\Domains\Clients\Http\Controllers;

use App\Domains\Clients\Actions\CreateClienteAction;
use App\Domains\Clients\Actions\UpdateClienteAction;
use App\Domains\Clients\Http\Requests\StoreClienteRequest;
use App\Domains\Clients\Http\Requests\UpdateClienteRequest;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Wellness\Services\ClientWellnessSummaryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClienteController extends Controller
{
    use ProvidesEnrollmentFormProps;

    public function index(): Response
    {
        $this->authorize('viewAny', Cliente::class);

        $clientes = Cliente::query()
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->paginate(15);

        return Inertia::render('Clients/Index', [
            'clientes' => $clientes,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('clients.index');
    }

    public function store(StoreClienteRequest $request, CreateClienteAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return redirect()
            ->back()
            ->with('success', 'Cliente creado correctamente.');
    }

    public function show(Cliente $cliente, ClientWellnessSummaryService $wellnessSummary): Response
    {
        $this->authorize('view', $cliente);

        $cliente->load([
            'enrollments' => fn ($query) => $query->latest('fecha_inicio'),
            'enrollments.membresia',
            'enrollments.clase',
        ]);

        return Inertia::render('Clients/Show', [
            'cliente' => $cliente,
            'deuda_total' => $cliente->deuda_total,
            'wellness_summary' => $wellnessSummary->forCliente($cliente),
            'payment_methods' => PaymentMethod::query()
                ->where('activo', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'codigo']),
            ...$this->enrollmentFormProps(),
        ]);
    }

    public function edit(Cliente $cliente): RedirectResponse
    {
        return redirect()->route('clients.show', $cliente);
    }

    public function update(UpdateClienteRequest $request, Cliente $cliente, UpdateClienteAction $action): RedirectResponse
    {
        $action->execute($cliente, $request->validated());

        return redirect()
            ->back()
            ->with('success', 'Cliente actualizado correctamente.');
    }
}

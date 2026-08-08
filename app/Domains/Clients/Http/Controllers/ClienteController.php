<?php

namespace App\Domains\Clients\Http\Controllers;

use App\Domains\Clients\Actions\CreateClienteAction;
use App\Domains\Clients\Actions\UpdateClienteAction;
use App\Domains\Clients\Http\Requests\StoreClienteRequest;
use App\Domains\Clients\Http\Requests\UpdateClienteRequest;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Support\ClienteListState;
use App\Domains\Hr\Services\StaffProfileService;
use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Wellness\Services\ClientWellnessSummaryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClienteController extends Controller
{
    use ProvidesEnrollmentFormProps;

    public function index(Request $request): Response|RedirectResponse
    {
        $this->authorize('viewAny', Cliente::class);

        if (ClienteListState::hasLegacyQuery($request)) {
            ClienteListState::put(ClienteListState::fromRequestQuery($request));

            return redirect()->route('clients.index');
        }

        $state = ClienteListState::get();

        $clientes = Cliente::query()
            ->with([
                'vendedor:id,name',
                'trainer:id,name',
                'nutricionista:id,name',
            ])
            ->search($state['q'])
            ->filterStaff(
                $state['vendedor_id'] !== '' ? (int) $state['vendedor_id'] : null,
                $state['trainer_id'] !== '' ? (int) $state['trainer_id'] : null,
                $state['nutricionista_id'] !== '' ? (int) $state['nutricionista_id'] : null,
            )
            ->orderByCodigo($state['codigo_dir'])
            ->paginate(15, ['*'], 'page', $state['page'])
            ->withPath(route('clients.index'));

        return Inertia::render('Clients/Index', [
            'clientes' => $clientes,
            'filters' => [
                'q' => $state['q'],
                'vendedor_id' => $state['vendedor_id'],
                'trainer_id' => $state['trainer_id'],
                'nutricionista_id' => $state['nutricionista_id'],
                'codigo_dir' => $state['codigo_dir'],
            ],
            ...$this->staffFormProps(),
        ]);
    }

    public function updateListState(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Cliente::class);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'vendedor_id' => ['nullable', 'integer'],
            'trainer_id' => ['nullable', 'integer'],
            'nutricionista_id' => ['nullable', 'integer'],
            'codigo_dir' => ['nullable', 'in:asc,desc'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        ClienteListState::put([
            'q' => $validated['q'] ?? '',
            'vendedor_id' => isset($validated['vendedor_id']) ? (string) $validated['vendedor_id'] : '',
            'trainer_id' => isset($validated['trainer_id']) ? (string) $validated['trainer_id'] : '',
            'nutricionista_id' => isset($validated['nutricionista_id']) ? (string) $validated['nutricionista_id'] : '',
            'codigo_dir' => $validated['codigo_dir'] ?? 'asc',
            'page' => $validated['page'] ?? 1,
        ]);

        return redirect()->route('clients.index');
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
            'vendedor:id,name',
            'trainer:id,name',
            'nutricionista:id,name',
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
            ...$this->staffFormProps(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function staffFormProps(): array
    {
        $sucursalId = (int) session('sucursal_id');
        $staffProfileService = app(StaffProfileService::class);

        return [
            'staff_options' => [
                'vendedores' => $staffProfileService->listStaffByRole($sucursalId, 'vendedor'),
                'trainers' => $staffProfileService->listStaffByRole($sucursalId, 'trainer'),
                'nutricionistas' => $staffProfileService->listStaffByRole($sucursalId, 'nutricionista'),
            ],
        ];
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

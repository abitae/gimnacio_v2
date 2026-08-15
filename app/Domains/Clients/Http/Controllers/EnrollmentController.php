<?php

namespace App\Domains\Clients\Http\Controllers;

use App\Domains\Clients\Actions\CollectEnrollmentPaymentAction;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Http\Requests\CollectEnrollmentPaymentRequest;
use App\Domains\Clients\Http\Requests\StoreEnrollmentRequest;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Operations\Support\TicketPdfRenderer;
use App\Domains\Shared\Models\PaymentMethod;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class EnrollmentController extends Controller
{
    use ProvidesEnrollmentFormProps;

    public function index(): Response
    {
        $this->authorize('viewAny', Enrollment::class);

        $enrollments = Enrollment::query()
            ->with(['cliente', 'membresia', 'clase'])
            ->latest('fecha_inicio')
            ->paginate(15);

        return Inertia::render('Enrollments/Index', [
            'enrollments' => $enrollments,
            ...$this->enrollmentFormProps(),
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        if ($clienteId = $request->integer('cliente_id')) {
            return redirect()->route('clients.show', [
                'cliente' => $clienteId,
                'open' => 'enrollment',
            ]);
        }

        return redirect()->route('enrollments.index', ['open' => 'enrollment']);
    }

    public function store(
        StoreEnrollmentRequest $request,
        CreateEnrollmentAction $action,
        TicketPdfRenderer $ticketPdf,
    ): RedirectResponse {
        try {
            $action->execute($request->validated());
        } catch (InvalidArgumentException $exception) {
            return redirect()->back()->withErrors(['caja' => $exception->getMessage()])->withInput();
        }

        if ($action->ultimoPago) {
            Inertia::flash('pago_ticket', ['url' => $ticketPdf->pagoUrl($action->ultimoPago)]);
        }

        return redirect()
            ->back()
            ->with('success', 'Matrícula registrada correctamente.');
    }

    public function show(Enrollment $enrollment): Response
    {
        $this->authorize('view', $enrollment);

        $enrollment->load(['cliente', 'membresia', 'clase', 'installmentPlan.installments', 'pagos']);

        return Inertia::render('Enrollments/Show', [
            'enrollment' => $enrollment,
            'payment_methods' => PaymentMethod::query()
                ->where('activo', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'codigo']),
        ]);
    }

    public function collectPayment(
        CollectEnrollmentPaymentRequest $request,
        Enrollment $enrollment,
        CollectEnrollmentPaymentAction $action,
        TicketPdfRenderer $ticketPdf,
    ): RedirectResponse {
        try {
            $pago = $action->execute($enrollment, $request->validated());
        } catch (InvalidArgumentException $exception) {
            return redirect()->back()->withErrors(['caja' => $exception->getMessage()])->withInput();
        }

        Inertia::flash('pago_ticket', ['url' => $ticketPdf->pagoUrl($pago)]);

        return redirect()
            ->back()
            ->with('success', 'Pago registrado correctamente.');
    }
}

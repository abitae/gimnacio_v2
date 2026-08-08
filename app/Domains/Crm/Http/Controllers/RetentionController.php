<?php

namespace App\Domains\Crm\Http\Controllers;

use App\Domains\Clients\Models\Enrollment;
use App\Domains\Crm\Models\Lead;
use App\Domains\Crm\Services\RetentionService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RetentionController extends Controller
{
    public function index(RetentionService $retentionService): Response
    {
        $this->authorize('viewAny', Lead::class);

        return Inertia::render('Crm/Retention/Index', [
            'renewals' => $retentionService->getRenewals(7),
            'reactivations' => $retentionService->getReactivation(30),
        ]);
    }

    public function generateTasks(Request $request, RetentionService $retentionService): RedirectResponse
    {
        $this->authorize('create', Lead::class);

        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $count = $retentionService->generateRenewalTasks(
            (int) ($validated['days'] ?? 7),
            $validated['assigned_to'] ?? null,
        );

        return redirect()->back()->with('success', "Se generaron {$count} tareas de renovación.");
    }

    public function renew(Request $request, Enrollment $enrollment, RetentionService $retentionService): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.editar'), 403);

        $validated = $request->validate([
            'membresia_id' => ['nullable', 'exists:membresias,id'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
        ]);

        $retentionService->renewEnrollment($enrollment, $validated);

        return redirect()->back()->with('success', 'Renovación registrada.');
    }
}

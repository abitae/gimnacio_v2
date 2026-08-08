<?php

namespace App\Domains\Crm\Http\Controllers;

use App\Domains\Crm\Actions\ConvertLeadToClientAction;
use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Models\Lead;
use App\Domains\Crm\Services\PipelineService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Lead::class);

        $query = Lead::query()
            ->with(['stage', 'assignedTo'])
            ->orderByDesc('updated_at');

        if ($request->filled('search')) {
            $term = $request->string('search');
            $query->where(function ($inner) use ($term): void {
                $inner->where('codigo', 'like', "%{$term}%")
                    ->orWhere('telefono', 'like', "%{$term}%")
                    ->orWhere('nombres', 'like', "%{$term}%")
                    ->orWhere('apellidos', 'like', "%{$term}%");
            });
        }

        return Inertia::render('Crm/Leads/Index', [
            'leads' => $query->paginate(15),
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Lead::class);

        $validated = $request->validate([
            'telefono' => ['required', 'string', 'max:20'],
            'nombres' => ['nullable', 'string', 'max:100'],
            'apellidos' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email'],
            'canal_origen' => ['nullable', 'string', 'max:60'],
            'stage_id' => ['nullable', 'exists:crm_stages,id'],
        ]);

        $defaultStage = CrmStage::query()->where('is_default', true)->first();
        $validated['stage_id'] = $validated['stage_id'] ?? $defaultStage?->id;
        $validated['estado'] = 'nuevo';
        $validated['created_by'] = $request->user()->id;

        Lead::create($validated);

        return redirect()->back()->with('success', 'Lead creado correctamente.');
    }

    public function convert(Request $request, Lead $lead, ConvertLeadToClientAction $action): RedirectResponse
    {
        $this->authorize('convert', $lead);

        $validated = $request->validate([
            'tipo_documento' => ['required', 'in:dni,ce,pasaporte'],
            'numero_documento' => ['required', 'string', 'max:20'],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email'],
            'activar_membresia' => ['nullable', 'boolean'],
            'membresia_id' => ['nullable', 'exists:membresias,id'],
        ]);

        $action->execute($lead, $validated);

        return redirect()->back()->with('success', 'Lead convertido a cliente.');
    }

    public function moveStage(Request $request, Lead $lead, PipelineService $pipelineService): RedirectResponse
    {
        $this->authorize('update', $lead);

        $validated = $request->validate([
            'stage_id' => ['required', 'exists:crm_stages,id'],
        ]);

        $pipelineService->moveToStage($lead, (int) $validated['stage_id']);

        return redirect()->back()->with('success', 'Etapa actualizada.');
    }
}

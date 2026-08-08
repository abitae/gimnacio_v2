<?php

namespace App\Domains\Crm\Http\Controllers;

use App\Domains\Crm\Actions\MoveLeadStageAction;
use App\Domains\Crm\Models\Lead;
use App\Domains\Crm\Services\PipelineService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PipelineController extends Controller
{
    public function index(Request $request, PipelineService $pipelineService): Response
    {
        $this->authorize('viewAny', Lead::class);

        return Inertia::render('Crm/Pipeline/Index', [
            'stages' => $pipelineService->getStagesForPipeline($request->only(['search', 'assigned_to', 'canal_origen'])),
            'filters' => $request->only(['search', 'assigned_to', 'canal_origen']),
        ]);
    }

    public function moveStage(Request $request, Lead $lead, MoveLeadStageAction $action): RedirectResponse
    {
        $this->authorize('update', $lead);

        $validated = $request->validate([
            'stage_id' => ['required', 'exists:crm_stages,id'],
        ]);

        $action->execute($lead, (int) $validated['stage_id']);

        return redirect()->back()->with('success', 'Lead movido de etapa.');
    }
}

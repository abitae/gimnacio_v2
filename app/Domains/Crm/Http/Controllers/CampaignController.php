<?php

namespace App\Domains\Crm\Http\Controllers;

use App\Domains\Crm\Models\Campaign;
use App\Domains\Crm\Services\CampaignService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CampaignController extends Controller
{
    public function index(CampaignService $campaignService): Response
    {
        $this->authorize('viewAny', Campaign::class);

        return Inertia::render('Crm/Campaigns/Index', [
            'campaigns' => $campaignService->paginate(),
        ]);
    }

    public function store(Request $request, CampaignService $campaignService): RedirectResponse
    {
        $this->authorize('create', Campaign::class);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['nullable', 'string', 'max:40'],
            'estado' => ['nullable', 'string', 'max:20'],
            'filtros' => ['nullable', 'array'],
        ]);

        $campaignService->create($validated);

        return redirect()->back()->with('success', 'Campaña creada correctamente.');
    }

    public function generateTargets(Request $request, Campaign $campaign, CampaignService $campaignService): RedirectResponse
    {
        $this->authorize('update', $campaign);

        $validated = $request->validate([
            'filtros' => ['nullable', 'array'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $count = $campaignService->generateTargets(
            $campaign,
            $validated['filtros'] ?? ($campaign->filtros ?? []),
            $validated['assigned_to'] ?? null,
        );

        return redirect()->back()->with('success', "Se generaron {$count} objetivos.");
    }
}

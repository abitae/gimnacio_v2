<?php

namespace App\Domains\BioTime\Http\Controllers;

use App\Domains\BioTime\BioTimeGate;
use App\Domains\BioTime\Jobs\ReconcileBioTimeAccessForSucursal;
use App\Domains\BioTime\Models\BioTimeAccessCommand;
use App\Domains\BioTime\Models\BioTimeSucursalSetting;
use App\Domains\BioTime\Models\BioTimeSyncBatch;
use App\Domains\BioTime\Models\IntegrationErrorLog;
use App\Domains\BioTime\Services\CapacityService;
use App\Domains\BioTime\Services\SyncService;
use App\Domains\Shared\Models\Sucursal;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BioTimeDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', BioTimeGate::class);

        $sucursalId = (int) session('sucursal_id');
        $settings = BioTimeSucursalSetting::query()
            ->with('sucursal:id,nombre,codigo')
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->get()
            ->map(fn (BioTimeSucursalSetting $s) => $this->presentSetting($s, $request));

        $capacityService = app(CapacityService::class);
        $syncService = app(SyncService::class);

        $healthRows = $settings->map(function (array $row) use ($capacityService, $syncService) {
            $sid = (int) $row['sucursal_id'];
            $capacity = $capacityService->rosterCapacity($sid);
            $lastSync = $syncService->lastSyncSummary($sid);
            $pendingCommands = BioTimeAccessCommand::query()
                ->where('sucursal_id', $sid)
                ->where('status', BioTimeAccessCommand::STATUS_PENDING)
                ->count();
            $failedCommands = BioTimeAccessCommand::query()
                ->where('sucursal_id', $sid)
                ->where('status', BioTimeAccessCommand::STATUS_FAILED)
                ->where('acked_at', '>=', now()->subDay())
                ->count();

            return array_merge($row, [
                'capacity' => $capacity,
                'last_sync' => $lastSync,
                'pending_commands' => $pendingCommands,
                'failed_commands_24h' => $failedCommands,
            ]);
        });

        return Inertia::render('BioTime/Dashboard/Index', [
            'settings' => $healthRows->values(),
            'recentBatches' => BioTimeSyncBatch::query()
                ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
                ->orderByDesc('received_at')
                ->limit(10)
                ->get(['id', 'batch_id', 'sucursal_id', 'entity', 'status', 'received', 'processed', 'failed', 'received_at']),
            'recentErrors' => IntegrationErrorLog::query()
                ->whereNull('resolved_at')
                ->orderByDesc('created_at')
                ->limit(10)
                ->get(['id', 'source', 'error_message', 'created_at']),
            'canEdit' => $request->user()?->can('biotime.editar') ?? false,
        ]);
    }

    public function updateSetting(Request $request, Sucursal $sucursal): RedirectResponse
    {
        Gate::authorize('update', BioTimeGate::class);

        $validated = $request->validate([
            'area_biotime_id' => ['nullable', 'integer', 'min:1'],
            'denied_area_biotime_id' => ['nullable', 'integer', 'min:1'],
            'company_biotime_id' => ['nullable', 'integer', 'min:1'],
            'department_biotime_id' => ['nullable', 'integer', 'min:1'],
            'biotime_base_url' => ['nullable', 'string', 'max:255'],
            'poll_interval_seconds' => ['required', 'integer', 'min:60', 'max:86400'],
            'enabled' => ['required', 'boolean'],
            'capacity_enforcement_enabled' => ['required', 'boolean'],
            'employee_limit' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $setting = BioTimeSucursalSetting::forSucursal($sucursal->id);
        $setting->forceFill($validated)->save();

        return redirect()->back()->with('success', 'Configuración BioTime actualizada.');
    }

    public function regenerateToken(Sucursal $sucursal): RedirectResponse
    {
        Gate::authorize('update', BioTimeGate::class);

        $setting = BioTimeSucursalSetting::forSucursal($sucursal->id);
        $secret = $setting->regenerateSecret();

        return redirect()->back()->with([
            'success' => 'Token regenerado correctamente.',
            'biotime_token' => $secret,
            'biotime_token_sucursal_id' => $sucursal->id,
        ]);
    }

    public function reconcile(Sucursal $sucursal): RedirectResponse
    {
        Gate::authorize('update', BioTimeGate::class);

        ReconcileBioTimeAccessForSucursal::dispatch($sucursal->id);

        return redirect()->back()->with('success', 'Reconciliación de acceso encolada.');
    }

    /** @return array<string, mixed> */
    private function presentSetting(BioTimeSucursalSetting $setting, Request $request): array
    {
        $canEdit = $request->user()?->can('biotime.editar') ?? false;
        $revealed = session('biotime_revealed_tokens', []);
        $showToken = $canEdit && in_array($setting->sucursal_id, $revealed, true);

        return [
            'id' => $setting->id,
            'sucursal_id' => $setting->sucursal_id,
            'sucursal' => $setting->sucursal,
            'area_biotime_id' => $setting->area_biotime_id,
            'denied_area_biotime_id' => $setting->denied_area_biotime_id,
            'company_biotime_id' => $setting->company_biotime_id,
            'department_biotime_id' => $setting->department_biotime_id,
            'biotime_base_url' => $setting->biotime_base_url,
            'poll_interval_seconds' => $setting->poll_interval_seconds,
            'enabled' => $setting->enabled,
            'capacity_enforcement_enabled' => $setting->capacity_enforcement_enabled,
            'employee_limit' => $setting->employee_limit,
            'employees_count' => $setting->employees_count,
            'config_version' => $setting->config_version,
            'last_received_at' => $setting->last_received_at?->toIso8601String(),
            'last_heartbeat_at' => $setting->last_heartbeat_at?->toIso8601String(),
            'webhook_secret' => $showToken ? $setting->webhook_secret : null,
            'has_token' => filled($setting->webhook_secret),
        ];
    }
}

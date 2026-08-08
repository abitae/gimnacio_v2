<?php

namespace App\Domains\Crm\Services;

use App\Domains\Crm\Models\Campaign;
use App\Domains\Crm\Models\CampaignTarget;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class CampaignService
{
    public function __construct(
        private readonly RetentionService $retentionService,
    ) {}

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Campaign::query()
            ->with('createdBy')
            ->orderByDesc('updated_at')
            ->paginate($perPage);
    }

    public function find(int $id): ?Campaign
    {
        return Campaign::query()
            ->with(['targets.lead', 'targets.cliente', 'targets.assignedTo'])
            ->find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Campaign
    {
        $data['created_by'] = $data['created_by'] ?? auth()->id();

        return Campaign::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Campaign $campaign, array $data): Campaign
    {
        $campaign->update($data);

        return $campaign->fresh();
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function generateTargets(Campaign $campaign, array $filtros, ?int $assignedTo = null): int
    {
        $targets = [];

        if (! empty($filtros['cliente_ids'])) {
            foreach ($filtros['cliente_ids'] as $clienteId) {
                $targets[] = [
                    'sucursal_id' => $campaign->sucursal_id,
                    'campaign_id' => $campaign->id,
                    'cliente_id' => $clienteId,
                    'lead_id' => null,
                    'assigned_to' => $assignedTo,
                    'estado' => 'pending',
                ];
            }
        } else {
            $tipo = $filtros['tipo'] ?? 'renovacion';

            if ($tipo === 'renovacion') {
                $days = (int) ($filtros['dias_renovacion'] ?? 7);
                $items = $this->retentionService->getRenewals($days);

                foreach ($items as $enrollment) {
                    if ($enrollment->cliente_id) {
                        $targets[] = [
                            'sucursal_id' => $campaign->sucursal_id,
                            'campaign_id' => $campaign->id,
                            'cliente_id' => $enrollment->cliente_id,
                            'lead_id' => null,
                            'assigned_to' => $assignedTo,
                            'estado' => 'pending',
                        ];
                    }
                }
            } else {
                $vencidos = (int) ($filtros['vencidos_dias'] ?? 30);
                $items = $this->retentionService->getReactivation($vencidos);

                foreach ($items as $enrollment) {
                    $targets[] = [
                        'sucursal_id' => $campaign->sucursal_id,
                        'campaign_id' => $campaign->id,
                        'cliente_id' => $enrollment->cliente_id,
                        'lead_id' => null,
                        'assigned_to' => $assignedTo,
                        'estado' => 'pending',
                    ];
                }
            }
        }

        $unique = collect($targets)
            ->unique(fn (array $target) => ($target['cliente_id'] ?? '').'-'.($target['lead_id'] ?? '').'-'.$target['campaign_id'])
            ->values()
            ->all();

        DB::transaction(function () use ($unique): void {
            foreach ($unique as $target) {
                CampaignTarget::query()->firstOrCreate(
                    [
                        'campaign_id' => $target['campaign_id'],
                        'cliente_id' => $target['cliente_id'] ?? null,
                        'lead_id' => $target['lead_id'] ?? null,
                    ],
                    $target
                );
            }
        });

        return count($unique);
    }

    public function updateTargetStatus(CampaignTarget $target, string $estado): CampaignTarget
    {
        $target->update([
            'estado' => $estado,
            'last_activity_at' => in_array($estado, ['contacted', 'won', 'lost'], true)
                ? now()
                : $target->last_activity_at,
        ]);

        return $target->fresh();
    }
}

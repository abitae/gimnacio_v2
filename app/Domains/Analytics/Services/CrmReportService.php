<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Models\Lead;

final class CrmReportService
{
    use AppliesReportFilters;

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);

        $stages = CrmStage::query()
            ->where(function ($query) use ($sucursalId): void {
                $query->where('sucursal_id', $sucursalId)->orWhereNull('sucursal_id');
            })
            ->orderBy('orden')
            ->get();

        $rows = $stages->map(function (CrmStage $stage) use ($sucursalId, $filters) {
            $query = Lead::query()
                ->where('sucursal_id', $sucursalId)
                ->where('stage_id', $stage->id);

            $this->applyDateRange($query, $filters, 'created_at');

            return [
                'etapa' => $stage->nombre,
                'leads' => $query->count(),
            ];
        })->all();

        $totalLeads = array_sum(array_column($rows, 'leads'));

        return [
            'summary' => [
                'total_leads' => $totalLeads,
                'etapas' => count($rows),
            ],
            'rows' => $rows,
        ];
    }
}

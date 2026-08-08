<?php

namespace App\Domains\Crm\Services;

use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Models\Lead;
use Illuminate\Support\Collection;
use InvalidArgumentException;

final class PipelineService
{
    public function getStagesForPipeline(array $filters = [], int $perStageLimit = 25): Collection
    {
        $search = $filters['search'] ?? '';
        $assignedTo = $filters['assigned_to'] ?? null;
        $canal = $filters['canal_origen'] ?? '';

        $applyFilters = function ($query) use ($search, $assignedTo, $canal): void {
            if ($search !== '') {
                $term = $search;
                $query->where(function ($inner) use ($term): void {
                    $inner->where('codigo', 'like', "%{$term}%")
                        ->orWhere('telefono', 'like', "%{$term}%")
                        ->orWhere('whatsapp', 'like', "%{$term}%")
                        ->orWhere('nombres', 'like', "%{$term}%")
                        ->orWhere('apellidos', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('numero_documento', 'like', "%{$term}%");
                });
            }

            if ($assignedTo === 'me') {
                $query->where('assigned_to', auth()->id());
            } elseif ($assignedTo) {
                $query->where('assigned_to', $assignedTo);
            }

            if ($canal !== '') {
                $query->where('canal_origen', $canal);
            }
        };

        return CrmStage::query()
            ->orderBy('orden')
            ->withCount(['leads' => $applyFilters])
            ->with(['leads' => function ($query) use ($applyFilters, $perStageLimit): void {
                $applyFilters($query);
                $query->with(['assignedTo', 'tags'])
                    ->orderByDesc('updated_at')
                    ->limit($perStageLimit);
            }])
            ->get();
    }

    public function moveToStage(Lead $lead, int $stageId): Lead
    {
        if ($lead->isConvertido()) {
            throw new InvalidArgumentException('No se puede mover un lead convertido.');
        }

        $stage = CrmStage::findOrFail($stageId);
        $currentStage = $lead->stage;

        if ($currentStage && ! $this->isValidTransition($currentStage, $stage)) {
            throw new InvalidArgumentException("No se puede mover de «{$currentStage->nombre}» a «{$stage->nombre}».");
        }

        $lead->update([
            'stage_id' => $stageId,
            'estado' => $this->mapStageToEstado($stage),
        ]);

        return $lead->fresh(['stage', 'assignedTo', 'tags']);
    }

    public function canConvert(Lead $lead): bool
    {
        if ($lead->isConvertido()) {
            return false;
        }

        if (! config('crm.conversion.require_qualified_stage', true)) {
            return true;
        }

        $stage = $lead->stage;
        if (! $stage) {
            return false;
        }

        $minOrden = (int) config('crm.conversion.min_stage_orden', 5);

        return $stage->is_won || $stage->orden >= $minOrden;
    }

    public function assertCanConvert(Lead $lead): void
    {
        if ($lead->isConvertido()) {
            throw new InvalidArgumentException('Este lead ya fue convertido.');
        }

        if (! $this->canConvert($lead)) {
            $stageName = $lead->stage?->nombre ?? 'desconocida';
            throw new InvalidArgumentException("El lead debe estar en etapa calificada para convertir (actual: {$stageName}).");
        }
    }

    public function findDuplicateByTelefono(string $telefono, ?int $excludeId = null): ?Lead
    {
        $query = Lead::query()->where('telefono', $telefono);

        if ($excludeId) {
            $query->whereKeyNot($excludeId);
        }

        return $query->first();
    }

    public function isValidTransition(CrmStage $from, CrmStage $to): bool
    {
        if (! config('crm.pipeline.enforce_transitions', true)) {
            return true;
        }

        if ($from->id === $to->id) {
            return true;
        }

        if ($to->is_lost || $to->is_won) {
            return true;
        }

        if ($to->orden >= $from->orden) {
            return true;
        }

        return config('crm.pipeline.allow_one_step_back', true)
            && $to->orden === $from->orden - 1;
    }

    public function mapStageToEstado(CrmStage $stage): string
    {
        if ($stage->is_won) {
            return 'ganado';
        }

        if ($stage->is_lost) {
            return $stage->nombre === 'No responde' ? 'no_responde' : 'perdido';
        }

        return match ($stage->nombre) {
            'Nuevo' => 'nuevo',
            'Contactado' => 'contactado',
            'Interesado' => 'interesado',
            'Agendó visita' => 'agendo_visita',
            'Visitó/Prueba' => 'visito',
            'Negociación' => 'negociacion',
            default => 'nuevo',
        };
    }
}

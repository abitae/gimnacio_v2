<?php

namespace App\Domains\BioTime\Services;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Elegibilidad BioTime basada en enrollments activos (membresía o clase).
 */
final class EligibilityService
{
    public function isEligible(Cliente $cliente, int $sucursalId): bool
    {
        if ((int) $cliente->sucursal_id !== $sucursalId) {
            return false;
        }

        return $this->eligibleEnrollmentQuery($sucursalId, Carbon::today())
            ->where('cliente_id', $cliente->id)
            ->exists();
    }

    /**
     * @return Collection<int, int>
     */
    public function listEligibleClienteIds(int $sucursalId): Collection
    {
        return $this->eligibleEnrollmentQuery($sucursalId, Carbon::today())
            ->whereIn(
                'cliente_id',
                Cliente::query()->withoutGlobalScope('sucursal')->where('sucursal_id', $sucursalId)->select('id')
            )
            ->distinct()
            ->pluck('cliente_id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    /**
     * @return Collection<int, array{cliente_id:int,priority_at:string,enrollment_id:int,rank:int}>
     */
    public function prioritizedEligible(int $sucursalId): Collection
    {
        $rows = $this->eligibleEnrollmentQuery($sucursalId, Carbon::today())
            ->select(['id', 'cliente_id', 'fecha_inicio'])
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->get()
            ->unique('cliente_id')
            ->sort(function (Enrollment $a, Enrollment $b): int {
                $dateComparison = strcmp(
                    (string) $b->fecha_inicio?->toDateString(),
                    (string) $a->fecha_inicio?->toDateString()
                );

                return $dateComparison !== 0
                    ? $dateComparison
                    : (((int) $b->id <=> (int) $a->id) ?: ((int) $b->cliente_id <=> (int) $a->cliente_id));
            })
            ->values();

        return $rows->map(fn (Enrollment $enrollment, int $index): array => [
            'cliente_id' => (int) $enrollment->cliente_id,
            'priority_at' => $enrollment->fecha_inicio?->toDateString() ?? '',
            'enrollment_id' => (int) $enrollment->id,
            'rank' => $index + 1,
        ]);
    }

    /**
     * @return Builder<Enrollment>
     */
    public function eligibleEnrollmentQuery(int $sucursalId, Carbon $today)
    {
        $date = $today->toDateString();

        return Enrollment::query()
            ->withoutGlobalScope('sucursal')
            ->whereIn('plan_type', ['membresia', 'clase'])
            ->where('estado', 'activo')
            ->where('sucursal_id', $sucursalId)
            ->whereDate('fecha_inicio', '<=', $date)
            ->where(function ($query) use ($date): void {
                $query->whereNull('fecha_fin')
                    ->orWhereDate('fecha_fin', '>=', $date);
            });
    }
}

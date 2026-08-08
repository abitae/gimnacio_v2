<?php

namespace App\Domains\Crm\Services;

use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Crm\Models\CrmTask;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

final class RetentionService
{
    public function __construct(
        private readonly CreateEnrollmentAction $createEnrollmentAction,
    ) {}

    public function getRenewals(int $days = 7): Collection
    {
        $from = now()->toDateString();
        $to = now()->addDays($days)->toDateString();

        return Enrollment::query()
            ->where('plan_type', 'membresia')
            ->where('estado', 'activo')
            ->whereBetween('fecha_fin', [$from, $to])
            ->with(['cliente', 'membresia'])
            ->orderBy('fecha_fin')
            ->get();
    }

    public function getReactivation(int $vencidosDias = 30): Collection
    {
        $fecha = now()->subDays($vencidosDias)->toDateString();

        return Enrollment::query()
            ->where('plan_type', 'membresia')
            ->where('estado', 'vencido')
            ->where('fecha_fin', '<=', $fecha)
            ->with(['cliente', 'membresia'])
            ->orderByDesc('fecha_fin')
            ->get()
            ->unique('cliente_id')
            ->values();
    }

    public function generateRenewalTasks(int $daysAhead = 7, ?int $assignedTo = null): int
    {
        $renewals = $this->getRenewals($daysAhead);
        $count = 0;
        $userId = $this->resolveAutomationUserId($assignedTo);

        foreach ($renewals as $enrollment) {
            $cliente = $enrollment->cliente;
            if (! $cliente) {
                continue;
            }

            $hasRecentTask = CrmTask::query()
                ->where('cliente_id', $cliente->id)
                ->where('fecha_hora_programada', '>=', now()->subDays(3))
                ->exists();

            if ($hasRecentTask) {
                continue;
            }

            CrmTask::create([
                'sucursal_id' => $enrollment->sucursal_id,
                'cliente_id' => $cliente->id,
                'tipo' => 'follow_up',
                'fecha_hora_programada' => now()->addDay(),
                'prioridad' => $daysAhead <= 1 ? 'high' : 'medium',
                'estado' => 'pending',
                'assigned_to' => $userId,
                'created_by' => $userId,
                'notas' => 'Renovación: membresía vence '.$enrollment->fecha_fin?->format('d/m/Y'),
            ]);

            $count++;
        }

        return $count;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function renewEnrollment(Enrollment $enrollment, array $data = []): Enrollment
    {
        return $this->createEnrollmentAction->execute([
            'sucursal_id' => $enrollment->sucursal_id,
            'cliente_id' => $enrollment->cliente_id,
            'plan_type' => 'membresia',
            'membresia_id' => $data['membresia_id'] ?? $enrollment->membresia_id,
            'precio' => $data['precio'] ?? $enrollment->precio,
            'descuento' => $data['descuento'] ?? 0,
            'modalidad_pago' => $data['modalidad_pago'] ?? 'contado',
            'estado' => 'activo',
            'vendido_por' => $data['vendido_por'] ?? Auth::id(),
            'notas' => $data['notas'] ?? 'Renovación CRM',
        ]);
    }

    private function resolveAutomationUserId(?int $assignedTo = null): int
    {
        if ($assignedTo) {
            return $assignedTo;
        }

        $configuredUserId = (int) config('crm.automation_user_id', 0);
        if ($configuredUserId > 0 && User::query()->whereKey($configuredUserId)->exists()) {
            return $configuredUserId;
        }

        $fallbackUserId = User::query()->orderBy('id')->value('id');
        if ($fallbackUserId) {
            return (int) $fallbackUserId;
        }

        throw new RuntimeException('No existe un usuario disponible para asignar tareas automáticas del CRM.');
    }
}

<?php

namespace App\Domains\Operations\Services;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Services\EnrollmentStatusService;
use Carbon\CarbonImmutable;

final class EnrollmentAccessService
{
    public function __construct(
        private readonly EnrollmentStatusService $enrollmentStatusService,
    ) {}

    public function resolveActiveEnrollment(Cliente|int $cliente): ?Enrollment
    {
        $clienteId = $cliente instanceof Cliente ? $cliente->id : $cliente;
        $hoy = CarbonImmutable::today();

        $enrollments = Enrollment::query()
            ->where('cliente_id', $clienteId)
            ->where('plan_type', 'membresia')
            ->whereNotIn('estado', ['cancelado', 'borrador', 'congelado'])
            ->orderByDesc('fecha_inicio')
            ->get();

        foreach ($enrollments as $enrollment) {
            $this->enrollmentStatusService->syncStatus($enrollment);
            $enrollment->refresh();

            if ($enrollment->estado !== 'activo') {
                continue;
            }

            if ($enrollment->fecha_inicio !== null && $enrollment->fecha_inicio->gt($hoy)) {
                continue;
            }

            if ($enrollment->fecha_fin !== null && $enrollment->fecha_fin->lt($hoy)) {
                continue;
            }

            return $enrollment;
        }

        return null;
    }

    /**
     * @return array{permitido: bool, mensaje: string, enrollment: Enrollment|null}
     */
    public function validateAccess(Cliente|int $cliente): array
    {
        $enrollment = $this->resolveActiveEnrollment($cliente);

        if (! $enrollment) {
            return [
                'permitido' => false,
                'mensaje' => 'El cliente no tiene una matrícula de membresía activa.',
                'enrollment' => null,
            ];
        }

        return [
            'permitido' => true,
            'mensaje' => 'Acceso permitido.',
            'enrollment' => $enrollment,
        ];
    }
}

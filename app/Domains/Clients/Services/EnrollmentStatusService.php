<?php

namespace App\Domains\Clients\Services;

use App\Domains\Clients\Models\Enrollment;
use Carbon\CarbonImmutable;

final class EnrollmentStatusService
{
    public function syncStatus(Enrollment $enrollment): Enrollment
    {
        if (in_array($enrollment->estado, ['cancelado', 'congelado', 'borrador'], true)) {
            return $enrollment;
        }

        if ($enrollment->fecha_fin === null) {
            if ($enrollment->estado !== 'activo') {
                $enrollment->update(['estado' => 'activo']);
            }

            return $enrollment->fresh();
        }

        $hoy = CarbonImmutable::today();

        if ($enrollment->fecha_fin->lt($hoy) && $enrollment->estado !== 'vencido') {
            $enrollment->update(['estado' => 'vencido']);

            return $enrollment->fresh();
        }

        if ($enrollment->fecha_fin->gte($hoy) && $enrollment->estado === 'vencido') {
            $enrollment->update(['estado' => 'activo']);

            return $enrollment->fresh();
        }

        return $enrollment;
    }
}

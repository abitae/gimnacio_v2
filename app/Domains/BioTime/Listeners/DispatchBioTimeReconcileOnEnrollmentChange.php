<?php

namespace App\Domains\BioTime\Listeners;

use App\Domains\BioTime\Jobs\ReconcileBioTimeAccessForSucursal;
use App\Domains\Clients\Models\Enrollment;

final class DispatchBioTimeReconcileOnEnrollmentChange
{
    public function handleEnrollmentSaved(Enrollment $enrollment): void
    {
        if (! in_array($enrollment->plan_type, ['membresia', 'clase'], true)) {
            return;
        }

        $sucursalId = (int) ($enrollment->sucursal_id ?: 0);
        if ($sucursalId <= 0) {
            return;
        }

        ReconcileBioTimeAccessForSucursal::dispatch($sucursalId);
    }
}

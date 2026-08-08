<?php

namespace App\Domains\Analytics\Policies;

use App\Domains\Analytics\Support\ReportCatalog;
use App\Models\User;

class AnalyticsPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('reporte.ver');
    }

    public function viewReport(User $user, string $report): bool
    {
        if (! $user->can('reporte.ver')) {
            return false;
        }

        if (! array_key_exists($report, ReportCatalog::definitions())) {
            return false;
        }

        return $user->can(ReportCatalog::permissionFor($report));
    }

    public function export(User $user, string $report): bool
    {
        return $this->viewReport($user, $report);
    }
}

<?php

use App\Domains\BioTime\Jobs\ReconcileBioTimeAccessForSucursal;
use App\Domains\BioTime\Models\BioTimeSucursalSetting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$minutes = max(1, (int) config('biotime.access_reconcile_minutes', 60));

$event = Schedule::call(function (): void {
    BioTimeSucursalSetting::query()
        ->where('enabled', true)
        ->pluck('sucursal_id')
        ->each(function ($sucursalId): void {
            ReconcileBioTimeAccessForSucursal::dispatch((int) $sucursalId);
        });
})
    ->name('biotime-access-reconcile')
    ->withoutOverlapping();

if ($minutes === 60) {
    $event->hourly();
} else {
    $event->everyMinutes(min(59, $minutes));
}

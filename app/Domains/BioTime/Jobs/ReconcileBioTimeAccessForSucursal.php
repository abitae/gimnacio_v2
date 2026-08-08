<?php

namespace App\Domains\BioTime\Jobs;

use App\Domains\BioTime\Services\AccessCommandService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class ReconcileBioTimeAccessForSucursal implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(
        public int $sucursalId,
    ) {}

    public function handle(AccessCommandService $commands): void
    {
        $commands->reconcileSucursal($this->sucursalId);
    }

    /** @return array<int, object> */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('biotime-reconcile-'.$this->sucursalId))
                ->releaseAfter(30)
                ->expireAfter($this->timeout),
        ];
    }
}

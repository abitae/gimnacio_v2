<?php

namespace App\Domains\BioTime\Services;

final class ReconcileService
{
    public function __construct(
        private readonly AccessCommandService $commands,
    ) {}

    /**
     * @return array{activated:int, deactivated:int, deleted:int, skipped:bool}
     */
    public function reconcileSucursal(int $sucursalId): array
    {
        return $this->commands->reconcileSucursal($sucursalId);
    }
}

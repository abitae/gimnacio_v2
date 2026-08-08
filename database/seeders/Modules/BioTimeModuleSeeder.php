<?php

namespace Database\Seeders\Modules;

use App\Domains\BioTime\Models\BioTimeSyncBatch;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;

class BioTimeModuleSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $this->eachSucursal(function ($sucursal): void {
            BioTimeSyncBatch::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'batch_id' => $this->demoBatchUuid($sucursal->id, 1),
                ],
                [
                    'entity' => 'transactions',
                    'status' => 'processed',
                    'received' => 12,
                    'processed' => 12,
                    'failed' => 0,
                    'agent_timestamp' => now()->subHour(),
                    'received_at' => now()->subHour(),
                    'processed_at' => now()->subMinutes(55),
                ],
            );

            BioTimeSyncBatch::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'batch_id' => $this->demoBatchUuid($sucursal->id, 2),
                ],
                [
                    'entity' => 'heartbeat',
                    'status' => 'processed',
                    'received' => 1,
                    'processed' => 1,
                    'failed' => 0,
                    'agent_timestamp' => now()->subMinutes(10),
                    'received_at' => now()->subMinutes(10),
                    'processed_at' => now()->subMinutes(10),
                ],
            );
        });
    }

    private function demoBatchUuid(int $sucursalId, int $sequence): string
    {
        return sprintf('00000000-0000-4000-8000-%012x', ($sucursalId << 8) + $sequence);
    }
}

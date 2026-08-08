<?php

namespace Database\Seeders\Catalog;

use App\Domains\BioTime\Models\BioTimeDevice;
use App\Domains\BioTime\Models\BioTimeSucursalSetting;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;

class BioTimeCatalogSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $this->eachSucursal(function ($sucursal): void {
            BioTimeSucursalSetting::forSucursal($sucursal->id);

            BioTimeDevice::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'serial_number' => 'BT-'.$sucursal->codigo.'-IN',
                ],
                [
                    'biotime_id' => crc32($sucursal->codigo.'-in') % 100000,
                    'alias' => 'Torniquete entrada',
                    'access_role' => BioTimeDevice::ACCESS_ROLE_ENTRADA,
                    'access_enabled' => true,
                    'inventory_verified' => true,
                    'is_attendance' => true,
                ],
            );

            BioTimeDevice::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'serial_number' => 'BT-'.$sucursal->codigo.'-OUT',
                ],
                [
                    'biotime_id' => crc32($sucursal->codigo.'-out') % 100000,
                    'alias' => 'Torniquete salida',
                    'access_role' => BioTimeDevice::ACCESS_ROLE_SALIDA,
                    'access_enabled' => true,
                    'inventory_verified' => true,
                    'is_attendance' => true,
                ],
            );
        });
    }
}

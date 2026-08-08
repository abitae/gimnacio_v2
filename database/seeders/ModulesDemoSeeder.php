<?php

namespace Database\Seeders;

use Database\Seeders\Modules\BioTimeModuleSeeder;
use Database\Seeders\Modules\ClientsModuleSeeder;
use Database\Seeders\Modules\CrmModuleSeeder;
use Database\Seeders\Modules\OperationsModuleSeeder;
use Database\Seeders\Modules\RentalsModuleSeeder;
use Database\Seeders\Modules\WellnessModuleSeeder;
use Illuminate\Database\Seeder;

class ModulesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ClientsModuleSeeder::class,
            OperationsModuleSeeder::class,
            CrmModuleSeeder::class,
            WellnessModuleSeeder::class,
            RentalsModuleSeeder::class,
            BioTimeModuleSeeder::class,
        ]);
    }
}

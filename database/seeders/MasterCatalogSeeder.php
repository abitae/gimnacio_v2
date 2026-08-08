<?php

namespace Database\Seeders;

use Database\Seeders\Catalog\BioTimeCatalogSeeder;
use Database\Seeders\Catalog\CommercialCatalogSeeder;
use Database\Seeders\Catalog\InventoryCatalogSeeder;
use Database\Seeders\Catalog\PlatformCatalogSeeder;
use Database\Seeders\Catalog\RentalsCatalogSeeder;
use Database\Seeders\Catalog\WellnessCatalogSeeder;
use Illuminate\Database\Seeder;

class MasterCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CrmStageSeeder::class,
            PlatformCatalogSeeder::class,
            CommercialCatalogSeeder::class,
            InventoryCatalogSeeder::class,
            RentalsCatalogSeeder::class,
            WellnessCatalogSeeder::class,
            BioTimeCatalogSeeder::class,
        ]);
    }
}

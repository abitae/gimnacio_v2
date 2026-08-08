<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            EmpresaSucursalSeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,
            DemoUserSeeder::class,
            MasterCatalogSeeder::class,
            ModulesDemoSeeder::class,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Domains\Identity\Actions\SyncPermissionsAction;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(SyncPermissionsAction::class)->execute();
    }
}

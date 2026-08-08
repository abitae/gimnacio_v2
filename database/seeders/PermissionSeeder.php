<?php

namespace Database\Seeders;

use App\Domains\Identity\Actions\SyncPermissionsAction;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(SyncPermissionsAction::class)->execute();
    }
}

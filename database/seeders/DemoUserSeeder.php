<?php

namespace Database\Seeders;

use App\Domains\Identity\Support\PermissionCatalog;
use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $empresa = Empresa::query()->where('ruc', '20123456789')->firstOrFail();
        $sucursal = Sucursal::query()->where('codigo', 'CENTRO')->firstOrFail();

        $users = [
            [
                'name' => 'Super Admin',
                'email' => 'admin@open9.dev',
                'role' => PermissionCatalog::SUPER_ADMIN_ROLE_NAME,
            ],
            [
                'name' => 'Admin Sucursal',
                'email' => 'admin.sucursal@open9.dev',
                'role' => PermissionCatalog::BRANCH_ADMIN_ROLE_NAME,
            ],
            [
                'name' => 'Caja Demo',
                'email' => 'caja@open9.dev',
                'role' => 'caja',
            ],
            [
                'name' => 'Vendedor Demo',
                'email' => 'vendedor@open9.dev',
                'role' => 'vendedor',
            ],
            [
                'name' => 'Trainer Demo',
                'email' => 'trainer@open9.dev',
                'role' => 'trainer',
            ],
            [
                'name' => 'Nutricionista Demo',
                'email' => 'nutricionista@open9.dev',
                'role' => 'nutricionista',
            ],
            [
                'name' => 'Cafetín Demo',
                'email' => 'cafetin@open9.dev',
                'role' => 'cafetin',
            ],
        ];

        foreach ($users as $data) {
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'empresa_id' => $empresa->id,
                    'sucursal_id' => $sucursal->id,
                    'activo' => true,
                ],
            );

            $user->syncRoles([$data['role']]);
            $user->sucursales()->syncWithoutDetaching([$sucursal->id]);
        }
    }
}

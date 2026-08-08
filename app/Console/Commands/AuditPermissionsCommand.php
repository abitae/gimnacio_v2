<?php

namespace App\Console\Commands;

use App\Domains\Identity\Support\PermissionCatalog;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AuditPermissionsCommand extends Command
{
    protected $signature = 'permissions:audit';

    protected $description = 'Audita permisos del catálogo vs base de datos y roles';

    public function handle(): int
    {
        $catalog = PermissionCatalog::permissionNames();
        $db = Permission::query()->pluck('name')->all();

        $missingInDb = array_diff($catalog, $db);
        $orphanInDb = array_diff($db, $catalog);

        $this->info('Permisos en catálogo: '.count($catalog));
        $this->info('Permisos en BD: '.count($db));

        if ($missingInDb !== []) {
            $this->warn('Permisos en catálogo ausentes en BD:');
            foreach ($missingInDb as $name) {
                $this->line("  - {$name}");
            }
        }

        if ($orphanInDb !== []) {
            $this->warn('Permisos en BD no listados en catálogo:');
            foreach ($orphanInDb as $name) {
                $this->line("  - {$name}");
            }
        }

        foreach (PermissionCatalog::roleDefinitions() as $roleName => $definition) {
            if ($roleName === PermissionCatalog::SUPER_ADMIN_ROLE_NAME) {
                continue;
            }

            $role = Role::findByName($roleName);
            $expected = $definition['permissions'] === []
                ? $catalog
                : $definition['permissions'];
            $assigned = $role->permissions->pluck('name')->all();
            $missing = array_diff($expected, $assigned);

            if ($missing !== []) {
                $this->warn("Rol {$roleName} sin permisos esperados:");
                foreach ($missing as $name) {
                    $this->line("  - {$name}");
                }
            }
        }

        if ($missingInDb === [] && $orphanInDb === []) {
            $this->info('Catálogo y BD alineados.');
        }

        return ($missingInDb !== [] || $orphanInDb !== []) ? self::FAILURE : self::SUCCESS;
    }
}
